<?php

namespace App\Http\Controllers\AcademicoDocenteGrupos;

use App\Http\Controllers\Controller;
use App\Models\Aula;
use App\Models\Docente;
use App\Models\Horario;
use App\Support\AcademicGroupProgrammingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GrupoHorarioController extends Controller
{
    public function update(Request $request, Horario $horario, AcademicGroupProgrammingService $service): RedirectResponse
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);

        $validated = $request->validate([
            'docente_id' => [
                'nullable',
                Rule::exists('docentes', 'id')->where('estado', 'HABILITADO'),
            ],
            'aula_id' => [
                'nullable',
                Rule::exists('aulas', 'id')->where('activa', true),
            ],
            'source' => ['nullable', Rule::in(['asignaciones', 'horarios'])],
        ], [
            'docente_id.exists' => 'Selecciona un docente habilitado.',
            'aula_id.exists' => 'Selecciona un aula activa.',
        ]);

        $docenteId = $validated['docente_id'] ?? null;
        $aulaId = $validated['aula_id'] ?? null;
        $assignSubject = $request->string('source')->value() === 'asignaciones';

        if ($docenteId) {
            $canUseDocente = $assignSubject
                ? $service->canUseDocenteForSubject($horario, (int) $docenteId)
                : $service->canUseDocente($horario, (int) $docenteId);

            if (! $canUseDocente) {
                return $this->redirectWithConflict($request, $horario, 'El docente ya tiene una clase asignada en uno de los bloques de esa materia.');
            }
        }

        if ($aulaId) {
            $canUseAula = $assignSubject
                ? $service->canUseAulaForSubject($horario, (int) $aulaId)
                : $service->canUseAula($horario, (int) $aulaId);

            if (! $canUseAula) {
                return $this->redirectWithConflict($request, $horario, 'El aula ya esta ocupada en uno de los bloques de esa materia.');
            }
        }

        if (! $assignSubject && $service->hasGroupConflict($horario)) {
            return $this->redirectWithConflict($request, $horario, 'El grupo ya tiene otra materia en ese mismo bloque horario.');
        }

        $updatedBlocks = $assignSubject
            ? $service->updateSubjectAssignment($horario, $docenteId, $aulaId)
            : $this->updateSingleBlock($horario, $service, $docenteId, $aulaId);

        return redirect()
            ->route($this->redirectRoute($request), $this->redirectParameters($request, $horario))
            ->with('academico_status', "La programacion fue actualizada correctamente en {$updatedBlocks} bloque(s).");
    }

    private function redirectWithConflict(Request $request, Horario $horario, string $message): RedirectResponse
    {
        return redirect()
            ->route($this->redirectRoute($request), $this->redirectParameters($request, $horario))
            ->withErrors(["horario_{$horario->id}" => $message]);
    }

    private function redirectRoute(Request $request): string
    {
        return $request->string('source')->value() === 'asignaciones'
            ? 'asignaciones.index'
            : ($request->string('source')->value() === 'horarios' ? 'horarios.gestion' : 'grupos.index');
    }

    private function redirectParameters(Request $request, Horario $horario): array
    {
        if ($request->string('source')->value() === 'horarios') {
            return array_filter([
                'grupo' => $request->input('grupo_filtro'),
                'docente' => $request->input('docente_filtro'),
                'aula' => $request->input('aula_filtro'),
                'estado' => $request->input('estado_filtro'),
            ]);
        }

        if ($request->string('source')->value() !== 'asignaciones') {
            return [];
        }

        return array_filter([
            'grupo' => $horario->grupo_id,
            'estado' => $request->input('estado_filtro'),
        ]);
    }

    private function updateSingleBlock(Horario $horario, AcademicGroupProgrammingService $service, ?int $docenteId, ?int $aulaId): int
    {
        $horario->update([
            'docente_id' => $docenteId,
            'aula_id' => $aulaId,
            'estado' => $docenteId && $aulaId ? 'COMPLETO' : 'PENDIENTE',
        ]);

        $service->syncGroupState($horario->grupo);

        return 1;
    }
}
