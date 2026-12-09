<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Las tablas existentes del POS conservan su nombre. Esta es una
        // capacidad nueva, por lo que se crea bajo el prefijo del proyecto.
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            // La compañía se administra en otra base de datos; por ello se
            // conserva el identificador, sin una FK que MySQL no puede crear
            // entre conexiones distintas.
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('scheduled_at');
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->string('status', 20)->default('pending');
            $table->string('source', 20)->default('pos');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'scheduled_at', 'status']);
            $table->index(['customer_id', 'scheduled_at']);
        });

        Schema::table('clinical_records', function (Blueprint $table) {
            $table->text('previous_rx_od')->nullable();
            $table->text('previous_rx_oi')->nullable();
            $table->string('av_sc_vl_od', 40)->nullable();
            $table->string('av_sc_vl_oi', 40)->nullable();
            $table->string('av_sc_vl_ao', 40)->nullable();
            $table->string('pinhole', 40)->nullable();
            $table->string('av_sc_vp_od', 40)->nullable();
            $table->string('av_sc_vp_oi', 40)->nullable();
            $table->string('av_sc_vp_ao', 40)->nullable();
            $table->string('dominant_eye', 40)->nullable();
            $table->text('refraction_od')->nullable();
            $table->text('refraction_oi')->nullable();
            $table->text('subjective_od')->nullable();
            $table->text('subjective_oi')->nullable();
            $table->text('final_rx_od')->nullable();
            $table->text('final_rx_oi')->nullable();
            $table->string('final_av', 40)->nullable();
            $table->string('add_power', 40)->nullable();
            $table->string('pupillary_distance', 40)->nullable();
            $table->string('lens_type')->nullable();
            $table->text('conduct')->nullable();
        });

        Schema::table('medical_orders', function (Blueprint $table) {
            $table->string('av_sc_vl_od', 40)->nullable();
            $table->string('av_sc_vl_oi', 40)->nullable();
            $table->string('av_sc_vp_od', 40)->nullable();
            $table->string('av_sc_vp_oi', 40)->nullable();
            $table->string('sphere_od', 40)->nullable();
            $table->string('sphere_oi', 40)->nullable();
            $table->string('cylinder_od', 40)->nullable();
            $table->string('cylinder_oi', 40)->nullable();
            $table->string('axis_od', 40)->nullable();
            $table->string('axis_oi', 40)->nullable();
            $table->string('av_cc_vl_od', 40)->nullable();
            $table->string('av_cc_vl_oi', 40)->nullable();
            $table->string('add_od', 40)->nullable();
            $table->string('add_oi', 40)->nullable();
            $table->string('av_cc_vp_od', 40)->nullable();
            $table->string('av_cc_vp_oi', 40)->nullable();
            $table->string('pupillary_distance', 40)->nullable();
            $table->text('diagnosis')->nullable();
            $table->string('lens_type')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('medical_orders', function (Blueprint $table) {
            $table->dropColumn([
                'av_sc_vl_od', 'av_sc_vl_oi', 'av_sc_vp_od', 'av_sc_vp_oi', 'sphere_od', 'sphere_oi',
                'cylinder_od', 'cylinder_oi', 'axis_od', 'axis_oi', 'av_cc_vl_od', 'av_cc_vl_oi', 'add_od',
                'add_oi', 'av_cc_vp_od', 'av_cc_vp_oi', 'pupillary_distance', 'diagnosis', 'lens_type',
            ]);
        });

        Schema::table('clinical_records', function (Blueprint $table) {
            $table->dropColumn([
                'previous_rx_od', 'previous_rx_oi', 'av_sc_vl_od', 'av_sc_vl_oi', 'av_sc_vl_ao', 'pinhole',
                'av_sc_vp_od', 'av_sc_vp_oi', 'av_sc_vp_ao', 'dominant_eye', 'refraction_od', 'refraction_oi',
                'subjective_od', 'subjective_oi', 'final_rx_od', 'final_rx_oi', 'final_av', 'add_power',
                'pupillary_distance', 'lens_type', 'conduct',
            ]);
        });

        Schema::dropIfExists('appointments');
    }
};
