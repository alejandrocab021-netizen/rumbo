<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Prescripciones (datos cifrados) y registro diario de administración de medicamentos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prescribed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('medication');                   // cifrado
            $table->text('dose');                         // cifrado
            $table->jsonb('schedule');                    // ["08:00", "14:00"]
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('instructions')->nullable();     // cifrado
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['organization_id', 'resident_id', 'active']);
        });

        Schema::create('medication_administrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('scheduled_time', 5);          // 08:00
            $table->string('status', 20);                 // administrado, pendiente, omitido
            $table->foreignId('administered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('administered_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->unique(['prescription_id', 'date', 'scheduled_time']);
            $table->index(['organization_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_administrations');
        Schema::dropIfExists('prescriptions');
    }
};
