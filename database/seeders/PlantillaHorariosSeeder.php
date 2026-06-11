<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlantillaHorariosSeeder extends Seeder
{
    public function run(): void
    {
        $turnos = DB::table('turnos')->pluck('id', 'codigo');
        $materias = DB::table('materias')->pluck('id', 'codigo');

        $bloquesPorTurno = [
            'MANANA' => [
                'lmv' => [
                    ['MAT', '07:00', '08:30', 1],
                    ['FIS', '08:30', '10:00', 2],
                ],
                'mj' => [
                    ['ING', '07:00', '09:15', 1],
                    ['COM', '09:15', '11:30', 2],
                ],
            ],
            'TARDE' => [
                'lmv' => [
                    ['MAT', '14:00', '15:30', 1],
                    ['FIS', '15:30', '17:00', 2],
                ],
                'mj' => [
                    ['ING', '14:00', '16:15', 1],
                    ['COM', '16:15', '18:30', 2],
                ],
            ],
            'NOCHE' => [
                'lmv' => [
                    ['MAT', '18:15', '19:45', 1],
                    ['FIS', '19:45', '21:15', 2],
                ],
                'mj' => [
                    ['ING', '18:15', '20:30', 1],
                    ['COM', '20:30', '22:45', 2],
                ],
            ],
        ];

        $rows = [];

        foreach ($bloquesPorTurno as $codigoTurno => $gruposDia) {
            foreach (['LUNES', 'MIERCOLES', 'VIERNES'] as $dia) {
                foreach ($gruposDia['lmv'] as [$codigoMateria, $inicio, $fin, $orden]) {
                    $rows[] = $this->row($turnos[$codigoTurno], $materias[$codigoMateria], $dia, $inicio, $fin, $orden);
                }
            }

            foreach (['MARTES', 'JUEVES'] as $dia) {
                foreach ($gruposDia['mj'] as [$codigoMateria, $inicio, $fin, $orden]) {
                    $rows[] = $this->row($turnos[$codigoTurno], $materias[$codigoMateria], $dia, $inicio, $fin, $orden);
                }
            }
        }

        DB::table('plantilla_horarios')->upsert(
            $rows,
            ['turno_id', 'dia', 'hora_inicio', 'hora_fin'],
            ['materia_id', 'orden', 'updated_at']
        );
    }

    private function row(int $turnoId, int $materiaId, string $dia, string $inicio, string $fin, int $orden): array
    {
        return [
            'turno_id' => $turnoId,
            'materia_id' => $materiaId,
            'dia' => $dia,
            'hora_inicio' => $inicio,
            'hora_fin' => $fin,
            'orden' => $orden,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
