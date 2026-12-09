<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_assets', function (Blueprint $table) {
            $table->id();
            // company_id referencia lógicamente a Administración; no hay FK
            // entre las bases de datos de ambas aplicaciones.
            $table->unsignedBigInteger('company_id')->index();
            $table->string('type', 30);
            $table->string('disk', 50);
            $table->string('path', 500);
            $table->string('url', 1000);
            $table->timestamps();

            $table->unique(['company_id', 'type'], 'company_assets_company_type_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_assets');
    }
};
