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

        $horarios = $this->availableHorarios($request);
        $horarioSeleccionado = $this->selectedHorario($request, $horarios);
        $tipoEvaluacion = $request->string('tipo')->value() ?: 'PARCIAL_1';
        $fechaEvaluacion = $request->input('fecha', now()->toDateString());
        $notas = $this->notasPorPostulante($horarioSeleccionado, $tipoEvaluacion);
        $cierre = $horarioSeleccionado
            ? $this->cierreActual($horarioSeleccionado->id, $tipoEvaluacion)
            : null;

        return view('evaluacion-admision.notas', [
            'horariosDisponibles' => $horarios,
            'horarioSeleccionado' => $horarioSeleccionado,
            'tipoEvaluacion' => $tipoEvaluacion,
            'fechaEvaluacion' => $fechaEvaluacion,
            'notas' => $notas,
            'resumen' => $this->buildSummary($notas),
            'tiposEvaluacion' => ['PARCIAL_1', 'PARCIAL_2', 'FINAL', 'RECUPERATORIO'],
            'cierre' => $cierre,
            'bloqueado' => (bool) $cierre,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user?->esDocente() || $user?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'horario_id' => ['required', 'integer', 'exists:horarios,id'],
            'tipo_evaluacion' => ['required', Rule::in(['PARCIAL_1', 'PARCIAL_2', 'FINAL', 'RECUPERATORIO'])],
            'fecha_evaluacion' => ['required', 'date'],
            'notas' => ['required', 'array', 'min:1'],
            'notas.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'observaciones' => ['nullable', 'array'],
            'observaciones.*' => ['nullable', 'string', 'max:500'],
        ]);

        $horario = Horario::query()
            ->with(['grupo.postulantes.postulante.user', 'materia', 'docente.user'])
            ->findOrFail($validated['horario_id']);

        abort_unless($this->canManageHorario($request, $horario), 403);

        if ($this->cierreActual($horario->id, $validated['tipo_evaluacion'])) {
            return redirect()
                ->route('notas.index', [
                    'horario' => $horario->id,
                    'tipo' => $validated['tipo_evaluacion'],
                    'fecha' => $validated['fecha_evaluacion'],
                ])
                ->withErrors(['notas' => 'La evaluacion seleccionada ya fue cerrada y no admite mas cambios.']);
        }

        $postulantesGrupo = $horario->grupo?->postulantes ?? collect();
        $allowedIds = $postulantesGrupo->pluck('postulante_id')->map(fn ($id) => (string) $id)->all();

        foreach (array_keys($validated['notas']) as $postulanteId) {
            if (! in_array((string) $postulanteId, $allowedIds, true)) {
                abort(403);
            }
        }

        DB::transaction(function () use ($validated, $horario, $user, $postulantesGrupo): void {
            foreach ($postulantesGrupo as $asignacionGrupo) {
                $postulanteId = $asignacionGrupo->postulante_id;
                $nota = $validated['notas'][$postulanteId] ?? null;

                if ($nota === null) {
                    continue;
                }

                Nota::updateOrCreate(
                    [
                        'horario_id' => $horario->id,
                        'postulante_id' => $postulanteId,
                        'tipo_evaluacion' => $validated['tipo_evaluacion'],
                    ],
                    [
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
                'horario' => $horario->id,
                'tipo' => $validated['tipo_evaluacion'],
                'fecha' => $validated['fecha_evaluacion'],
            ])
            ->with('academico_status', 'Notas registradas correctamente para la evaluacion seleccionada.');
    }

    private function availableHorarios(Request $request): Collection
    {
        return Horario::query()
            ->with(['grupo.turno', 'grupo.postulantes.postulante.user', 'materia', 'docente.user', 'aula'])
            ->when(
                $request->user()?->esDocente(),
                fn ($query) => $query->where('docente_id', $request->user()?->docente?->id ?? 0)
            )
            ->orderByRaw("CASE dia WHEN 'LUNES' THEN 1 WHEN 'MARTES' THEN 2 WHEN 'MIERCOLES' THEN 3 WHEN 'JUEVES' THEN 4 WHEN 'VIERNES' THEN 5 ELSE 9 END")
            ->orderBy('hora_inicio')
            ->get();
    }

    private function selectedHorario(Request $request, Collection $horarios): ?Horario
    {
        $horarioId = $request->integer('horario');

        if ($horarioId > 0) {
            return $horarios->firstWhere('id', $horarioId);
        }

        return $horarios->first();
    }

    private function notasPorPostulante(?Horario $horario, string $tipoEvaluacion): Collection
    {
        if (! $horario || ! $horario->grupo) {
            return collect();
        }

        $existentes = Nota::query()
            ->where('horario_id', $horario->id)
            ->where('tipo_evaluacion', $tipoEvaluacion)
            ->get()
            ->keyBy('postulante_id');

        return $horario->grupo->postulantes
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

    private function canManageHorario(Request $request, Horario $horario): bool
    {
        $user = $request->user();

        if ($user?->puedeGestionarPostulantes()) {
            return true;
        }

        return $user?->esDocente() && $horario->docente_id === $user->docente?->id;
    }

    private function cierreActual(int $horarioId, string $tipoEvaluacion): ?CierreNota
    {
        return CierreNota::query()
            ->with('cerradoPor')
            ->where('horario_id', $horarioId)
            ->where('tipo_evaluacion', $tipoEvaluacion)
            ->first();
    }
}
