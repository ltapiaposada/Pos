<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Carrito de sesión. Nunca consulta ni modifica tablas del POS. */
class StorefrontCart
{
    public function items(int $companyId): Collection
    {
        return collect(session($this->key($companyId), []));
    }

    public function count(int $companyId): int
    {
        return (int) $this->items($companyId)->sum('quantity');
    }

    /** @param array<string, mixed> $product */
    public function add(int $companyId, array $product, int|float $quantity, ?int $variantId = null, ?string $appointmentAt = null): void
    {
        abort_unless($product['is_active'] ?? false, 422, 'Este producto ya no está disponible.');

        $payload = $product['payload'] ?? [];
        $variant = collect($payload['variants'] ?? [])->firstWhere('id', $variantId);
        $isAppointment = ($payload['product_type'] ?? null) === 'service';
        abort_if($isAppointment && blank($appointmentAt), 422, 'Selecciona la fecha y hora para reservar este servicio.');
        abort_if($isAppointment && (float) $quantity !== 1.0, 422, 'Cada cita debe reservarse de una en una.');

        $lineKey = $product['id'].':'.($variant['id'] ?? 'base').($isAppointment ? ':'.sha1((string) $appointmentAt) : '');
        $items = $this->items($companyId)->all();
        $unitPrice = (float) ($variant['price'] ?? $product['price']);
        $stock = $product['stock'] === null ? null : (float) $product['stock'];
        $newQuantity = min(999, max(1, (float) (($items[$lineKey]['quantity'] ?? 0) + $quantity)));

        if ($stock !== null && $newQuantity > $stock) {
            abort(422, 'La cantidad solicitada supera la disponibilidad publicada.');
        }

        $items[$lineKey] = [
            'line_key' => $lineKey,
            'product_id' => $product['id'],
            'pos_product_id' => $variant['id'] ?? $product['id'],
            'name' => $product['name'],
            'variant_name' => $variant['name'] ?? null,
            'sku' => $variant['sku'] ?? $product['sku'],
            'quantity' => $newQuantity,
            'unit_price' => $unitPrice,
            'tax_rate' => (float) $product['tax_rate'],
            'currency' => $product['currency'],
            'appointment_at' => $isAppointment ? $appointmentAt : null,
        ];

        session([$this->key($companyId) => $items]);
    }

    public function update(int $companyId, string $lineKey, int|float $quantity): void
    {
        $items = $this->items($companyId)->all();
        abort_unless(isset($items[$lineKey]), 404);
        abort_if(! empty($items[$lineKey]['appointment_at']) && (float) $quantity !== 1.0, 422, 'Cada cita se reserva individualmente.');
        $items[$lineKey]['quantity'] = min(999, max(1, (float) $quantity));
        session([$this->key($companyId) => $items]);
    }

    public function remove(int $companyId, string $lineKey): void
    {
        $items = $this->items($companyId)->all();
        unset($items[$lineKey]);
        session([$this->key($companyId) => $items]);
    }

    public function clear(int $companyId): void
    {
        session()->forget($this->key($companyId));
    }

    public function refreshPrices(int $companyId, array $catalog): void
    {
        $products = collect($catalog)->keyBy('id');
        $items = $this->items($companyId)->map(function (array $line) use ($products): array {
            $product = $products->get($line['product_id']);
            if (! $product) {
                return $line;
            }

            $priced = $product;
            if ((int) $line['pos_product_id'] !== (int) $line['product_id']) {
                $priced = collect($product['variants'] ?? [])->firstWhere('id', $line['pos_product_id']);
                if (! $priced) {
                    return $line;
                }
            }

            $line['unit_price'] = (float) $priced['price'];
            $line['tax_rate'] = (float) ($priced['tax_rate'] ?? $product['tax_rate'] ?? 0);
            $line['currency'] = $product['currency'] ?? 'COP';

            return $line;
        });

        session([$this->key($companyId) => $items->all()]);
    }

    /** @return array{subtotal: float, tax: float, shipping: float, total: float, currency: string} */
    public function summary(int $companyId, float $flatShipping = 0): array
    {
        $items = $this->items($companyId);
        $subtotal = $items->sum(fn (array $item) => $item['unit_price'] * $item['quantity']);
        $tax = $items->sum(fn (array $item) => $item['unit_price'] * $item['quantity'] * $item['tax_rate'] / 100);
        $shipping = $items->isEmpty() ? 0 : $flatShipping;

        return [
            'subtotal' => round($subtotal, 2),
            'tax' => round($tax, 2),
            'shipping' => round($shipping, 2),
            'total' => round($subtotal + $tax + $shipping, 2),
            'currency' => $items->first()['currency'] ?? 'COP',
        ];
    }

    public function customerUuid(int $companyId): string
    {
        $customer = app(StorefrontCustomerSession::class)->get($companyId);
        if ($customer) {
            return $customer['external_customer_uuid'];
        }

        $key = 'ecommerce.customer.'.$companyId;
        if (! session()->has($key)) {
            session([$key => (string) Str::uuid()]);
        }

        return session($key);
    }

    private function key(int $companyId): string
    {
        return 'ecommerce.cart.'.$companyId;
    }
}
