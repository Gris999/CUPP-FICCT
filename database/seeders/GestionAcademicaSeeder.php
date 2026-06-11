<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GestionAcademicaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('gestiones_academicas')->upsert([
            [
                'codigo' => 'CUP-I-2026',
                'nombre' => 'CUP I-2026',
                'fecha_inicio' => '2026-01-01',
                'fecha_fin' => '2026-06-30',
                'capacidad_maxima_grupo' => 70,
                'estado' => 'PLANIFICACION',
                'activa' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['codigo'], ['nombre', 'fecha_inicio', 'fecha_fin', 'capacidad_maxima_grupo', 'estado', 'activa', 'updated_at']);
    }
}
