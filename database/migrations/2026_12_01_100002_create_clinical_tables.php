<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Plan de tratamiento, sesiones clínicas (notas cifradas) y agenda de citas del residente. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->string('therapy_type', 40);          // individual, grupal, familiar, farmacoterapia, ocupacional, otra
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('frequency', 120);
            $table->string('status', 20)->default('activa'); // activa, pausada, concluida
            $table->timestamps();
            $table->index(['organization_id', 'resident_id']);
        });

        Schema::create('clinical_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);                   // individual, familiar, grupal, valoracion_medica
            $table->foreignId('therapist_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('session_date');
            $table->time('session_time')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('attendance', 20);             // asistio, falto, reprogramada
            $table->string('evolution', 30)->nullable();  // favorable, estable, requiere_atencion
            $table->text('note');                         // cifrado
            $table->text('agreements')->nullable();       // cifrado
            $table->date('next_session_date')->nullable();
            $table->time('next_session_time')->nullable();
            $table->boolean('notify_director')->default(false);
            $table->timestamps();
            $table->index(['organization_id', 'resident_id', 'session_date']);
        });

        Schema::create('resident_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->foreignId('therapist_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_at');
            $table->string('status', 20)->default('pendiente'); // pendiente, realizada, falto, reprogramada, cancelada
            $table->foreignId('clinical_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('source_session_id')->nullable()->constrained('clinical_sessions')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'scheduled_at']);
            $table->index(['organization_id', 'resident_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_appointments');
        Schema::dropIfExists('clinical_sessions');
        Schema::dropIfExists('treatment_plan_items');
    }
};
