<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MateriasSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('materias')->upsert([
            [
                'codigo' => 'MAT',
                'nombre' => 'Matematica',
                'descripcion' => 'Materia base del curso preuniversitario CUP.',
                'orden' => 1,
                'activa' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'codigo' => 'FIS',
                'nombre' => 'Fisica',
                'descripcion' => 'Materia base del curso preuniversitario CUP.',
                'orden' => 2,
                'activa' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'codigo' => 'ING',
                'nombre' => 'Ingles',
                'descripcion' => 'Materia base del curso preuniversitario CUP.',
                'orden' => 3,
                'activa' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'codigo' => 'COM',
                'nombre' => 'Computacion',
                'descripcion' => 'Materia base del curso preuniversitario CUP.',
                'orden' => 4,
                'activa' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['codigo'], ['nombre', 'descripcion', 'orden', 'activa', 'updated_at']);
    }
}
