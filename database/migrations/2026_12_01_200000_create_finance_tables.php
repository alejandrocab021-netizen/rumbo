<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo Finanzas y patrimonio: recibos simples, movimientos, presupuesto,
 * cierres mensuales (con firma del Comité) e inventario de bienes.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Recibos simples de donativo (no fiscales). Nunca se borran: se cancelan.
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('folio');                 // Folio::next('receipt', receipt_start_folio)
            $table->date('date');
            $table->string('received_from');
            $table->decimal('amount', 12, 2);
            $table->string('amount_words');
            $table->string('concept');
            $table->text('legend')->nullable();               // copia de la leyenda vigente al emitir
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'folio']);
        });

        Schema::create('financial_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);                       // ingreso, egreso
            $table->decimal('amount', 12, 2);
            $table->date('date');
            $table->string('category', 40);
            $table->string('concept');
            $table->string('party')->nullable();              // donante / proveedor
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->string('voucher_type', 30)->default('sin_comprobante');
            $table->string('attachment_path')->nullable();    // disco local (privado)
            $table->string('attachment_name')->nullable();
            $table->foreignId('receipt_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'date']);
        });

        // Presupuesto mensual de egresos por categoría.
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('category', 40);
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['organization_id', 'year', 'month', 'category']);
        });

        Schema::create('monthly_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('total_income', 12, 2)->default(0);
            $table->decimal('total_expense', 12, 2)->default(0);
            $table->jsonb('totals_by_category')->nullable();
            $table->unsignedInteger('movements_count')->default(0);
            $table->string('pdf_path')->nullable();           // disco local (privado)
            $table->string('pdf_hash', 64);                   // SHA-256 del PDF
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at');
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_ip', 45)->nullable();
            $table->string('signed_hash', 64)->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'year', 'month']);
        });

        // Bienes / patrimonio.
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category', 40);
            $table->decimal('value', 12, 2)->default(0);
            $table->date('acquired_on')->nullable();
            $table->string('location')->nullable();
            $table->string('condition', 20)->default('bueno');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
        Schema::dropIfExists('monthly_closures');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('financial_movements');
        Schema::dropIfExists('receipts');
    }
};
