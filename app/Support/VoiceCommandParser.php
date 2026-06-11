<?php

namespace App\Support;

class VoiceCommandParser
{
    /**
     * Parsea el texto de voz y devuelve un comando estructurado.
     *
     * @return array{command: string, params: array<string, mixed>}
     */
    public static function parse(string $text): array
    {
        $text = self::normalize($text);

        // ── POSTULANTES ──────────────────────────────────────────────
        if (self::matches($text, ['buscar postulante', 'buscar un postulante', 'busca postulante', 'busca un postulante']) && self::contains($text, ['ci', 'carnet', 'documento', 'identidad', 'cedula', 'cédula'])) {
            return [
                'command' => 'buscar_postulante_ci',
                'params'  => ['valor' => self::extractAfter($text, ['ci', 'carnet', 'documento', 'identidad', 'cedula', 'cédula'])],
            ];
        }

        if (self::matches($text, ['buscar postulante', 'buscar un postulante', 'busca postulante', 'busca un postulante']) && self::contains($text, ['nombre', 'llamado', 'llamada'])) {
            return [
                'command' => 'buscar_postulante_nombre',
                'params'  => ['valor' => self::extractAfter($text, ['nombre', 'llamado', 'llamada'])],
            ];
        }

        // Fallback: si dice "buscar postulante X" sin especificar CI/nombre, intentar por nombre
        if (self::matches($text, ['buscar postulante', 'buscar un postulante', 'busca postulante'])) {
            $valor = self::extractAfterPatterns($text, ['buscar postulante', 'buscar un postulante', 'busca postulante', 'busca un postulante']);
            if (! empty($valor)) {
                // Si parece un número o tiene formato de CI, buscar por CI
                if (preg_match('/^\d/', $valor)) {
                    return ['command' => 'buscar_postulante_ci', 'params' => ['valor' => $valor]];
                }

                return ['command' => 'buscar_postulante_nombre', 'params' => ['valor' => $valor]];
            }
        }

        if (self::matches($text, ['postulantes aprobados', 'mostrar postulantes aprobados', 'ver postulantes aprobados', 'listar postulantes aprobados'])) {
            return ['command' => 'postulantes_aprobados', 'params' => []];
        }

        if (self::matches($text, ['postulantes reprobados', 'postulantes rechazados', 'mostrar postulantes reprobados', 'mostrar postulantes rechazados', 'ver postulantes reprobados'])) {
            return ['command' => 'postulantes_reprobados', 'params' => []];
        }

        if (self::matches($text, ['mostrar postulantes', 'ver postulantes', 'listar postulantes', 'todos los postulantes', 'lista de postulantes'])) {
            return ['command' => 'postulantes_todos', 'params' => []];
        }

        // ── PAGOS ────────────────────────────────────────────────────
        if (self::matches($text, ['pagos pendientes', 'mostrar pagos pendientes', 'ver pagos pendientes', 'listar pagos pendientes'])) {
            return ['command' => 'pagos_pendientes', 'params' => []];
        }

        if (self::matches($text, ['pagos confirmados', 'pagos validados', 'pagos aprobados', 'mostrar pagos confirmados', 'mostrar pagos aprobados', 'ver pagos confirmados'])) {
            return ['command' => 'pagos_confirmados', 'params' => []];
        }

        if (self::matches($text, ['pagos rechazados', 'mostrar pagos rechazados', 'ver pagos rechazados'])) {
            return ['command' => 'pagos_rechazados', 'params' => []];
        }

        // ── DOCENTES ─────────────────────────────────────────────────
        if (self::matches($text, ['docentes habilitados', 'mostrar docentes habilitados', 'ver docentes habilitados'])) {
            return ['command' => 'docentes_habilitados', 'params' => []];
        }

        if (self::matches($text, ['docentes inhabilitados', 'mostrar docentes inhabilitados', 'docentes deshabilitados'])) {
            return ['command' => 'docentes_inhabilitados', 'params' => []];
        }

        if (self::matches($text, ['mostrar docentes', 'ver docentes', 'listar docentes'])) {
            return ['command' => 'docentes_todos', 'params' => []];
        }

        // ── GRUPOS ───────────────────────────────────────────────────
        if (self::matches($text, ['estudiantes de', 'estudiantes del grupo', 'postulantes del grupo', 'mostrar estudiantes de'])) {
            return [
                'command' => 'estudiantes_grupo',
                'params'  => ['valor' => self::extractAfterPatterns($text, ['estudiantes de', 'estudiantes del grupo', 'postulantes del grupo', 'mostrar estudiantes de'])],
            ];
        }

        if (self::matches($text, ['grupos academicos', 'grupos académicos', 'mostrar grupos', 'ver grupos', 'listar grupos'])) {
            return ['command' => 'grupos_academicos', 'params' => []];
        }

        // ── NOTAS ────────────────────────────────────────────────────
        if (self::matches($text, ['notas de', 'notas del postulante', 'mostrar notas de'])) {
            return [
                'command' => 'notas_postulante',
                'params'  => ['valor' => self::extractAfterPatterns($text, ['notas de', 'notas del postulante', 'mostrar notas de'])],
            ];
        }

        if (self::matches($text, ['promedio general', 'mostrar promedio', 'ver promedio general'])) {
            return ['command' => 'promedio_general', 'params' => []];
        }

        if (self::matches($text, ['mostrar notas', 'ver notas', 'listar notas'])) {
            return ['command' => 'notas_todos', 'params' => []];
        }

        // ── ADMISIÓN ─────────────────────────────────────────────────
        if (self::matches($text, ['aprobados sin cupo', 'mostrar aprobados sin cupo'])) {
            return ['command' => 'aprobados_sin_cupo', 'params' => []];
        }

        if (self::matches($text, ['mostrar admitidos', 'ver admitidos', 'listar admitidos'])) {
            return ['command' => 'admitidos', 'params' => []];
        }

        // ── REPORTES ─────────────────────────────────────────────────
        if (self::matches($text, ['reporte de postulantes', 'generar reporte de postulantes', 'reporte postulantes'])) {
            return ['command' => 'reporte_postulantes', 'params' => []];
        }

        if (self::matches($text, ['reporte de pagos', 'generar reporte de pagos', 'reporte pagos'])) {
            return ['command' => 'reporte_pagos', 'params' => []];
        }

        if (self::matches($text, ['reporte de admitidos', 'generar reporte de admitidos', 'reporte admitidos', 'reporte de admision', 'reporte admision'])) {
            return ['command' => 'reporte_admitidos', 'params' => []];
        }

        // ── AYUDA ────────────────────────────────────────────────────
        if (self::matches($text, ['ayuda', 'comandos', 'que puedo decir', 'qué puedo decir', 'que comandos hay', 'help'])) {
            return ['command' => 'ayuda', 'params' => []];
        }

        return ['command' => 'desconocido', 'params' => ['texto_original' => $text]];
    }

    /**
     * Normaliza el texto: minúsculas, sin signos de puntuación, sin espacios extras.
     */
    private static function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/[¿?¡!.,;:()"\']/', '', $text);
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    /**
     * Verifica si el texto contiene alguno de los patrones dados.
     */
    private static function matches(string $text, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (str_contains($text, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verifica si el texto contiene alguna de las palabras clave.
     */
    private static function contains(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (str_contains($text, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extrae texto después de la primera ocurrencia de alguna palabra clave.
     */
    private static function extractAfter(string $text, array $keywords): string
    {
        foreach ($keywords as $keyword) {
            $pos = mb_strpos($text, $keyword);
            if ($pos !== false) {
                $after = mb_substr($text, $pos + mb_strlen($keyword));

                return trim($after);
            }
        }

        return '';
    }

    /**
     * Extrae texto después de la primera coincidencia de un patrón completo.
     */
    private static function extractAfterPatterns(string $text, array $patterns): string
    {
        foreach ($patterns as $pattern) {
            $pos = mb_strpos($text, $pattern);
            if ($pos !== false) {
                $after = mb_substr($text, $pos + mb_strlen($pattern));

                return trim($after);
            }
        }

        return '';
    }
}
