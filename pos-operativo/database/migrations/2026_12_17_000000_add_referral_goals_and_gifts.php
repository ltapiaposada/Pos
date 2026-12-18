<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Referidos por meta (N amigos para ganar el premio), descuento de bienvenida
 * que se aplica solo en la factura, enlace de invitación por cliente y líneas
 * de venta marcadas como regalo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loyalty_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('referrals_required')->default(1)->after('referrals_enabled');
            $table->string('referred_discount_type', 10)->nullable()->after('referred_reward_product_id');
            $table->decimal('referred_discount_value', 12, 2)->default(0)->after('referred_discount_type');
        });

        Schema::table('loyalty_rewards', function (Blueprint $table) {
            $table->string('discount_type', 10)->nullable()->after('product_id');
            $table->decimal('discount_value', 12, 2)->default(0)->after('discount_type');
        });

        Schema::table('customer_referrals', function (Blueprint $table) {
            $table->unsignedBigInteger('referrer_reward_id')->nullable()->index()->after('completed_sale_id');
        });

        // Los referidos que ya dieron premio con la regla anterior (1 amigo = 1 premio) no vuelven a contar.
        DB::table('loyalty_rewards')
            ->where('source', 'referrer')
            ->whereNotNull('customer_referral_id')
            ->orderBy('id')
            ->get(['id', 'customer_referral_id'])
            ->each(fn ($reward) => DB::table('customer_referrals')
                ->where('id', $reward->customer_referral_id)
                ->whereNull('referrer_reward_id')
                ->update(['referrer_reward_id' => $reward->id]));

        Schema::table('customers', function (Blueprint $table) {
            $table->string('referral_code', 16)->nullable()->after('external_customer_uuid');
            $table->unique(['company_id', 'referral_code']);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->boolean('is_gift')->default(false)->after('discount_value');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', fn (Blueprint $table) => $table->dropColumn('is_gift'));
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'referral_code']);
            $table->dropColumn('referral_code');
        });
        Schema::table('customer_referrals', fn (Blueprint $table) => $table->dropColumn('referrer_reward_id'));
        Schema::table('loyalty_rewards', fn (Blueprint $table) => $table->dropColumn(['discount_type', 'discount_value']));
        Schema::table('loyalty_settings', fn (Blueprint $table) => $table->dropColumn(['referrals_required', 'referred_discount_type', 'referred_discount_value']));
    }
};
