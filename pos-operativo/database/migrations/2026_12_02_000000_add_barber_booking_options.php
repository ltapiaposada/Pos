<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('barber_user_id')->default(0);
            $table->dropUnique('appointment_schedules_company_day_period_unique');
            $table->unique(['company_id', 'barber_user_id', 'day_of_week', 'period'], 'appointment_schedules_staff_period_unique');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->string('guest_key', 64)->nullable();
            $table->index(['company_id', 'guest_key', 'scheduled_at'], 'appointments_guest_date_ix');
        });

        Schema::create('appointment_booking_codes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->unique();
            $table->uuid('token')->unique();
            $table->string('url', 320);
            $table->text('svg');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_booking_codes');
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_guest_date_ix');
            $table->dropColumn('guest_key');
        });

        DB::table('appointment_schedules')->where('barber_user_id', '!=', 0)->delete();
        Schema::table('appointment_schedules', function (Blueprint $table) {
            $table->dropUnique('appointment_schedules_staff_period_unique');
            $table->unique(['company_id', 'day_of_week', 'period'], 'appointment_schedules_company_day_period_unique');
            $table->dropColumn('barber_user_id');
        });
    }
};
