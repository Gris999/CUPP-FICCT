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
                    ['label' => 'Importar usuarios por lote', 'route' => 'usuarios.importar', 'enabled' => true],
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
                    ['label' => 'Resultados academicos', 'route' => 'resultados-academicos.index', 'enabled' => true],
                    ['label' => 'Admision por cupos', 'route' => 'admision-cupos.index', 'enabled' => true],
                ],
            ],
            [
                'key' => 'reportes',
                'label' => 'Resultados, Reportes y Auditoria',
                'icon' => 'chart',
                'items' => [
                    ['label' => 'Publicar resultados', 'route' => 'publicar-resultados.index', 'enabled' => true],
                    ['label' => 'Consultar resultado final', 'route' => 'resultado-final.index', 'enabled' => true],
                    ['label' => 'Reportes', 'route' => 'reportes.index', 'enabled' => true],
                    ['label' => 'Bitacora', 'route' => 'bitacora.index', 'enabled' => true],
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
                    ['label' => 'Admision por cupos', 'route' => 'admision-cupos.index', 'enabled' => true],
                    ['label' => 'Resultados academicos', 'route' => 'resultados-academicos.index', 'enabled' => true],
                ],
            ],
            [
                'key' => 'reportes',
                'label' => 'Resultados, Reportes y Auditoria',
                'icon' => 'chart',
                'items' => [
                    ['label' => 'Publicar resultados', 'route' => 'publicar-resultados.index', 'enabled' => true],
                    ['label' => 'Reportes', 'route' => 'reportes.index', 'enabled' => true],
                    ['label' => 'Bitacora', 'route' => 'bitacora.index', 'enabled' => true],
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
                    ['label' => 'Resultados academicos', 'route' => 'resultados-academicos.index', 'enabled' => true],
                    ['label' => 'Admision por cupos', 'route' => 'admision-cupos.index', 'enabled' => true],
                ],
            ],
            [
                'key' => 'reportes',
                'label' => 'Resultados, Reportes y Auditoria',
                'icon' => 'chart',
                'items' => [
                    ['label' => 'Reportes gerenciales', 'route' => 'reportes.index', 'enabled' => true],
                    ['label' => 'Publicar resultados', 'route' => 'publicar-resultados.index', 'enabled' => true],
                    ['label' => 'Consultar resultado final', 'route' => 'resultado-final.index', 'enabled' => true],
                    ['label' => 'Bitacora', 'route' => 'bitacora.index', 'enabled' => true],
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
            [
                'key' => 'reportes',
                'label' => 'Resultados, Reportes y Auditoria',
                'icon' => 'chart',
                'items' => [
                    ['label' => 'Reportes', 'route' => 'reportes.index', 'enabled' => true],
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
            [
                'key' => 'reportes',
                'label' => 'Resultados, Reportes y Auditoria',
                'icon' => 'chart',
                'items' => [
                    ['label' => 'Consultar resultado final', 'route' => 'resultado-final.index', 'enabled' => true, 'states' => ['RESULTADO_PUBLICADO']],
                ],
            ],
        ],
    ],
];
