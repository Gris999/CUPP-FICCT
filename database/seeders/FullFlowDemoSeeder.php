<?php

namespace Database\Seeders;

use App\Models\Admision;
use App\Models\Asistencia;
use App\Models\Bitacora;
use App\Models\Carrera;
use App\Models\CierreNota;
use App\Models\CupoCarrera;
use App\Models\Docente;
use App\Models\DocumentoPostulante;
use App\Models\DocumentoRequisito;
use App\Models\GestionAcademica;
use App\Models\Grupo;
use App\Models\Horario;
use App\Models\ImportacionUsuario;
use App\Models\Inscripcion;
use App\Models\Nota;
use App\Models\Pago;
use App\Models\Postulante;
use App\Models\PublicacionResultado;
use App\Models\ResultadoAcademico;
use App\Models\Rol;
use App\Models\User;
use App\Support\AcademicGroupGenerationService;
use App\Support\AcademicGroupProgrammingService;
use App\Support\AcademicResultsCalculationService;
use App\Support\AdmissionQuotaAssignmentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class FullFlowDemoSeeder extends Seeder
{
    private const PASSWORD = 'DemoCup123!';

    public function run(): void
    {
        $this->call([
            GestionAcademicaSeeder::class,
            MateriasSeeder::class,
            AulasSeeder::class,
            TurnosSeeder::class,
            PlantillaHorariosSeeder::class,
        ]);

        $this->ensureRoles();

        $admin = $this->user('Admin', 'Demo', 'admin.demo@cupficct.test', 'Administrador', 'ADM-DEMO');
        $coordinador = $this->user('Claudia', 'Coordinadora', 'coordinador.demo@cupficct.test', 'Coordinador Academico', 'COO-DEMO');
        $this->user('Ruben', 'Autoridad', 'autoridad.demo@cupficct.test', 'Autoridad Academica', 'AUT-DEMO');

        $this->ensureTeachers();
        $gestion = GestionAcademica::query()->activa()->firstOrFail();
        $this->ensureApplicantUniverse();

        app(AcademicGroupGenerationService::class)->generate();

        $this->programAllGroups($gestion);
        $this->seedDocumentsAndPayments($admin);
        $this->seedAttendance($admin);
        $this->seedGrades($admin);
        $this->closeGrades($gestion, $coordinador);

        app(AcademicResultsCalculationService::class)->calculate($gestion->fresh('grupos.postulantes.postulante.user', 'grupos.horarios.materia'), $coordinador);

        $this->seedQuotas($gestion);
        app(AdmissionQuotaAssignmentService::class)->assign($gestion, $coordinador);
        $this->publishResults($gestion, $coordinador);
        $this->seedImportationAndAudit($gestion, $admin);
    }

    private function ensureRoles(): void
    {
        foreach (['Administrador', 'Coordinador Academico', 'Autoridad Academica', 'Postulante', 'Docente'] as $nombre) {
            Rol::updateOrCreate(
                ['nombre' => $nombre],
                ['descripcion' => "Rol {$nombre}", 'activo' => true]
            );
        }
    }

    private function user(string $name, string $apellidos, string $email, string $rolNombre, string $documento): User
    {
        $rol = Rol::query()->where('nombre', $rolNombre)->firstOrFail();

        return User::updateOrCreate(
            ['email' => $email],
            [
                'rol_id' => $rol->id,
                'name' => $name,
                'apellidos' => $apellidos,
                'telefono' => '+5917000'.str_pad((string) abs(crc32($email) % 10000), 4, '0', STR_PAD_LEFT),
                'documento_identidad' => $documento,
                'direccion' => 'Campus FICCT',
                'activo' => true,
                'password' => Hash::make(self::PASSWORD),
            ]
        );
    }

    private function ensureTeachers(): void
    {
        $subjects = ['Matematica', 'Fisica', 'Ingles', 'Computacion'];

        foreach ($subjects as $subject) {
            for ($index = 1; $index <= 6; $index++) {
                $email = Str::slug($subject).".docente{$index}@cupficct.test";
                $user = $this->user($subject, "Docente {$index}", $email, 'Docente', strtoupper(substr($subject, 0, 3))."-DOC-{$index}");

                Docente::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'codigo_docente' => strtoupper(substr($subject, 0, 3)).'-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                        'especialidad' => $subject,
                        'estado' => 'HABILITADO',
                        'observaciones' => 'Docente demo para flujo completo.',
                    ]
                );
            }
        }
    }

    private function ensureApplicantUniverse(): void
    {
        $turnos = ['MANANA', 'TARDE', 'NOCHE'];

        for ($index = 1; $index <= 70; $index++) {
            $email = 'demo.postulante'.str_pad((string) $index, 2, '0', STR_PAD_LEFT).'@cupficct.test';
            $user = $this->user('Demo Postulante', str_pad((string) $index, 2, '0', STR_PAD_LEFT), $email, 'Postulante', 'PST-DEMO-'.$index);

            $postulante = Postulante::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'codigo_postulante' => 'PST-DEMO-'.str_pad((string) $index, 5, '0', STR_PAD_LEFT),
                    'estado_postulacion' => 'INSCRIPCION_FINALIZADA',
                    'estado_inscripcion' => 'APROBADA',
                    'estado_documentos' => 'APROBADO',
                    'estado_pago' => 'APROBADO',
                    'estado_resultado' => 'NO_DISPONIBLE',
                    'estado_grupo' => 'NO_ASIGNADO',
                    'estado_evaluacion' => 'NO_HABILITADA',
                    'observaciones' => 'Postulante demo para probar flujo completo.',
                ]
            );

            Inscripcion::updateOrCreate(
                ['postulante_id' => $postulante->id],
                [
                    'codigo_inscripcion' => 'INS-DEMO-'.str_pad((string) $index, 5, '0', STR_PAD_LEFT),
                    'estado' => 'APROBADA',
                    'colegio_procedencia' => 'Colegio Demo',
                    'ciudad_procedencia' => 'Santa Cruz',
                    'turno_preferido' => $turnos[($index - 1) % count($turnos)],
                    'carrera_primera_opcion_id' => (($index - 1) % 4) + 1,
                    'carrera_segunda_opcion_id' => ($index % 4) + 1,
                    'confirmo_datos' => true,
                    'fecha_envio' => now()->subDays(20),
                    'observaciones' => '',
                ]
            );
        }
    }

    private function programAllGroups(GestionAcademica $gestion): void
    {
        foreach (Grupo::query()->where('gestion_academica_id', $gestion->id)->get() as $grupo) {
            app(AcademicGroupProgrammingService::class)->programGroup($grupo);
        }

        $aulaIds = \App\Models\Aula::query()->pluck('id')->values();

        foreach (Horario::query()->with('materia')->whereHas('grupo', fn ($q) => $q->where('gestion_academica_id', $gestion->id))->get() as $offset => $horario) {
            $docente = Docente::query()
                ->where('especialidad', $horario->materia?->nombre)
                ->orderBy('codigo_docente')
                ->skip($offset % 6)
                ->first();

            $horario->update([
                'docente_id' => $horario->docente_id ?: $docente?->id,
                'aula_id' => $horario->aula_id ?: ($aulaIds[$offset % max(1, $aulaIds->count())] ?? null),
                'estado' => 'COMPLETO',
            ]);
        }

        Grupo::query()->where('gestion_academica_id', $gestion->id)->update(['estado' => 'PROGRAMADO']);
    }

    private function seedDocumentsAndPayments(User $admin): void
    {
        $requisitos = DocumentoRequisito::query()->where('activo', true)->get();

        foreach (Postulante::query()->whereHas('inscripcion')->with('inscripcion')->get() as $postulante) {
            foreach ($requisitos as $requisito) {
                DocumentoPostulante::updateOrCreate(
                    ['postulante_id' => $postulante->id, 'documento_requisito_id' => $requisito->id],
                    [
                        'archivo' => "demo/documentos/{$postulante->codigo_postulante}-{$requisito->slug}.pdf",
                        'estado' => 'APROBADO',
                        'observacion' => 'Documento demo aprobado.',
                        'fecha_envio' => now()->subDays(18),
                    ]
                );
            }

            Pago::updateOrCreate(
                ['postulante_id' => $postulante->id, 'inscripcion_id' => $postulante->inscripcion?->id],
                [
                    'metodo_pago' => 'CAJA',
                    'estado' => 'APROBADO',
                    'monto' => 350,
                    'moneda' => 'BOB',
                    'fecha_pago' => now()->subDays(15)->toDateString(),
                    'numero_transaccion' => 'PAGO-'.$postulante->codigo_postulante,
                    'referencia_externa' => '',
                    'archivo_comprobante' => 'demo/pagos/'.$postulante->codigo_postulante.'.pdf',
                    'observacion_postulante' => 'Pago demo.',
                    'observacion_revision' => 'Pago aprobado por demo.',
                    'fecha_envio' => now()->subDays(15),
                    'fecha_revision' => now()->subDays(14),
                    'revisado_por' => $admin->id,
                ]
            );
        }
    }

    private function seedAttendance(User $admin): void
    {
        foreach (Horario::query()->with('grupo.postulantes')->whereNotNull('docente_id')->get() as $horario) {
            $fecha = now()->startOfWeek()->addDays(match ($horario->dia) {
                'MARTES' => 1,
                'MIERCOLES' => 2,
                'JUEVES' => 3,
                'VIERNES' => 4,
                'SABADO' => 5,
                default => 0,
            })->startOfDay()->toDateTimeString();

            foreach ($horario->grupo?->postulantes ?? [] as $index => $asignacion) {
                Asistencia::updateOrCreate(
                    ['horario_id' => $horario->id, 'postulante_id' => $asignacion->postulante_id, 'fecha' => $fecha],
                    [
                        'registrado_por' => $horario->docente?->user_id ?: $admin->id,
                        'estado' => $index % 13 === 0 ? 'ATRASO' : 'PRESENTE',
                        'observacion' => 'Asistencia demo.',
                    ]
                );
            }
        }
    }

    private function seedGrades(User $admin): void
    {
        $types = ['PARCIAL_1', 'PARCIAL_2', 'FINAL'];

        foreach (Grupo::query()->with(['postulantes.postulante', 'horarios.materia', 'horarios.docente'])->get() as $grupo) {
            $subjects = $grupo->horarios->groupBy('materia_id');

            foreach ($subjects as $materiaId => $blocks) {
                $horario = $blocks->first();

                foreach ($grupo->postulantes as $index => $asignacion) {
                    foreach ($types as $typeIndex => $type) {
                        $base = 96 - ($index * 2);
                        $grade = max(35, min(100, $base - ($typeIndex * 4) + ((int) $materiaId % 5)));

                        Nota::updateOrCreate(
                            [
                                'grupo_id' => $grupo->id,
                                'materia_id' => $materiaId,
                                'postulante_id' => $asignacion->postulante_id,
                                'tipo_evaluacion' => $type,
                            ],
                            [
                                'horario_id' => $horario?->id,
                                'registrado_por' => $horario?->docente?->user_id ?: $admin->id,
                                'fecha_evaluacion' => now()->subDays(8 - $typeIndex)->toDateString(),
                                'nota' => $grade,
                                'observacion' => 'Nota demo '.$type,
                                'estado' => 'REGISTRADA',
                            ]
                        );
                    }
                }
            }
        }
    }

    private function closeGrades(GestionAcademica $gestion, User $coordinador): void
    {
        $totalPostulantes = $gestion->grupos()->withCount('postulantes')->get()->sum('postulantes_count');
        $totalNotas = Nota::query()->whereIn('grupo_id', $gestion->grupos()->pluck('id'))->count();

        CierreNota::updateOrCreate(
            ['gestion_academica_id' => $gestion->id, 'estado' => 'CERRADO'],
            [
                'horario_id' => null,
                'tipo_evaluacion' => 'ACTA_GLOBAL',
                'cerrado_por' => $coordinador->id,
                'fecha_cierre' => now()->subDays(2),
                'observacion' => 'Acta cerrada por seeder demo.',
                'total_postulantes' => $totalPostulantes,
                'total_registros_esperados' => $totalNotas,
                'total_registros_completos' => $totalNotas,
            ]
        );
    }

    private function seedQuotas(GestionAcademica $gestion): void
    {
        foreach (Carrera::query()->orderBy('id')->get() as $index => $carrera) {
            CupoCarrera::updateOrCreate(
                ['gestion_academica_id' => $gestion->id, 'carrera_id' => $carrera->id],
                ['cupos_habilitados' => 7 + $index, 'cupos_ocupados' => 0, 'observacion' => 'Cupos demo.']
            );
        }
    }

    private function publishResults(GestionAcademica $gestion, User $coordinador): void
    {
        $admisiones = Admision::query()->where('gestion_academica_id', $gestion->id)->get();

        PublicacionResultado::updateOrCreate(
            ['gestion_academica_id' => $gestion->id, 'estado' => 'PUBLICADO'],
            [
                'publicado_por' => $coordinador->id,
                'fecha_publicacion' => now(),
                'observacion' => 'Publicacion demo de resultados.',
                'total_resultados' => $admisiones->count(),
                'total_admitidos' => $admisiones->where('estado_admision', 'ADMITIDO')->count(),
                'total_aprobados_sin_cupo' => $admisiones->where('estado_admision', 'APROBADO_SIN_CUPO')->count(),
                'total_reprobados' => $admisiones->where('estado_admision', 'REPROBADO')->count(),
            ]
        );

        Postulante::query()
            ->whereIn('id', $admisiones->pluck('postulante_id'))
            ->update(['estado_postulacion' => 'RESULTADO_PUBLICADO']);
    }

    private function seedImportationAndAudit(GestionAcademica $gestion, User $admin): void
    {
        $importacion = ImportacionUsuario::updateOrCreate(
            ['archivo_nombre' => 'usuarios-demo.xlsx'],
            [
                'gestion_academica_id' => $gestion->id,
                'subido_por' => $admin->id,
                'archivo_ruta' => 'importaciones/usuarios/usuarios-demo.xlsx',
                'formato' => 'xlsx',
                'estado' => 'PROCESADO',
                'total_filas' => 3,
                'total_validas' => 3,
                'total_creadas' => 2,
                'total_omitidas' => 1,
                'total_errores' => 0,
                'fecha_procesamiento' => now(),
                'resumen_error' => null,
            ]
        );

        $importacion->detalles()->delete();
        foreach ([
            ['fila' => 2, 'email' => 'matematica.docente1@cupficct.test', 'rol' => 'Docente', 'estado' => 'OMITIDO', 'mensaje' => 'El correo ya existe.'],
            ['fila' => 3, 'email' => 'demo.nuevo1@cupficct.test', 'rol' => 'Coordinador Academico', 'estado' => 'CREADO', 'mensaje' => 'Usuario creado correctamente.'],
            ['fila' => 4, 'email' => 'demo.nuevo2@cupficct.test', 'rol' => 'Autoridad Academica', 'estado' => 'CREADO', 'mensaje' => 'Usuario creado correctamente.'],
        ] as $detail) {
            $importacion->detalles()->create($detail + ['datos' => $detail]);
        }

        foreach ([
            ['INICIAR_SESION', 'Autenticacion y Administracion', 'Inicio de sesion demo.'],
            ['GENERAR_GRUPOS', 'Gestion Academica, Docentes y Grupos', 'Grupos demo generados.'],
            ['REGISTRAR_NOTAS', 'Evaluacion y Admision', 'Notas demo registradas.'],
            ['CERRAR_ACTA_NOTAS', 'Evaluacion y Admision', 'Acta demo cerrada.'],
            ['CALCULAR_RESULTADOS', 'Evaluacion y Admision', 'Resultados demo calculados.'],
            ['EJECUTAR_ADMISION_CUPOS', 'Evaluacion y Admision', 'Admision demo ejecutada.'],
            ['PUBLICAR_RESULTADOS', 'Resultados, Reportes y Auditoria', 'Resultados demo publicados.'],
            ['IMPORTAR_USUARIOS', 'Autenticacion y Administracion', 'Importacion demo registrada.'],
        ] as [$accion, $modulo, $descripcion]) {
            Bitacora::create([
                'user_id' => $admin->id,
                'rol_nombre' => $admin->rol?->nombre,
                'accion' => $accion,
                'modulo' => $modulo,
                'descripcion' => $descripcion,
                'fecha_accion' => now(),
                'metadata' => ['demo' => true],
            ]);
        }
    }
}
