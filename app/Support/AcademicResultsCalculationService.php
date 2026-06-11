<?php

namespace App\Support;

use App\Models\CierreNota;
use App\Models\GestionAcademica;
use App\Models\Nota;
use App\Models\ResultadoAcademico;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AcademicResultsCalculationService
{
    private const MATERIAS = [
        'MATEMATICA' => 'promedio_matematica',
        'FISICA' => 'promedio_fisica',
        'INGLES' => 'promedio_ingles',
        'COMPUTACION' => 'promedio_computacion',
    ];

    private const TIPOS = ['PARCIAL_1', 'PARCIAL_2', 'FINAL'];

    public function calculate(GestionAcademica $gestion, User $actor): array
    {
        $gestion->loadMissing(['grupos.postulantes.postulante.user', 'grupos.horarios.materia']);

        $cierre = CierreNota::query()
            ->where('gestion_academica_id', $gestion->id)
            ->where('estado', 'CERRADO')
            ->latest('fecha_cierre')
            ->first();

        if (! $cierre) {
            throw new RuntimeException('No se pueden calcular resultados academicos mientras el acta global de notas de la gestion siga abierta.');
        }

        $grupoIds = $gestion->grupos->pluck('id');
        $notas = Nota::query()
            ->whereIn('grupo_id', $grupoIds)
            ->get()
            ->groupBy(fn (Nota $nota) => $this->noteKey($nota->grupo_id, $nota->materia_id, $nota->postulante_id, $nota->tipo_evaluacion));

        $procesados = 0;

        DB::transaction(function () use ($gestion, $actor, $notas, &$procesados): void {
            foreach ($gestion->grupos as $grupo) {
                $materias = $grupo->horarios
                    ->groupBy('materia_id')
                    ->map(fn (Collection $bloques) => $bloques->first()?->materia)
                    ->filter()
                    ->keyBy('id');

                foreach ($grupo->postulantes as $asignacionGrupo) {
                    $postulante = $asignacionGrupo->postulante;

                    if (! $postulante) {
                        continue;
                    }

                    $promedios = [];

                    foreach ($materias as $materia) {
                        $promedios[$materia->nombre] = $this->calculateSubjectAverage(
                            $grupo->id,
                            $materia->id,
                            $postulante->id,
                            $notas
                        );
                    }

                    $promedioFinal = round(collect($promedios)->avg(), 2);
                    $estado = $promedioFinal >= 51 ? 'APROBADO' : 'REPROBADO';

                    ResultadoAcademico::updateOrCreate(
                        [
                            'gestion_academica_id' => $gestion->id,
                            'postulante_id' => $postulante->id,
                        ],
                        [
                            'calculado_por' => $actor->id,
                            'fecha_calculo' => now(),
                            'promedio_matematica' => $promedios['Matematica'] ?? null,
                            'promedio_fisica' => $promedios['Fisica'] ?? null,
                            'promedio_ingles' => $promedios['Ingles'] ?? null,
                            'promedio_computacion' => $promedios['Computacion'] ?? null,
                            'promedio_final' => $promedioFinal,
                            'estado_academico' => $estado,
                            'observacion' => 'Resultado calculado desde acta global cerrada.',
                        ]
                    );

                    $procesados++;
                }
            }
        });

        return [
            'gestion' => $gestion,
            'resultados_generados' => $procesados,
        ];
    }

    private function calculateSubjectAverage(int $grupoId, int $materiaId, int $postulanteId, Collection $notas): float
    {
        $valores = collect(self::TIPOS)
            ->map(function (string $tipo) use ($grupoId, $materiaId, $postulanteId, $notas) {
                $nota = $notas->get($this->noteKey($grupoId, $materiaId, $postulanteId, $tipo))?->first();

                if (! $nota) {
                    throw new RuntimeException('No se pueden calcular resultados mientras existan notas obligatorias pendientes.');
                }

                return (float) $nota->nota;
            });

        return round($valores->avg(), 2);
    }

    private function noteKey(?int $grupoId, ?int $materiaId, ?int $postulanteId, ?string $tipoEvaluacion): string
    {
        return implode(':', [$grupoId, $materiaId, $postulanteId, $tipoEvaluacion]);
    }
}
