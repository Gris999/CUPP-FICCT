<?php

namespace App\Http\Controllers\AcademicoDocenteGrupos;

use App\Http\Controllers\Controller;
use App\Models\GrupoPostulante;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PostulanteAcademicoController extends Controller
{
    public function horario(Request $request): View
    {
        abort_unless($request->user()?->esPostulante(), 403);

        $asignacion = $this->asignacionActual($request);

        return view('academico-docente-grupos.horarios', [
            'asignacion' => $asignacion,
            'grupo' => $asignacion?->grupo,
            'horariosPorDia' => $this->horariosPorDia($asignacion),
        ]);
    }

    private function asignacionActual(Request $request): ?GrupoPostulante
    {
        return $request->user()
            ?->postulante
            ?->grupoAsignado()
            ->with(['grupo.turno', 'grupo.horarios.materia', 'grupo.horarios.docente.user', 'grupo.horarios.aula'])
            ->first();
    }

    private function horariosPorDia(?GrupoPostulante $asignacion): Collection
    {
        return $this->horariosOrdenados($asignacion)->groupBy('dia');
    }

    private function horariosOrdenados(?GrupoPostulante $asignacion): Collection
    {
        $ordenDias = [
            'LUNES' => 1,
            'MARTES' => 2,
            'MIERCOLES' => 3,
            'JUEVES' => 4,
            'VIERNES' => 5,
            'SABADO' => 6,
        ];

        return $asignacion?->grupo?->horarios
            ?->sortBy(fn ($horario) => sprintf(
                '%02d-%s',
                $ordenDias[$horario->dia] ?? 99,
                $horario->hora_inicio
            ))
            ->values() ?? collect();
    }
}
