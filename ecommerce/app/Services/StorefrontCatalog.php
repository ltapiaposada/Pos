<?php

namespace App\Services;

use App\Models\AdministrativeTenant;
use Illuminate\Support\Collection;

/**
 * Catálogo de lectura para la tienda.
 *
 * Los productos viven únicamente en el POS. Esta clase normaliza la respuesta
 * remota para que las vistas y el carrito no dependan de una réplica local.
 */
class StorefrontCatalog
{
    public function __construct(private readonly PosApiClient $pos)
    {
    }

    /** @return Collection<int, array<string, mixed>> */
    public function products(AdministrativeTenant $company): Collection
    {
        $catalog = $this->pos->catalog($company->tenant_uuid)['products'] ?? [];
        $availability = collect($this->pos->availability($company->tenant_uuid)['availability'] ?? [])
            ->keyBy('product_id');

        return collect($catalog)
            ->map(function (array $product) use ($availability): array {
                $type = (string) ($product['product_type'] ?? 'simple');
                $requiresInventory = ! in_array($type, ['service', 'digital'], true);
                $stock = $availability->get($product['id'])['stock'] ?? null;

                return [
                    // Este es el identificador real de products en el POS.
                    'id' => (int) $product['id'],
                    'name' => (string) $product['name'],
                    'sku' => $product['sku'] ?? null,
                    'description' => $product['description'] ?? null,
                    'image_url' => $product['image_url'] ?? null,
                    'price' => (float) ($product['price'] ?? 0),
                    'currency' => (string) ($product['currency'] ?? 'COP'),
                    'tax_rate' => (float) ($product['tax_rate'] ?? 0),
                    'stock' => $requiresInventory ? (float) ($stock ?? 0) : null,
                    'is_active' => true,
                    'payload' => $product,
                ];
            })
            ->sortBy('name')
            ->values();
    }

    /** @return array<string, mixed> */
    public function product(AdministrativeTenant $company, int $productId): array
    {
        $product = $this->products($company)->firstWhere('id', $productId);
        abort_unless($product !== null, 404, 'El producto ya no está disponible.');

        return $product;
    }
}
