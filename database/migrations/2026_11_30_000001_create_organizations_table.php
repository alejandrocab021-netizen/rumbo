<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();          // subdominio
            $table->string('name');                    // Nombre del centro
            $table->string('short_name')->nullable();  // Nombre corto (menú)
            $table->string('legal_name')->nullable();  // Razón social
            $table->string('primary_color', 7)->default('#2563eb');
            $table->string('logo_path')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('rfc', 13)->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code', 5)->nullable();
            $table->string('privacy_officer')->nullable();
            $table->string('privacy_email')->nullable();
            $table->unsignedInteger('receipt_start_folio')->default(1);
            $table->text('receipt_legend')->nullable();
            $table->unsignedInteger('beds_total')->default(0);
            $table->jsonb('modules')->nullable();      // {"residencia":true,...}
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_superadmin')->default(false)->after('password');
        });

        Schema::create('organization_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 30);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'user_id']);
        });

        // Contadores de folios por centro (recibos, residentes, ARCO, ...).
        Schema::create('folio_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40);
            $table->unsignedBigInteger('last_value')->default(0);
            $table->timestamps();
            $table->unique(['organization_id', 'key']);
        });

        // Bitácora de solo inserción: consultas de expedientes, exportaciones y cambios relevantes.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40);              // viewed, created, updated, deleted, exported, signed...
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description');
            $table->jsonb('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organization_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            // La base de datos impide modificar o borrar registros de la bitácora.
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION audit_logs_immutable() RETURNS trigger AS $$
                BEGIN
                    RAISE EXCEPTION 'La bitácora es de solo inserción';
                END;
                $$ LANGUAGE plpgsql;
                CREATE TRIGGER audit_logs_no_update BEFORE UPDATE OR DELETE ON audit_logs
                    FOR EACH ROW EXECUTE FUNCTION audit_logs_immutable();
            SQL);
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_update ON audit_logs; DROP FUNCTION IF EXISTS audit_logs_immutable();');
        }
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('folio_counters');
        Schema::dropIfExists('organization_user');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_superadmin'));
        Schema::dropIfExists('organizations');
    }
};
