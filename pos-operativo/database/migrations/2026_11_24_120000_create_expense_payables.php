<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expense_payables')) {
            Schema::create('expense_payables', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('journal_entry_id')->unique()->constrained()->restrictOnDelete();
                $table->foreignId('branch_id')->constrained()->restrictOnDelete();
                $table->foreignId('supplier_id')->constrained('customers')->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('expense_payments')) {
            Schema::create('expense_payments', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('expense_payable_id')->constrained()->restrictOnDelete();
                $table->foreignId('journal_entry_id')->unique()->constrained()->restrictOnDelete();
                $table->foreignId('reversal_entry_id')->nullable()->unique()->constrained('journal_entries')->restrictOnDelete();
                $table->string('method', 20);
                $table->decimal('amount', 12, 2);
                $table->string('reference', 100)->nullable();
                $table->timestamp('paid_at');
                $table->timestamp('voided_at')->nullable();
                $table->string('void_reason')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_payments');
        Schema::dropIfExists('expense_payables');
    }
};
