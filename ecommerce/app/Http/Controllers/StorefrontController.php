<?php

namespace App\Http\Controllers;

use App\Models\AdministrativeTenant;
use App\Models\Storefront;
use App\Services\PosApiClient;
use App\Services\StorefrontCart;
use App\Services\StorefrontCatalog;
use App\Services\StorefrontCustomerSession;
use App\Services\StorefrontContext;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use App\Services\AppointmentTerminology;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function appointmentSlots(Request $request, PosApiClient $pos): JsonResponse
    {
        $data = $request->validate($this->availabilityRules() + [
            'date' => ['required', 'date', 'after_or_equal:today'],
        ]);
        $context = app(StorefrontContext::class)->fromRequest($request);
        try {
            // Los identificadores provienen directamente del POS. El endpoint
            // interno valida que sean servicios activos y un peluquero con agenda.
            return response()->json($pos->appointmentSlots(
                $context['company']->tenant_uuid,
                $data['date'],
                $this->availabilityFilters($data),
            ))->header('Cache-Control', 'no-store, private');
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'No fue posible consultar los horarios disponibles.'], 422);
        }
    }

    public function appointmentDates(Request $request, PosApiClient $pos): JsonResponse
    {
        $data = $request->validate($this->availabilityRules());
        $context = app(StorefrontContext::class)->fromRequest($request);
        try {
            return response()->json($pos->appointmentDates(
                $context['company']->tenant_uuid,
                $this->availabilityFilters($data),
            ))->header('Cache-Control', 'no-store, private');
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'No fue posible consultar las fechas disponibles.'], 422);
        }
    }

    /** @return array<string, array<int, string>> */
    private function availabilityRules(): array
    {
        return [
            'product_id' => ['required_without:product_ids', 'integer', 'prohibits:product_ids'],
            'product_ids' => ['sometimes', 'array', 'min:1', 'list'],
            'product_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'barber_user_id' => ['nullable', 'integer', 'min:1'],
            'booking_code' => ['nullable', 'uuid'],
        ];
    }

    private function availabilityFilters(array $data): array
    {
        return [
            'product_id' => isset($data['product_id']) ? (int) $data['product_id'] : null,
            'product_ids' => isset($data['product_ids']) ? array_map('intval', $data['product_ids']) : null,
            'barber_user_id' => isset($data['barber_user_id']) ? (int) $data['barber_user_id'] : null,
            'booking_code' => $data['booking_code'] ?? null,
        ];
    }

    public function index(Request $request, StorefrontCatalog $catalog): View
    {
        return $this->renderStorefront(app(StorefrontContext::class)->fromRequest($request), $catalog);
    }

    public function preview(Request $request, int $companyId, StorefrontCatalog $catalog): View
    {
        return $this->renderStorefront(app(StorefrontContext::class)->preview($request, $companyId), $catalog);
    }

    public function bookingCode(Request $request, string $token, StorefrontCustomerSession $session, PosApiClient $pos): View|RedirectResponse
    {
        $context = app(StorefrontContext::class)->fromRequest($request);
        $company = $context['company'];
        if ($session->get($company->id)) {
            return redirect()->route('shop.appointments', ['qr' => $token]);
        }

        $this->checkBookingCode($pos, $company, $token);

        return view('storefront.booking-code', $context + [
            'token' => $token,
            'cartCount' => app(StorefrontCart::class)->count($company->id),
        ]);
    }

    private function checkBookingCode(PosApiClient $pos, AdministrativeTenant $company, string $token): void
    {
        try {
            $pos->validateAppointmentBookingCode($company->tenant_uuid, $token);
        } catch (\Illuminate\Http\Client\RequestException $exception) {
            abort_if($exception->response->status() === 404, 404);
            report($exception);
            abort(503, 'No fue posible consultar la agenda.');
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            report($exception);
            abort(503, 'No fue posible consultar la agenda.');
        }
    }

    public function appointments(Request $request, StorefrontCustomerSession $session, PosApiClient $pos): View|RedirectResponse
    {
        $context = app(StorefrontContext::class)->fromRequest($request);
        $company = $context['company'];
        $data = $request->validate(['qr' => ['nullable', 'uuid'], 'guest' => ['nullable', 'boolean']]);
        $bookingCode = $data['qr'] ?? null;
        $customer = $session->get($company->id);
        $guest = $bookingCode && ! $customer && $request->boolean('guest');
        if ($bookingCode) {
            $this->checkBookingCode($pos, $company, $bookingCode);
        }
        if (! $guest && ! $customer) {
            return redirect()->guest(route('shop.login'))
                ->with('status', 'Inicia sesión o regístrate para agendar tu cita.');
        }
        // La agenda no usa una copia del catálogo de e-commerce: consulta los
        // servicios facturables directamente en el POS para reflejar cualquier
        // cambio inmediatamente.
        try {
            $services = collect($pos->catalog($company->tenant_uuid)['products'] ?? [])
                ->filter(fn (array $product) => ($product['product_type'] ?? null) === 'service')
                ->map(fn (array $product) => (object) [
                    'id' => (int) $product['id'],
                    'name' => (string) $product['name'],
                    'price' => (float) ($product['price'] ?? 0),
                    'taxRate' => (float) ($product['tax_rate'] ?? 0),
                ])
                ->sortBy('name')
                ->values();
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['appointment' => 'No fue posible cargar los servicios para reservar. Inténtalo nuevamente.']);
        }

        if ($bookingCode) {
            $service = $services->first();
            $slots = [];
            $availabilityError = null;
            if ($service) {
                try {
                    $slots = $pos->appointmentCandidates($company->tenant_uuid, $this->bookingIdentity($request, $company, $customer) + [
                        'booking_code' => $bookingCode,
                        'product_id' => $service->id,
                    ]);
                } catch (\Throwable $exception) {
                    report($exception);
                    $availabilityError = 'No fue posible consultar los cupos. Inténtalo nuevamente.';
                }
            }

            return view('storefront.booking-quick', $context + [
                'bookingCode' => $bookingCode,
                'guest' => $guest,
                'services' => $services,
                'slots' => $slots,
                'availabilityError' => $availabilityError,
                'cartCount' => app(StorefrontCart::class)->count($company->id),
            ]);
        }

        try {
            $barbers = collect($pos->appointmentBarbers($company->tenant_uuid))
                ->map(fn (array $barber) => (object) ['id' => (int) $barber['id'], 'name' => (string) $barber['name']]);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['appointment' => 'No fue posible cargar los peluqueros. Inténtalo nuevamente.']);
        }

        return view('storefront.appointments', $context + [
            'services' => $services,
            'barbers' => $barbers,
            'cartCount' => app(StorefrontCart::class)->count($company->id),
            'appointmentLabel' => app(AppointmentTerminology::class)->label($company),
        ]);
    }

    public function appointmentQuote(Request $request, StorefrontCustomerSession $session, PosApiClient $pos): JsonResponse
    {
        $data = $request->validate([
            'booking_code' => ['required', 'uuid'],
            'barber_user_id' => ['required', 'integer', 'min:1'],
            'product_ids' => ['required', 'array', 'min:1', 'list'],
            'product_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'guest' => ['nullable', 'boolean'],
        ]);
        $company = app(StorefrontContext::class)->fromRequest($request)['company'];
        $customer = $session->get($company->id);
        abort_unless($customer || $request->boolean('guest'), 401, 'Inicia sesión para reservar.');
        unset($data['guest']);

        try {
            $slots = $pos->appointmentCandidates($company->tenant_uuid, $this->bookingIdentity($request, $company, $customer) + $data);
        } catch (RequestException $exception) {
            if ($exception->response->status() === 404) {
                return response()->json(['message' => 'El QR o alguno de los servicios seleccionados ya no está disponible.'], 422);
            }
            report($exception);

            return response()->json(['message' => 'No fue posible consultar los cupos. Inténtalo nuevamente.'], 503);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            report($exception);

            return response()->json(['message' => 'No fue posible consultar los cupos. Inténtalo nuevamente.'], 503);
        }

        return response()->json(['slot' => $slots[0] ?? null]);
    }

    public function bookAppointment(Request $request, StorefrontCustomerSession $session, PosApiClient $pos): RedirectResponse
    {
        $context = app(StorefrontContext::class)->fromRequest($request);
        $company = $context['company'];
        $customer = $session->get($company->id);
        $guest = ! $customer && $request->boolean('guest');
        $data = $request->validate([
            'product_id' => ['required_without:product_ids', 'integer', 'prohibits:product_ids'],
            'product_ids' => ['sometimes', 'array', 'min:1', 'list'],
            'product_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'appointment_at' => ['required', 'date', 'after:now'],
            'booking_code' => [Rule::requiredIf($guest), 'nullable', 'uuid'],
            'barber_user_id' => ['required_with:booking_code', 'nullable', 'integer', 'min:1'],
            'guest' => ['nullable', 'boolean'],
            'guest_name' => [Rule::requiredIf($guest), 'nullable', 'string', 'min:2', 'max:120'],
        ], [
            'guest_name.required' => 'Escribe tu nombre para apartar el cupo.',
            'guest_name.min' => 'Escribe tu nombre para apartar el cupo.',
        ]);
        $bookingCode = $data['booking_code'] ?? null;
        $bookingUrl = route('shop.appointments', array_filter(['qr' => $bookingCode, 'guest' => $guest ? 1 : null]));
        if (! $guest && ! $customer) {
            $request->session()->put('url.intended', $bookingUrl);

            return redirect()->route('shop.login')->with('status', 'Inicia sesión o regístrate para agendar tu cita.');
        }

        $identity = $this->bookingIdentity($request, $company, $customer)
            + ($guest ? ['guest_name' => trim($data['guest_name'])] : []);
        $slotMode = $bookingCode ? ['next_available' => true] : [];
        $products = isset($data['product_ids']) ? ['product_ids' => $data['product_ids']] : ['product_id' => (int) $data['product_id']];

        try {
            $pos->createAppointment($company->tenant_uuid, $identity + $slotMode + $products + [
                'scheduled_at' => $data['appointment_at'],
                'booking_code' => $bookingCode,
                'barber_user_id' => $data['barber_user_id'] ?? null,
            ]);
        } catch (RequestException $exception) {
            $message = $exception->response?->json('message');

            return redirect()->to($bookingUrl)->withInput($data)
                ->withErrors(['appointment' => is_string($message) ? $message : 'No fue posible reservar la cita. Inténtalo nuevamente.']);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['appointment' => 'No fue posible reservar la cita. Inténtalo nuevamente.']);
        }

        return redirect()->to($bookingUrl)
            ->with('status', 'Tu cita quedó apartada. La empresa la verá en su agenda para confirmarla y facturarla.');
    }

    private function bookingIdentity(Request $request, AdministrativeTenant $company, ?array $customer): array
    {
        return $customer
            ? ['customer_external_uuid' => $customer['external_customer_uuid']]
            : ['guest_key' => hash_hmac('sha256', $company->id.':'.$request->session()->getId(), config('app.key'))];
    }

    /** @param array{company: AdministrativeTenant, storefront: Storefront, preview: bool, palette: array<string, string>} $context */
    private function renderStorefront(array $context, StorefrontCatalog $catalog): View
    {
        $company = $context['company'];
        $storefront = $context['storefront'];
        try {
            $products = $catalog->products($company)
                ->reject(fn (array $product) => ($product['payload']['product_type'] ?? null) === 'service')
                ->values();
            $catalogError = null;
        } catch (\Throwable $exception) {
            report($exception);
            $products = collect();
            $catalogError = 'No fue posible cargar el catálogo en este momento. Inténtalo nuevamente.';
        }

        return view('storefront.index', [
            'company' => $company,
            'storefront' => $storefront,
            'products' => $products,
            'availableProductCount' => $products->filter(fn (array $product) => $product['is_active']
                && ($product['stock'] === null || $product['stock'] > 0))->count(),
            'catalogError' => $catalogError,
            'preview' => $context['preview'],
            'storefrontPalette' => $context['palette'],
            'cartCount' => app(StorefrontCart::class)->count($company->id),
            'appointmentLabel' => app(AppointmentTerminology::class)->label($company),
        ]);
    }
}
