<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Colaboradores y voluntarios del centro.
        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);                       // colaborador | voluntario
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            // Colaboradores
            $table->string('position')->nullable();           // Puesto
            $table->string('area', 20)->nullable();           // clinica | administrativa | servicios
            $table->string('contract_type', 20)->nullable();  // tiempo_completo | medio_tiempo | honorarios
            $table->string('system_role', 30)->nullable();    // Rol con que se dio acceso (o null)
            // Voluntarios
            $table->string('activity', 30)->nullable();
            $table->unsignedSmallInteger('monthly_hours')->nullable();
            $table->string('availability')->nullable();
            $table->timestamp('confidentiality_accepted_at')->nullable();
            // Ingreso (colaborador) o inicio (voluntario)
            $table->date('start_date')->nullable();
            // Estatus y baja
            $table->string('status', 20)->default('activo');  // activo | baja_pendiente | baja
            $table->text('exit_reason')->nullable();
            $table->date('exit_date')->nullable();
            $table->foreignId('exit_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('exit_requested_at')->nullable();
            $table->foreignId('exit_decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('exit_decided_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'type', 'status']);
            $table->unique(['organization_id', 'user_id']);
        });

        Schema::create('staff_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->date('date');
            $table->string('time', 5)->nullable();            // HH:MM
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('enrolled')->default(0);
            $table->boolean('open_call')->default(false);
            $table->timestamps();

            $table->index(['organization_id', 'date']);
        });

        Schema::create('agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('institution');
            $table->text('purpose');
            $table->date('starts_on');
            $table->date('expires_on');
            $table->string('document_path')->nullable();
            $table->string('document_name')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'expires_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agreements');
        Schema::dropIfExists('staff_events');
        Schema::dropIfExists('staff_members');
    }
};
