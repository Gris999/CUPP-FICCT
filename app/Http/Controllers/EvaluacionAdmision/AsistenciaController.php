<?php

namespace App\Http\Controllers\EvaluacionAdmision;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Horario;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AsistenciaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user?->esDocente() || $user?->puedeGestionarPostulantes(), 403);

        $horarios = $this->availableHorarios($request);
        $horarioSeleccionado = $this->selectedHorario($request, $horarios);
        $fechaSeleccionada = $request->input('fecha', now()->toDateString());
        $asistencias = $this->asistenciasPorPostulante($horarioSeleccionado, $fechaSeleccionada);

        return view('evaluacion-admision.asistencia', [
            'horariosDisponibles' => $horarios,
            'horarioSeleccionado' => $horarioSeleccionado,
            'fechaSeleccionada' => $fechaSeleccionada,
            'resumen' => $this->buildSummary($asistencias),
            'asistencias' => $asistencias,
            'puedeEditar' => $user?->esDocente() || $user?->puedeGestionarPostulantes(),
            'fechaValidaParaHorario' => $horarioSeleccionado ? $this->fechaCoincideConHorario($horarioSeleccionado, $fechaSeleccionada) : true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user?->esDocente() || $user?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'horario_id' => ['required', 'integer', 'exists:horarios,id'],
            'fecha' => ['required', 'date'],
            'estados' => ['required', 'array', 'min:1'],
            'estados.*' => ['required', Rule::in(['PRESENTE', 'AUSENTE', 'TARDE', 'JUSTIFICADO'])],
            'observaciones' => ['nullable', 'array'],
            'observaciones.*' => ['nullable', 'string', 'max:500'],
        ]);

        $horario = Horario::query()
            ->with(['grupo.postulantes.postulante.user', 'materia', 'docente.user'])
            ->findOrFail($validated['horario_id']);

        abort_unless($this->canManageHorario($request, $horario), 403);

        if (! $this->fechaCoincideConHorario($horario, $validated['fecha'])) {
            return redirect()
                ->route('asistencias.index', ['horario' => $horario->id, 'fecha' => $validated['fecha']])
                ->withErrors(['fecha' => 'La fecha seleccionada no coincide con el dia programado del bloque horario.']);
        }

        $postulantesGrupo = $horario->grupo?->postulantes ?? collect();
        $allowedIds = $postulantesGrupo->pluck('postulante_id')->map(fn ($id) => (string) $id)->all();

        foreach (array_keys($validated['estados']) as $postulanteId) {
            if (! in_array((string) $postulanteId, $allowedIds, true)) {
                abort(403);
            }
        }

        DB::transaction(function () use ($validated, $horario, $user, $postulantesGrupo): void {
            foreach ($postulantesGrupo as $asignacionGrupo) {
                $postulanteId = $asignacionGrupo->postulante_id;
                $estado = $validated['estados'][$postulanteId] ?? null;

                if (! $estado) {
                    continue;
                }

                Asistencia::updateOrCreate(
                    [
                        'horario_id' => $horario->id,
                        'postulante_id' => $postulanteId,
                        'fecha' => $validated['fecha'],
                    ],
                    [
                        'estado' => $estado,
                        'observacion' => $validated['observaciones'][$postulanteId] ?? null,
                        'registrado_por' => $user->id,
                    ]
                );
            }
        });

        return redirect()
            ->route('asistencias.index', ['horario' => $horario->id, 'fecha' => $validated['fecha']])
            ->with('academico_status', 'Asistencia registrada correctamente para el bloque seleccionado.');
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

    private function asistenciasPorPostulante(?Horario $horario, string $fecha): Collection
    {
        if (! $horario || ! $horario->grupo) {
            return collect();
        }

        $existentes = Asistencia::query()
            ->where('horario_id', $horario->id)
            ->whereDate('fecha', $fecha)
            ->get()
            ->keyBy('postulante_id');

        return $horario->grupo->postulantes
            ->sortBy(fn ($item) => $item->postulante?->user?->nombre_completo ?? '')
            ->map(function ($asignacionGrupo) use ($existentes) {
                $asistencia = $existentes->get($asignacionGrupo->postulante_id);

                return [
                    'postulante' => $asignacionGrupo->postulante,
                    'asistencia' => $asistencia,
                    'estado' => $asistencia?->estado ?? 'PRESENTE',
                    'observacion' => $asistencia?->observacion ?? '',
                ];
            })
            ->values();
    }

    private function buildSummary(Collection $asistencias): array
    {
        return [
            'total' => $asistencias->count(),
            'presentes' => $asistencias->where('estado', 'PRESENTE')->count(),
            'ausentes' => $asistencias->where('estado', 'AUSENTE')->count(),
            'tardes' => $asistencias->where('estado', 'TARDE')->count(),
            'justificados' => $asistencias->where('estado', 'JUSTIFICADO')->count(),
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

    private function fechaCoincideConHorario(Horario $horario, string $fecha): bool
    {
        $diaEsperado = mb_strtoupper(Carbon::parse($fecha)->locale('es')->dayName);

        $map = [
            'MIERCOLES' => 'MIÉRCOLES',
            'SABADO' => 'SÁBADO',
        ];

        return ($map[$horario->dia] ?? $horario->dia) === ($map[$diaEsperado] ?? $diaEsperado);
    }
}
