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
                    ['label' => 'Consultas por voz', 'route' => 'voice.index', 'enabled' => true],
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
                    ['label' => 'Configuracion academica', 'enabled' => false],
                    ['label' => 'Gestionar docentes', 'enabled' => false],
                    ['label' => 'Gestionar grupos', 'enabled' => false],
                    ['label' => 'Asignar docentes', 'enabled' => false],
                    ['label' => 'Gestionar horarios', 'enabled' => false],
                    ['label' => 'Consultar carga academica', 'enabled' => false],
                ],
            ],
            [
                'key' => 'evaluacion',
                'label' => 'Evaluacion y Admision',
                'icon' => 'clipboard',
                'items' => [
                    ['label' => 'Registrar asistencia', 'enabled' => false],
                    ['label' => 'Registrar notas', 'enabled' => false],
                    ['label' => 'Cerrar notas', 'enabled' => false],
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
                    ['label' => 'Consultas por voz', 'route' => 'voice.index', 'enabled' => true],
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
                    ['label' => 'Configuracion academica', 'enabled' => false],
                    ['label' => 'Gestionar docentes', 'enabled' => false],
                    ['label' => 'Gestionar grupos', 'enabled' => false],
                    ['label' => 'Asignar docentes', 'enabled' => false],
                    ['label' => 'Horarios', 'enabled' => false],
                    ['label' => 'Carga academica', 'enabled' => false],
                ],
            ],
            [
                'key' => 'evaluacion',
                'label' => 'Evaluacion y Admision',
                'icon' => 'clipboard',
                'items' => [
                    ['label' => 'Registrar asistencia', 'enabled' => false],
                    ['label' => 'Registrar notas', 'enabled' => false],
                    ['label' => 'Cerrar notas', 'enabled' => false],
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
                    ['label' => 'Pago de inscripcion', 'route' => 'pagos.index', 'enabled' => true, 'states' => ['DOCUMENTOS_APROBADOS']],
                    ['label' => 'Estado de inscripcion', 'route' => 'inscripcion.estado', 'enabled' => true],
                ],
            ],
        ],
    ],
];
