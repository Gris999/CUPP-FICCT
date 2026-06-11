<?php

namespace App\Support;

use App\Models\Aula;
use App\Models\Docente;
use App\Models\Grupo;
use App\Models\Horario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class AcademicGroupProgrammingService
{
    public function programGroup(Grupo $grupo): array
    {
        $assigned = 0;
        $pending = 0;

        $grupo->loadMissing('horarios.materia');

        foreach ($grupo->horarios->sortBy(['dia', 'hora_inicio']) as $horario) {
            $docente = $horario->docente ?: $this->availableDocente($horario);
            $aula = $horario->aula ?: $this->availableAula($horario);

            if (! $docente || ! $aula) {
                $pending++;
                continue;
            }

            $horario->update([
                'docente_id' => $docente->id,
                'aula_id' => $aula->id,
                'estado' => 'COMPLETO',
            ]);

            $assigned++;
        }

        $this->syncGroupState($grupo->fresh());

        return [
            'bloques_programados' => $assigned,
            'bloques_pendientes' => $pending,
        ];
    }

    public function canUseDocente(Horario $horario, int $docenteId): bool
    {
        return ! Horario::query()
            ->whereKeyNot($horario->id)
            ->where('docente_id', $docenteId)
            ->where('dia', $horario->dia)
            ->where('hora_inicio', '<', $horario->hora_fin)
            ->where('hora_fin', '>', $horario->hora_inicio)
            ->exists();
    }

    public function canUseAula(Horario $horario, int $aulaId): bool
    {
        return ! Horario::query()
            ->whereKeyNot($horario->id)
            ->where('aula_id', $aulaId)
            ->where('dia', $horario->dia)
            ->where('hora_inicio', '<', $horario->hora_fin)
            ->where('hora_fin', '>', $horario->hora_inicio)
            ->exists();
    }

    public function hasGroupConflict(Horario $horario): bool
    {
        return Horario::query()
            ->whereKeyNot($horario->id)
            ->where('grupo_id', $horario->grupo_id)
            ->where('dia', $horario->dia)
            ->where('hora_inicio', '<', $horario->hora_fin)
            ->where('hora_fin', '>', $horario->hora_inicio)
            ->exists();
    }

    public function canUseDocenteForSubject(Horario $reference, int $docenteId): bool
    {
        return $this->subjectBlocks($reference)
            ->every(fn (Horario $block) => $this->canUseDocente($block, $docenteId));
    }

    public function canUseAulaForSubject(Horario $reference, int $aulaId): bool
    {
        return $this->subjectBlocks($reference)
            ->every(fn (Horario $block) => $this->canUseAula($block, $aulaId));
    }

    public function updateSubjectAssignment(Horario $reference, ?int $docenteId, ?int $aulaId): int
    {
        $blocks = $this->subjectBlocks($reference);

        Horario::query()
            ->whereIn('id', $blocks->pluck('id'))
            ->update([
                'docente_id' => $docenteId,
                'aula_id' => $aulaId,
                'estado' => $docenteId && $aulaId ? 'COMPLETO' : 'PENDIENTE',
            ]);

        $this->syncGroupState($reference->grupo);

        return $blocks->count();
    }

    public function syncGroupState(Grupo $grupo): void
    {
        $grupo->update([
            'estado' => $grupo->horarios()
                ->where(function ($query) {
                    $query->whereNull('docente_id')->orWhereNull('aula_id');
                })
                ->exists()
                    ? 'PENDIENTE_PROGRAMACION'
                    : 'PROGRAMADO',
        ]);
    }

    private function availableDocente(Horario $horario): ?Docente
    {
        $materia = Str::lower($horario->materia?->nombre ?? '');

        return Docente::query()
            ->with('user')
            ->where('estado', 'HABILITADO')
            ->when($materia !== '', fn ($query) => $query->whereRaw('lower(especialidad) like ?', ["%{$materia}%"]))
            ->orderBy('codigo_docente')
            ->get()
            ->first(fn (Docente $docente) => $this->canUseDocente($horario, $docente->id));
    }

    private function availableAula(Horario $horario): ?Aula
    {
        return Aula::query()
            ->activas()
            ->orderBy('piso')
            ->orderBy('codigo')
            ->get()
            ->first(fn (Aula $aula) => $this->canUseAula($horario, $aula->id));
    }

    private function subjectBlocks(Horario $reference): Collection
    {
        return Horario::query()
            ->where('grupo_id', $reference->grupo_id)
            ->where('materia_id', $reference->materia_id)
            ->orderByRaw("CASE dia WHEN 'LUNES' THEN 1 WHEN 'MARTES' THEN 2 WHEN 'MIERCOLES' THEN 3 WHEN 'JUEVES' THEN 4 WHEN 'VIERNES' THEN 5 ELSE 9 END")
            ->orderBy('hora_inicio')
            ->get();
    }
}
