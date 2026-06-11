<?php

namespace App\Http\Controllers\EvaluacionAdmision;

use App\Http\Controllers\Controller;
use App\Models\CierreNota;
use App\Models\GestionAcademica;
use App\Models\ResultadoAcademico;
use App\Support\AcademicResultsCalculationService;
use App\Support\BitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ResultadoAcademicoController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $gestion = GestionAcademica::query()->activa()->first();
        $cierre = $gestion
            ? CierreNota::query()
                ->with('cerradoPor')
                ->where('gestion_academica_id', $gestion->id)
                ->where('estado', 'CERRADO')
                ->latest('fecha_cierre')
                ->first()
            : null;

        $resultados = $gestion
            ? ResultadoAcademico::query()
                ->with('postulante.user')
                ->where('gestion_academica_id', $gestion->id)
                ->orderByDesc('promedio_final')
                ->paginate(20)
                ->withQueryString()
            : ResultadoAcademico::query()->whereRaw('1=0')->paginate(20);

        return view('evaluacion-admision.resultados-academicos', [
            'gestion' => $gestion,
            'cierre' => $cierre,
            'resultados' => $resultados,
            'resumen' => [
                'total' => $gestion ? ResultadoAcademico::query()->where('gestion_academica_id', $gestion->id)->count() : 0,
                'aprobados' => $gestion ? ResultadoAcademico::query()->where('gestion_academica_id', $gestion->id)->where('estado_academico', 'APROBADO')->count() : 0,
                'reprobados' => $gestion ? ResultadoAcademico::query()->where('gestion_academica_id', $gestion->id)->where('estado_academico', 'REPROBADO')->count() : 0,
                'promedio_general' => $gestion ? round((float) (ResultadoAcademico::query()->where('gestion_academica_id', $gestion->id)->avg('promedio_final') ?? 0), 2) : null,
            ],
        ]);
    }

    public function store(Request $request, AcademicResultsCalculationService $service): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'gestion_academica_id' => ['required', 'integer', 'exists:gestiones_academicas,id'],
        ]);

        $gestion = GestionAcademica::query()->findOrFail($validated['gestion_academica_id']);

        try {
            $result = $service->calculate($gestion, $request->user());
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('resultados-academicos.index')
                ->withErrors(['resultados' => $exception->getMessage()]);
        }

        app(BitacoraService::class)->log($request->user(), 'CALCULAR_RESULTADOS', 'Evaluacion y Admision', "Calculo resultados academicos para {$result['resultados_generados']} postulantes.", GestionAcademica::class, $gestion->id, $result, $request);

        return redirect()
            ->route('resultados-academicos.index')
            ->with('academico_status', "Resultados academicos calculados correctamente para {$result['resultados_generados']} postulantes.");
    }
}
