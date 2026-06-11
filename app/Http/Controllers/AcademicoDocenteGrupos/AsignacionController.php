<?php

namespace App\Http\Controllers\AcademicoDocenteGrupos;

use App\Http\Controllers\Controller;
use App\Models\Aula;
use App\Models\Docente;
use App\Models\Grupo;
use App\Models\Horario;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AsignacionController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $grupoSeleccionado = $request->filled('grupo')
            ? Grupo::query()
                ->with(['turno'])
                ->find($request->integer('grupo'))
            : Grupo::query()
                ->with(['turno'])
                ->whereIn('estado', ['PENDIENTE_PROGRAMACION', 'PROGRAMADO'])
                ->orderBy('id')
                ->first();

        $horarios = Horario::query()
            ->with(['grupo.turno', 'materia', 'docente.user', 'aula'])
            ->when($grupoSeleccionado, fn ($query) => $query->where('grupo_id', $grupoSeleccionado->id))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->orderByRaw("CASE dia WHEN 'LUNES' THEN 1 WHEN 'MARTES' THEN 2 WHEN 'MIERCOLES' THEN 3 WHEN 'JUEVES' THEN 4 WHEN 'VIERNES' THEN 5 ELSE 9 END")
            ->orderBy('hora_inicio')
            ->get();

        return view('academico-docente-grupos.asignacion-docente', [
            'grupos' => Grupo::query()
                ->with('turno')
                ->withCount('postulantes')
                ->orderBy('id')
                ->get(),
            'grupoSeleccionado' => $grupoSeleccionado,
            'horarios' => $horarios,
            'materiasGrupo' => $horarios
                ->groupBy('materia_id')
                ->map(function ($blocks) {
                    $reference = $blocks->first();

                    return [
                        'reference' => $reference,
                        'materia' => $reference?->materia,
                        'blocks' => $blocks,
                        'estado' => $blocks->every(fn ($block) => $block->estado === 'COMPLETO') ? 'COMPLETO' : 'PENDIENTE',
                        'docente_id' => $blocks->pluck('docente_id')->filter()->unique()->count() === 1 ? $blocks->pluck('docente_id')->filter()->first() : null,
                        'aula_id' => $blocks->pluck('aula_id')->filter()->unique()->count() === 1 ? $blocks->pluck('aula_id')->filter()->first() : null,
                    ];
                })
                ->values(),
            'docentes' => Docente::query()
                ->with('user')
                ->where('estado', 'HABILITADO')
                ->orderBy('codigo_docente')
                ->get(),
            'aulas' => Aula::query()
                ->activas()
                ->orderBy('codigo')
                ->get(),
            'resumen' => [
                'grupos' => Grupo::count(),
                'bloques' => Horario::count(),
                'pendientes' => Horario::where('estado', 'PENDIENTE')->count(),
                'completos' => Horario::where('estado', 'COMPLETO')->count(),
            ],
        ]);
    }
}
