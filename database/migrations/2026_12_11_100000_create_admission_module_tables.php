<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo de ingreso: catálogo de requisitos, requisitos y fotografías de cada residente,
 * familiares designados (0 a 3), salida programada, seguimientos médicos, examen toxicológico,
 * asuntos externos y cargos a la familia (consultas y exámenes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            // Precios por defecto que se cobran a la familia; vacío o 0 = no se genera cargo.
            $table->decimal('price_medical_assessment', 10, 2)->nullable();
            $table->decimal('price_medical_followup', 10, 2)->nullable();
            $table->decimal('price_toxicology', 10, 2)->nullable();
        });

        Schema::create('admission_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('instructions', 255)->nullable();
            $table->unsignedTinyInteger('photos_required')->default(1);
            $table->boolean('required')->default(true);
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['organization_id', 'name']);
        });

        Schema::create('resident_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_requirement_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);                       // copia del nombre al momento del ingreso
            $table->string('status', 20)->default('pendiente'); // entregado, pendiente, no_aplica
            $table->date('delivered_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->unique(['resident_id', 'admission_requirement_id']);
        });

        Schema::create('resident_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);                       // ingreso, requisito
            $table->string('slot', 40);                       // rostro, perfil_izquierdo... o número de foto del requisito
            $table->foreignId('resident_requirement_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('description', 255)->nullable();   // señas particulares
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'resident_id', 'kind']);
        });

        Schema::create('resident_family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('relationship', 60)->nullable();
            $table->string('phone', 30)->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['organization_id', 'resident_id']);
        });

        // El familiar único que había se pasa a la lista.
        $now = now();
        DB::table('residents')->whereNotNull('family_name')->where('family_name', '!=', '')
            ->orderBy('id')
            ->each(function (object $r) use ($now) {
                DB::table('resident_family_members')->insert([
                    'organization_id' => $r->organization_id,
                    'resident_id' => $r->id,
                    'name' => $r->family_name,
                    'relationship' => $r->family_relationship,
                    'phone' => $r->family_phone,
                    'sort_order' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });

        Schema::table('residents', function (Blueprint $table) {
            $table->dropColumn(['family_name', 'family_relationship', 'family_phone']);
            $table->date('planned_discharge_date')->nullable();
        });

        // Salida programada de los expedientes existentes: ingreso + duración del programa.
        DB::table('residents')->orderBy('id')->each(function (object $r) {
            DB::table('residents')->where('id', $r->id)->update([
                'planned_discharge_date' => CarbonImmutable::parse($r->admission_date)
                    ->addWeeks((int) ($r->program_weeks ?: 12))->toDateString(),
            ]);
        });

        Schema::table('resident_appointments', function (Blueprint $table) {
            // Cadena de seguimiento médico: inicial → mes → quincena (null = cita manual).
            $table->string('sequence', 20)->nullable();
        });

        Schema::create('toxicology_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->date('scheduled_date');
            $table->string('status', 20)->default('pendiente'); // pendiente, realizado, cancelado
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('result', 20)->nullable();          // negativo, positivo
            $table->text('substances')->nullable();            // cifrado: lista de sustancias positivas
            $table->text('notes')->nullable();                 // cifrado
            $table->string('photo_path')->nullable();
            $table->date('performed_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'status', 'scheduled_date']);
        });

        Schema::create('resident_outings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->timestamp('scheduled_at');
            $table->string('place', 160)->nullable();
            $table->text('description')->nullable();           // cifrado
            $table->string('companion', 160)->nullable();
            $table->timestamp('expected_return_at')->nullable();
            $table->unsignedTinyInteger('notice_days')->default(2);
            $table->string('status', 20)->default('pendiente'); // pendiente, fuera, realizado, cancelado
            $table->timestamp('departed_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'status', 'scheduled_at']);
        });

        Schema::create('resident_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);                        // valoracion_medica, consulta_medica, toxicologico
            $table->string('concept');
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('pendiente'); // pendiente, pagado, condonado
            $table->date('charged_at');
            $table->foreignId('clinical_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('toxicology_test_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_movement_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_method', 20)->nullable();  // deposito, efectivo
            $table->string('payment_reference', 80)->nullable();
            $table->date('paid_at')->nullable();
            $table->string('waive_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'resident_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_charges');
        Schema::dropIfExists('resident_outings');
        Schema::dropIfExists('toxicology_tests');

        Schema::table('resident_appointments', function (Blueprint $table) {
            $table->dropColumn('sequence');
        });

        Schema::table('residents', function (Blueprint $table) {
            $table->dropColumn('planned_discharge_date');
            $table->string('family_name', 160)->nullable();
            $table->string('family_relationship', 60)->nullable();
            $table->string('family_phone', 30)->nullable();
        });

        DB::table('resident_family_members')->where('sort_order', 0)->orderBy('id')->each(function (object $f) {
            DB::table('residents')->where('id', $f->resident_id)->update([
                'family_name' => $f->name,
                'family_relationship' => $f->relationship,
                'family_phone' => $f->phone,
            ]);
        });

        Schema::dropIfExists('resident_family_members');
        Schema::dropIfExists('resident_photos');
        Schema::dropIfExists('resident_requirements');
        Schema::dropIfExists('admission_requirements');

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['price_medical_assessment', 'price_medical_followup', 'price_toxicology']);
        });
    }
};
