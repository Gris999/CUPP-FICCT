<?php

namespace App\Http\Controllers\AcademicoDocenteGrupos;

use App\Http\Controllers\Controller;
use App\Models\GestionAcademica;
use App\Models\Grupo;
use App\Support\AcademicGroupGenerationService;
use App\Support\AcademicGroupProgrammingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class GrupoAcademicoController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user?->esPostulante()) {
            $asignacion = $user->postulante
                ?->grupoAsignado()
                ->with(['grupo.turno', 'grupo.horarios.materia', 'grupo.horarios.docente.user', 'grupo.horarios.aula'])
                ->first();
            $horarios = $this->horariosOrdenados($asignacion?->grupo?->horarios);

            return view('academico-docente-grupos.grupos', [
                'mode' => 'postulante',
                'asignacion' => $asignacion,
                'grupo' => $asignacion?->grupo,
                'horariosPorDia' => $horarios->groupBy('dia'),
                'materias' => $this->materiasDesdeHorarios($horarios),
            ]);
        }

        abort_unless($user?->puedeGestionarPostulantes(), 403);

        $gestion = GestionAcademica::query()->activa()->first();
        $grupos = Grupo::query()
            ->with(['turno', 'horarios.materia', 'horarios.docente.user', 'horarios.aula'])
            ->withCount('postulantes')
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('academico-docente-grupos.grupos', [
            'mode' => 'gestion',
            'gestion' => $gestion,
            'grupos' => $grupos,
            'resumen' => [
                'grupos' => Grupo::count(),
                'cupos' => Grupo::sum('capacidad_maxima'),
                'asignados' => Grupo::sum('cantidad_postulantes'),
            ],
        ]);
    }

    public function generate(Request $request, AcademicGroupGenerationService $service): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $result = $service->generate();

        return redirect()
            ->route('grupos.index')
            ->with('academico_status', "Generacion completada: {$result['grupos_creados']} grupos creados y {$result['postulantes_asignados']} postulantes asignados.");
    }

    public function autoProgram(Request $request, Grupo $grupo, AcademicGroupProgrammingService $service): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $result = $service->programGroup($grupo);

        return redirect()
            ->route(
                $request->string('source')->value() === 'asignaciones' ? 'asignaciones.index' : 'grupos.index',
                $request->string('source')->value() === 'asignaciones' ? ['grupo' => $grupo->id] : []
            )
            ->with('academico_status', "Programacion automatica completada: {$result['bloques_programados']} bloques programados y {$result['bloques_pendientes']} pendientes.");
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
                '%02d-%s',
                $ordenDias[$horario->dia] ?? 99,
                $horario->hora_inicio
            ))
            ->values();
    }
}
