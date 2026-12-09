<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_services', function (Blueprint $table) {
            $table->foreignId('appointment_id')->constrained('appointments', indexName: 'apt_services_appointment_fk')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products', indexName: 'apt_services_product_fk')->restrictOnDelete();
            $table->primary(['appointment_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_services');
    }
};
