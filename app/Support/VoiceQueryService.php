<?php

namespace App\Support;

use App\Models\Admision;
use App\Models\Docente;
use App\Models\Grupo;
use App\Models\GrupoPostulante;
use App\Models\Nota;
use App\Models\Pago;
use App\Models\Postulante;

class VoiceQueryService
{
    /**
     * Ejecuta una consulta basada en el comando parseado.
     * Solo operaciones de LECTURA. Nunca INSERT/UPDATE/DELETE.
     *
     * @param  array{command: string, params: array<string, mixed>}  $parsed
     * @return array{success: bool, message: string, data: array, columns: array, command: string}
     */
    public static function execute(array $parsed): array
    {
        $command = $parsed['command'];
        $params = $parsed['params'] ?? [];

        return match ($command) {
            // ── POSTULANTES ──────────────────────────────────────
            'postulantes_todos'      => self::postulantesTodo(),
            'postulantes_aprobados'  => self::postulantesEstado('DOCUMENTOS_APROBADOS', 'aprobados'),
            'postulantes_reprobados' => self::postulantesReprobados(),
            'buscar_postulante_ci'   => self::buscarPostulanteCi($params['valor'] ?? ''),
            'buscar_postulante_nombre' => self::buscarPostulanteNombre($params['valor'] ?? ''),

            // ── PAGOS ────────────────────────────────────────────
            'pagos_pendientes'   => self::pagosEstado('ENVIADO', 'pendientes'),
            'pagos_confirmados'  => self::pagosEstado('VALIDADO', 'confirmados'),
            'pagos_rechazados'   => self::pagosEstado('RECHAZADO', 'rechazados'),

            // ── DOCENTES ─────────────────────────────────────────
            'docentes_habilitados'   => self::docentesTodos('habilitados'),
            'docentes_inhabilitados' => self::docentesTodos('inhabilitados'),
            'docentes_todos'         => self::docentesTodos('registrados'),

            // ── GRUPOS ───────────────────────────────────────────
            'grupos_academicos'  => self::gruposAcademicos(),
            'estudiantes_grupo'  => self::estudiantesGrupo($params['valor'] ?? ''),

            // ── NOTAS ────────────────────────────────────────────
            'notas_todos'        => self::notasTodos(),
            'notas_postulante'   => self::notasPostulante($params['valor'] ?? ''),
            'promedio_general'   => self::promedioGeneral(),

            // ── ADMISIÓN ─────────────────────────────────────────
            'admitidos'          => self::admitidos(),
            'aprobados_sin_cupo' => self::aprobadosSinCupo(),

            // ── REPORTES ─────────────────────────────────────────
            'reporte_postulantes' => self::reportePostulantes(),
            'reporte_pagos'       => self::reportePagos(),
            'reporte_admitidos'   => self::reporteAdmitidos(),

            // ── AYUDA ────────────────────────────────────────────
            'ayuda' => self::ayuda(),

            default => self::comandoDesconocido($params['texto_original'] ?? ''),
        };
    }

    // ═══════════════════════════════════════════════════════════════
    //  POSTULANTES
    // ═══════════════════════════════════════════════════════════════

    private static function postulantesTodo(): array
    {
        $postulantes = Postulante::with('user')
            ->latest()
            ->limit(50)
            ->get();

        $data = $postulantes->map(fn ($p) => [
            'Código'   => $p->codigo_postulante,
            'Nombre'   => $p->user?->name ?? '—',
            'Apellidos' => $p->user?->apellidos ?? '—',
            'CI'       => $p->user?->documento_identidad ?? '—',
            'Estado'   => self::humanizeEstado($p->estado_postulacion),
            'Email'    => $p->user?->email ?? '—',
        ])->toArray();

        $total = Postulante::count();

        return self::result(
            true,
            $total > 0
                ? "Se encontraron {$total} postulantes."
                : 'No se encontraron postulantes registrados.',
            $data,
            ['Código', 'Nombre', 'Apellidos', 'CI', 'Estado', 'Email'],
            'postulantes_todos'
        );
    }

