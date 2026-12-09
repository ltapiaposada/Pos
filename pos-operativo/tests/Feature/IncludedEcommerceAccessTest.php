<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Services\SubscriptionAccessService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IncludedEcommerceAccessTest extends TestCase
{
    public function test_ecommerce_access_uses_the_paid_optic_plan_and_both_entitlements(): void
    {
        config(['database.connections.administracion' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::purge('administracion');
        $schema = Schema::connection('administracion');
        $schema->create('entitlements', function (Blueprint $table): void {
            $table->unsignedBigInteger('company_id');
            $table->string('service');
            $table->string('status');
            $table->timestamp('expires_at')->nullable();
        });
        $schema->create('platform_services', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
            $table->string('pos_profile')->nullable();
        });
        $schema->create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('platform_service_id');
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->string('status');
            $table->string('payment_status');
            $table->date('starts_at');
            $table->date('ends_at')->nullable();
        });

        $db = DB::connection('administracion');
        $company = (new Company)->forceFill(['id' => 55, 'status' => Company::STATUS_ACTIVE]);
        $db->table('platform_services')->insert(['id' => 1, 'slug' => 'optic']);
        $db->table('subscriptions')->insert([
            'company_id' => $company->id,
            'platform_service_id' => 1,
            'status' => 'active',
            'payment_status' => 'paid',
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addDay()->toDateString(),
        ]);
        $db->table('entitlements')->insert([
            ['company_id' => $company->id, 'service' => 'pos', 'status' => 'enabled'],
            ['company_id' => $company->id, 'service' => 'ecommerce', 'status' => 'enabled'],
        ]);

        // Use the centrally managed subscription path against the isolated database.
        $environment = $this->app->environment();
        $this->app->instance('env', 'local');

        try {
            $access = app(SubscriptionAccessService::class);
            $this->assertTrue($access->canUseService($company, 'ecommerce'));

            $db->table('entitlements')->where('service', 'pos')->update(['status' => 'disabled']);
            $this->assertFalse($access->canUseService($company, 'ecommerce'));
            $db->table('entitlements')->where('service', 'pos')->update(['status' => 'enabled']);

            $db->table('entitlements')->where('service', 'ecommerce')->update(['status' => 'disabled']);
            $this->assertFalse($access->canUseService($company, 'ecommerce'));
            $db->table('entitlements')->where('service', 'ecommerce')->update(['status' => 'enabled']);

            $db->table('subscriptions')->update(['payment_status' => 'pending']);
            $this->assertFalse($access->canUseService($company, 'ecommerce'));
        } finally {
            $this->app->instance('env', $environment);
            DB::purge('administracion');
        }
    }
}
