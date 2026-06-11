<?php

namespace App\Http\Controllers\EvaluacionAdmision;

use App\Http\Controllers\Controller;
use App\Models\CierreNota;
use App\Models\GestionAcademica;
use App\Models\Nota;
use App\Support\BitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CierreNotaController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $gestion = GestionAcademica::query()
            ->activa()
            ->with(['grupos.turno', 'grupos.postulantes.postulante.user', 'grupos.horarios.materia', 'grupos.horarios.docente.user'])
            ->first();

        $resumen = $this->buildSummary($gestion);
        $cierre = $gestion
            ? CierreNota::query()
                ->with(['cerradoPor', 'gestionAcademica'])
                ->where('gestion_academica_id', $gestion->id)
                ->where('estado', 'CERRADO')
                ->latest('fecha_cierre')
                ->first()
            : null;

        return view('evaluacion-admision.cierre-notas', [
            'gestion' => $gestion,
            'resumen' => $resumen,
            'cierre' => $cierre,
            'bloqueado' => (bool) $cierre,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'gestion_academica_id' => ['required', 'integer', 'exists:gestiones_academicas,id'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        $gestion = GestionAcademica::query()
            ->with(['grupos.postulantes.postulante.user', 'grupos.horarios.materia', 'grupos.horarios.docente.user'])
            ->findOrFail($validated['gestion_academica_id']);

        $cierreExistente = CierreNota::query()
            ->where('gestion_academica_id', $gestion->id)
            ->where('estado', 'CERRADO')
            ->first();

        if ($cierreExistente) {
            return redirect()
                ->route('notas.cierre')
                ->withErrors(['cierre' => 'El acta global de notas de esta gestion ya se encuentra cerrada.']);
        }

        $resumen = $this->buildSummary($gestion);

        if ($resumen['total_postulantes'] === 0) {
            return redirect()
                ->route('notas.cierre')
                ->withErrors(['cierre' => 'No puedes cerrar una gestion sin postulantes academicos asignados.']);
        }

        if ($resumen['total_registros_completos'] === 0) {
            return redirect()
                ->route('notas.cierre')
                ->withErrors(['cierre' => 'No puedes cerrar una gestion sin notas registradas.']);
        }

        if ($resumen['total_registros_completos'] < $resumen['total_registros_esperados']) {
            return redirect()
                ->route('notas.cierre')
                ->withErrors(['cierre' => 'No puedes cerrar el acta mientras existan notas obligatorias pendientes en la gestion.']);
        }

        $cierre = CierreNota::create([
            'gestion_academica_id' => $gestion->id,
            'horario_id' => null,
            'tipo_evaluacion' => 'ACTA_GLOBAL',
            'cerrado_por' => $request->user()->id,
            'fecha_cierre' => now(),
            'estado' => 'CERRADO',
            'observacion' => $validated['observacion'] ?? null,
            'total_postulantes' => $resumen['total_postulantes'],
            'total_registros_esperados' => $resumen['total_registros_esperados'],
            'total_registros_completos' => $resumen['total_registros_completos'],
        ]);

        app(BitacoraService::class)->log($request->user(), 'CERRAR_ACTA_NOTAS', 'Evaluacion y Admision', "Cerro acta global de notas de {$gestion->codigo}.", CierreNota::class, $cierre->id, $resumen, $request);

        return redirect()
            ->route('notas.cierre')
            ->with('academico_status', 'Acta global de notas cerrada correctamente para la gestion activa.');
    }

    private function buildSummary(?GestionAcademica $gestion): array
    {
        if (! $gestion) {
            return [
                'total_grupos' => 0,
                'total_postulantes' => 0,
                'total_postulantes_con_nota_final' => 0,
                'total_postulantes_pendientes' => 0,
                'total_registros_esperados' => 0,
                'total_registros_completos' => 0,
                'total_registros_pendientes' => 0,
                'grupos' => collect(),
                'docentes' => collect(),
            ];
        }

        $tiposEvaluacion = ['PARCIAL_1', 'PARCIAL_2', 'FINAL'];
        $grupoIds = $gestion->grupos->pluck('id');
        $notas = Nota::query()
            ->whereIn('grupo_id', $grupoIds)
            ->get()
            ->keyBy(fn (Nota $nota) => $this->noteKey($nota->grupo_id, $nota->materia_id, $nota->postulante_id, $nota->tipo_evaluacion));

        $resumenGrupos = $gestion->grupos->map(function ($grupo) use ($tiposEvaluacion, $notas) {
            $materias = $grupo->horarios
                ->groupBy('materia_id')
                ->map(fn (Collection $bloques) => [
                    'materia' => $bloques->first()?->materia,
                    'docente' => $bloques->first()?->docente,
                ])
                ->filter(fn (array $item) => $item['materia'])
                ->values();

            $estudiantes = $grupo->postulantes
                ->map(fn ($asignacion) => $asignacion->postulante)
                ->filter()
                ->values();

            $esperados = $estudiantes->count() * $materias->count() * count($tiposEvaluacion);
            $completos = 0;
            $faltantes = collect();
            $resumenPostulantes = collect();

            foreach ($estudiantes as $postulante) {
                $promediosMaterias = collect();
                $pendientesPostulante = 0;

                foreach ($materias as $item) {
                    $notasMateria = collect();

                    foreach ($tiposEvaluacion as $tipo) {
                        $nota = $notas->get($this->noteKey($grupo->id, $item['materia']->id, $postulante->id, $tipo));

                        if ($nota) {
                            $completos++;
                            $notasMateria->push((float) $nota->nota);
                            continue;
                        }

                        $pendientesPostulante++;

                        $faltantes->push([
                            'postulante' => $postulante->user?->nombre_completo ?: $postulante->codigo_postulante,
                            'materia' => $item['materia']->nombre,
                            'tipo_evaluacion' => $tipo,
                            'docente' => $item['docente']?->user?->nombre_completo ?: 'Docente pendiente',
                        ]);
                    }

                    if ($notasMateria->count() === count($tiposEvaluacion)) {
                        $promediosMaterias->push(round($notasMateria->avg(), 2));
                    }
                }

                $notaFinal = $pendientesPostulante === 0 && $promediosMaterias->isNotEmpty()
                    ? round($promediosMaterias->avg(), 2)
                    : null;

                $resumenPostulantes->push([
                    'postulante' => $postulante,
                    'nota_final' => $notaFinal,
                    'estado_academico' => $notaFinal !== null ? ($notaFinal >= 51 ? 'APROBADO' : 'REPROBADO') : null,
                    'pendientes' => $pendientesPostulante,
                ]);
            }

            return [
                'grupo' => $grupo,
                'materias' => $materias,
                'estudiantes' => $estudiantes,
                'postulantes' => $resumenPostulantes,
                'postulantes_con_nota_final' => $resumenPostulantes->whereNotNull('nota_final')->count(),
                'esperados' => $esperados,
                'completos' => $completos,
                'pendientes' => max(0, $esperados - $completos),
                'faltantes' => $faltantes,
            ];
        })->values();

        $docentes = $resumenGrupos
            ->flatMap(fn (array $item) => $item['faltantes'])
            ->groupBy('docente')
            ->map(fn (Collection $faltantes, string $docente) => [
                'docente' => $docente,
                'pendientes' => $faltantes->count(),
            ])
            ->values()
            ->sortByDesc('pendientes')
            ->values();

        $totalEsperados = $resumenGrupos->sum('esperados');
        $totalCompletos = $resumenGrupos->sum('completos');

        return [
            'total_grupos' => $gestion->grupos->count(),
            'total_postulantes' => $gestion->grupos->sum(fn ($grupo) => $grupo->postulantes->count()),
            'total_postulantes_con_nota_final' => $resumenGrupos->sum('postulantes_con_nota_final'),
            'total_postulantes_pendientes' => $resumenGrupos->sum(fn (array $item) => $item['postulantes']->whereNull('nota_final')->count()),
            'total_registros_esperados' => $totalEsperados,
            'total_registros_completos' => $totalCompletos,
            'total_registros_pendientes' => max(0, $totalEsperados - $totalCompletos),
            'grupos' => $resumenGrupos,
            'docentes' => $docentes,
        ];
    }

    private function noteKey(?int $grupoId, ?int $materiaId, ?int $postulanteId, ?string $tipoEvaluacion): string
    {
        return implode(':', [$grupoId, $materiaId, $postulanteId, $tipoEvaluacion]);
    }
}
