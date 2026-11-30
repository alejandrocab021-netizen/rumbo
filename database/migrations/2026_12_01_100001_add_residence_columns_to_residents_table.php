<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Datos del ingreso, asignación clínica, cama y egreso del residente. Columnas "cifrado" usan cast encrypted. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->string('admission_type', 30)->nullable();      // voluntario, familiar, institucion
            $table->foreignId('residence_area_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bed_id')->nullable()->constrained()->nullOnDelete();
            $table->text('primary_substance')->nullable();          // cifrado
            $table->text('admission_reason')->nullable();           // cifrado
            $table->foreignId('therapist_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('physician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('monthly_fee', 10, 2)->nullable();
            $table->string('family_name')->nullable();
            $table->string('family_relationship', 60)->nullable();
            $table->string('family_phone', 30)->nullable();
            $table->unsignedSmallInteger('program_weeks')->default(12);
            $table->text('discharge_reason')->nullable();           // cifrado
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['organization_id', 'bed_id']);
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('residence_area_id');
            $table->dropConstrainedForeignId('bed_id');
            $table->dropConstrainedForeignId('therapist_id');
            $table->dropConstrainedForeignId('physician_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn([
                'admission_type', 'primary_substance', 'admission_reason', 'monthly_fee',
                'family_name', 'family_relationship', 'family_phone', 'program_weeks', 'discharge_reason',
            ]);
        });
    }
};
