<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TurnosSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('turnos')->upsert([
            [
                'codigo' => 'MANANA',
                'nombre' => 'Manana',
                'hora_inicio' => '07:00',
                'hora_fin' => '11:30',
                'activo' => true,
                'orden' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'codigo' => 'TARDE',
                'nombre' => 'Tarde',
                'hora_inicio' => '14:00',
                'hora_fin' => '18:30',
                'activo' => true,
                'orden' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'codigo' => 'NOCHE',
                'nombre' => 'Noche',
                'hora_inicio' => '18:30',
                'hora_fin' => '22:45',
                'activo' => true,
                'orden' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['codigo'], ['nombre', 'hora_inicio', 'hora_fin', 'activo', 'orden', 'updated_at']);
    }
}
