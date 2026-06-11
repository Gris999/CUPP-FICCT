<?php

namespace App\Http\Controllers\ReportesAuditoria;

use App\Http\Controllers\Controller;
use App\Models\Admision;
use App\Models\CierreNota;
use App\Models\GestionAcademica;
use App\Models\PublicacionResultado;
use App\Models\ResultadoAcademico;
use App\Support\AcademicResultsPublicationService;
use App\Support\BitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PublicacionResultadoController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $gestion = GestionAcademica::query()->activa()->first();
        $cierre = $gestion
            ? CierreNota::query()->with('cerradoPor')->where('gestion_academica_id', $gestion->id)->where('estado', 'CERRADO')->latest('fecha_cierre')->first()
            : null;
        $publicacion = $gestion
            ? PublicacionResultado::query()->with('publicadoPor')->where('gestion_academica_id', $gestion->id)->where('estado', 'PUBLICADO')->latest('fecha_publicacion')->first()
            : null;

        return view('reportes-auditoria.publicar-resultados', [
            'gestion' => $gestion,
            'cierre' => $cierre,
            'publicacion' => $publicacion,
            'resumen' => [
                'resultados_calculados' => $gestion ? ResultadoAcademico::query()->where('gestion_academica_id', $gestion->id)->count() : 0,
                'admisiones_generadas' => $gestion ? Admision::query()->where('gestion_academica_id', $gestion->id)->count() : 0,
                'admitidos' => $gestion ? Admision::query()->where('gestion_academica_id', $gestion->id)->where('estado_admision', 'ADMITIDO')->count() : 0,
                'aprobados_sin_cupo' => $gestion ? Admision::query()->where('gestion_academica_id', $gestion->id)->where('estado_admision', 'APROBADO_SIN_CUPO')->count() : 0,
                'reprobados' => $gestion ? Admision::query()->where('gestion_academica_id', $gestion->id)->where('estado_admision', 'REPROBADO')->count() : 0,
            ],
        ]);
    }

    public function store(Request $request, AcademicResultsPublicationService $service): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'gestion_academica_id' => ['required', 'integer', 'exists:gestiones_academicas,id'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        $gestion = GestionAcademica::query()->findOrFail($validated['gestion_academica_id']);

        try {
            $resumen = $service->publish($gestion, $request->user(), $validated['observacion'] ?? null);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('publicar-resultados.index')
                ->withErrors(['publicacion' => $exception->getMessage()]);
        }

        app(BitacoraService::class)->log($request->user(), 'PUBLICAR_RESULTADOS', 'Resultados, Reportes y Auditoria', "Publico resultados de {$gestion->codigo}.", GestionAcademica::class, $gestion->id, $resumen, $request);

        return redirect()
            ->route('publicar-resultados.index')
            ->with('academico_status', "Resultados publicados correctamente: {$resumen['total_admitidos']} admitidos, {$resumen['total_aprobados_sin_cupo']} aprobados sin cupo y {$resumen['total_reprobados']} reprobados.");
    }
}
