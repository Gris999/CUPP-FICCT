<?php

namespace App\Http\Controllers\AcademicoDocenteGrupos;

use App\Http\Controllers\Controller;
use App\Models\Aula;
use App\Models\GestionAcademica;
use App\Models\Materia;
use App\Models\PlantillaHorario;
use App\Models\Turno;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConfiguracionAcademicaController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $seccion = $request->string('seccion')->value() ?: 'gestion';
        $allowedSections = ['gestion', 'materias', 'aulas', 'turnos', 'plantillas'];

        if (! in_array($seccion, $allowedSections, true)) {
            $seccion = 'gestion';
        }

        return view('academico-docente-grupos.configuracion-academica', [
            'seccion' => $seccion,
            'gestion' => GestionAcademica::query()->activa()->first(),
            'gestiones' => GestionAcademica::query()->orderByDesc('activa')->orderByDesc('id')->get(),
            'materias' => Materia::query()->orderBy('orden')->get(),
            'aulasPorPiso' => Aula::query()->orderBy('piso')->orderBy('codigo')->get()->groupBy('piso'),
            'aulas' => Aula::query()->orderBy('piso')->orderBy('codigo')->get(),
            'turnos' => Turno::query()->with(['plantillaHorarios.materia'])->orderBy('orden')->get(),
            'plantillas' => PlantillaHorario::query()
                ->with(['turno', 'materia'])
                ->orderBy('turno_id')
                ->orderByRaw("CASE dia WHEN 'LUNES' THEN 1 WHEN 'MARTES' THEN 2 WHEN 'MIERCOLES' THEN 3 WHEN 'JUEVES' THEN 4 WHEN 'VIERNES' THEN 5 ELSE 9 END")
                ->orderBy('hora_inicio')
                ->get(),
        ]);
    }

    public function updateGestion(Request $request, GestionAcademica $gestion): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'codigo' => [
                'required',
                'string',
                'max:80',
                Rule::unique('gestiones_academicas', 'codigo')->ignore($gestion->id),
            ],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'capacidad_maxima_grupo' => ['required', 'integer', 'min:1', 'max:300'],
            'estado' => ['required', Rule::in(['PLANIFICACION', 'ACTIVA', 'CERRADA'])],
            'activa' => ['nullable', 'boolean'],
        ], [
            'codigo.unique' => 'Ya existe una gestion con ese codigo.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la fecha de inicio.',
        ]);

        if ($request->boolean('activa')) {
            GestionAcademica::query()
                ->whereKeyNot($gestion->id)
                ->update(['activa' => false]);
        }

        $gestion->update([
            ...$validated,
            'activa' => $request->boolean('activa'),
        ]);

        return redirect()
            ->route('academico.configuracion')
            ->with('academico_status', 'La configuracion academica fue actualizada correctamente.');
    }

    public function storeMateria(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate($this->materiaRules(), $this->messages());

        Materia::create([
            ...$validated,
            'codigo' => strtoupper(trim($validated['codigo'])),
            'activa' => $request->boolean('activa'),
        ]);

        return back()->with('academico_status', 'La materia fue registrada correctamente.');
    }

    public function updateMateria(Request $request, Materia $materia): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate($this->materiaRules($materia), $this->messages());

        $materia->update([
            ...$validated,
            'codigo' => strtoupper(trim($validated['codigo'])),
            'activa' => $request->boolean('activa'),
        ]);

        return back()->with('academico_status', 'La materia fue actualizada correctamente.');
    }

    public function storeAula(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate($this->aulaRules(), $this->messages());

        Aula::create([
            ...$validated,
            'activa' => $request->boolean('activa'),
        ]);

        return back()->with('academico_status', 'El aula fue registrada correctamente.');
    }

    public function updateAula(Request $request, Aula $aula): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate($this->aulaRules($aula), $this->messages());

        $aula->update([
            ...$validated,
            'activa' => $request->boolean('activa'),
        ]);

        return back()->with('academico_status', 'El aula fue actualizada correctamente.');
    }

    public function storeTurno(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate($this->turnoRules(), $this->messages());

        Turno::create([
            ...$validated,
            'codigo' => strtoupper(trim($validated['codigo'])),
            'activo' => $request->boolean('activo'),
        ]);

        return back()->with('academico_status', 'El turno fue registrado correctamente.');
    }

    public function updateTurno(Request $request, Turno $turno): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate($this->turnoRules($turno), $this->messages());

        $turno->update([
            ...$validated,
            'codigo' => strtoupper(trim($validated['codigo'])),
            'activo' => $request->boolean('activo'),
        ]);

        return back()->with('academico_status', 'El turno fue actualizado correctamente.');
    }

    public function updatePlantilla(Request $request, PlantillaHorario $plantilla): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'materia_id' => ['required', Rule::exists('materias', 'id')],
            'dia' => ['required', Rule::in(['LUNES', 'MARTES', 'MIERCOLES', 'JUEVES', 'VIERNES'])],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'orden' => ['required', 'integer', 'min:1', 'max:20'],
        ], $this->messages());

        $plantilla->update($validated);

        return back()->with('academico_status', 'La plantilla horaria fue actualizada correctamente.');
    }

    private function materiaRules(?Materia $materia = null): array
    {
        return [
            'codigo' => ['required', 'string', 'max:20', Rule::unique('materias', 'codigo')->ignore($materia?->id)],
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'orden' => ['required', 'integer', 'min:1', 'max:100'],
            'activa' => ['nullable', 'boolean'],
        ];
    }

    private function aulaRules(?Aula $aula = null): array
    {
        return [
            'codigo' => ['required', 'string', 'max:20', Rule::unique('aulas', 'codigo')->ignore($aula?->id)],
            'piso' => ['required', 'integer', 'min:1', 'max:10'],
            'capacidad' => ['required', 'integer', 'min:1', 'max:300'],
            'activa' => ['nullable', 'boolean'],
        ];
    }

    private function turnoRules(?Turno $turno = null): array
    {
        return [
            'codigo' => ['required', 'string', 'max:30', Rule::unique('turnos', 'codigo')->ignore($turno?->id)],
            'nombre' => ['required', 'string', 'max:255'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'orden' => ['required', 'integer', 'min:1', 'max:50'],
            'activo' => ['nullable', 'boolean'],
        ];
    }

    private function messages(): array
    {
        return [
            'codigo.required' => 'El codigo es obligatorio.',
            'codigo.unique' => 'Ese codigo ya esta registrado.',
            'nombre.required' => 'El nombre es obligatorio.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la fecha de inicio.',
        ];
    }
}
