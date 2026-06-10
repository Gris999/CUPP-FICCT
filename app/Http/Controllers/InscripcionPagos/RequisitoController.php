<?php

namespace App\Http\Controllers\InscripcionPagos;

use App\Http\Controllers\Controller;
use App\Models\DocumentoPostulante;
use App\Models\DocumentoRequisito;
use App\Support\PostulanteStateManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;

class RequisitoController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);

        return redirect()
            ->route('inscripcion.estado')
            ->with('inscripcion_status', 'Los documentos enviados ahora se consultan desde el estado de inscripcion.');
    }

    public function store(Request $request, DocumentoRequisito $requisito): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);

        $postulante = $user->postulante()->with('inscripcion')->firstOrFail();

        if (! $postulante->inscripcion) {
            return redirect()
                ->route('inscripcion.index')
                ->withErrors([
                    'documentos' => 'Primero debes guardar tu inscripcion antes de cargar documentos.',
                ]);
        }

        if ($postulante->inscripcion->estado === 'ENVIADA') {
            return redirect()
                ->route('inscripcion.estado')
                ->with('inscripcion_status', 'Tu inscripcion ya fue enviada. Los documentos solo podran cambiarse si el personal autorizado la observa o la devuelve.');
        }

        $validated = $request->validate([
            'archivo' => [
                'required',
                File::types(['pdf', 'jpg', 'jpeg', 'png'])->max(5 * 1024),
            ],
        ], [
            'archivo.required' => 'Debes seleccionar un archivo.',
        ]);

        $documento = DocumentoPostulante::query()->firstOrNew([
            'postulante_id' => $postulante->id,
            'documento_requisito_id' => $requisito->id,
        ]);

        if ($documento->exists && filled($documento->archivo)) {
            Storage::disk('local')->delete($documento->archivo);
        }

        $path = $validated['archivo']->store('documentos-postulantes');

        $documento->fill([
            'archivo' => $path,
            'estado' => 'ENVIADO',
            'observacion' => '',
            'fecha_envio' => now(),
        ])->save();

        PostulanteStateManager::sync($postulante->fresh());

        return redirect()
            ->route('inscripcion.estado')
            ->with('documentos_status', 'El documento fue cargado correctamente.');
    }
}
