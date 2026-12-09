<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('plans')
            ->whereIn('slug', ['barberia-mensual', 'optica-mensual'])
            ->update(['billing_period' => 'monthly', 'updated_at' => now()]);

        DB::table('subscriptions')
            ->join('plans', 'plans.id', '=', 'subscriptions.plan_id')
            ->whereNull('subscriptions.ends_at')
            ->select(['subscriptions.id', 'subscriptions.starts_at', 'plans.billing_period'])
            ->orderBy('subscriptions.id')
            ->each(function (object $subscription): void {
                $start = Carbon::parse($subscription->starts_at)->startOfDay();
                $endsAt = match ($subscription->billing_period) {
                    'monthly' => $start->addMonth(),
                    'quarterly' => $start->addMonths(3),
                    'annual' => $start->addYear(),
                    default => $start,
                };

                DB::table('subscriptions')
                    ->where('id', $subscription->id)
                    ->update(['ends_at' => $endsAt->toDateString(), 'updated_at' => now()]);

                DB::table('client_payments')
                    ->where('subscription_id', $subscription->id)
                    ->update(['due_date' => $endsAt->toDateString(), 'updated_at' => now()]);
            });
    }

    public function down(): void
    {
        // Esta migración repara datos operativos; no se revierten automáticamente.
    }
};
