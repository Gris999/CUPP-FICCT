<?php

namespace App\Http\Controllers\AcademicoDocenteGrupos;

use App\Http\Controllers\Controller;
use App\Models\GrupoPostulante;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CargaAcademicaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user?->esPostulante()) {
            $asignacion = $this->asignacionPostulante($request);
            $horarios = $this->horariosOrdenados($asignacion?->grupo?->horarios);

            return view('academico-docente-grupos.carga-academica', [
                'mode' => 'postulante',
                'asignacion' => $asignacion,
                'grupo' => $asignacion?->grupo,
                'materias' => $this->materiasDesdeHorarios($horarios),
            ]);
        }

        abort_unless($user?->esDocente(), 403);

        $docente = $user->docente()
            ->with(['horarios.materia', 'horarios.aula', 'horarios.grupo.turno', 'horarios.grupo.postulantes.postulante.user'])
            ->first();

        $horarios = $this->horariosOrdenados($docente?->horarios);

        return view('academico-docente-grupos.carga-academica', [
            'mode' => 'docente',
            'docente' => $docente,
            'horarios' => $horarios,
            'gruposDocente' => $horarios->groupBy('grupo_id')->values(),
            'materiasDocente' => $this->materiasDesdeHorarios($horarios),
            'resumenDocente' => [
                'grupos' => $horarios->pluck('grupo_id')->unique()->count(),
                'materias' => $horarios->pluck('materia_id')->unique()->count(),
                'bloques' => $horarios->count(),
                'estudiantes' => $horarios
                    ->pluck('grupo')
                    ->filter()
                    ->unique('id')
                    ->sum(fn ($grupo) => $grupo->postulantes->count()),
            ],
        ]);
    }

    private function asignacionPostulante(Request $request): ?GrupoPostulante
    {
        return $request->user()
            ?->postulante
            ?->grupoAsignado()
            ->with(['grupo.turno', 'grupo.horarios.materia', 'grupo.horarios.docente.user', 'grupo.horarios.aula'])
            ->first();
    }

    private function materiasDesdeHorarios(Collection $horarios): Collection
    {
        return $horarios
            ->groupBy('materia_id')
            ->map(fn (Collection $bloques) => [
                'materia' => $bloques->first()?->materia,
                'bloques' => $bloques,
            ])
            ->filter(fn (array $item) => $item['materia'])
            ->values();
    }

    private function horariosOrdenados(?Collection $horarios): Collection
    {
        $ordenDias = [
            'LUNES' => 1,
            'MARTES' => 2,
            'MIERCOLES' => 3,
            'JUEVES' => 4,
            'VIERNES' => 5,
            'SABADO' => 6,
        ];

        return ($horarios ?? collect())
            ->sortBy(fn ($horario) => sprintf(
                '%02d-%s-%s',
                $ordenDias[$horario->dia] ?? 99,
                $horario->hora_inicio,
                $horario->grupo?->codigo ?? ''
            ))
            ->values();
    }
}