    private static function postulantesEstado(string $estado, string $label): array
    {
        $postulantes = Postulante::where('estado_postulacion', $estado)
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();

        $data = $postulantes->map(fn ($p) => [
            'Código'   => $p->codigo_postulante,
            'Nombre'   => $p->user?->name ?? '—',
            'Apellidos' => $p->user?->apellidos ?? '—',
            'CI'       => $p->user?->documento_identidad ?? '—',
            'Email'    => $p->user?->email ?? '—',
        ])->toArray();

        $count = count($data);

        return self::result(
            true,
            $count > 0
                ? "Se encontraron {$count} postulantes {$label}."
                : "No se encontraron postulantes {$label}.",
            $data,
            ['Código', 'Nombre', 'Apellidos', 'CI', 'Email'],
            "postulantes_{$label}"
        );
    }

    private static function postulantesReprobados(): array
    {
        $postulantes = Postulante::whereIn('estado_postulacion', ['RECHAZADO', 'INSCRIPCION_RECHAZADA'])
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();

        $data = $postulantes->map(fn ($p) => [
            'Código'       => $p->codigo_postulante,
            'Nombre'       => $p->user?->name ?? '—',
            'Apellidos'    => $p->user?->apellidos ?? '—',
            'CI'           => $p->user?->documento_identidad ?? '—',
            'Estado'       => self::humanizeEstado($p->estado_postulacion),
            'Observaciones' => mb_substr($p->observaciones, 0, 60),
        ])->toArray();

        $count = count($data);

        return self::result(
            true,
            $count > 0
                ? "Se encontraron {$count} postulantes reprobados o rechazados."
                : 'No se encontraron postulantes reprobados.',
            $data,
            ['Código', 'Nombre', 'Apellidos', 'CI', 'Estado', 'Observaciones'],
            'postulantes_reprobados'
        );
    }

    private static function buscarPostulanteCi(string $valor): array
    {
        if (empty($valor)) {
            return self::result(false, 'Por favor indica el número de CI del postulante.', [], [], 'buscar_postulante_ci');
        }

        $valor = self::sanitizeSearchTerm($valor);

        $postulantes = Postulante::whereHas('user', function ($query) use ($valor) {
            $query->where('documento_identidad', 'like', "%{$valor}%");
        })
            ->with('user')
            ->limit(20)
            ->get();

        $data = $postulantes->map(fn ($p) => [
            'Código'   => $p->codigo_postulante,
            'Nombre'   => $p->user?->name ?? '—',
            'Apellidos' => $p->user?->apellidos ?? '—',
            'CI'       => $p->user?->documento_identidad ?? '—',
            'Estado'   => self::humanizeEstado($p->estado_postulacion),
            'Email'    => $p->user?->email ?? '—',
        ])->toArray();

        $count = count($data);

        return self::result(
            true,
            $count > 0
                ? "Se encontraron {$count} postulantes con CI similar a {$valor}."
                : "No se encontraron postulantes con CI {$valor}.",
            $data,
            ['Código', 'Nombre', 'Apellidos', 'CI', 'Estado', 'Email'],
            'buscar_postulante_ci'
        );
    }

