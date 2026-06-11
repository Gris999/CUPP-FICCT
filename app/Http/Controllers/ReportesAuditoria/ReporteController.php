<?php

namespace App\Http\Controllers\ReportesAuditoria;

use App\Http\Controllers\Controller;
use App\Models\Admision;
use App\Models\Bitacora;
use App\Models\GestionAcademica;
use App\Models\Grupo;
use App\Models\ResultadoAcademico;
use App\Models\User;
use App\Support\BitacoraService;
use App\Support\SpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReporteController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\Response
    {
        abort_unless($this->canViewReports($request), 403);

        $tipo = $request->string('tipo', 'postulantes')->value();
        $gestion = GestionAcademica::query()->activa()->first();
        [$headers, $rows, $resumen] = $this->buildReport($tipo, $request, $gestion);

        if ($request->filled('export')) {
            app(BitacoraService::class)->log($request->user(), 'EXPORTAR_REPORTE', 'Resultados, Reportes y Auditoria', "Exporto reporte {$tipo}.", null, null, ['formato' => $request->string('export')->value()], $request);

            return $request->string('export')->value() === 'xlsx'
                ? app(SpreadsheetService::class)->downloadXlsx("reporte-{$tipo}.xlsx", $headers, $rows)
                : app(SpreadsheetService::class)->downloadCsv("reporte-{$tipo}.csv", $headers, $rows);
        }

        return view('reportes-auditoria.reportes', [
            'tipo' => $tipo,
            'headers' => $headers,
            'rows' => $rows,
            'resumen' => $resumen,
            'tiposDisponibles' => $this->availableReports($request),
            'gestion' => $gestion,
        ]);
    }

    private function canViewReports(Request $request): bool
    {
        $user = $request->user();

        return (bool) ($user?->esAdministrador() || $user?->esCoordinadorAcademico() || $user?->esDocente() || $user?->rol?->nombre === 'Autoridad Academica');
    }

    private function availableReports(Request $request): array
    {
        if ($request->user()?->esDocente()) {
            return ['carga_docente' => 'Carga academica docente'];
        }

        $reports = [
            'postulantes' => 'Postulantes por estado',
            'resultados' => 'Resultados academicos',
            'admision' => 'Admision por cupos',
            'carga_docente' => 'Carga academica docente',
        ];

        if ($request->user()?->esAdministrador()) {
            $reports['bitacora'] = 'Actividad del sistema';
        }

        return $reports;
    }

    private function buildReport(string $tipo, Request $request, ?GestionAcademica $gestion): array
    {
        return match ($tipo) {
            'resultados' => $this->academicResultsReport($gestion),
            'admision' => $this->admissionReport($gestion),
            'carga_docente' => $this->teacherLoadReport($request),
            'bitacora' => $this->bitacoraReport($request),
            default => $this->postulantesReport(),
        };
    }

    private function postulantesReport(): array
    {
        $headers = ['estado_postulacion', 'total'];
        $rows = \App\Models\Postulante::query()
            ->selectRaw('estado_postulacion, count(*) as total')
            ->groupBy('estado_postulacion')
            ->orderBy('estado_postulacion')
            ->get()
            ->map(fn ($item) => ['estado_postulacion' => $item->estado_postulacion, 'total' => $item->total])
            ->all();

        return [$headers, $rows, ['total' => array_sum(array_column($rows, 'total'))]];
    }

    private function academicResultsReport(?GestionAcademica $gestion): array
    {
        $headers = ['postulante', 'codigo', 'promedio_final', 'estado_academico'];
        $rows = ResultadoAcademico::query()
            ->with('postulante.user')
            ->when($gestion, fn ($query) => $query->where('gestion_academica_id', $gestion->id))
            ->orderByDesc('promedio_final')
            ->get()
            ->map(fn ($resultado) => [
                'postulante' => $resultado->postulante?->user?->nombre_completo,
                'codigo' => $resultado->postulante?->codigo_postulante,
                'promedio_final' => $resultado->promedio_final,
                'estado_academico' => $resultado->estado_academico,
            ])
            ->all();

        return [$headers, $rows, ['total' => count($rows)]];
    }

    private function admissionReport(?GestionAcademica $gestion): array
    {
        $headers = ['postulante', 'codigo', 'promedio_final', 'estado_admision', 'carrera_asignada'];
        $rows = Admision::query()
            ->with(['postulante.user', 'carreraAsignada'])
            ->when($gestion, fn ($query) => $query->where('gestion_academica_id', $gestion->id))
            ->orderByDesc('promedio_final')
            ->get()
            ->map(fn ($admision) => [
                'postulante' => $admision->postulante?->user?->nombre_completo,
                'codigo' => $admision->postulante?->codigo_postulante,
                'promedio_final' => $admision->promedio_final,
                'estado_admision' => $admision->estado_admision,
                'carrera_asignada' => $admision->carreraAsignada?->nombre,
            ])
            ->all();

        return [$headers, $rows, ['total' => count($rows)]];
    }

    private function teacherLoadReport(Request $request): array
    {
        $headers = ['docente', 'grupo', 'materia', 'dia', 'hora'];
        $query = \App\Models\Horario::query()->with(['docente.user', 'grupo', 'materia']);

        if ($request->user()?->esDocente()) {
            $query->whereHas('docente', fn ($docente) => $docente->where('user_id', $request->user()->id));
        }

        $rows = $query->orderBy('grupo_id')->get()->map(fn ($horario) => [
            'docente' => $horario->docente?->user?->nombre_completo ?? 'Docente pendiente',
            'grupo' => $horario->grupo?->codigo,
            'materia' => $horario->materia?->nombre,
            'dia' => $horario->dia,
            'hora' => trim(($horario->hora_inicio ?? '').' - '.($horario->hora_fin ?? '')),
        ])->all();

        return [$headers, $rows, ['total' => count($rows)]];
    }

    private function bitacoraReport(Request $request): array
    {
        abort_unless($request->user()?->esAdministrador(), 403);

        $headers = ['fecha_accion', 'usuario', 'rol', 'accion', 'modulo', 'descripcion'];
        $rows = Bitacora::query()
            ->with('user')
            ->latest('fecha_accion')
            ->limit(500)
            ->get()
            ->map(fn ($item) => [
                'fecha_accion' => $item->fecha_accion?->format('Y-m-d H:i:s'),
                'usuario' => $item->user?->nombre_completo,
                'rol' => $item->rol_nombre,
                'accion' => $item->accion,
                'modulo' => $item->modulo,
                'descripcion' => $item->descripcion,
            ])
            ->all();

        return [$headers, $rows, ['total' => count($rows)]];
    }
}
