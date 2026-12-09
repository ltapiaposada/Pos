<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Los productos pertenecen exclusivamente al POS. E-commerce los
        // consulta por API y ya no conserva una segunda copia local.
        Schema::dropIfExists('ecommerce_catalog_products');
    }

    public function down(): void
    {
        // No se recrea una caché de productos al revertir esta migración.
    }
};
