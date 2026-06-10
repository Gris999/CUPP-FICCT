<?php

namespace App\Http\Controllers\InscripcionPagos;

use App\Http\Controllers\Controller;
use App\Models\Carrera;
use App\Models\DocumentoPostulante;
use App\Models\DocumentoRequisito;
use App\Models\Postulante;
use App\Support\PostulanteStateManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VerificacionRequisitosController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAuthorized($request);

        $estadoFiltro = (string) $request->string('estado')->value();

        $query = Postulante::query()
            ->with([
                'user',
                'inscripcion.carreraPrimeraOpcion',
                'inscripcion.carreraSegundaOpcion',
                'documentos.requisito',
            ])
            ->whereHas('inscripcion')
            ->when($request->filled('busqueda'), function ($builder) use ($request) {
                $term = trim((string) $request->string('busqueda'));

                $builder->where(function ($scoped) use ($term) {
                    $scoped->where('codigo_postulante', 'like', "%{$term}%")
                        ->orWhereHas('user', function ($userQuery) use ($term) {
                            $userQuery->where('name', 'like', "%{$term}%")
                                ->orWhere('apellidos', 'like', "%{$term}%")
                                ->orWhere('email', 'like', "%{$term}%")
                                ->orWhere('documento_identidad', 'like', "%{$term}%");
                        });
                });
            })
            ->when($estadoFiltro !== '' && $estadoFiltro !== 'TODOS', function ($builder) use ($estadoFiltro) {
                $builder->whereHas('inscripcion', function ($inscripcionQuery) use ($estadoFiltro) {
                    $inscripcionQuery->where('estado', $estadoFiltro);
                });
            }, function ($builder) use ($estadoFiltro) {
                if ($estadoFiltro === 'TODOS') {
                    return;
                }

                $builder->whereHas('inscripcion', function ($inscripcionQuery) {
                    $inscripcionQuery->where('estado', 'ENVIADA');
                });
            })
            ->when($request->filled('carrera_id'), function ($builder) use ($request) {
                $carreraId = $request->integer('carrera_id');

                $builder->whereHas('inscripcion', function ($inscripcionQuery) use ($carreraId) {
                    $inscripcionQuery
                        ->where('carrera_primera_opcion_id', $carreraId)
                        ->orWhere('carrera_segunda_opcion_id', $carreraId);
                });
            })
            ->orderByDesc('updated_at');

        $postulantes = $query->paginate(8)->withQueryString();
        $selectedId = $request->integer('postulante');
        $postulanteSeleccionado = $selectedId
            ? $postulantes->getCollection()->firstWhere('id', $selectedId)
            : $postulantes->first();

        if ($selectedId && ! $postulanteSeleccionado) {
            $postulanteSeleccionado = Postulante::query()
                ->with([
                    'user',
                    'inscripcion.carreraPrimeraOpcion',
                    'inscripcion.carreraSegundaOpcion',
                    'documentos.requisito',
                ])
                ->find($selectedId);
        }

        $documentReview = $postulanteSeleccionado
            ? $this->resolveDocumentReviewSummary($postulanteSeleccionado)
            : null;

        return view('inscripcion-pagos.verificar-requisitos', [
            'postulantes' => $postulantes,
            'postulanteSeleccionado' => $postulanteSeleccionado,
            'documentReview' => $documentReview,
            'requisitos' => DocumentoRequisito::query()->where('activo', true)->orderBy('orden')->get(),
            'carreras' => Carrera::query()->activas()->orderBy('nombre')->get(),
            'filtros' => $request->only(['busqueda', 'estado', 'carrera_id', 'postulante']),
            'estadosRevision' => [
                'ENVIADA' => 'Pendiente',
                'OBSERVADA' => 'Observada',
                'APROBADA' => 'Aprobada',
                'RECHAZADA' => 'Rechazada',
            ],
            'resumen' => [
                'pendientes' => Postulante::whereHas('inscripcion', fn ($q) => $q->where('estado', 'ENVIADA'))->count(),
                'observadas' => Postulante::whereHas('inscripcion', fn ($q) => $q->where('estado', 'OBSERVADA'))->count(),
                'aprobadas' => Postulante::whereHas('inscripcion', fn ($q) => $q->where('estado', 'APROBADA'))->count(),
                'rechazadas' => Postulante::whereHas('inscripcion', fn ($q) => $q->where('estado', 'RECHAZADA'))->count(),
            ],
        ]);
    }

    public function updateDocumento(Request $request, DocumentoPostulante $documento): RedirectResponse
    {
        $this->ensureAuthorized($request);
        $this->ensureReviewIsEditable($documento->postulante()->with('inscripcion')->firstOrFail(), $request);

        $validated = $request->validate([
            'estado' => ['required', Rule::in(['APROBADO', 'OBSERVADO', 'RECHAZADO'])],
            'observacion' => ['nullable', 'string', 'max:500'],
        ], [
            'estado.required' => 'Debes seleccionar un estado para el documento.',
            'estado.in' => 'El estado seleccionado para el documento no es valido.',
        ]);

        if (in_array($validated['estado'], ['OBSERVADO', 'RECHAZADO'], true) && blank($validated['observacion'] ?? '')) {
            return redirect()
                ->route('requisitos.verificacion', $this->buildRedirectQuery($request, $documento->postulante_id))
                ->withErrors([
                    'observacion' => 'Debes registrar una observacion cuando el documento queda observado o rechazado.',
                ]);
        }

        $documento->update([
            'estado' => $validated['estado'],
            'observacion' => in_array($validated['estado'], ['OBSERVADO', 'RECHAZADO'], true)
                ? ($validated['observacion'] ?? '')
                : '',
        ]);

        return redirect()
            ->route('requisitos.verificacion', $this->buildRedirectQuery($request, $documento->postulante_id))
            ->with('postulantes_status', 'El estado del documento fue actualizado correctamente.');
    }

    public function updateDocumentos(Request $request, Postulante $postulante): RedirectResponse
    {
        $this->ensureAuthorized($request);
        $this->ensureReviewIsEditable($postulante->loadMissing('inscripcion', 'documentos.requisito'), $request);

        $documentos = $postulante->documentos()->with('requisito')->get()->keyBy('id');

        $validated = $request->validate([
            'documentos' => ['required', 'array', 'min:1'],
            'documentos.*.estado' => ['required', Rule::in(['APROBADO', 'OBSERVADO', 'RECHAZADO'])],
            'documentos.*.observacion' => ['nullable', 'string', 'max:500'],
        ], [
            'documentos.required' => 'Debes registrar al menos un estado documental para guardar la revision.',
            'documentos.*.estado.required' => 'Todos los documentos deben tener un estado seleccionado.',
            'documentos.*.estado.in' => 'Uno de los estados seleccionados para los documentos no es valido.',
        ]);

        foreach ($validated['documentos'] as $documentoId => $payload) {
            $documento = $documentos->get((int) $documentoId);

            if (! $documento) {
                continue;
            }

            if (in_array($payload['estado'], ['OBSERVADO', 'RECHAZADO'], true) && blank($payload['observacion'] ?? '')) {
                return redirect()
                    ->route('requisitos.verificacion', $this->buildRedirectQuery($request, $postulante->id))
                    ->withErrors([
                        "documentos.{$documentoId}.observacion" => "Debes registrar una observacion para {$documento->requisito?->nombre}.",
                    ]);
            }

            $documento->update([
                'estado' => $payload['estado'],
                'observacion' => in_array($payload['estado'], ['OBSERVADO', 'RECHAZADO'], true)
                    ? ($payload['observacion'] ?? '')
                    : '',
            ]);
        }

        return redirect()
            ->route('requisitos.verificacion', $this->buildRedirectQuery($request, $postulante->id))
            ->with('postulantes_status', 'Los estados de los documentos fueron actualizados correctamente.');
    }

    public function updateRevision(Request $request, Postulante $postulante): RedirectResponse
    {
        $this->ensureAuthorized($request);
        $this->ensureReviewIsEditable($postulante->loadMissing('inscripcion', 'documentos.requisito'), $request);

        $validated = $request->validate([
            'estado_revision' => ['required', Rule::in(['APROBADA', 'OBSERVADA', 'RECHAZADA'])],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ], [
            'estado_revision.required' => 'Debes seleccionar una decision para la revision.',
            'estado_revision.in' => 'La decision de revision seleccionada no es valida.',
        ]);

        $inscripcion = $postulante->inscripcion()->firstOrFail();
        $postulante->loadMissing('documentos.requisito');
        $documentSummary = $this->resolveDocumentReviewSummary($postulante);

        if (in_array($validated['estado_revision'], ['OBSERVADA', 'RECHAZADA'], true) && blank($validated['observaciones'] ?? '')) {
            return redirect()
                ->route('requisitos.verificacion', $this->buildRedirectQuery($request, $postulante->id))
                ->withErrors([
                    'observaciones' => 'Debes registrar una observacion general cuando la revision no es aprobada.',
                ]);
        }

        if ($validated['estado_revision'] === 'APROBADA') {
            $requiredIds = DocumentoRequisito::query()
                ->where('activo', true)
                ->where('obligatorio', true)
                ->pluck('id');

            $approvedIds = $postulante->documentos
                ->where('estado', 'APROBADO')
                ->pluck('documento_requisito_id');

            $missingRequiredApprovals = $requiredIds->diff($approvedIds);

            if ($missingRequiredApprovals->isNotEmpty()) {
                return redirect()
                    ->route('requisitos.verificacion', $this->buildRedirectQuery($request, $postulante->id))
                    ->withErrors([
                        'estado_revision' => 'Para aprobar la revision, todos los documentos obligatorios deben estar aprobados.',
                    ]);
            }
        }

        if ($validated['estado_revision'] === 'OBSERVADA' && ! in_array($documentSummary['key'], ['DOCUMENTOS_OBSERVADOS', 'DOCUMENTOS_RECHAZADOS'], true)) {
            return redirect()
                ->route('requisitos.verificacion', $this->buildRedirectQuery($request, $postulante->id))
                ->withErrors([
                    'estado_revision' => 'Para observar la revision, al menos un documento debe quedar observado o rechazado.',
                ]);
        }

        if ($validated['estado_revision'] === 'RECHAZADA' && $documentSummary['key'] !== 'DOCUMENTOS_RECHAZADOS') {
            return redirect()
                ->route('requisitos.verificacion', $this->buildRedirectQuery($request, $postulante->id))
                ->withErrors([
                    'estado_revision' => 'Para rechazar la revision, al menos un documento debe quedar rechazado.',
                ]);
        }

        $inscripcion->update([
            'estado' => $validated['estado_revision'],
            'observaciones' => $validated['observaciones'] ?? '',
        ]);

        $postulante->update([
            'observaciones' => $validated['observaciones'] ?? '',
        ]);

        PostulanteStateManager::sync($postulante->fresh());

        return redirect()
            ->route('requisitos.verificacion', $this->buildRedirectQuery($request, $postulante->id))
            ->with('postulantes_status', 'La revision del postulante fue actualizada correctamente.');
    }

    private function ensureAuthorized(Request $request): void
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);
    }

    private function ensureReviewIsEditable(Postulante $postulante, Request $request): void
    {
        $estado = $postulante->inscripcion?->estado;

        if (! in_array($estado, ['APROBADA', 'OBSERVADA', 'RECHAZADA'], true)) {
            return;
        }

        $message = match ($estado) {
            'APROBADA' => 'Esta revision ya fue aprobada y quedo cerrada para este envio.',
            'OBSERVADA' => 'Esta revision ya fue observada. Debes esperar a que el postulante reenvie su inscripcion para volver a revisarla.',
            'RECHAZADA' => 'Esta revision ya fue rechazada y no puede modificarse sobre el mismo envio.',
            default => 'La revision actual ya se encuentra cerrada.',
        };

        throw new HttpResponseException(
            redirect()
                ->route('requisitos.verificacion', $this->buildRedirectQuery($request, $postulante->id))
                ->with('postulantes_status', $message)
        );
    }

    private function buildRedirectQuery(Request $request, int $postulanteId): array
    {
        return array_filter([
            'busqueda' => $request->input('busqueda'),
            'estado' => $request->input('estado'),
            'carrera_id' => $request->input('carrera_id'),
            'postulante' => $postulanteId,
        ], fn ($value) => filled($value));
    }

    private function resolveDocumentReviewSummary(Postulante $postulante): array
    {
        $postulante->loadMissing('documentos.requisito');

        $requiredIds = DocumentoRequisito::query()
            ->where('activo', true)
            ->where('obligatorio', true)
            ->pluck('id');

        $documentos = $postulante->documentos->whereIn('documento_requisito_id', $requiredIds)->values();
        $requiredCount = $requiredIds->count();
        $approvedCount = $documentos->where('estado', 'APROBADO')->count();
        $observedCount = $documentos->where('estado', 'OBSERVADO')->count();
        $rejectedCount = $documentos->where('estado', 'RECHAZADO')->count();
        $submittedCount = $documentos->filter(fn ($documento) => filled($documento->archivo))->count();

        if ($rejectedCount > 0) {
            return ['key' => 'DOCUMENTOS_RECHAZADOS', 'label' => 'Documentos rechazados'];
        }

        if ($observedCount > 0) {
            return ['key' => 'DOCUMENTOS_OBSERVADOS', 'label' => 'Documentos observados'];
        }

        if ($requiredCount > 0 && $approvedCount === $requiredCount) {
            return ['key' => 'DOCUMENTOS_APROBADOS', 'label' => 'Documentos validados'];
        }

        if ($requiredCount > 0 && $submittedCount === $requiredCount) {
            return ['key' => 'REQUISITOS_POR_VERIFICAR', 'label' => 'Requisitos por verificar'];
        }

        return ['key' => 'INCOMPLETOS', 'label' => 'Documentos incompletos'];
    }
}
