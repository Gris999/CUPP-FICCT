<?php

return [
    'role_navigation' => [
        'administrador' => [
            [
                'key' => 'auth',
                'label' => 'Autenticacion y Administracion',
                'icon' => 'shield',
                'items' => [
                    ['label' => 'Gestionar perfil', 'route' => 'perfil.index', 'enabled' => true],
                    ['label' => 'Gestionar usuarios y roles', 'route' => 'usuarios.index', 'enabled' => true],
                    ['label' => 'Importar usuarios por lote', 'enabled' => false],
                ],
            ],
            [
                'key' => 'inscripcion',
                'label' => 'Inscripcion y Pagos',
                'icon' => 'document',
                'items' => [
                    ['label' => 'Gestion de postulantes', 'route' => 'postulantes.index', 'enabled' => true],
                    ['label' => 'Verificar requisitos', 'route' => 'requisitos.verificacion', 'enabled' => true],
                    ['label' => 'Verificar pagos', 'route' => 'pagos.verificacion', 'enabled' => true],
                    ['label' => 'Finalizar inscripcion', 'enabled' => false],
                ],
            ],
            [
                'key' => 'academico',
                'label' => 'Gestion Academica, Docentes y Grupos',
                'icon' => 'graduation',
                'items' => [
                    ['label' => 'Configuracion academica', 'route' => 'academico.configuracion', 'enabled' => true],
                    ['label' => 'Gestionar docentes', 'route' => 'docentes.index', 'enabled' => true],
                    ['label' => 'Gestionar grupos', 'route' => 'grupos.index', 'enabled' => true],
                    ['label' => 'Asignar docentes', 'route' => 'asignaciones.index', 'enabled' => true],
                    ['label' => 'Gestionar horarios', 'route' => 'horarios.gestion', 'enabled' => true],
                    ['label' => 'Consultar carga academica', 'route' => 'carga-academica.index', 'enabled' => true],
                ],
            ],
            [
                'key' => 'evaluacion',
                'label' => 'Evaluacion y Admision',
                'icon' => 'clipboard',
                'items' => [
                    ['label' => 'Registrar asistencia', 'route' => 'asistencias.index', 'enabled' => true],
                    ['label' => 'Registrar notas', 'route' => 'notas.index', 'enabled' => true],
                    ['label' => 'Cerrar notas', 'route' => 'notas.cierre', 'enabled' => true],
                    ['label' => 'Resultados academicos', 'enabled' => false],
                    ['label' => 'Admision por cupos', 'enabled' => false],
                ],
            ],
            [
                'key' => 'reportes',
                'label' => 'Resultados, Reportes y Auditoria',
                'icon' => 'chart',
                'items' => [
                    ['label' => 'Publicar resultados', 'enabled' => false],
                    ['label' => 'Consultar resultado final', 'enabled' => false],
                    ['label' => 'Reportes', 'enabled' => false],
                    ['label' => 'Bitacora', 'enabled' => false],
                ],
            ],
        ],
        'coordinador-academico' => [
            [
                'key' => 'auth',
                'label' => 'Autenticacion y Administracion',
                'icon' => 'shield',
                'items' => [
                    ['label' => 'Gestionar perfil', 'route' => 'perfil.index', 'enabled' => true],
                ],
            ],
            [
                'key' => 'inscripcion',
                'label' => 'Inscripcion y Pagos',
                'icon' => 'document',
                'items' => [
                    ['label' => 'Gestion de postulantes', 'route' => 'postulantes.index', 'enabled' => true],
                    ['label' => 'Verificar requisitos', 'route' => 'requisitos.verificacion', 'enabled' => true],
                    ['label' => 'Verificar pagos', 'route' => 'pagos.verificacion', 'enabled' => true],
                    ['label' => 'Finalizar inscripcion', 'enabled' => false],
                ],
            ],
            [
                'key' => 'academico',
                'label' => 'Gestion Academica, Docentes y Grupos',
                'icon' => 'graduation',
                'items' => [
                    ['label' => 'Configuracion academica', 'route' => 'academico.configuracion', 'enabled' => true],
                    ['label' => 'Gestionar docentes', 'route' => 'docentes.index', 'enabled' => true],
                    ['label' => 'Gestionar grupos', 'route' => 'grupos.index', 'enabled' => true],
                    ['label' => 'Asignar docentes', 'route' => 'asignaciones.index', 'enabled' => true],
                    ['label' => 'Horarios', 'route' => 'horarios.gestion', 'enabled' => true],
                    ['label' => 'Carga academica', 'route' => 'carga-academica.index', 'enabled' => true],
                ],
            ],
            [
                'key' => 'evaluacion',
                'label' => 'Evaluacion y Admision',
                'icon' => 'clipboard',
                'items' => [
                    ['label' => 'Registrar asistencia', 'route' => 'asistencias.index', 'enabled' => true],
                    ['label' => 'Registrar notas', 'route' => 'notas.index', 'enabled' => true],
                    ['label' => 'Cerrar notas', 'route' => 'notas.cierre', 'enabled' => true],
                    ['label' => 'Admision por cupos', 'enabled' => false],
                    ['label' => 'Resultados academicos', 'enabled' => false],
                ],
            ],
            [
                'key' => 'reportes',
                'label' => 'Resultados, Reportes y Auditoria',
                'icon' => 'chart',
                'items' => [
                    ['label' => 'Publicar resultados', 'enabled' => false],
                    ['label' => 'Reportes', 'enabled' => false],
                    ['label' => 'Bitacora', 'enabled' => false],
                ],
            ],
        ],
        'autoridad-academica' => [
            [
                'key' => 'auth',
                'label' => 'Autenticacion y Administracion',
                'icon' => 'shield',
                'items' => [
                    ['label' => 'Gestionar perfil', 'route' => 'perfil.index', 'enabled' => true],
                ],
            ],
            [
                'key' => 'evaluacion',
                'label' => 'Evaluacion y Admision',
                'icon' => 'clipboard',
                'items' => [
                    ['label' => 'Resultados academicos', 'enabled' => false],
                    ['label' => 'Admision por cupos', 'enabled' => false],
                ],
            ],
            [
                'key' => 'reportes',
                'label' => 'Resultados, Reportes y Auditoria',
                'icon' => 'chart',
                'items' => [
                    ['label' => 'Reportes gerenciales', 'enabled' => false],
                    ['label' => 'Publicar resultados', 'enabled' => false],
                    ['label' => 'Consultar resultado final', 'enabled' => false],
                    ['label' => 'Bitacora', 'enabled' => false],
                ],
            ],
        ],
        'docente' => [
            [
                'key' => 'auth',
                'label' => 'Autenticacion y Administracion',
                'icon' => 'shield',
                'items' => [
                    ['label' => 'Gestionar perfil', 'route' => 'perfil.index', 'enabled' => true],
                ],
            ],
            [
                'key' => 'academico',
                'label' => 'Gestion Academica, Docentes y Grupos',
                'icon' => 'graduation',
                'items' => [
                    ['label' => 'Consultar carga academica', 'route' => 'carga-academica.index', 'enabled' => true],
                ],
            ],
            [
                'key' => 'evaluacion',
                'label' => 'Evaluacion y Admision',
                'icon' => 'clipboard',
                'items' => [
                    ['label' => 'Registrar asistencia', 'route' => 'asistencias.index', 'enabled' => true],
                    ['label' => 'Registrar notas', 'route' => 'notas.index', 'enabled' => true],
                ],
            ],
        ],
        'postulante' => [
            [
                'key' => 'auth',
                'label' => 'Autenticacion y Administracion',
                'icon' => 'shield',
                'items' => [
                    ['label' => 'Gestionar perfil', 'route' => 'perfil.index', 'enabled' => true],
                ],
            ],
            [
                'key' => 'inscripcion',
                'label' => 'Inscripcion y Pagos',
                'icon' => 'document',
                'items' => [
                    ['label' => 'Mi inscripcion', 'route' => 'inscripcion.index', 'enabled' => true],
                    ['label' => 'Mis documentos', 'route' => 'requisitos.index', 'enabled' => true, 'states' => ['INSCRIPCION_ENVIADA', 'DOCUMENTOS_APROBADOS', 'INSCRIPCION_FINALIZADA', 'GRUPO_ASIGNADO', 'EVALUACION_EN_CURSO', 'RESULTADO_PUBLICADO']],
                    ['label' => 'Pago de inscripcion', 'route' => 'pagos.index', 'enabled' => true, 'states' => ['DOCUMENTOS_APROBADOS', 'INSCRIPCION_FINALIZADA', 'GRUPO_ASIGNADO', 'EVALUACION_EN_CURSO', 'RESULTADO_PUBLICADO']],
                    ['label' => 'Estado de inscripcion', 'route' => 'inscripcion.estado', 'enabled' => true],
                ],
            ],
            [
                'key' => 'academico',
                'label' => 'Gestion Academica, Docentes y Grupos',
                'icon' => 'graduation',
                'items' => [
                    ['label' => 'Mi grupo', 'route' => 'grupos.index', 'enabled' => true, 'states' => ['INSCRIPCION_FINALIZADA', 'GRUPO_ASIGNADO', 'EVALUACION_EN_CURSO', 'RESULTADO_PUBLICADO']],
                    ['label' => 'Mi horario', 'route' => 'horarios.index', 'enabled' => true, 'states' => ['INSCRIPCION_FINALIZADA', 'GRUPO_ASIGNADO', 'EVALUACION_EN_CURSO', 'RESULTADO_PUBLICADO']],
                    ['label' => 'Mis materias', 'route' => 'carga-academica.index', 'enabled' => true, 'states' => ['INSCRIPCION_FINALIZADA', 'GRUPO_ASIGNADO', 'EVALUACION_EN_CURSO', 'RESULTADO_PUBLICADO']],
                ],
            ],
        ],
    ],
];
