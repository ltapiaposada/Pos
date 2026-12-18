<?php

namespace App\Services;

use App\Models\CashRegisterSession;
use App\Models\Product;
use App\Models\ReturnItem;
use App\Models\ReturnModel;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnService
{
    public function createReturn(int $saleId, int $userId, array $items, ?string $reason = null, string $refundMethod = 'cash'): ReturnModel
    {
        return DB::transaction(function () use ($saleId, $userId, $items, $reason, $refundMethod) {
            $sale = Sale::query()->recordedInvoices()->lockForUpdate()->findOrFail($saleId);
            $sale->load(['items' => fn ($query) => $query->orderBy('id')]);
            $items = collect($items)
                ->filter(fn ($item) => (float) ($item['quantity'] ?? 0) > 0)
                ->values()
                ->all();

            if (count($items) === 0) {
                throw ValidationException::withMessages([
                    'items' => 'Debes indicar cantidad mayor a cero en al menos un item.',
                ]);
            }

            $saleItems = $sale->items->keyBy('product_id');
            $returnedByProduct = ReturnItem::query()
                ->selectRaw('product_id, SUM(quantity) as quantity, SUM(line_total) as total, SUM(tax_amount) as tax')
                ->whereHas('returnModel', function ($query) use ($sale) {
                    $query->where('sale_id', $sale->id)
                        ->where('status', 'completed');
                })
                ->groupBy('product_id')
                ->get()->keyBy('product_id');
            $netTotals = $this->netLineTotals($sale);

            $products = Product::query()
                ->with('kitItems.componentProduct')
                ->whereIn('id', collect($items)->pluck('product_id'))
                ->get()
                ->keyBy('id');

            $total = 0;
            $return = ReturnModel::query()->create([
                'company_id' => $sale->company_id,
                'sale_id' => $sale->id,
                'branch_id' => $sale->branch_id,
                'user_id' => $userId,
                'reason' => $reason,
                'refund_method' => $refundMethod,
                'total' => 0,
                'status' => 'completed',
            ]);

            $inventoryService = app(InventoryService::class);

            foreach ($items as $item) {
                $saleItem = $saleItems->get((int) $item['product_id']);
                if (! $saleItem) {
                    throw ValidationException::withMessages([
                        'items' => 'Producto invalido en la devolucion.',
                    ]);
                }

                $quantity = round((float) $item['quantity'], 3);
                $previous = $returnedByProduct->get($saleItem->product_id);
                $alreadyReturned = (float) ($previous->quantity ?? 0);
                $availableToReturn = round((float) $saleItem->quantity - $alreadyReturned, 3);

                if ($quantity <= 0 || $quantity > $availableToReturn) {
                    throw ValidationException::withMessages([
                        'items' => "Cantidad invalida para devolucion. Disponible: {$availableToReturn}.",
                    ]);
                }

                $ratio = ($alreadyReturned + $quantity) / (float) $saleItem->quantity;
                $lineTotal = round(max(0, round($netTotals[$saleItem->id] * $ratio, 2) - (float) ($previous->total ?? 0)), 2);
                $taxAmount = min($lineTotal, round(max(0, round((float) $saleItem->tax_amount * $ratio, 2) - (float) ($previous->tax ?? 0)), 2));
                $total += $lineTotal;
                $returnedByProduct->put($saleItem->product_id, (object) [
                    'quantity' => $alreadyReturned + $quantity,
                    'total' => (float) ($previous->total ?? 0) + $lineTotal,
                    'tax' => (float) ($previous->tax ?? 0) + $taxAmount,
                ]);

                ReturnItem::query()->create([
                    'company_id' => $return->company_id,
                    'return_id' => $return->id,
                    'product_id' => $saleItem->product_id,
                    'quantity' => $quantity,
                    'unit_price' => $saleItem->unit_price,
                    'tax_amount' => $taxAmount,
                    'line_total' => $lineTotal,
                ]);

                $product = $products->get($saleItem->product_id);
                $this->applyInventoryMovementsForReturnLine(
                    product: $product,
                    sale: $sale,
                    userId: $userId,
                    returnId: $return->id,
                    lineQuantity: $quantity,
                    inventoryService: $inventoryService
                );
                app(InventoryTrackingService::class)->restore($product, $sale, $quantity);
                app(LoyaltyService::class)->revokeForReturn($sale, (int) $saleItem->product_id, $quantity);
            }

            $total = round($total, 2);
            $credit = $sale->order_source === Sale::SOURCE_POS || $sale->isEcommerceCashOnDelivery()
                ? min($total, $sale->outstandingAmount())
                : 0;
            $refund = round($total - $credit, 2);
            $previousRefunds = (float) $sale->returns()
                ->where('status', 'completed')
                ->whereKeyNot($return->id)
                ->sum(DB::raw('total - credit_amount'));
            $availableToRefund = round(max(0, $sale->receivablePaidTotal() - $previousRefunds), 2);

            if ($refund > $availableToRefund) {
                throw ValidationException::withMessages([
                    'items' => 'El reembolso supera el valor que el cliente ha pagado y aún está disponible para devolver.',
                ]);
            }

            $cashSession = null;
            if ($refund > 0 && $refundMethod === 'cash') {
                // El reembolso debe salir de la misma caja física que recibió la
                // venta. Si esa caja ya se cerró, el usuario que lo procesa debe
                // tener una caja abierta en la sucursal.
                $cashSession = CashRegisterSession::query()
                    ->whereKey($sale->cash_register_session_id)
                    ->where('status', 'open')
                    ->first();

                $cashSession ??= CashRegisterSession::query()
                    ->where('branch_id', $sale->branch_id)
                    ->where('user_id', $userId)
                    ->where('status', 'open')
                    ->first();

                if (! $cashSession) {
                    throw ValidationException::withMessages([
                        'cash_register' => 'Debes tener una caja abierta en la sucursal para reembolsar en efectivo.',
                    ]);
                }
            }

            $return->update(['total' => $total, 'credit_amount' => $credit]);
            if ($credit > 0) {
                $sale->return_credit_total = round((float) $sale->return_credit_total + $credit, 2);
                if ($sale->order_source === Sale::SOURCE_POS) {
                    $sale->status = $sale->outstandingAmount() > 0 ? Sale::STATUS_PENDING : Sale::STATUS_PAID;
                }
                $sale->save();
            }
            app(AccountingPostingService::class)->postReturn($return, $userId);

            if ($cashSession) {
                app(CashRegisterService::class)->recordSystemMovement(
                    session: $cashSession,
                    userId: $userId,
                    type: 'OUT',
                    amount: $refund,
                    category: 'refund_cash',
                    reason: "Reembolso devolución venta #{$sale->sale_number}",
                    sourceType: ReturnModel::class,
                    sourceId: $return->id,
                );
            }

            return $return->load('items');
        });
    }

    private function netLineTotals(Sale $sale): array
    {
        $gross = (float) $sale->items->sum('line_total');
        $discount = round(max(0, $gross - max(0, (float) $sale->total - (float) $sale->shipping_total)), 2);
        $base = $sale->items->sum(fn ($item) => max(0, (float) $item->line_total - (float) $item->tax_amount));
        $share = 0.0;
        $allocated = 0.0;
        $totals = [];

        foreach ($sale->items as $item) {
            $share += max(0, (float) $item->line_total - (float) $item->tax_amount);
            $cumulative = $base > 0 ? round($discount * $share / $base, 2) : 0;
            $totals[$item->id] = round(max(0, (float) $item->line_total - ($cumulative - $allocated)), 2);
            $allocated = $cumulative;
        }

        return $totals;
    }

    private function applyInventoryMovementsForReturnLine(
        Product $product,
        Sale $sale,
        int $userId,
        int $returnId,
        float $lineQuantity,
        InventoryService $inventoryService
    ): void {
        if (! $product->tracksInventory()) {
            return;
        }

        if ($product->product_type === Product::TYPE_KIT) {
            foreach ($product->kitItems as $kitItem) {
                $component = $kitItem->componentProduct;
                if (! $component) {
                    continue;
                }

                $inventoryService->adjust([
                    'branch_id' => $sale->branch_id,
                    'product_id' => $component->id,
                    'user_id' => $userId,
                    'type' => 'IN',
                    'quantity' => (float) $kitItem->quantity * $lineQuantity,
                    'cost_price' => $component->cost_price ?? 0,
                    'ref_type' => 'return',
                    'ref_id' => $returnId,
                    'notes' => "Devolucion de kit {$product->sku}",
                ]);
            }

            return;
        }

        $inventoryService->adjust([
            'branch_id' => $sale->branch_id,
            'product_id' => $product->id,
            'user_id' => $userId,
            'type' => 'IN',
            'quantity' => $lineQuantity,
            'cost_price' => $product->cost_price ?? 0,
            'ref_type' => 'return',
            'ref_id' => $returnId,
            'notes' => 'Devolucion',
        ]);
    }
}
