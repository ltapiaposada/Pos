<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\InventoryLot;
use App\Models\InventorySerial;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function createPurchase(array $payload, int $userId): Purchase
    {
        return DB::transaction(function () use ($payload, $userId) {
            $branchId = (int) $payload['branch_id'];
            $companyId = Branch::withoutGlobalScopes()->whereKey($branchId)->value('company_id');
            $items = $payload['items'];
            $taxIsRecoverable = (bool) ($payload['tax_is_recoverable'] ?? false);

            if (count($items) === 0) {
                throw ValidationException::withMessages([
                    'items' => 'La compra debe tener al menos un producto.',
                ]);
            }

            $products = Product::query()
                ->with('tax:id,rate')
                ->whereIn('id', collect($items)->pluck('product_id'))
                ->get()
                ->keyBy('id');

            $subtotal = 0.0;
            $taxTotal = 0.0;
            $lineItems = [];

            foreach ($items as $item) {
                $product = $products->get((int) $item['product_id']);
                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'Producto inválido en la compra.',
                    ]);
                }

                $quantity = (float) $item['quantity'];
                $unitCost = (float) $item['unit_cost'];
                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Cantidad inválida en la compra.',
                    ]);
                }

                $lineSubtotal = $quantity * $unitCost;
                $taxRate = (float) ($product->tax?->rate ?? 0);
                $taxAmount = round($lineSubtotal * ($taxRate / 100), 2);
                $lineTotal = round($lineSubtotal + $taxAmount, 2);

                $subtotal += $lineSubtotal;
                $taxTotal += $taxAmount;

                $lineItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'line_total' => $lineTotal,
                    'serial_numbers' => collect($item['serial_numbers'] ?? [])
                        ->map(fn ($serial) => trim((string) $serial))
                        ->filter()
                        ->values()
                        ->all(),
                    'lot_number' => filled($item['lot_number'] ?? null) ? trim((string) $item['lot_number']) : null,
                    'expires_at' => $item['expires_at'] ?? null,
                ];
            }

            $subtotal = round($subtotal, 2);
            $taxTotal = round($taxTotal, 2);
            $total = round($subtotal + $taxTotal, 2);
            $paidTotal = round((float) ($payload['paid_total'] ?? 0), 2);

            if (($payload['payment_method'] ?? 'credit') !== 'credit' && ($paidTotal + 0.0001) < $total) {
                throw ValidationException::withMessages([
                    'paid_total' => 'Para compras pagadas, el valor pagado debe cubrir el total.',
                ]);
            }

            $paidTotal = min($paidTotal, $total);
            $balanceTotal = round(max(0, $total - $paidTotal), 2);

            $lastNumber = DB::table('purchases')
                ->where('branch_id', $branchId)
                ->orderByDesc('purchase_number')
                ->lockForUpdate()
                ->value('purchase_number');
            $nextNumber = ((int) $lastNumber) + 1;

            $purchase = Purchase::query()->create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'user_id' => $userId,
                'purchase_number' => $nextNumber,
                'status' => Purchase::STATUS_POSTED,
                'supplier_name' => $payload['supplier_name'],
                'supplier_document' => $payload['supplier_document'] ?? null,
                'invoice_number' => $payload['invoice_number'] ?? null,
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'tax_is_recoverable' => $taxIsRecoverable,
                'total' => $total,
                'paid_total' => $paidTotal,
                'balance_total' => $balanceTotal,
                'payment_method' => $payload['payment_method'],
                'purchased_at' => now(),
                'notes' => $payload['notes'] ?? null,
            ]);

            foreach ($lineItems as $line) {
                $tracking = [
                    'serial_numbers' => $line['serial_numbers'],
                    'lot_number' => $line['lot_number'],
                    'expires_at' => $line['expires_at'],
                ];
                unset($line['serial_numbers'], $line['lot_number'], $line['expires_at']);

                $purchaseItem = PurchaseItem::query()->create([
                    ...$line,
                    'company_id' => $companyId,
                    'purchase_id' => $purchase->id,
                ]);

                $product = $products->get($line['product_id']);
                $inventoryUnitCost = $taxIsRecoverable
                    ? $line['unit_cost']
                    : round($line['unit_cost'] + $line['tax_amount'] / $line['quantity'], 2);

                if ($product->tracksInventory()) {
                    app(InventoryService::class)->adjust([
                        'branch_id' => $branchId,
                        'product_id' => $line['product_id'],
                        'user_id' => $userId,
                        'type' => 'IN',
                        'quantity' => $line['quantity'],
                        'cost_price' => $inventoryUnitCost,
                        'ref_type' => 'purchase',
                        'ref_id' => $purchase->id,
                        'notes' => 'Ingreso por compra',
                    ]);
                }

                if ($product->tracksSerials()) {
                    $duplicateSerial = InventorySerial::query()
                        ->where('product_id', $product->id)
                        ->whereIn('serial_number', $tracking['serial_numbers'])
                        ->exists();

                    if ($duplicateSerial) {
                        throw ValidationException::withMessages([
                            'items' => "Uno de los seriales de {$product->name} ya existe.",
                        ]);
                    }

                    foreach ($tracking['serial_numbers'] as $serialNumber) {
                        InventorySerial::query()->create([
                            'company_id' => $companyId,
                            'branch_id' => $branchId,
                            'product_id' => $product->id,
                            'purchase_item_id' => $purchaseItem->id,
                            'serial_number' => $serialNumber,
                            'status' => InventorySerial::STATUS_AVAILABLE,
                        ]);
                    }
                }

                if ($product->tracksLots()) {
                    $lot = InventoryLot::query()
                        ->where('company_id', $companyId)
                        ->where('branch_id', $branchId)
                        ->where('product_id', $product->id)
                        ->where('lot_number', $tracking['lot_number'])
                        ->lockForUpdate()
                        ->first();

                    if ($lot) {
                        $lot->update([
                            'expires_at' => $tracking['expires_at'] ?: $lot->expires_at,
                            'quantity' => (float) $lot->quantity + (float) $line['quantity'],
                            'remaining_quantity' => (float) $lot->remaining_quantity + (float) $line['quantity'],
                            'unit_cost' => $inventoryUnitCost,
                        ]);
                    } else {
                        InventoryLot::query()->create([
                            'company_id' => $companyId,
                            'branch_id' => $branchId,
                            'product_id' => $product->id,
                            'purchase_item_id' => $purchaseItem->id,
                            'lot_number' => $tracking['lot_number'],
                            'expires_at' => $tracking['expires_at'],
                            'quantity' => $line['quantity'],
                            'remaining_quantity' => $line['quantity'],
                            'unit_cost' => $inventoryUnitCost,
                        ]);
                    }
                }

                Product::query()->whereKey($line['product_id'])->update([
                    'cost_price' => $inventoryUnitCost,
                ]);
            }

            app(AccountingPostingService::class)->postPurchase(
                purchase: $purchase,
                paymentMethod: $payload['payment_method'],
                userId: $userId
            );

            return $purchase->load(['items', 'branch', 'user']);
        });
    }
}