    private static function buscarPostulanteNombre(string $valor): array
    {
        if (empty($valor)) {
            return self::result(false, 'Por favor indica el nombre del postulante.', [], [], 'buscar_postulante_nombre');
        }

        $valor = self::sanitizeSearchTerm($valor);

        $postulantes = Postulante::whereHas('user', function ($query) use ($valor) {
            $query->where('name', 'like', "%{$valor}%")
                ->orWhere('apellidos', 'like', "%{$valor}%");
        })
            ->with('user')
            ->limit(20)
            ->get();

        $data = $postulantes->map(fn ($p) => [
            'Código'   => $p->codigo_postulante,
            'Nombre'   => $p->user?->name ?? '—',
            'Apellidos' => $p->user?->apellidos ?? '—',
            'CI'       => $p->user?->documento_identidad ?? '—',
            'Estado'   => self::humanizeEstado($p->estado_postulacion),
            'Email'    => $p->user?->email ?? '—',
        ])->toArray();

        $count = count($data);

        return self::result(
            true,
            $count > 0
                ? "Se encontraron {$count} postulantes con nombre similar a {$valor}."
                : "No se encontraron postulantes con el nombre {$valor}.",
            $data,
            ['Código', 'Nombre', 'Apellidos', 'CI', 'Estado', 'Email'],
            'buscar_postulante_nombre'
        );
    }

    // ═══════════════════════════════════════════════════════════════
    //  PAGOS
    // ═══════════════════════════════════════════════════════════════

    private static function pagosEstado(string $estado, string $label): array
    {
        $pagos = Pago::where('estado', $estado)
            ->with('postulante.user')
            ->latest()
            ->limit(50)
            ->get();

        $data = $pagos->map(fn ($p) => [
            'ID'          => $p->id,
            'Postulante'  => $p->postulante?->user?->name ?? '—',
            'Código'      => $p->postulante?->codigo_postulante ?? '—',
            'Monto'       => number_format((float) $p->monto, 2) . ' ' . ($p->moneda ?? 'BOB'),
            'Método'      => $p->metodo_pago ?? '—',
            'Fecha'       => $p->fecha_pago?->format('d/m/Y') ?? '—',
        ])->toArray();

        $count = count($data);

        return self::result(
            true,
            $count > 0
                ? "Existen {$count} pagos {$label}."
                : "No se encontraron pagos {$label}.",
            $data,
            ['ID', 'Postulante', 'Código', 'Monto', 'Método', 'Fecha'],
            "pagos_{$label}"
        );
    }

    // ═══════════════════════════════════════════════════════════════
    //  DOCENTES
    // ═══════════════════════════════════════════════════════════════

    private static function docentesTodos(string $label): array
    {
        $count = Docente::count();

        return self::result(
            true,
            $count > 0
                ? "Se encontraron {$count} docentes {$label}."
                : "No se encontraron docentes {$label}. El módulo de docentes aún no tiene datos registrados.",
            [],
            [],
            "docentes_{$label}"
        );
    }

    // ═══════════════════════════════════════════════════════════════
    //  GRUPOS
    // ═══════════════════════════════════════════════════════════════

    private static function gruposAcademicos(): array
    {
        $count = Grupo::count();

        return self::result(
            true,
            $count > 0
                ? "Se encontraron {$count} grupos académicos."
                : 'No se encontraron grupos académicos. El módulo de grupos aún no tiene datos registrados.',
            [],
            [],
            'grupos_academicos'
        );
    }

    private static function estudiantesGrupo(string $valor): array
    {
        $count = GrupoPostulante::count();

        return self::result(
            true,
            $count > 0
                ? "Se encontraron {$count} asignaciones de estudiantes a grupos."
                : 'No se encontraron estudiantes asignados a grupos. El módulo de grupos aún no tiene datos registrados.',
            [],
            [],
            'estudiantes_grupo'
        );
    }

    // ═══════════════════════════════════════════════════════════════
    //  NOTAS
    // ═══════════════════════════════════════════════════════════════

    private static function notasTodos(): array
    {
        $count = Nota::count();

        return self::result(
            true,
            $count > 0
                ? "Se encontraron {$count} registros de notas."
                : 'No se encontraron notas registradas. El módulo de notas aún no tiene datos.',
            [],
            [],
            'notas_todos'
        );
    }

    private static function notasPostulante(string $valor): array
    {
        return self::result(
            true,
            'El módulo de notas aún no tiene datos registrados. No es posible consultar notas individuales.',
            [],
            [],
            'notas_postulante'
        );
    }

