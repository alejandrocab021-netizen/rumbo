<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabla base de residentes y consentimientos. Es compartida por varios módulos
 * (residentes, finanzas, privacidad). Columnas marcadas "cifrado" usan cast encrypted (texto).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('folio', 20);                 // R-001 (Folio::format('resident', 'R-'))
            $table->string('first_name');
            $table->string('last_name');
            $table->date('birth_date')->nullable();
            $table->string('sex', 1)->nullable();        // M / F
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();          // cifrado
            $table->string('status', 30)->default('valoracion'); // valoracion, tratamiento, egresado, baja
            $table->date('admission_date');
            $table->date('discharge_date')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'folio']);
            $table->index(['organization_id', 'status']);
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            // privacy_notice, sensitive_data, voluntary_purposes, share_family
            $table->string('type', 40);
            $table->boolean('granted')->default(false);
            $table->string('notice_version', 20)->nullable();
            $table->jsonb('details')->nullable();         // p. ej. finalidades voluntarias aceptadas/rechazadas
            $table->string('signature_path')->nullable(); // disco local privado
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'resident_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
        Schema::dropIfExists('residents');
    }
};
