<?php

namespace App\Http\Controllers;

use App\Models\AppointmentBookingCode;
use App\Services\SubscriptionAccessService;
use App\Support\CompanyContext;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AppointmentBookingCodeController extends Controller
{
    public function show(Request $request)
    {
        $company = $this->company($request);
        $code = AppointmentBookingCode::where('company_id', $company->id)->first();

        $ready = filled($company->domain) && app(SubscriptionAccessService::class)->canUseService($company, 'ecommerce');

        return view('appointments.booking-code', compact('company', 'code', 'ready'));
    }

    public function store(Request $request)
    {
        $company = $this->company($request);
        abort_unless(filled($company->domain) && app(SubscriptionAccessService::class)->canUseService($company, 'ecommerce'),
            422, 'Activa la tienda y configura su dominio en Administración para generar el QR.');

        $scheme = app()->isProduction() ? 'https' : parse_url(config('app.url'), PHP_URL_SCHEME);
        // Fuera de producción la tienda suele correr en otro puerto (p. ej. 8001); el QR debe abrirla ahí.
        $port = app()->isProduction() ? null : parse_url((string) config('integration.ecommerce_url'), PHP_URL_PORT);
        $base = ($scheme ?: 'https').'://'.$company->domain.($port ? ':'.$port : '').'/apartar-cupo/';
        $writer = new Writer(new ImageRenderer(new RendererStyle(520), new SvgImageBackEnd));
        $token = (string) Str::uuid();
        $code = AppointmentBookingCode::firstOrCreate(
            ['company_id' => $company->id],
            ['token' => $token, 'url' => $base.$token, 'svg' => $writer->writeString($base.$token, ecLevel: ErrorCorrectionLevel::Q())],
        );
        if (! $code->wasRecentlyCreated) {
            $url = $base.$code->token;
            // Distinct standard error-correction levels change the pattern without changing its destination.
            $svg = $writer->writeString($url, ecLevel: ErrorCorrectionLevel::Q());
            if ($svg === $code->svg) {
                $svg = $writer->writeString($url, ecLevel: ErrorCorrectionLevel::M());
            }
            $code->update(['url' => $url, 'svg' => $svg]);
        }

        return redirect()->route('appointments.booking-code.show')
            ->with('booking_code_status', $code->wasRecentlyCreated ? 'QR generado.' : 'QR actualizado.');
    }

    private function company(Request $request): \App\Models\Company
    {
        abort_unless(CompanyContext::isPosService(), 404);

        return $request->user()->company;
    }
}
