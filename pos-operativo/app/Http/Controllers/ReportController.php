<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Payment;
use App\Models\ReturnModel;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $branches = Branch::query()->orderBy('name')->get();
        $users = User::query()->where('company_id', $request->user()->company_id)->orderBy('name')->get();

        $dateFrom = $request->get('from', now()->startOfMonth()->toDateString());
        $dateTo = $request->get('to', now()->toDateString());
        $branchId = $request->get('branch_id');
        $userId = $request->get('user_id');

        $invoiceScope = Sale::query()
            ->recordedInvoices()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($userId, fn ($q) => $q->where('user_id', $userId));
        $salesBase = $invoiceScope->clone()
            ->whereDate('sold_at', '>=', $dateFrom)
            ->whereDate('sold_at', '<=', $dateTo);

        $salesByDay = $salesBase->clone()
            ->select(DB::raw('DATE(sold_at) as day'), DB::raw('COUNT(*) as sales_count'), DB::raw('SUM(total) as total'))
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $salesByCashier = $salesBase->clone()
            ->select('user_id', DB::raw('COUNT(*) as sales_count'), DB::raw('SUM(total) as total'))
            ->groupBy('user_id')
            ->with('user')
            ->get();

        $salesByProduct = SaleItem::query()
            ->whereIn('sale_id', $salesBase->clone()->select('id'))
            ->select('product_id', 'product_name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(line_total) as total'))
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total')
            ->take(10)
            ->get();

        $financedTotal = (float) Payment::query()
            ->whereIn('sale_id', $salesBase->clone()->select('id'))
            ->whereNull('voided_at')
            ->where('method', Payment::METHOD_CREDIT)
            ->sum('amount');
        $salesByPayment = Payment::query()
            ->whereIn('sale_id', $invoiceScope->clone()->select('id'))
            ->whereNull('voided_at')
            ->whereDate('paid_at', '>=', $dateFrom)
            ->whereDate('paid_at', '<=', $dateTo)
            ->where('method', '!=', Payment::METHOD_CREDIT)
            ->where(fn ($payments) => $payments
                ->where('method', '!=', Payment::METHOD_CASH_ON_DELIVERY)
                ->orWhereNotIn('sale_id', $invoiceScope->clone()->where('order_source', Sale::SOURCE_ECOMMERCE)->select('id')))
            ->select('method', DB::raw('SUM(amount) as total'))
            ->groupBy('method')
            ->get();

        $returnsByMethod = ReturnModel::query()
            ->whereIn('sale_id', $invoiceScope->clone()->select('id'))
            ->where('status', 'completed')
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->selectRaw('refund_method, SUM(total) as total, SUM(total - credit_amount) as refunded')
            ->groupBy('refund_method')
            ->get();
        $salesTotal = (float) $salesByDay->sum('total');
        $returnsTotal = (float) $returnsByMethod->sum('total');
        $collectionsTotal = (float) $salesByPayment->sum('total');
        $refundTotal = (float) $returnsByMethod->sum('refunded');

        return view('reports.index', compact(
            'branches',
            'users',
            'dateFrom',
            'dateTo',
            'branchId',
            'userId',
            'salesByDay',
            'salesByCashier',
            'salesByProduct',
            'salesByPayment',
            'financedTotal',
            'returnsByMethod',
            'salesTotal',
            'returnsTotal',
            'collectionsTotal',
            'refundTotal',
        ));
    }
}
