<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('nombre')->nullable()->after('id');
            $table->string('descripcion')->nullable()->after('nombre');
            $table->boolean('activo')->default(true)->after('descripcion');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('rol_id')
                ->nullable()
                ->after('id')
                ->constrained('roles')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });

        DB::table('roles')->upsert([
            [
                'id' => 1,
                'nombre' => 'Administrador',
                'descripcion' => 'Gestiona usuarios, configuracion y control general del sistema.',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'nombre' => 'Coordinador Academico',
                'descripcion' => 'Administra inscripciones, requisitos, grupos, notas y resultados.',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'nombre' => 'Autoridad Academica',
                'descripcion' => 'Consulta informacion estrategica y reportes institucionales.',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'nombre' => 'Postulante',
                'descripcion' => 'Realiza su registro, inscripcion y consulta resultados.',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'nombre' => 'Docente',
                'descripcion' => 'Registra asistencia, notas y consulta su carga academica.',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['id'], ['nombre', 'descripcion', 'activo', 'updated_at']);

        DB::table('users')
            ->where('email', 'admin@cupficct.local')
            ->update(['rol_id' => 1]);

        DB::table('users')
            ->where('email', 'coordinador@cupficct.local')
            ->update(['rol_id' => 2]);

        DB::table('users')
            ->where('email', 'autoridad@cupficct.local')
            ->update(['rol_id' => 3]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rol_id');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['nombre', 'descripcion', 'activo']);
        });
    }
};
