<?php

namespace App\Http\Controllers\AcademicoDocenteGrupos;

use App\Http\Controllers\Controller;
use App\Models\Aula;
use App\Models\Docente;
use App\Models\Grupo;
use App\Models\Horario;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HorarioController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $horarios = Horario::query()
            ->with(['grupo.turno', 'materia', 'docente.user', 'aula'])
            ->when($request->filled('grupo'), fn ($query) => $query->where('grupo_id', $request->integer('grupo')))
            ->when($request->filled('docente'), fn ($query) => $query->where('docente_id', $request->integer('docente')))
            ->when($request->filled('aula'), fn ($query) => $query->where('aula_id', $request->integer('aula')))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->orderBy('grupo_id')
            ->orderByRaw("CASE dia WHEN 'LUNES' THEN 1 WHEN 'MARTES' THEN 2 WHEN 'MIERCOLES' THEN 3 WHEN 'JUEVES' THEN 4 WHEN 'VIERNES' THEN 5 ELSE 9 END")
            ->orderBy('hora_inicio')
            ->paginate(16)
            ->withQueryString();

        return view('academico-docente-grupos.horarios-gestion', [
            'horarios' => $horarios,
            'grupos' => Grupo::query()->with('turno')->orderBy('id')->get(),
            'docentes' => Docente::query()->with('user')->where('estado', 'HABILITADO')->orderBy('codigo_docente')->get(),
            'aulas' => Aula::query()->activas()->orderBy('codigo')->get(),
            'resumen' => [
                'bloques' => Horario::count(),
                'completos' => Horario::where('estado', 'COMPLETO')->count(),
                'pendientes' => Horario::where('estado', 'PENDIENTE')->count(),
                'grupos_programados' => Grupo::where('estado', 'PROGRAMADO')->count(),
            ],
        ]);
    }
}
