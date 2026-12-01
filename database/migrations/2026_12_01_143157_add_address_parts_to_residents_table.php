<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Domicilio desglosado (calle, números, cruzamientos, manzana, lote, colonia, C.P.), cifrado; `address` guarda el texto armado. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->text('address_parts')->nullable();  // cifrado (JSON)
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropColumn('address_parts');
        });
    }
};
