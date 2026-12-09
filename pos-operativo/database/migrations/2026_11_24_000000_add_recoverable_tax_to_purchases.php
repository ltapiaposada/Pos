<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('purchases', 'tax_is_recoverable')) {
            Schema::table('purchases', function (Blueprint $table): void {
                $table->boolean('tax_is_recoverable')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table): void {
            $table->dropColumn('tax_is_recoverable');
        });
    }
};
