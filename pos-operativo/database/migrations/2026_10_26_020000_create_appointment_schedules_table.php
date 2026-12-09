<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedTinyInteger('day_of_week');
            $table->boolean('is_open')->default(false);
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->unsignedSmallInteger('slot_minutes')->default(30);
            $table->timestamps();

            $table->unique(['company_id', 'day_of_week'], 'appointment_schedules_company_day_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_schedules');
    }
};
