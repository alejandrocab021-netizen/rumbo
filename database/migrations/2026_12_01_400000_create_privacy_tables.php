<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo de Privacidad (LFPDPPP): versiones del aviso de privacidad,
 * solicitudes ARCO y medidas de seguridad por centro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('privacy_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('version', 20);                  // 2026-1
            $table->text('content');                        // Markdown con variables {{nombre}}, ...
            $table->string('status', 20)->default('draft'); // draft, published, retired
            $table->timestamp('published_at')->nullable();
            $table->timestamp('retired_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['organization_id', 'version']);
            $table->index(['organization_id', 'status']);
        });

        Schema::create('arco_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('folio', 20);                    // A-001
            $table->string('right', 30);                    // access, rectification, cancellation, opposition, revocation
            $table->string('holder_type', 30);              // resident, collaborator, volunteer, donor, other
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->string('holder_name')->nullable();      // titulares que no son residentes
            $table->string('channel', 30);                  // in_person, privacy_email, legal_representative
            $table->date('received_on');
            $table->date('due_on');                         // 20 días hábiles después de la recepción
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description');                    // cifrado
            $table->boolean('identity_verified')->default(false);
            $table->string('status', 20)->default('received'); // received, in_process, attended, rejected
            $table->text('response')->nullable();           // cifrado
            $table->date('responded_on')->nullable();
            $table->string('revoked_consent_type', 40)->nullable();
            $table->timestamp('consent_revoked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['organization_id', 'folio']);
            $table->index(['organization_id', 'status', 'due_on']);
        });

        Schema::create('privacy_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('processor_contract_signed')->default(false); // Contrato de encargo firmado
            $table->boolean('legal_review_done')->default(false);         // Revisión legal del aviso
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('privacy_settings');
        Schema::dropIfExists('arco_requests');
        Schema::dropIfExists('privacy_notices');
    }
};
