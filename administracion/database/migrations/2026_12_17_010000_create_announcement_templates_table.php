<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Con el prefijo de conexión queda como sx_adm_announcement_templates.
        Schema::create('announcement_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('subject')->nullable();
            $table->longText('body');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_templates');
    }
};
