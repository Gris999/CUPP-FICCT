<?php

namespace App\Http\Controllers\EvaluacionAdmision;

use App\Http\Controllers\Controller;
use App\Models\CierreNota;
use App\Models\Horario;
use App\Models\Nota;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user?->esDocente() || $user?->puedeGestionarPostulantes(), 403);

        $asignaciones = $this->availableAssignments($request);
        $asignacionSeleccionada = $this->selectedAssignment($request, $asignaciones);
        $tipoEvaluacion = $request->string('tipo')->value() ?: 'PARCIAL_1';
        $fechaEvaluacion = $request->input('fecha', now()->toDateString());
        $notas = $this->notasPorPostulante($asignacionSeleccionada, $tipoEvaluacion);
        $cierre = $asignacionSeleccionada
            ? $this->cierreGestionActual($asignacionSeleccionada['grupo']->gestion_academica_id)
            : null;

        return view('evaluacion-admision.notas', [
            'asignacionesDisponibles' => $asignaciones,
            'asignacionSeleccionada' => $asignacionSeleccionada,
            'tipoEvaluacion' => $tipoEvaluacion,
            'fechaEvaluacion' => $fechaEvaluacion,
            'notas' => $notas,
            'resumen' => $this->buildSummary($notas),
            'tiposEvaluacion' => ['PARCIAL_1', 'PARCIAL_2', 'FINAL'],
            'cierre' => $cierre,
            'bloqueado' => (bool) $cierre,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user?->esDocente() || $user?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'grupo_id' => ['required', 'integer', 'exists:grupos,id'],
            'materia_id' => ['required', 'integer', 'exists:materias,id'],
            'tipo_evaluacion' => ['required', Rule::in(['PARCIAL_1', 'PARCIAL_2', 'FINAL'])],
            'fecha_evaluacion' => ['required', 'date'],
            'notas' => ['required', 'array', 'min:1'],
            'notas.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'observaciones' => ['nullable', 'array'],
            'observaciones.*' => ['nullable', 'string', 'max:500'],
        ]);

        $horarioReferencia = $this->representativeHorario($validated['grupo_id'], $validated['materia_id']);
        abort_unless($horarioReferencia, 404);
        abort_unless($this->canManageAssignment($request, $validated['grupo_id'], $validated['materia_id']), 403);

        if ($this->cierreGestionActual($horarioReferencia->grupo->gestion_academica_id)) {
            return redirect()
                ->route('notas.index', [
                    'asignacion' => $this->assignmentKey($validated['grupo_id'], $validated['materia_id']),
                    'tipo' => $validated['tipo_evaluacion'],
                    'fecha' => $validated['fecha_evaluacion'],
                ])
                ->withErrors(['notas' => 'La evaluacion seleccionada ya fue cerrada y no admite mas cambios.']);
        }

        $grupo = $horarioReferencia->grupo()->with('postulantes.postulante.user')->firstOrFail();
        $postulantesGrupo = $grupo->postulantes;
        $allowedIds = $postulantesGrupo->pluck('postulante_id')->map(fn ($id) => (string) $id)->all();

        foreach (array_keys($validated['notas']) as $postulanteId) {
            if (! in_array((string) $postulanteId, $allowedIds, true)) {
                abort(403);
            }
        }

        DB::transaction(function () use ($validated, $horarioReferencia, $user, $postulantesGrupo): void {
            foreach ($postulantesGrupo as $asignacionGrupo) {
                $postulanteId = $asignacionGrupo->postulante_id;
                $nota = $validated['notas'][$postulanteId] ?? null;

                if ($nota === null) {
                    continue;
                }

                Nota::updateOrCreate(
                    [
                        'grupo_id' => $validated['grupo_id'],
                        'materia_id' => $validated['materia_id'],
                        'postulante_id' => $postulanteId,
                        'tipo_evaluacion' => $validated['tipo_evaluacion'],
                    ],
                    [
                        'horario_id' => $horarioReferencia->id,
                        'fecha_evaluacion' => $validated['fecha_evaluacion'],
                        'nota' => $nota,
                        'observacion' => $validated['observaciones'][$postulanteId] ?? null,
                        'estado' => 'REGISTRADA',
                        'registrado_por' => $user->id,
                    ]
                );
            }
        });

        return redirect()
            ->route('notas.index', [
                'asignacion' => $this->assignmentKey($validated['grupo_id'], $validated['materia_id']),
                'tipo' => $validated['tipo_evaluacion'],
                'fecha' => $validated['fecha_evaluacion'],
            ])
            ->with('academico_status', 'Notas registradas correctamente para la evaluacion seleccionada.');
    }

    private function availableAssignments(Request $request): Collection
    {
        return Horario::query()
            ->with(['grupo.turno', 'grupo.postulantes.postulante.user', 'materia', 'docente.user', 'aula'])
            ->when(
                $request->user()?->esDocente(),
                fn ($query) => $query->where('docente_id', $request->user()?->docente?->id ?? 0)
            )
            ->orderBy('grupo_id')
            ->orderBy('materia_id')
            ->orderByRaw("CASE dia WHEN 'LUNES' THEN 1 WHEN 'MARTES' THEN 2 WHEN 'MIERCOLES' THEN 3 WHEN 'JUEVES' THEN 4 WHEN 'VIERNES' THEN 5 ELSE 9 END")
            ->orderBy('hora_inicio')
            ->get()
            ->groupBy(fn (Horario $horario) => $this->assignmentKey($horario->grupo_id, $horario->materia_id))
            ->map(function (Collection $bloques, string $key) {
                $referencia = $bloques->first();

                return [
                    'key' => $key,
                    'grupo' => $referencia->grupo,
                    'materia' => $referencia->materia,
                    'docente' => $referencia->docente,
                    'horario_referencia' => $referencia,
                    'bloques' => $bloques->values(),
                    'resumen_horarios' => $bloques
                        ->map(fn (Horario $horario) => "{$horario->dia} {$horario->hora_inicio}-{$horario->hora_fin}")
                        ->implode(' | '),
                ];
            })
            ->values();
    }

    private function selectedAssignment(Request $request, Collection $asignaciones): ?array
    {
        $asignacion = $request->string('asignacion')->value();

        if ($asignacion !== '') {
            return $asignaciones->firstWhere('key', $asignacion);
        }

        return $asignaciones->first();
    }

    private function notasPorPostulante(?array $asignacion, string $tipoEvaluacion): Collection
    {
        if (! $asignacion) {
            return collect();
        }

        $existentes = Nota::query()
            ->where('grupo_id', $asignacion['grupo']->id)
            ->where('materia_id', $asignacion['materia']->id)
            ->where('tipo_evaluacion', $tipoEvaluacion)
            ->get()
            ->keyBy('postulante_id');

        return $asignacion['grupo']->postulantes
            ->sortBy(fn ($item) => $item->postulante?->user?->nombre_completo ?? '')
            ->map(function ($asignacionGrupo) use ($existentes) {
                $nota = $existentes->get($asignacionGrupo->postulante_id);

                return [
                    'postulante' => $asignacionGrupo->postulante,
                    'nota_model' => $nota,
                    'nota' => $nota?->nota ?? null,
                    'observacion' => $nota?->observacion ?? '',
                ];
            })
            ->values();
    }

    private function buildSummary(Collection $notas): array
    {
        $conNota = $notas->filter(fn (array $item) => $item['nota'] !== null);
        $valores = $conNota->pluck('nota')->map(fn ($nota) => (float) $nota);

        return [
            'total' => $notas->count(),
            'registradas' => $conNota->count(),
            'pendientes' => $notas->count() - $conNota->count(),
            'promedio' => $valores->count() ? round($valores->avg(), 2) : null,
        ];
    }

    private function canManageAssignment(Request $request, int $grupoId, int $materiaId): bool
    {
        $user = $request->user();

        if ($user?->puedeGestionarPostulantes()) {
            return true;
        }

        return $user?->esDocente() && Horario::query()
            ->where('grupo_id', $grupoId)
            ->where('materia_id', $materiaId)
            ->where('docente_id', $user->docente?->id)
            ->exists();
    }

    private function representativeHorario(int $grupoId, int $materiaId): ?Horario
    {
        return Horario::query()
            ->with(['grupo.postulantes.postulante.user', 'materia', 'docente.user'])
            ->where('grupo_id', $grupoId)
            ->where('materia_id', $materiaId)
            ->orderByRaw("CASE dia WHEN 'LUNES' THEN 1 WHEN 'MARTES' THEN 2 WHEN 'MIERCOLES' THEN 3 WHEN 'JUEVES' THEN 4 WHEN 'VIERNES' THEN 5 ELSE 9 END")
            ->orderBy('hora_inicio')
            ->first();
    }

    private function cierreGestionActual(?int $gestionId): ?CierreNota
    {
        if (! $gestionId) {
            return null;
        }

        return CierreNota::query()
            ->with(['cerradoPor', 'gestionAcademica'])
            ->where('gestion_academica_id', $gestionId)
            ->where('estado', 'CERRADO')
            ->latest('fecha_cierre')
            ->first();
    }

    private function assignmentKey(int $grupoId, int $materiaId): string
    {
        return "{$grupoId}:{$materiaId}";
    }
}
