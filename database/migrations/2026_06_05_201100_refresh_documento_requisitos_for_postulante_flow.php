<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('documento_requisitos')->upsert([
            [
                'id' => 1,
                'nombre' => 'Carnet de identidad',
                'slug' => 'carnet-de-identidad',
                'descripcion' => 'Frente y dorso del documento de identidad del postulante.',
                'obligatorio' => true,
                'activo' => true,
                'orden' => 1,
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'nombre' => 'Titulo o certificado de bachiller',
                'slug' => 'titulo-o-certificado-de-bachiller',
                'descripcion' => 'Documento que acredite el bachillerato del postulante.',
                'obligatorio' => true,
                'activo' => true,
                'orden' => 2,
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'nombre' => 'Certificado de notas',
                'slug' => 'certificado-de-notas',
                'descripcion' => 'Ultimo certificado de estudios o libreta academica disponible.',
                'obligatorio' => true,
                'activo' => true,
                'orden' => 3,
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'nombre' => 'Otros documentos',
                'slug' => 'otros-documentos',
                'descripcion' => 'Cualquier documento adicional que fortalezca o complete la postulacion.',
                'obligatorio' => false,
                'activo' => true,
                'orden' => 4,
                'updated_at' => now(),
            ],
        ], ['id'], ['nombre', 'slug', 'descripcion', 'obligatorio', 'activo', 'orden', 'updated_at']);
    }

    public function down(): void
    {
        DB::table('documento_requisitos')->upsert([
            [
                'id' => 1,
                'nombre' => 'Cedula de identidad',
                'slug' => 'cedula-de-identidad',
                'descripcion' => 'Documento de identidad vigente del postulante.',
                'obligatorio' => true,
                'activo' => true,
                'orden' => 1,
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
                'updated_at' => now(),
            ],
        ], ['id'], ['nombre', 'slug', 'descripcion', 'obligatorio', 'activo', 'orden', 'updated_at']);
    }
};
