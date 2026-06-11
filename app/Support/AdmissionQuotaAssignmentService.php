<?php

namespace App\Support;

use App\Models\Admision;
use App\Models\CierreNota;
use App\Models\CupoCarrera;
use App\Models\GestionAcademica;
use App\Models\ResultadoAcademico;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdmissionQuotaAssignmentService
{
    public function assign(GestionAcademica $gestion, User $actor): array
    {
        $cierre = CierreNota::query()
            ->where('gestion_academica_id', $gestion->id)
            ->where('estado', 'CERRADO')
            ->first();

        if (! $cierre) {
            throw new RuntimeException('No puedes ejecutar la admision por cupos mientras el acta global de notas de la gestion siga abierta.');
        }

        $resultados = ResultadoAcademico::query()
            ->with([
                'postulante.user',
                'postulante.inscripcion.carreraPrimeraOpcion',
                'postulante.inscripcion.carreraSegundaOpcion',
            ])
            ->where('gestion_academica_id', $gestion->id)
            ->orderByDesc('promedio_final')
            ->orderByDesc('promedio_matematica')
            ->orderByDesc('promedio_fisica')
            ->orderByDesc('promedio_ingles')
            ->orderByDesc('promedio_computacion')
            ->orderBy('postulante_id')
            ->get();

        if ($resultados->isEmpty()) {
            throw new RuntimeException('Primero debes calcular los resultados academicos de la gestion antes de ejecutar la admision por cupos.');
        }

        $cupos = CupoCarrera::query()
            ->with('carrera')
            ->where('gestion_academica_id', $gestion->id)
            ->get()
            ->keyBy('carrera_id');

        if ($cupos->isEmpty() || $cupos->sum('cupos_habilitados') <= 0) {
            throw new RuntimeException('Debes configurar al menos un cupo habilitado por carrera antes de ejecutar la admision.');
        }

        $stats = [
            'procesados' => 0,
            'admitidos_primera_opcion' => 0,
            'admitidos_segunda_opcion' => 0,
            'aprobados_sin_cupo' => 0,
            'reprobados' => 0,
        ];

        DB::transaction(function () use ($gestion, $actor, $resultados, $cupos, &$stats): void {
            Admision::query()->where('gestion_academica_id', $gestion->id)->delete();
            CupoCarrera::query()->where('gestion_academica_id', $gestion->id)->update(['cupos_ocupados' => 0]);

            foreach ($resultados as $resultado) {
                $postulante = $resultado->postulante;
                $inscripcion = $postulante?->inscripcion;
                $estadoAdmision = 'REPROBADO';
                $preferenciaAsignada = null;
                $carreraAsignadaId = null;
                $observacion = 'Postulante reprobado en el calculo academico.';

                if ($resultado->estado_academico === 'APROBADO') {
                    $asignacion = $this->resolveAssignment($inscripcion, $cupos);

                    if ($asignacion) {
                        $estadoAdmision = 'ADMITIDO';
                        $preferenciaAsignada = $asignacion['preferencia'];
                        $carreraAsignadaId = $asignacion['carrera_id'];
                        $observacion = $preferenciaAsignada === 'PRIMERA_OPCION'
                            ? 'Admitido en la carrera de primera opcion por orden de merito.'
                            : 'Admitido en la carrera de segunda opcion por falta de cupo en la primera.';
                        $stats[$preferenciaAsignada === 'PRIMERA_OPCION' ? 'admitidos_primera_opcion' : 'admitidos_segunda_opcion']++;
                    } else {
                        $estadoAdmision = 'APROBADO_SIN_CUPO';
                        $observacion = 'Postulante aprobado, pero sin cupo disponible en su primera ni segunda opcion.';
                        $stats['aprobados_sin_cupo']++;
                    }
                } else {
                    $stats['reprobados']++;
                }

                Admision::create([
                    'gestion_academica_id' => $gestion->id,
                    'postulante_id' => $resultado->postulante_id,
                    'resultado_academico_id' => $resultado->id,
                    'carrera_asignada_id' => $carreraAsignadaId,
                    'procesado_por' => $actor->id,
                    'fecha_procesamiento' => now(),
                    'promedio_final' => $resultado->promedio_final,
                    'preferencia_asignada' => $preferenciaAsignada,
                    'estado_admision' => $estadoAdmision,
                    'observacion' => $observacion,
                ]);

                if ($postulante) {
                    $postulante->forceFill([
                        'estado_resultado' => match ($estadoAdmision) {
                            'ADMITIDO' => $preferenciaAsignada === 'PRIMERA_OPCION' ? 'ADMITIDO_PRIMERA_OPCION' : 'ADMITIDO_SEGUNDA_OPCION',
                            'APROBADO_SIN_CUPO' => 'APROBADO_SIN_CUPO',
                            default => 'REPROBADO',
                        },
                    ])->save();
                }

                $stats['procesados']++;
            }
        });

        return $stats;
    }

    private function resolveAssignment($inscripcion, Collection $cupos): ?array
    {
        if (! $inscripcion) {
            return null;
        }

        foreach ([
            'PRIMERA_OPCION' => $inscripcion->carrera_primera_opcion_id,
            'SEGUNDA_OPCION' => $inscripcion->carrera_segunda_opcion_id,
        ] as $preferencia => $carreraId) {
            if (! $carreraId) {
                continue;
            }

            /** @var CupoCarrera|null $cupo */
            $cupo = $cupos->get($carreraId);

            if (! $cupo) {
                continue;
            }

            if ($cupo->cupos_ocupados >= $cupo->cupos_habilitados) {
                continue;
            }

            $cupo->increment('cupos_ocupados');
            $cupos->put($carreraId, $cupo->fresh());

            return [
                'carrera_id' => $carreraId,
                'preferencia' => $preferencia,
            ];
        }

        return null;
    }
}
