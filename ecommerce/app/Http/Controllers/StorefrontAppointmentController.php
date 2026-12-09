<?php

namespace App\Http\Controllers;

use App\Services\AppointmentTerminology;
use App\Services\PosApiClient;
use App\Services\StorefrontCart;
use App\Services\StorefrontContext;
use App\Services\StorefrontCustomerSession;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontAppointmentController extends Controller
{
    public function index(
        Request $request,
        StorefrontContext $context,
        StorefrontCart $cart,
        StorefrontCustomerSession $session,
        PosApiClient $pos,
    ): View|RedirectResponse {
        $context = $context->fromRequest($request);
        $customer = $session->get($context['company']->id);
        if (! $customer) {
            return redirect()->guest(route('shop.login'))
                ->with('status', 'Inicia sesión para consultar tus citas.');
        }

        try {
            $appointments = $pos->customerAppointments($context['company']->tenant_uuid, $customer['external_customer_uuid']);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['appointment' => 'No fue posible consultar tus citas. Inténtalo nuevamente.']);
        }

        return view('storefront.customer-appointments.index', $context + [
            'appointments' => $appointments,
            'cartCount' => $cart->count($context['company']->id),
            'appointmentLabel' => app(AppointmentTerminology::class)->label($context['company']),
        ]);
    }

    public function cancel(
        Request $request,
        int $appointmentId,
        StorefrontContext $context,
        StorefrontCustomerSession $session,
        PosApiClient $pos,
    ): RedirectResponse {
        $context = $context->fromRequest($request);
        $customer = $session->get($context['company']->id);
        if (! $customer) {
            return redirect()->guest(route('shop.login'))
                ->with('status', 'Inicia sesión para administrar tus citas.');
        }

        try {
            $pos->cancelCustomerAppointment(
                $context['company']->tenant_uuid,
                $customer['external_customer_uuid'],
                $appointmentId,
            );
        } catch (RequestException $exception) {
            $message = $exception->response?->json('message');

            return back()->withErrors(['appointment' => is_string($message) ? $message : 'No fue posible cancelar la cita.']);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['appointment' => 'No fue posible cancelar la cita.']);
        }

        return redirect()->route('shop.customer-appointments.index')
            ->with('status', 'Tu cita fue cancelada.');
    }
}
