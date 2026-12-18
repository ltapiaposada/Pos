<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->unique('loyalty_settings_company_unique');
            $table->boolean('stars_enabled')->default(false);
            $table->unsignedInteger('stars_required')->default(10);
            $table->string('star_reward_title')->default('Corte gratis');
            $table->foreignId('star_reward_product_id')->nullable()->constrained('products', indexName: 'loyalty_settings_star_product_fk')->nullOnDelete();
            $table->unsignedInteger('stars_validity_days')->nullable();
            $table->unsignedInteger('star_reward_validity_days')->nullable();
            $table->json('qualifying_product_ids')->nullable();
            $table->boolean('referrals_enabled')->default(false);
            $table->string('referrer_reward_title')->default('Premio por recomendar');
            $table->foreignId('referrer_reward_product_id')->nullable()->constrained('products', indexName: 'loyalty_settings_referrer_product_fk')->nullOnDelete();
            $table->string('referred_reward_title')->nullable();
            $table->foreignId('referred_reward_product_id')->nullable()->constrained('products', indexName: 'loyalty_settings_referred_product_fk')->nullOnDelete();
            $table->unsignedInteger('referral_validity_days')->nullable();
            $table->unsignedInteger('referral_reward_validity_days')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_referrals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('referrer_customer_id')->constrained('customers', indexName: 'customer_referrals_referrer_fk')->cascadeOnDelete();
            $table->foreignId('referred_customer_id')->constrained('customers', indexName: 'customer_referrals_referred_fk')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_sale_id')->nullable()->constrained('sales', indexName: 'customer_referrals_sale_fk')->nullOnDelete();
            $table->foreignId('registered_by')->nullable()->constrained('users', indexName: 'customer_referrals_user_fk')->nullOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'referred_customer_id'], 'customer_referrals_referred_unique');
            $table->index(['company_id', 'referrer_customer_id'], 'customer_referrals_referrer_idx');
        });

        Schema::create('loyalty_rewards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('customer_id')->constrained('customers', indexName: 'loyalty_rewards_customer_fk')->cascadeOnDelete();
            $table->string('source', 20);
            $table->string('title');
            $table->foreignId('product_id')->nullable()->constrained('products', indexName: 'loyalty_rewards_product_fk')->nullOnDelete();
            $table->string('code', 20);
            $table->string('status', 20)->default('available');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('redeemed_at')->nullable();
            $table->foreignId('redeemed_sale_id')->nullable()->constrained('sales', indexName: 'loyalty_rewards_sale_fk')->nullOnDelete();
            $table->foreignId('redeemed_by')->nullable()->constrained('users', indexName: 'loyalty_rewards_user_fk')->nullOnDelete();
            $table->foreignId('customer_referral_id')->nullable()->constrained('customer_referrals', indexName: 'loyalty_rewards_referral_fk')->nullOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'code'], 'loyalty_rewards_code_unique');
            $table->index(['company_id', 'customer_id', 'status'], 'loyalty_rewards_customer_idx');
        });

        Schema::create('loyalty_stars', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('customer_id')->constrained('customers', indexName: 'loyalty_stars_customer_fk')->cascadeOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales', indexName: 'loyalty_stars_sale_fk')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products', indexName: 'loyalty_stars_product_fk')->nullOnDelete();
            $table->timestamp('earned_at');
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('loyalty_reward_id')->nullable()->constrained('loyalty_rewards', indexName: 'loyalty_stars_reward_fk')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'customer_id'], 'loyalty_stars_customer_idx');
        });

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $permission = Permission::findOrCreate('manage_loyalty', 'web');
            foreach (['admin', 'supervisor'] as $roleName) {
                Role::where('name', $roleName)->where('guard_name', 'web')->get()
                    ->each(fn (Role $role) => $role->hasPermissionTo($permission) || $role->givePermissionTo($permission));
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_stars');
        Schema::dropIfExists('loyalty_rewards');
        Schema::dropIfExists('customer_referrals');
        Schema::dropIfExists('loyalty_settings');
    }
};
