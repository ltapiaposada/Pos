<?php

namespace App\Http\Controllers;

use App\Models\ClientPayment;
use App\Models\Entitlement;
use App\Models\ProvisioningJob;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\SubscriptionPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $companies = Tenant::orderBy('name')->get();
        $companyId = $request->integer('company_id');
        $payments = ClientPayment::query()->with(['company', 'subscription.service'])->when($companyId, fn ($query) => $query->where('company_id', $companyId))->latest('due_date')->latest()->get();

        return view('payments.index', compact('companies', 'companyId', 'payments'));
    }

    public function company(Request $request, Tenant $company): View
    {
        $company->load(['subscriptions.service', 'payments' => fn ($query) => $query->latest('due_date')->latest(), 'entitlements', 'provisioningJobs']);
        $selectedSubscriptionId = $request->integer('subscription_id');
        if (! $company->subscriptions->contains('id', $selectedSubscriptionId)) {
            $selectedSubscriptionId = null;
        }
        $canContinueToProvisioning = $this->hasPaidCurrentMainPlan($company)
            && ! $this->applicationsAreProvisioned($company);

        return view('payments.company', compact('company', 'selectedSubscriptionId', 'canContinueToProvisioning'));
    }

    public function store(Request $request, Tenant $company, SubscriptionPaymentService $payments): RedirectResponse
    {
        $data = $this->data($request, $company);
        $payment = ClientPayment::create([...$data, 'company_id' => $company->id, 'paid_at' => $data['status'] === 'paid' ? now() : null]);
        $this->syncSubscriptionPaymentStatus($payment, $payments);
        return back()->with('success', 'Cobro registrado.');
    }

    public function update(Request $request, Tenant $company, ClientPayment $payment, SubscriptionPaymentService $payments): RedirectResponse
    {
        abort_unless($payment->company_id === $company->id, 404);
        $data = $this->data($request, $company);
        $payment->update([...$data, 'paid_at' => $data['status'] === 'paid' ? ($payment->paid_at ?? now()) : null]);
        $this->syncSubscriptionPaymentStatus($payment->fresh(), $payments);
        return back()->with('success', 'Cobro actualizado.');
    }

    public function destroy(Tenant $company, ClientPayment $payment, SubscriptionPaymentService $payments): RedirectResponse
    {
        abort_unless($payment->company_id === $company->id, 404);
        $subscriptionId = $payment->subscription_id;
        $payment->delete();

        if ($subscriptionId) {
            $subscription = Subscription::query()
                ->where('company_id', $company->id)
                ->find($subscriptionId);

            if ($subscription) {
                $payments->reconcile($subscription);
            }
        }

        return back()->with('success', 'Pago eliminado y estado del plan actualizado.');
    }

    private function data(Request $request, Tenant $company): array
    {
        return $request->validate([
            'subscription_id' => ['required', Rule::exists('subscriptions', 'id')->where('company_id', $company->id)],
            'status' => ['required', Rule::in(['pending', 'paid', 'overdue', 'void'])],
            'method' => ['nullable', Rule::in(['cash', 'transfer', 'card', 'qr', 'other'])],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]) + $this->paymentDetailsFromPlan($request, $company);
    }

    private function paymentDetailsFromPlan(Request $request, Tenant $company): array
    {
        $subscription = Subscription::query()
            ->with('plan')
            ->where('company_id', $company->id)
            ->findOrFail($request->integer('subscription_id'));

        abort_unless($subscription->plan, 422, 'La suscripción debe tener un plan para registrar el pago.');

        return [
            'amount' => $subscription->plan->price,
            'currency' => $subscription->plan->currency,
            'due_date' => $subscription->ends_at?->toDateString() ?? $this->dueDateFromPlan($subscription),
        ];
    }

    private function dueDateFromPlan(Subscription $subscription): string
    {
        $startsAt = $subscription->starts_at?->copy() ?? now();

        return match ($subscription->plan->billing_period) {
            'monthly' => $startsAt->addMonth()->toDateString(),
            'quarterly' => $startsAt->addMonths(3)->toDateString(),
            'annual' => $startsAt->addYear()->toDateString(),
            default => $startsAt->toDateString(),
        };
    }

    private function hasPaidCurrentMainPlan(Tenant $company): bool
    {
        return Subscription::query()
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->where('payment_status', 'paid')
            ->whereDate('starts_at', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', now()->toDateString()))
            ->whereHas('service', fn ($query) => $query->forPos())
            ->exists();
    }

    private function applicationsAreProvisioned(Tenant $company): bool
    {
        $applications = $company->entitlements
            ->where('status', 'enabled')
            ->whereIn('service', ['pos', 'ecommerce']);

        if ($applications->isEmpty()) {
            return false;
        }

        return $applications->every(function (Entitlement $entitlement) use ($company): bool {
            return $company->provisioningJobs
                ->where('target', $entitlement->service)
                ->sortByDesc('id')
                ->first()?->status === 'completed';
        });
    }

    private function syncSubscriptionPaymentStatus(ClientPayment $payment, SubscriptionPaymentService $payments): void
    {
        if (! $payment->subscription_id) {
            return;
        }

        $subscription = Subscription::query()
            ->with('plan')
            ->where('company_id', $payment->company_id)
            ->findOrFail($payment->subscription_id);

        $payments->reconcile($subscription);
    }
}
