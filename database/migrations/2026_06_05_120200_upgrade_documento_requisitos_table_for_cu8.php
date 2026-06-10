<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documento_requisitos', function (Blueprint $table) {
            $table->string('nombre')->nullable()->after('id');
            $table->string('slug')->nullable()->after('nombre');
            $table->text('descripcion')->default('')->after('slug');
            $table->boolean('obligatorio')->default(true)->after('descripcion');
            $table->boolean('activo')->default(true)->after('obligatorio');
            $table->unsignedSmallInteger('orden')->default(1)->after('activo');
        });

        DB::table('documento_requisitos')->upsert([
            [
                'id' => 1,
                'nombre' => 'Cedula de identidad',
                'slug' => 'cedula-de-identidad',
                'descripcion' => 'Documento de identidad vigente del postulante.',
                'obligatorio' => true,
                'activo' => true,
                'orden' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'nombre' => 'Titulo de bachiller',
                'slug' => 'titulo-de-bachiller',
                'descripcion' => 'Titulo o certificado de bachiller requerido para la postulacion.',
                'obligatorio' => true,
                'activo' => true,
                'orden' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'nombre' => 'Fotografia',
                'slug' => 'fotografia',
                'descripcion' => 'Fotografia actual del postulante para el proceso institucional.',
                'obligatorio' => true,
                'activo' => true,
                'orden' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'nombre' => 'Formulario de inscripcion',
                'slug' => 'formulario-de-inscripcion',
                'descripcion' => 'Formulario oficial generado desde la plataforma.',
                'obligatorio' => true,
                'activo' => true,
                'orden' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['id'], ['nombre', 'slug', 'descripcion', 'obligatorio', 'activo', 'orden', 'updated_at']);

        Schema::table('documento_requisitos', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('documento_requisitos', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['nombre', 'slug', 'descripcion', 'obligatorio', 'activo', 'orden']);
        });
    }
};
