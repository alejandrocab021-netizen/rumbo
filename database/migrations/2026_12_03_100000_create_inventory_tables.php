<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventario por categorías: consumibles (existencias por lote, con caducidad opcional)
 * y activos (piezas individuales con responsable, estado e historial).
 * Independiente del Patrimonio de Finanzas (tabla assets).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('kind', 20);                       // consumible, activo
            $table->boolean('tracks_expiry')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'name']);
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('inventory_categories')->restrictOnDelete();
            $table->string('name');
            $table->string('unit', 20);                       // pieza, caja, kg, litro...
            $table->decimal('stock', 12, 2)->default(0);      // suma de lotes; se actualiza en cada movimiento
            $table->decimal('min_stock', 12, 2)->default(0);
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['organization_id', 'category_id']);
        });

        Schema::create('inventory_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('lot_code', 60)->nullable();
            $table->date('expires_on')->nullable();
            $table->date('received_on');
            $table->decimal('quantity', 12, 2);               // existencia restante del lote
            $table->timestamps();
            $table->index(['organization_id', 'item_id', 'expires_on']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('inventory_lots')->nullOnDelete();
            $table->string('type', 10);                       // entrada, salida
            $table->string('reason', 20);                     // compra, donativo, ajuste, consumo, merma, caducado
            $table->decimal('quantity', 12, 2);               // siempre positiva
            $table->date('date');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'item_id', 'date']);
        });

        Schema::create('inventory_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('inventory_categories')->restrictOnDelete();
            $table->string('folio', 20);
            $table->string('name');
            $table->string('serial')->nullable();
            $table->decimal('value', 12, 2)->default(0);
            $table->date('acquired_on')->nullable();
            $table->string('location')->nullable();
            $table->string('status', 20)->default('disponible'); // disponible, en_uso, prestado, reparacion, baja
            $table->string('condition', 20)->default('bueno');   // bueno, regular, malo
            $table->foreignId('responsible_id')->nullable()->constrained('staff_members')->nullOnDelete();
            $table->date('due_on')->nullable();                  // devolución esperada si está prestado
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'folio']);
            $table->index(['organization_id', 'category_id']);
        });

        Schema::create('inventory_asset_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('inventory_assets')->cascadeOnDelete();
            $table->string('status', 20);                       // estado al que pasó
            $table->foreignId('responsible_id')->nullable()->constrained('staff_members')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'asset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_asset_events');
        Schema::dropIfExists('inventory_assets');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_lots');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_categories');
    }
};
