<?php

namespace App\Support;

use App\Models\Admision;
use App\Models\CierreNota;
use App\Models\GestionAcademica;
use App\Models\Postulante;
use App\Models\PublicacionResultado;
use App\Models\ResultadoAcademico;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AcademicResultsPublicationService
{
    public function publish(GestionAcademica $gestion, User $actor, ?string $observacion = null): array
    {
        $cierre = CierreNota::query()
            ->where('gestion_academica_id', $gestion->id)
            ->where('estado', 'CERRADO')
            ->first();

        if (! $cierre) {
            throw new RuntimeException('No puedes publicar resultados mientras el acta global de notas de la gestion siga abierta.');
        }

        if (PublicacionResultado::query()->where('gestion_academica_id', $gestion->id)->where('estado', 'PUBLICADO')->exists()) {
            throw new RuntimeException('Los resultados de esta gestion ya fueron publicados oficialmente.');
        }

        $totalResultados = ResultadoAcademico::query()->where('gestion_academica_id', $gestion->id)->count();
        if ($totalResultados === 0) {
            throw new RuntimeException('Primero debes calcular los resultados academicos de la gestion.');
        }

        $admisiones = Admision::query()->where('gestion_academica_id', $gestion->id)->get();
        if ($admisiones->isEmpty()) {
            throw new RuntimeException('Primero debes ejecutar la admision por cupos antes de publicar resultados.');
        }

        $resumen = [
            'total_resultados' => $admisiones->count(),
            'total_admitidos' => $admisiones->where('estado_admision', 'ADMITIDO')->count(),
            'total_aprobados_sin_cupo' => $admisiones->where('estado_admision', 'APROBADO_SIN_CUPO')->count(),
            'total_reprobados' => $admisiones->where('estado_admision', 'REPROBADO')->count(),
        ];

        DB::transaction(function () use ($gestion, $actor, $observacion, $admisiones, $resumen): void {
            PublicacionResultado::create([
                'gestion_academica_id' => $gestion->id,
                'publicado_por' => $actor->id,
                'fecha_publicacion' => now(),
                'estado' => 'PUBLICADO',
                'observacion' => $observacion,
                'total_resultados' => $resumen['total_resultados'],
                'total_admitidos' => $resumen['total_admitidos'],
                'total_aprobados_sin_cupo' => $resumen['total_aprobados_sin_cupo'],
                'total_reprobados' => $resumen['total_reprobados'],
            ]);

            Postulante::query()
                ->whereIn('id', $admisiones->pluck('postulante_id'))
                ->update(['estado_postulacion' => 'RESULTADO_PUBLICADO']);
        });

        return $resumen;
    }
}
