<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_schedules', function (Blueprint $table) {
            $table->unsignedTinyInteger('period')->default(1)->after('day_of_week');
            $table->dropUnique('appointment_schedules_company_day_unique');
            $table->unique(['company_id', 'day_of_week', 'period'], 'appointment_schedules_company_day_period_unique');
        });
    }

    public function down(): void
    {
        Schema::table('appointment_schedules', function (Blueprint $table) {
            $table->dropUnique('appointment_schedules_company_day_period_unique');
            $table->dropColumn('period');
            $table->unique(['company_id', 'day_of_week'], 'appointment_schedules_company_day_unique');
        });
    }
};
