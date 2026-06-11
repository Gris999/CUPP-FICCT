<?php

namespace App\Support;

use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Http\Request;

class BitacoraService
{
    public function log(
        ?User $user,
        string $accion,
        string $modulo,
        ?string $descripcion = null,
        ?string $entidadTipo = null,
        ?int $entidadId = null,
        array $metadata = [],
        ?Request $request = null
    ): Bitacora {
        return Bitacora::create([
            'user_id' => $user?->id,
            'rol_nombre' => $user?->rol?->nombre,
            'accion' => $accion,
            'modulo' => $modulo,
            'entidad_tipo' => $entidadTipo,
            'entidad_id' => $entidadId,
            'descripcion' => $descripcion,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'metadata' => $metadata ?: null,
            'fecha_accion' => now(),
        ]);
    }
}
