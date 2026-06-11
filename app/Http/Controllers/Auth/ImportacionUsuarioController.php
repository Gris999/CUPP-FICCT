<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\GestionAcademica;
use App\Models\ImportacionUsuario;
use App\Support\BulkUserImportService;
use App\Support\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImportacionUsuarioController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->esAdministrador(), 403);

        return view('auth.importar-usuarios', [
            'gestiones' => GestionAcademica::query()->orderByDesc('activa')->orderByDesc('fecha_inicio')->get(),
            'importaciones' => ImportacionUsuario::query()
                ->with(['gestionAcademica', 'subidoPor', 'detalles'])
                ->latest()
                ->paginate(10)
                ->withQueryString(),
        ]);
    }

    public function store(Request $request, BulkUserImportService $service): RedirectResponse
    {
        abort_unless($request->user()?->esAdministrador(), 403);

        $validated = $request->validate([
            'gestion_academica_id' => ['nullable', 'integer', 'exists:gestiones_academicas,id'],
            'archivo' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:4096'],
        ]);

        $gestion = filled($validated['gestion_academica_id'] ?? null)
            ? GestionAcademica::query()->find($validated['gestion_academica_id'])
            : null;

        $importacion = $service->import($request->file('archivo'), $gestion, $request->user(), $request);

        return redirect()
            ->route('usuarios.importar')
            ->with('usuarios_status', "Importacion procesada: {$importacion->total_creadas} creados, {$importacion->total_omitidas} omitidos y {$importacion->total_errores} errores.");
    }

    public function plantilla(SpreadsheetService $spreadsheet): \Symfony\Component\HttpFoundation\Response
    {
        $headers = ['name', 'apellidos', 'email', 'documento_identidad', 'telefono', 'direccion', 'rol', 'activo', 'password', 'especialidad'];
        $rows = [[
            'name' => 'Laura',
            'apellidos' => 'Morales Vargas',
            'email' => 'laura.morales@cupficct.test',
            'documento_identidad' => 'CI-10001',
            'telefono' => '+59170000000',
            'direccion' => 'Santa Cruz',
            'rol' => 'Docente',
            'activo' => '1',
            'password' => 'ClaveTemporal123!',
            'especialidad' => 'Matematica',
        ]];

        return request()->string('formato')->value() === 'xlsx'
            ? $spreadsheet->downloadXlsx('plantilla-importacion-usuarios.xlsx', $headers, $rows)
            : $spreadsheet->downloadCsv('plantilla-importacion-usuarios.csv', $headers, $rows);
    }
}
