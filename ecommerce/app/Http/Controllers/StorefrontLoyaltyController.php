<?php

namespace App\Http\Controllers;

use App\Services\PosApiClient;
use App\Services\StorefrontCart;
use App\Services\StorefrontContext;
use App\Services\StorefrontCustomerSession;
use App\Services\StorefrontLoyalty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontLoyaltyController extends Controller
{
    public function index(
        Request $request,
        StorefrontContext $context,
        StorefrontCart $cart,
        StorefrontCustomerSession $session,
        StorefrontLoyalty $loyalty,
        PosApiClient $pos,
    ): View|RedirectResponse {
        $context = $context->fromRequest($request);
        $company = $context['company'];
        $program = $loyalty->program($company);
        abort_unless($loyalty->isActive($program), 404);

        $customer = $session->get($company->id);
        $account = null;
        $accountError = null;

        if ($customer) {
            try {
                $account = $pos->customerLoyalty($company->tenant_uuid, $customer['external_customer_uuid']);
                $program = $account['program'] ?? $program;
            } catch (\Throwable $exception) {
                report($exception);
                $accountError = 'No fue posible consultar tus estrellas en este momento. Inténtalo nuevamente.';
            }
        }

        return view('storefront.loyalty.index', $context + [
            'program' => $program,
            'customer' => $customer,
            'account' => $account,
            'accountError' => $accountError,
            'cartCount' => $cart->count($company->id),
        ]);
    }
}
