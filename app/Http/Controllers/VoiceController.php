<?php

namespace App\Http\Controllers;

use App\Support\VoiceCommandParser;
use App\Support\VoiceQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoiceController extends Controller
{
    /**
     * Muestra la interfaz de consultas por voz.
     */
    public function index(Request $request)
    {
        if (!$request->user() || !$request->user()->puedeGestionarPostulantes()) {
            abort(403);
        }

        return view('voice.index');
    }
    /**
     * Procesa un comando de voz convertido a texto.
     * Solo permite consultas de lectura.
     */
    public function query(Request $request): JsonResponse
    {
        // ── Verificar Autorización ────────────────────────────────
        if (!$request->user() || !$request->user()->puedeGestionarPostulantes()) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado. Solo administradores y coordinadores académicos pueden utilizar esta función.',
                'data'    => [],
                'columns' => [],
                'command' => 'bloqueado',
            ], 403);
        }

        $request->validate([
            'text' => ['required', 'string', 'max:500'],
        ]);

        $text = trim($request->input('text'));

        // ── Bloquear palabras peligrosas ──────────────────────────
        if (self::containsDangerousKeywords($text)) {
            return response()->json([
                'success' => false,
                'message' => 'Comando no permitido. Solo se aceptan consultas de lectura.',
                'data'    => [],
                'columns' => [],
                'command' => 'bloqueado',
            ]);
        }

        // ── Parsear el comando de voz ─────────────────────────────
        $parsed = VoiceCommandParser::parse($text);

        // ── Ejecutar la consulta ──────────────────────────────────
        $result = VoiceQueryService::execute($parsed);

        return response()->json($result);
    }

    /**
     * Verifica si el texto contiene palabras clave peligrosas de SQL.
     */
    private static function containsDangerousKeywords(string $text): bool
    {
        $dangerous = [
            'insert ',
            'update ',
            'delete ',
            'drop ',
            'alter ',
            'truncate ',
            'create table',
            'exec ',
            'execute ',
            '--',
            ';',
        ];

        $lower = mb_strtolower($text);

        foreach ($dangerous as $keyword) {
            if (str_contains($lower, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
