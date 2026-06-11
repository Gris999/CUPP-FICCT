<?php

namespace App\Http\Controllers\EvaluacionAdmision;

use App\Http\Controllers\Controller;
use App\Models\Admision;
use App\Models\Carrera;
use App\Models\CierreNota;
use App\Models\CupoCarrera;
use App\Models\GestionAcademica;
use App\Models\ResultadoAcademico;
use App\Support\AdmissionQuotaAssignmentService;
use App\Support\BitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class AdmisionCuposController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $gestion = GestionAcademica::query()->activa()->first();

        if ($gestion) {
            $this->ensureQuotaRows($gestion);
        }

        $cierre = $gestion
            ? CierreNota::query()
                ->where('gestion_academica_id', $gestion->id)
                ->where('estado', 'CERRADO')
                ->latest('fecha_cierre')
                ->first()
            : null;

        $cupos = $gestion
            ? CupoCarrera::query()
                ->with('carrera')
                ->where('gestion_academica_id', $gestion->id)
                ->orderBy('carrera_id')
                ->get()
            : collect();

        $admisiones = $gestion
            ? Admision::query()
                ->with(['postulante.user', 'postulante.inscripcion.carreraPrimeraOpcion', 'postulante.inscripcion.carreraSegundaOpcion', 'carreraAsignada'])
                ->where('gestion_academica_id', $gestion->id)
                ->orderByRaw("CASE WHEN estado_admision = 'ADMITIDO' THEN 0 WHEN estado_admision = 'APROBADO_SIN_CUPO' THEN 1 ELSE 2 END")
                ->orderByDesc('promedio_final')
                ->paginate(20)
                ->withQueryString()
            : Admision::query()->whereRaw('1=0')->paginate(20);

        return view('evaluacion-admision.admision-cupos', [
            'gestion' => $gestion,
            'cierre' => $cierre,
            'cupos' => $cupos,
            'admisiones' => $admisiones,
            'resumen' => [
                'resultados_calculados' => $gestion ? ResultadoAcademico::query()->where('gestion_academica_id', $gestion->id)->count() : 0,
                'cupos_habilitados' => $cupos->sum('cupos_habilitados'),
                'cupos_ocupados' => $cupos->sum('cupos_ocupados'),
                'admitidos' => $gestion ? Admision::query()->where('gestion_academica_id', $gestion->id)->where('estado_admision', 'ADMITIDO')->count() : 0,
                'aprobados_sin_cupo' => $gestion ? Admision::query()->where('gestion_academica_id', $gestion->id)->where('estado_admision', 'APROBADO_SIN_CUPO')->count() : 0,
                'reprobados' => $gestion ? Admision::query()->where('gestion_academica_id', $gestion->id)->where('estado_admision', 'REPROBADO')->count() : 0,
            ],
        ]);
    }

    public function storeCupos(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'gestion_academica_id' => ['required', 'integer', 'exists:gestiones_academicas,id'],
            'cupos' => ['required', 'array'],
            'cupos.*' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        $gestion = GestionAcademica::query()->findOrFail($validated['gestion_academica_id']);
        $this->ensureQuotaRows($gestion);

        DB::transaction(function () use ($gestion, $validated): void {
            foreach ($validated['cupos'] as $carreraId => $cuposHabilitados) {
                CupoCarrera::query()->updateOrCreate(
                    [
                        'gestion_academica_id' => $gestion->id,
                        'carrera_id' => (int) $carreraId,
                    ],
                    [
                        'cupos_habilitados' => (int) $cuposHabilitados,
                    ]
                );
            }
        });

        return redirect()
            ->route('admision-cupos.index')
            ->with('academico_status', 'Cupos por carrera actualizados correctamente para la gestion activa.');
    }

    public function store(Request $request, AdmissionQuotaAssignmentService $service): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'gestion_academica_id' => ['required', 'integer', 'exists:gestiones_academicas,id'],
        ]);

        $gestion = GestionAcademica::query()->findOrFail($validated['gestion_academica_id']);

        try {
            $stats = $service->assign($gestion, $request->user());
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('admision-cupos.index')
                ->withErrors(['admision' => $exception->getMessage()]);
        }

        app(BitacoraService::class)->log($request->user(), 'EJECUTAR_ADMISION_CUPOS', 'Evaluacion y Admision', "Ejecuto admision por cupos de {$gestion->codigo}.", GestionAcademica::class, $gestion->id, $stats, $request);

        return redirect()
            ->route('admision-cupos.index')
            ->with('academico_status', "Admision por cupos ejecutada: {$stats['admitidos_primera_opcion']} en primera opcion, {$stats['admitidos_segunda_opcion']} en segunda, {$stats['aprobados_sin_cupo']} aprobados sin cupo y {$stats['reprobados']} reprobados.");
    }

    private function ensureQuotaRows(GestionAcademica $gestion): void
    {
        $carreras = Carrera::query()->activas()->orderBy('id')->get(['id']);

        foreach ($carreras as $carrera) {
            CupoCarrera::query()->firstOrCreate(
                [
                    'gestion_academica_id' => $gestion->id,
                    'carrera_id' => $carrera->id,
                ],
                [
                    'cupos_habilitados' => 0,
                    'cupos_ocupados' => 0,
                    'observacion' => null,
                ]
            );
        }
    }
}
