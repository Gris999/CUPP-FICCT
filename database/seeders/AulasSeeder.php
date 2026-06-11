<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AulasSeeder extends Seeder
{
    public function run(): void
    {
        $aulas = [];

        foreach ([1, 2, 3, 4] as $piso) {
            for ($numero = 1; $numero <= 7; $numero++) {
                $codigo = (string) ($piso * 10 + $numero);

                $aulas[] = [
                    'codigo' => $codigo,
                    'piso' => $piso,
                    'capacidad' => 70,
                    'activa' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::table('aulas')->upsert($aulas, ['codigo'], ['piso', 'capacidad', 'activa', 'updated_at']);
    }
}
