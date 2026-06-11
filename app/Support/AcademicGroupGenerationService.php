<?php

namespace App\Support;

use App\Models\GestionAcademica;
use App\Models\Grupo;
use App\Models\GrupoPostulante;
use App\Models\Postulante;
use App\Models\Turno;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AcademicGroupGenerationService
{
    public function generate(): array
    {
        return DB::transaction(function () {
            $gestion = GestionAcademica::query()->activa()->firstOrFail();
            $turnos = Turno::query()->activos()->orderBy('orden')->get();
            $postulantes = $this->postulantesSinGrupo();
            $capacidad = max(1, (int) $gestion->capacidad_maxima_grupo);

            $createdGroups = 0;
            $assignedPostulantes = 0;
            $availableGroups = $this->availableGroups($gestion)->values();
            $availableSlots = $availableGroups->sum(fn (Grupo $grupo) => max(0, $grupo->capacidad_maxima - $grupo->cantidad_postulantes));
            $groupsToCreate = (int) ceil(max(0, $postulantes->count() - $availableSlots) / $capacidad);
            $newGroupTurnos = $this->resolveGroupTurnos($postulantes, $turnos, $groupsToCreate, $capacidad);

            foreach ($newGroupTurnos as $turno) {
                $availableGroups->push($this->createGroup($gestion, $turno));
                $createdGroups++;
            }

            foreach ($postulantes as $postulante) {
                $grupo = $this->resolveGroupForPostulante($postulante, $availableGroups, $turnos);

                if ($grupo) {
                    GrupoPostulante::create([
                        'grupo_id' => $grupo->id,
                        'postulante_id' => $postulante->id,
                        'fecha_asignacion' => now(),
                        'estado' => 'ASIGNADO',
                    ]);

                    $grupo->cantidad_postulantes++;
                    $grupo->save();
                    $postulante->update([
                        'estado_grupo' => 'ASIGNADO',
                        'estado_postulacion' => 'GRUPO_ASIGNADO',
                    ]);

                    $assignedPostulantes++;
                }
            }

            return [
                'gestion' => $gestion,
                'postulantes_evaluados' => $postulantes->count(),
                'postulantes_asignados' => $assignedPostulantes,
                'grupos_creados' => $createdGroups,
            ];
        });
    }

    private function postulantesSinGrupo(): Collection
    {
        return Postulante::query()
            ->with('inscripcion')
            ->where('estado_postulacion', 'INSCRIPCION_FINALIZADA')
            ->whereDoesntHave('grupoAsignado')
            ->orderBy('id')
            ->get();
    }

    private function resolveGroupTurnos(Collection $postulantes, Collection $turnos, int $groupsToCreate, int $capacidad): Collection
    {
        if ($groupsToCreate <= 0) {
            return collect();
        }

        $counts = $turnos
            ->mapWithKeys(fn (Turno $turno) => [$turno->codigo => 0])
            ->all();

        foreach ($postulantes as $postulante) {
            $turno = $this->resolveTurno($postulante, $turnos);
            $counts[$turno->codigo]++;
        }

        return collect(range(1, $groupsToCreate))
            ->map(function () use (&$counts, $turnos, $capacidad) {
                $turno = $turnos
                    ->sortByDesc(fn (Turno $candidate) => $counts[$candidate->codigo] ?? 0)
                    ->firstOrFail();

                $counts[$turno->codigo] = max(0, ($counts[$turno->codigo] ?? 0) - $capacidad);

                return $turno;
            });
    }

    private function resolveTurno(Postulante $postulante, Collection $turnos): Turno
    {
        $preferido = $postulante->inscripcion?->turno_preferido;
        $turno = $turnos->firstWhere('codigo', $preferido);

        return $turno ?: $turnos->firstOrFail();
    }

    private function availableGroups(GestionAcademica $gestion): Collection
    {
        return Grupo::query()
            ->where('gestion_academica_id', $gestion->id)
            ->whereColumn('cantidad_postulantes', '<', 'capacidad_maxima')
            ->orderBy('id')
            ->get();
    }

    private function resolveGroupForPostulante(Postulante $postulante, Collection $groups, Collection $turnos): ?Grupo
    {
        $turno = $this->resolveTurno($postulante, $turnos);
        $preferredGroup = $groups->first(fn (Grupo $grupo) => $grupo->turno_id === $turno->id && $this->hasCapacity($grupo));

        return $preferredGroup
            ?: $groups->first(fn (Grupo $grupo) => $this->hasCapacity($grupo));
    }

    private function hasCapacity(Grupo $grupo): bool
    {
        return $grupo->cantidad_postulantes < $grupo->capacidad_maxima;
    }

    private function createGroup(GestionAcademica $gestion, Turno $turno): Grupo
    {
        $sequence = Grupo::query()
            ->where('gestion_academica_id', $gestion->id)
            ->where('turno_id', $turno->id)
            ->count() + 1;

        $codigo = $this->groupPrefix($turno).'-'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);

        $grupo = Grupo::create([
            'gestion_academica_id' => $gestion->id,
            'turno_id' => $turno->id,
            'codigo' => $codigo,
            'nombre' => 'Grupo '.$codigo,
            'capacidad_maxima' => $gestion->capacidad_maxima_grupo,
            'cantidad_postulantes' => 0,
            'estado' => 'PENDIENTE_PROGRAMACION',
        ]);

        $this->copyScheduleTemplate($grupo, $turno);

        return $grupo;
    }

    private function copyScheduleTemplate(Grupo $grupo, Turno $turno): void
    {
        foreach ($turno->plantillaHorarios()->orderBy('orden')->get() as $template) {
            $grupo->horarios()->create([
                'materia_id' => $template->materia_id,
                'docente_id' => null,
                'aula_id' => null,
                'dia' => $template->dia,
                'hora_inicio' => $template->hora_inicio,
                'hora_fin' => $template->hora_fin,
                'estado' => 'PENDIENTE',
            ]);
        }
    }

    private function groupPrefix(Turno $turno): string
    {
        return match ($turno->codigo) {
            'MANANA' => 'M',
            'TARDE' => 'T',
            'NOCHE' => 'N',
            default => strtoupper(substr($turno->codigo, 0, 1)),
        };
    }
}
