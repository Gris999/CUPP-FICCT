<?php

namespace App\Http\Controllers\ReportesAuditoria;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BitacoraController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->esAdministrador(), 403);

        $query = Bitacora::query()
            ->with('user')
            ->when($request->filled('user_id'), fn ($builder) => $builder->where('user_id', $request->integer('user_id')))
            ->when($request->filled('rol'), fn ($builder) => $builder->where('rol_nombre', $request->string('rol')))
            ->when($request->filled('modulo'), fn ($builder) => $builder->where('modulo', $request->string('modulo')))
            ->when($request->filled('accion'), fn ($builder) => $builder->where('accion', $request->string('accion')))
            ->when($request->filled('desde'), fn ($builder) => $builder->whereDate('fecha_accion', '>=', $request->date('desde')))
            ->when($request->filled('hasta'), fn ($builder) => $builder->whereDate('fecha_accion', '<=', $request->date('hasta')))
            ->latest('fecha_accion');

        return view('reportes-auditoria.bitacora', [
            'registros' => $query->paginate(15)->withQueryString(),
            'usuarios' => User::query()->orderBy('name')->get(['id', 'name', 'apellidos', 'email']),
            'roles' => Bitacora::query()->whereNotNull('rol_nombre')->distinct()->orderBy('rol_nombre')->pluck('rol_nombre'),
            'modulos' => Bitacora::query()->whereNotNull('modulo')->distinct()->orderBy('modulo')->pluck('modulo'),
            'acciones' => Bitacora::query()->whereNotNull('accion')->distinct()->orderBy('accion')->pluck('accion'),
            'filtros' => $request->only(['user_id', 'rol', 'modulo', 'accion', 'desde', 'hasta']),
        ]);
    }
}
