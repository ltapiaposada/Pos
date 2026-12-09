<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La migración inicial se ejecutó con el prefijo de la conexión y un
        // nombre ya prefijado. En instalaciones existentes quedó duplicado.
        if (Schema::hasTable('sx_pos_appointments') && ! Schema::hasTable('appointments')) {
            Schema::rename('sx_pos_appointments', 'appointments');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('appointments') && ! Schema::hasTable('sx_pos_appointments')) {
            Schema::rename('appointments', 'sx_pos_appointments');
        }
    }
};
