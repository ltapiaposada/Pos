<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sales', 'return_credit_total')) {
            Schema::table('sales', fn (Blueprint $table) => $table->decimal('return_credit_total', 12, 2)->default(0));
        }

        if (! Schema::hasColumn('returns', 'credit_amount')) {
            Schema::table('returns', fn (Blueprint $table) => $table->decimal('credit_amount', 12, 2)->default(0));
        }
    }

    public function down(): void
    {
        Schema::table('returns', fn (Blueprint $table) => $table->dropColumn('credit_amount'));
        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn('return_credit_total'));
    }
};
