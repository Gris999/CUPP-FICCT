<?php

namespace App\Http\Controllers\EvaluacionAdmision;

use App\Http\Controllers\Controller;
use App\Models\CierreNota;
use App\Models\Horario;
use App\Models\Nota;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CierreNotaController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $horarios = $this->availableHorarios();
        $horarioSeleccionado = $this->selectedHorario($request, $horarios);
        $tipoEvaluacion = $request->string('tipo')->value() ?: 'PARCIAL_1';
        $resumen = $this->buildSummary($horarioSeleccionado, $tipoEvaluacion);
        $cierre = $horarioSeleccionado
            ? CierreNota::query()
                ->with('cerradoPor')
                ->where('horario_id', $horarioSeleccionado->id)
                ->where('tipo_evaluacion', $tipoEvaluacion)
                ->first()
            : null;

        return view('evaluacion-admision.cierre-notas', [
            'horariosDisponibles' => $horarios,
            'horarioSeleccionado' => $horarioSeleccionado,
            'tipoEvaluacion' => $tipoEvaluacion,
            'tiposEvaluacion' => ['PARCIAL_1', 'PARCIAL_2', 'FINAL', 'RECUPERATORIO'],
            'resumen' => $resumen,
            'cierre' => $cierre,
            'bloqueado' => (bool) $cierre,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'horario_id' => ['required', 'integer', 'exists:horarios,id'],
            'tipo_evaluacion' => ['required', Rule::in(['PARCIAL_1', 'PARCIAL_2', 'FINAL', 'RECUPERATORIO'])],
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        $horario = Horario::query()
            ->with(['grupo.postulantes.postulante.user', 'materia', 'docente.user'])
            ->findOrFail($validated['horario_id']);

        $cierreExistente = CierreNota::query()
            ->where('horario_id', $horario->id)
            ->where('tipo_evaluacion', $validated['tipo_evaluacion'])
            ->first();

        if ($cierreExistente) {
            return redirect()
                ->route('notas.cierre', ['horario' => $horario->id, 'tipo' => $validated['tipo_evaluacion']])
                ->withErrors(['cierre' => 'Esta evaluacion ya se encuentra cerrada.']);
        }

        $resumen = $this->buildSummary($horario, $validated['tipo_evaluacion']);

        if ($resumen['total'] === 0) {
            return redirect()
                ->route('notas.cierre', ['horario' => $horario->id, 'tipo' => $validated['tipo_evaluacion']])
                ->withErrors(['cierre' => 'No puedes cerrar una evaluacion sin estudiantes asignados.']);
        }

        if ($resumen['registradas'] === 0) {
            return redirect()
                ->route('notas.cierre', ['horario' => $horario->id, 'tipo' => $validated['tipo_evaluacion']])
                ->withErrors(['cierre' => 'No puedes cerrar una evaluacion sin notas registradas.']);
        }

        if ($resumen['pendientes'] > 0) {
            return redirect()
                ->route('notas.cierre', ['horario' => $horario->id, 'tipo' => $validated['tipo_evaluacion']])
                ->withErrors(['cierre' => 'No puedes cerrar mientras existan estudiantes sin nota en esta evaluacion.']);
        }

        CierreNota::create([
            'horario_id' => $horario->id,
            'tipo_evaluacion' => $validated['tipo_evaluacion'],
            'cerrado_por' => $request->user()->id,
            'fecha_cierre' => now(),
            'estado' => 'CERRADO',
            'observacion' => $validated['observacion'] ?? null,
        ]);

        return redirect()
            ->route('notas.cierre', ['horario' => $horario->id, 'tipo' => $validated['tipo_evaluacion']])
            ->with('academico_status', 'Registro de notas cerrado correctamente para la evaluacion seleccionada.');
    }

    private function availableHorarios(): Collection
    {
        return Horario::query()
            ->with(['grupo.turno', 'grupo.postulantes.postulante.user', 'materia', 'docente.user', 'aula'])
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

    private function buildSummary(?Horario $horario, string $tipoEvaluacion): array
    {
        if (! $horario || ! $horario->grupo) {
            return [
                'total' => 0,
                'registradas' => 0,
                'pendientes' => 0,
                'promedio' => null,
                'estudiantes' => collect(),
            ];
        }

        $notas = Nota::query()
            ->where('horario_id', $horario->id)
            ->where('tipo_evaluacion', $tipoEvaluacion)
            ->get()
            ->keyBy('postulante_id');

        $estudiantes = $horario->grupo->postulantes
            ->sortBy(fn ($item) => $item->postulante?->user?->nombre_completo ?? '')
            ->map(function ($asignacionGrupo) use ($notas) {
                $nota = $notas->get($asignacionGrupo->postulante_id);

                return [
                    'postulante' => $asignacionGrupo->postulante,
                    'nota' => $nota?->nota,
                    'observacion' => $nota?->observacion,
                ];
            })
            ->values();

        $valores = $estudiantes
            ->pluck('nota')
            ->filter(fn ($nota) => $nota !== null)
            ->map(fn ($nota) => (float) $nota);

        return [
            'total' => $estudiantes->count(),
            'registradas' => $valores->count(),
            'pendientes' => $estudiantes->count() - $valores->count(),
            'promedio' => $valores->count() ? round($valores->avg(), 2) : null,
            'estudiantes' => $estudiantes,
        ];
    }
}
