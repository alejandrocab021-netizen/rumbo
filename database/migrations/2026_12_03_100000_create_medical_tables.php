<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo del médico:
 * - medical_histories: historia médica del residente (alergias, antecedentes), una por residente.
 * - medical_assessments: datos médicos de una sesión de valoración o consulta (signos vitales,
 *   exploración y diagnóstico). Los textos clínicos van cifrados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->string('blood_type', 5)->nullable();          // A+, O-, ...
            $table->text('allergies')->nullable();                // cifrado
            $table->text('chronic_conditions')->nullable();       // cifrado
            $table->text('current_medications')->nullable();      // cifrado: medicación previa al ingreso
            $table->text('surgical_history')->nullable();         // cifrado: quirúrgicos, hospitalizaciones, traumatismos
            $table->text('psychiatric_history')->nullable();      // cifrado
            $table->text('family_history')->nullable();           // cifrado: heredofamiliares
            $table->text('substance_history')->nullable();        // cifrado: patrón de consumo, edad de inicio, último consumo
            $table->text('notes')->nullable();                    // cifrado
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique('resident_id');
            $table->index('organization_id');
        });

        Schema::create('medical_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinical_session_id')->constrained()->cascadeOnDelete();
            // Signos vitales
            $table->unsignedSmallInteger('systolic')->nullable();       // mmHg
            $table->unsignedSmallInteger('diastolic')->nullable();      // mmHg
            $table->unsignedSmallInteger('heart_rate')->nullable();     // lpm
            $table->unsignedSmallInteger('respiratory_rate')->nullable(); // rpm
            $table->decimal('temperature', 4, 1)->nullable();          // °C
            $table->unsignedSmallInteger('oxygen_saturation')->nullable(); // %
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->unsignedSmallInteger('glucose')->nullable();        // mg/dL
            // Nota médica (cifrada)
            $table->text('chief_complaint')->nullable();      // motivo de consulta / padecimiento actual
            $table->text('physical_exam')->nullable();        // exploración física
            $table->text('diagnosis')->nullable();            // impresión diagnóstica
            $table->string('withdrawal_risk', 20)->nullable(); // sin_datos, leve, moderado, severo
            $table->timestamps();
            $table->unique('clinical_session_id');
            $table->index(['organization_id', 'resident_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_assessments');
        Schema::dropIfExists('medical_histories');
    }
};
