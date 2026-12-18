<?php

namespace App\Http\Controllers;

use App\Services\StorefrontCart;
use App\Services\StorefrontCatalog;
use App\Services\StorefrontContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function index(Request $request, StorefrontCatalog $catalog): View
    {
        return $this->renderStorefront(app(StorefrontContext::class)->fromRequest($request), $catalog);
    }

    public function preview(Request $request, int $companyId, StorefrontCatalog $catalog): View
    {
        return $this->renderStorefront(app(StorefrontContext::class)->preview($request, $companyId), $catalog);
    }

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
            'loyaltyProgram' => app(\App\Services\StorefrontLoyalty::class)->program($company),
        ]);
    }
}
