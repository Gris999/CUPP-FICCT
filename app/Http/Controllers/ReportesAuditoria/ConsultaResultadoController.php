<?php

namespace App\Http\Controllers\ReportesAuditoria;

use App\Http\Controllers\Controller;
use App\Models\PublicacionResultado;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConsultaResultadoController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->esPostulante(), 403);

        $postulante = $request->user()->postulante()
            ->with([
                'inscripcion.carreraPrimeraOpcion',
                'inscripcion.carreraSegundaOpcion',
                'resultadoAcademico.gestionAcademica',
                'admision.carreraAsignada',
            ])
            ->firstOrFail();

        $gestionId = $postulante->resultadoAcademico?->gestion_academica_id ?? $postulante->admision?->gestion_academica_id;
        $publicacion = $gestionId
            ? PublicacionResultado::query()
                ->with('publicadoPor')
                ->where('gestion_academica_id', $gestionId)
                ->where('estado', 'PUBLICADO')
                ->latest('fecha_publicacion')
                ->first()
            : null;

        return view('reportes-auditoria.resultado-final', [
            'postulante' => $postulante,
            'resultado' => $postulante->resultadoAcademico,
            'admision' => $postulante->admision,
            'publicacion' => $publicacion,
            'puedeVerResultado' => (bool) $publicacion,
        ]);
    }
}
