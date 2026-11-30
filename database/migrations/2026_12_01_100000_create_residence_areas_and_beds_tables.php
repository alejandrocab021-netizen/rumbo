<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo Residencia: áreas (hombres, mujeres, valoración...) y camas de cada área. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('residence_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['organization_id', 'name']);
        });

        Schema::create('beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('residence_area_id')->constrained()->cascadeOnDelete();
            $table->string('label', 30);                 // "7", "Cama 7", "A-3"
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['residence_area_id', 'label']);
            $table->index(['organization_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beds');
        Schema::dropIfExists('residence_areas');
    }
};