    private static function promedioGeneral(): array
    {
        $count = Nota::count();

        return self::result(
            true,
            $count > 0
                ? 'El promedio general se calculará cuando existan notas registradas.'
                : 'No se encontraron notas registradas. No es posible calcular el promedio general.',
            [],
            [],
            'promedio_general'
        );
    }

    // ═══════════════════════════════════════════════════════════════
    //  ADMISIÓN
    // ═══════════════════════════════════════════════════════════════

    private static function admitidos(): array
    {
        $count = Admision::count();

        return self::result(
            true,
            $count > 0
                ? "Se encontraron {$count} admitidos."
                : 'No se encontraron admitidos. El proceso de admisión aún no tiene registros.',
            [],
            [],
            'admitidos'
        );
    }

    private static function aprobadosSinCupo(): array
    {
        return self::result(
            true,
            'El módulo de admisión por cupos aún no tiene datos registrados.',
            [],
            [],
            'aprobados_sin_cupo'
        );
    }

    // ═══════════════════════════════════════════════════════════════
    //  REPORTES
    // ═══════════════════════════════════════════════════════════════

    private static function reportePostulantes(): array
    {
        $total     = Postulante::count();
        $creados   = Postulante::where('estado_postulacion', 'CUENTA_CREADA')->count();
        $borrador  = Postulante::where('estado_postulacion', 'INSCRIPCION_BORRADOR')->count();
        $enviadas  = Postulante::where('estado_postulacion', 'INSCRIPCION_ENVIADA')->count();
        $aprobados = Postulante::where('estado_postulacion', 'DOCUMENTOS_APROBADOS')->count();

        $data = [
            ['Estado' => 'Total postulantes',          'Cantidad' => $total],
            ['Estado' => 'Cuenta creada',               'Cantidad' => $creados],
            ['Estado' => 'Inscripción en borrador',     'Cantidad' => $borrador],
            ['Estado' => 'Inscripción enviada',         'Cantidad' => $enviadas],
            ['Estado' => 'Documentos aprobados',        'Cantidad' => $aprobados],
        ];

        return self::result(
            true,
            "Reporte de postulantes generado. Total: {$total} postulantes.",
            $data,
            ['Estado', 'Cantidad'],
            'reporte_postulantes'
        );
    }

    private static function reportePagos(): array
    {
        $total      = Pago::count();
        $borrador   = Pago::where('estado', 'BORRADOR')->count();
        $enviados   = Pago::where('estado', 'ENVIADO')->count();
        $validados  = Pago::where('estado', 'VALIDADO')->count();
        $observados = Pago::where('estado', 'OBSERVADO')->count();
        $rechazados = Pago::where('estado', 'RECHAZADO')->count();

        $data = [
            ['Estado' => 'Total pagos',    'Cantidad' => $total],
            ['Estado' => 'Borrador',       'Cantidad' => $borrador],
            ['Estado' => 'Enviados',       'Cantidad' => $enviados],
            ['Estado' => 'Validados',      'Cantidad' => $validados],
            ['Estado' => 'Observados',     'Cantidad' => $observados],
            ['Estado' => 'Rechazados',     'Cantidad' => $rechazados],
        ];

        return self::result(
            true,
            "Reporte de pagos generado. Total: {$total} pagos registrados.",
            $data,
            ['Estado', 'Cantidad'],
            'reporte_pagos'
        );
    }

    private static function reporteAdmitidos(): array
    {
        $totalAdmitidos = Admision::count();

        $data = [
            ['Concepto' => 'Total admitidos', 'Cantidad' => $totalAdmitidos],
        ];

        return self::result(
            true,
            $totalAdmitidos > 0
                ? "Reporte de admitidos generado. Total: {$totalAdmitidos}."
                : 'Reporte de admitidos: no hay registros de admisión aún.',
            $data,
            ['Concepto', 'Cantidad'],
            'reporte_admitidos'
        );
    }

