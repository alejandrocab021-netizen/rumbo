<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Correo, CURP (ambos cifrados) y fotografía del residente (ruta en el disco privado). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->text('email')->nullable();      // cifrado
            $table->text('curp')->nullable();       // cifrado
            $table->string('photo_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropColumn(['email', 'curp', 'photo_path']);
        });
    }
};
