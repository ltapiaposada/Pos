<?php

namespace App\Http\Controllers;

use App\Http\Requests\LogoUploadRequest;
use App\Http\Requests\QrUploadRequest;
use App\Http\Requests\SettingRequest;
use App\Models\CompanyAsset;
use App\Models\Setting;
use App\Models\Tax;
use App\Services\ImageStorageService;
use App\Support\CompanyContext;
use App\Support\ColorPalette;

class SettingController extends Controller
{
    public function edit()
    {
        $setting = Setting::query()->firstOrCreate(
            ['key' => 'business'],
            ['value' => []]
        );

        $taxes = Tax::query()->where('is_active', true)->orderBy('name')->get();
        $business = Setting::businessProfile();

        return view('settings.edit', [
            'business' => $business,
            'taxes' => $taxes,
            'ecommerceCouponsText' => $this->formatCouponsForTextarea($business['ecommerce_coupons'] ?? []),
            'palettes' => ColorPalette::all(),
            'selectedPalette' => ColorPalette::resolve($business['color_palette'] ?? null)['key'],
        ]);
    }

    public function uploadLogo(LogoUploadRequest $request, ImageStorageService $imageStorage)
    {
        return $this->uploadImageResponse(
            $request->file('logo'),
            $imageStorage,
            'No se pudo subir el logo.',
            CompanyAsset::TYPE_LOGO,
        );
    }

    public function uploadQr(QrUploadRequest $request, ImageStorageService $imageStorage)
    {
        return $this->uploadImageResponse(
            $request->file('qr'),
            $imageStorage,
            'No se pudo subir el QR.',
            CompanyAsset::TYPE_PAYMENT_QR,
        );
    }

    public function update(SettingRequest $request, ImageStorageService $imageStorage)
    {
        $setting = Setting::query()->firstOrCreate(
            ['key' => 'business'],
            ['value' => []]
        );

        logger()->info('Settings update received.', [
            'has_logo' => $request->hasFile('logo'),
            'has_payment_qr' => $request->hasFile('payment_qr'),
            'logo_name' => $request->file('logo')?->getClientOriginalName(),
            'logo_size' => $request->file('logo')?->getSize(),
            'qr_name' => $request->file('payment_qr')?->getClientOriginalName(),
            'qr_size' => $request->file('payment_qr')?->getSize(),
        ]);

        $payload = $request->safe()->except(['logo', 'payment_qr', 'ecommerce_coupons_text']);
        $payload['allow_negative_stock'] = (bool) ($payload['allow_negative_stock'] ?? false);
        $payload['ecommerce_flat_shipping'] = round((float) ($payload['ecommerce_flat_shipping'] ?? 0), 2);
        if ($request->hasFile('logo')) {
            try {
                $logoUrl = $this->storeCompanyAsset(
                    $request->file('logo'),
                    CompanyAsset::TYPE_LOGO,
                    $imageStorage,
                );
                logger()->info('Logo uploaded successfully during settings update.', [
                    'logo_url' => $logoUrl,
                ]);
            } catch (\Throwable $e) {
                report($e);
                logger()->error('Logo upload failed during settings update.', [
                    'message' => $e->getMessage(),
                    'logo_name' => $request->file('logo')?->getClientOriginalName(),
                    'logo_size' => $request->file('logo')?->getSize(),
                ]);
                $message = config('app.debug')
                    ? $e->getMessage()
                    : 'No se pudo subir el logo. Verifica la configuracion de Cloudflare R2.';

                return back()->withErrors(['logo' => $message])->withInput();
            }
        }

        if ($request->hasFile('payment_qr')) {
            try {
                $qrUrl = $this->storeCompanyAsset(
                    $request->file('payment_qr'),
                    CompanyAsset::TYPE_PAYMENT_QR,
                    $imageStorage,
                );
                logger()->info('QR uploaded successfully during settings update.', [
                    'qr_url' => $qrUrl,
                ]);
            } catch (\Throwable $e) {
                report($e);
                $message = config('app.debug')
                    ? $e->getMessage()
                    : 'No se pudo subir el QR. Verifica la configuracion de Cloudflare R2.';

                return back()->withErrors(['payment_qr' => $message])->withInput();
            }
        }

        $setting->update(['value' => $payload]);
        Setting::forgetValue('business');

        return redirect()->route('settings.edit')->with('status', 'Configuracion actualizada.');
    }

    private function uploadImageResponse($file, ImageStorageService $imageStorage, string $fallbackMessage, string $type)
    {
        if (! $file || ! $file->isValid()) {
            $message = $file ? $file->getErrorMessage() : 'Selecciona un archivo valido.';
            if ($file && $file->getError() === UPLOAD_ERR_INI_SIZE) {
                $message = 'Solo se permiten archivos de hasta 2MB.';
            }

            return response()->json(['message' => $message], 422);
        }

        try {
            $imageUrl = $this->storeCompanyAsset($file, $type, $imageStorage);
            if (! $imageUrl) {
                logger()->error('Logo/QR upload returned an empty URL.', [
                    'field' => $file?->getClientOriginalName(),
                    'fallback_message' => $fallbackMessage,
                ]);

                return response()->json(['message' => $fallbackMessage], 422);
            }

            return response()->json(['url' => $imageUrl]);
        } catch (\Throwable $e) {
            report($e);

            logger()->error('Upload endpoint failed.', [
                'message' => $e->getMessage(),
                'file' => $file?->getClientOriginalName(),
                'mime_type' => $file?->getMimeType(),
                'size' => $file?->getSize(),
            ]);

            return response()->json([
                'message' => config('app.debug') ? $e->getMessage() : $fallbackMessage,
            ], 422);
        }
    }

    private function storeCompanyAsset($file, string $type, ImageStorageService $imageStorage): string
    {
        $companyId = CompanyContext::companyIdForWrites();
        abort_unless($companyId !== null, 422, 'No fue posible identificar la compañía para guardar el archivo.');

        $stored = $imageStorage->storeImage($file);
        $previous = CompanyAsset::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('type', $type)
            ->first();

        try {
            CompanyAsset::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $companyId, 'type' => $type],
                $stored,
            );
        } catch (\Throwable $exception) {
            $imageStorage->deleteImage($stored['disk'], $stored['path']);
            throw $exception;
        }

        if ($previous && ($previous->disk !== $stored['disk'] || $previous->path !== $stored['path'])) {
            $imageStorage->deleteImage($previous->disk, $previous->path);
        }

        return $stored['url'];
    }

    private function formatCouponsForTextarea(array $coupons): string
    {
        return collect($coupons)
            ->filter(fn ($percent, $code) => trim((string) $code) !== '' && is_numeric($percent))
            ->map(fn ($percent, $code) => strtoupper((string) $code).'='.(float) $percent)
            ->implode(PHP_EOL);
    }
}