    // ═══════════════════════════════════════════════════════════════
    //  AYUDA
    // ═══════════════════════════════════════════════════════════════

    private static function ayuda(): array
    {
        $data = [
            ['Categoría' => 'Postulantes', 'Comando' => 'Mostrar postulantes'],
            ['Categoría' => 'Postulantes', 'Comando' => 'Mostrar postulantes aprobados'],
            ['Categoría' => 'Postulantes', 'Comando' => 'Mostrar postulantes reprobados'],
            ['Categoría' => 'Postulantes', 'Comando' => 'Buscar postulante por CI 1234567'],
            ['Categoría' => 'Postulantes', 'Comando' => 'Buscar postulante por nombre Juan'],
            ['Categoría' => 'Pagos',       'Comando' => 'Mostrar pagos pendientes'],
            ['Categoría' => 'Pagos',       'Comando' => 'Mostrar pagos confirmados'],
            ['Categoría' => 'Pagos',       'Comando' => 'Mostrar pagos rechazados'],
            ['Categoría' => 'Docentes',    'Comando' => 'Mostrar docentes habilitados'],
            ['Categoría' => 'Grupos',      'Comando' => 'Mostrar grupos académicos'],
            ['Categoría' => 'Notas',       'Comando' => 'Mostrar promedio general'],
            ['Categoría' => 'Admisión',    'Comando' => 'Mostrar admitidos'],
            ['Categoría' => 'Reportes',    'Comando' => 'Generar reporte de postulantes'],
            ['Categoría' => 'Reportes',    'Comando' => 'Generar reporte de pagos'],
            ['Categoría' => 'Reportes',    'Comando' => 'Generar reporte de admitidos'],
        ];

        return self::result(
            true,
            'Estos son los comandos de voz disponibles.',
            $data,
            ['Categoría', 'Comando'],
            'ayuda'
        );
    }

    // ═══════════════════════════════════════════════════════════════
    //  UTILIDADES
    // ═══════════════════════════════════════════════════════════════

    private static function comandoDesconocido(string $texto): array
    {
        return self::result(
            false,
            "No pude entender el comando: \"{$texto}\". Di \"ayuda\" para ver los comandos disponibles.",
            [],
            [],
            'desconocido'
        );
    }

    private static function result(bool $success, string $message, array $data, array $columns, string $command): array
    {
        return compact('success', 'message', 'data', 'columns', 'command');
    }

    /**
     * Sanitiza un término de búsqueda para uso seguro en queries LIKE.
     */
    private static function sanitizeSearchTerm(string $term): string
    {
        $term = trim($term);
        // Remover caracteres especiales de SQL
        $term = str_replace(['%', '_', '\\'], '', $term);
        // Limitar longitud
        $term = mb_substr($term, 0, 100);

        return $term;
    }

    /**
     * Convierte estados internos a texto legible.
     */
    private static function humanizeEstado(string $estado): string
    {
        return match ($estado) {
            'CUENTA_CREADA'          => 'Cuenta creada',
            'INSCRIPCION_BORRADOR'   => 'Inscripción en borrador',
            'INSCRIPCION_ENVIADA'    => 'Inscripción enviada',
            'DOCUMENTOS_ENVIADOS'    => 'Documentos enviados',
            'DOCUMENTOS_APROBADOS'   => 'Documentos aprobados',
            'PAGO_ENVIADO'           => 'Pago enviado',
            'PAGO_VALIDADO'          => 'Pago validado',
            'INSCRIPCION_COMPLETA'   => 'Inscripción completa',
            'RECHAZADO'              => 'Rechazado',
            'INSCRIPCION_RECHAZADA'  => 'Inscripción rechazada',
            default                  => str_replace('_', ' ', ucfirst(strtolower($estado))),
        };
    }
}
