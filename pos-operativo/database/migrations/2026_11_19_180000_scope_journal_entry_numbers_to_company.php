<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table): void {
            $table->unique(['company_id', 'entry_number'], 'journal_entries_company_number_unique');
            $table->dropUnique(['entry_number']);
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table): void {
            $table->unique('entry_number');
            $table->dropUnique('journal_entries_company_number_unique');
        });
    }
};
