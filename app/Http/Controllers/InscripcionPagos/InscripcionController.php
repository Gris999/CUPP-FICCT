<?php

namespace App\Http\Controllers\InscripcionPagos;

use App\Http\Controllers\Controller;
use App\Models\Carrera;
use App\Models\DocumentoPostulante;
use App\Models\DocumentoRequisito;
use App\Models\Inscripcion;
use App\Models\Turno;
use App\Support\PostulanteStateManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class InscripcionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);

        $postulante = $user->postulante()->with('inscripcion')->firstOrFail();
        $inscripcion = $postulante->inscripcion;

        return view('inscripcion-pagos.inscripcion', [
            'user' => $user,
            'postulante' => $postulante,
            'inscripcion' => $inscripcion,
            'carreras' => Carrera::query()->activas()->orderBy('nombre')->get(),
            'requisitos' => DocumentoRequisito::query()->where('activo', true)->orderBy('orden')->get(),
            'documentos' => $postulante->documentos()->with('requisito')->get()->keyBy('documento_requisito_id'),
            'ciudades' => $this->ciudades(),
            'sexos' => $this->sexos(),
            'turnos' => $this->turnos(),
            'canEdit' => $this->canEditInscripcion($inscripcion),
            'lockMessage' => $this->buildLockMessage($inscripcion?->estado),
        ]);
    }

    public function saveDraft(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);
        $postulante = $user->postulante()->with('inscripcion')->firstOrFail();

        if (! $this->canEditInscripcion($postulante->inscripcion)) {
            return redirect()
                ->route('inscripcion.estado')
                ->with('inscripcion_status', $this->buildLockMessage($postulante->inscripcion?->estado));
        }

        $validated = $this->validateRequest($request, false);

        $this->updateUserData($user, $validated);

        $inscripcion = $postulante->inscripcion()->firstOrNew();
        $inscripcion->fill([
            'codigo_inscripcion' => $inscripcion->codigo_inscripcion ?: sprintf('INS-%05d', $user->postulante->id),
            'estado' => 'BORRADOR',
            'colegio_procedencia' => $validated['colegio_procedencia'] ?? '',
            'ciudad_procedencia' => $validated['ciudad_procedencia'] ?? '',
            'turno_preferido' => $validated['turno_preferido'] ?? null,
            'carrera_primera_opcion_id' => $validated['carrera_primera_opcion_id'] ?? null,
            'carrera_segunda_opcion_id' => $validated['carrera_segunda_opcion_id'] ?? null,
            'confirmo_datos' => (bool) ($validated['confirmo_datos'] ?? false),
            'observaciones' => $validated['observaciones'] ?? '',
        ]);
        $postulante->inscripcion()->save($inscripcion);
        $this->syncUploadedDocuments($request, $postulante);

        PostulanteStateManager::sync($postulante->fresh());

        return redirect()
            ->route('inscripcion.index')
            ->with('inscripcion_status', 'Tu inscripcion fue guardada como borrador.');
    }

    public function submit(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);
        $postulante = $user->postulante()->with('inscripcion')->firstOrFail();

        if (! $this->canEditInscripcion($postulante->inscripcion)) {
            return redirect()
                ->route('inscripcion.estado')
                ->with('inscripcion_status', $this->buildLockMessage($postulante->inscripcion?->estado));
        }

        $validated = $this->validateRequest($request, true);

        $this->updateUserData($user, $validated);

        $inscripcion = $postulante->inscripcion()->firstOrNew();
        $inscripcion->fill([
            'codigo_inscripcion' => $inscripcion->codigo_inscripcion ?: sprintf('INS-%05d', $user->postulante->id),
            'estado' => 'ENVIADA',
            'colegio_procedencia' => $validated['colegio_procedencia'],
            'ciudad_procedencia' => $validated['ciudad_procedencia'],
            'turno_preferido' => $validated['turno_preferido'],
            'carrera_primera_opcion_id' => $validated['carrera_primera_opcion_id'],
            'carrera_segunda_opcion_id' => $validated['carrera_segunda_opcion_id'],
            'confirmo_datos' => true,
            'fecha_envio' => now(),
            'observaciones' => $validated['observaciones'] ?? '',
        ]);
        $postulante->inscripcion()->save($inscripcion);
        $this->syncUploadedDocuments($request, $postulante);
        $postulante->documentos()->update([
            'estado' => 'ENVIADO',
            'observacion' => '',
        ]);

        PostulanteStateManager::sync($postulante->fresh());

        return redirect()
            ->route('inscripcion.estado')
            ->with('inscripcion_status', 'Tu inscripcion fue enviada correctamente. Quedo pendiente de revision y no podras modificarla hasta que sea observada o devuelta.');
    }

    public function status(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->esPostulante() && $user->postulante, 403);

        $postulante = $user->postulante()->with([
            'inscripcion.carreraPrimeraOpcion',
            'inscripcion.carreraSegundaOpcion',
            'documentos.requisito',
            'pagoActual',
        ])->firstOrFail();

        return view('inscripcion-pagos.estado-inscripcion', [
            'user' => $user,
            'postulante' => $postulante,
            'inscripcion' => $postulante->inscripcion,
            'pago' => $postulante->pagoActual,
            'requisitos' => DocumentoRequisito::query()->where('activo', true)->orderBy('orden')->get(),
            'documentos' => $postulante->documentos->keyBy('documento_requisito_id'),
            'canEdit' => $this->canEditInscripcion($postulante->inscripcion),
        ]);
    }

    public function showDocument(Request $request, DocumentoPostulante $documento)
    {
        $user = $request->user();
        abort_unless($this->canAccessDocument($user, $documento), 403);
        abort_unless(filled($documento->archivo) && Storage::disk('local')->exists($documento->archivo), 404);

        return response()->file(
            Storage::disk('local')->path($documento->archivo),
            [
                'Content-Disposition' => 'inline; filename="'.basename($documento->archivo).'"',
            ]
        );
    }

    public function downloadDocument(Request $request, DocumentoPostulante $documento)
    {
        $user = $request->user();
        abort_unless($this->canAccessDocument($user, $documento), 403);
        abort_unless(filled($documento->archivo) && Storage::disk('local')->exists($documento->archivo), 404);

        $extension = pathinfo($documento->archivo, PATHINFO_EXTENSION);
        $filename = Str::slug($documento->requisito?->nombre ?: 'documento');

        return Storage::disk('local')->download(
            $documento->archivo,
            $filename.($extension ? '.'.$extension : '')
        );
    }

    private function validateRequest(Request $request, bool $submit): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'documento_identidad' => ['required', 'string', 'max:50', Rule::unique('users', 'documento_identidad')->ignore($request->user()?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->user()?->id)],
            'telefono' => ['required', 'string', 'max:50'],
            'direccion' => ['required', 'string', 'max:255'],
            'fecha_nacimiento' => [$submit ? 'required' : 'nullable', 'date', 'before:today'],
            'sexo' => [$submit ? 'required' : 'nullable', Rule::in(array_keys($this->sexos()))],
            'colegio_procedencia' => ['nullable', 'string', 'max:255'],
            'ciudad_procedencia' => ['nullable', 'string', 'max:255'],
            'turno_preferido' => ['nullable', Rule::in(array_keys($this->turnos()))],
            'carrera_primera_opcion_id' => ['nullable', 'integer', Rule::exists('carreras', 'id')],
            'carrera_segunda_opcion_id' => ['nullable', 'integer', 'different:carrera_primera_opcion_id', Rule::exists('carreras', 'id')],
            'confirmo_datos' => ['nullable', 'accepted'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];

        if ($submit) {
            $rules['colegio_procedencia'][0] = 'required';
            $rules['ciudad_procedencia'][0] = 'required';
            $rules['turno_preferido'][0] = 'required';
            $rules['carrera_primera_opcion_id'][0] = 'required';
            $rules['carrera_segunda_opcion_id'][0] = 'required';
            $rules['confirmo_datos'][0] = 'required';
        }

        $requisitos = DocumentoRequisito::query()->where('activo', true)->get();

        foreach ($requisitos as $requisito) {
            $rules["documentos.{$requisito->id}"] = [
                'nullable',
                File::types(['pdf', 'jpg', 'jpeg', 'png'])->max(5 * 1024),
            ];
        }

        $validator = Validator::make($request->all(), $rules, $this->messages());

        if ($submit) {
            $validator->after(function ($validator) use ($request, $requisitos) {
                $postulante = $request->user()?->postulante;
                $documentosExistentes = $postulante
                    ? $postulante->documentos()->pluck('archivo', 'documento_requisito_id')
                    : collect();

                foreach ($requisitos->where('obligatorio', true) as $requisito) {
                    $hasNewFile = $request->hasFile("documentos.{$requisito->id}");
                    $hasExistingFile = filled($documentosExistentes[$requisito->id] ?? null);

                    if (! $hasNewFile && ! $hasExistingFile) {
                        $validator->errors()->add("documentos.{$requisito->id}", "Debes adjuntar el documento: {$requisito->nombre}.");
                    }
                }
            });
        }

        return $validator->validate();
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Debes registrar tus nombres.',
            'apellidos.required' => 'Debes registrar tus apellidos.',
            'documento_identidad.required' => 'Debes registrar tu CI.',
            'documento_identidad.unique' => 'Ese CI ya pertenece a otra cuenta.',
            'email.required' => 'Debes registrar tu correo electronico.',
            'email.email' => 'Ingresa un correo electronico valido.',
            'email.unique' => 'Ese correo electronico ya pertenece a otra cuenta.',
            'telefono.required' => 'Debes registrar tu telefono.',
            'direccion.required' => 'Debes registrar tu direccion.',
            'fecha_nacimiento.required' => 'Debes registrar tu fecha de nacimiento.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'sexo.required' => 'Debes seleccionar tu sexo.',
            'colegio_procedencia.required' => 'Debes registrar el colegio de procedencia.',
            'ciudad_procedencia.required' => 'Debes registrar la ciudad de procedencia.',
            'turno_preferido.required' => 'Debes seleccionar tu turno preferido.',
            'turno_preferido.in' => 'Selecciona un turno preferido valido.',
            'carrera_primera_opcion_id.required' => 'Debes seleccionar la carrera de primera opcion.',
            'carrera_segunda_opcion_id.required' => 'Debes seleccionar la carrera de segunda opcion.',
            'carrera_segunda_opcion_id.different' => 'La segunda opcion de carrera debe ser diferente a la primera.',
            'confirmo_datos.required' => 'Debes confirmar la veracidad de tus datos.',
            'confirmo_datos.accepted' => 'Debes confirmar la veracidad de tus datos.',
        ];
    }

    private function updateUserData($user, array $validated): void
    {
        $user->update([
            'name' => $validated['name'],
            'apellidos' => $validated['apellidos'],
            'documento_identidad' => strtoupper(trim($validated['documento_identidad'])),
            'email' => $validated['email'],
            'telefono' => $validated['telefono'],
            'direccion' => $validated['direccion'],
            'fecha_nacimiento' => $validated['fecha_nacimiento'] ?? null,
            'sexo' => $validated['sexo'] ?? null,
        ]);
    }

    private function syncUploadedDocuments(Request $request, $postulante): void
    {
        $requisitos = DocumentoRequisito::query()->where('activo', true)->get();

        foreach ($requisitos as $requisito) {
            $field = "documentos.{$requisito->id}";

            if (! $request->hasFile($field)) {
                continue;
            }

            $documento = DocumentoPostulante::query()->firstOrNew([
                'postulante_id' => $postulante->id,
                'documento_requisito_id' => $requisito->id,
            ]);

            if ($documento->exists && filled($documento->archivo)) {
                Storage::disk('local')->delete($documento->archivo);
            }

            $path = $request->file($field)->store('documentos-postulantes');

            $documento->fill([
                'archivo' => $path,
                'estado' => 'ENVIADO',
                'observacion' => '',
                'fecha_envio' => now(),
            ])->save();
        }
    }

    private function sexos(): array
    {
        return [
            'M' => 'Masculino',
            'F' => 'Femenino',
            'OTRO' => 'Otro',
        ];
    }

    private function ciudades(): array
    {
        return [
            'Santa Cruz' => 'Santa Cruz',
            'La Paz' => 'La Paz',
            'Cochabamba' => 'Cochabamba',
            'Sucre' => 'Sucre',
            'Tarija' => 'Tarija',
            'Oruro' => 'Oruro',
            'Potosi' => 'Potosi',
            'Trinidad' => 'Trinidad',
            'Cobija' => 'Cobija',
            'Montero' => 'Montero',
        ];
    }

    private function turnos(): array
    {
        $turnos = Turno::query()
            ->activos()
            ->orderBy('orden')
            ->pluck('nombre', 'codigo')
            ->all();

        return $turnos ?: [
            'MANANA' => 'Manana',
            'TARDE' => 'Tarde',
            'NOCHE' => 'Noche',
        ];
    }

    private function canEditInscripcion(?Inscripcion $inscripcion): bool
    {
        if (! $inscripcion) {
            return true;
        }

        return in_array($inscripcion->estado, ['BORRADOR', 'OBSERVADA', 'DEVUELTA'], true);
    }

    private function buildLockMessage(?string $estado): string
    {
        return match ($estado) {
            'ENVIADA' => 'Tu inscripcion ya fue enviada y esta pendiente de revision. No puedes modificarla hasta que el personal autorizado la observe o la devuelva.',
            'APROBADA' => 'Tu inscripcion ya fue aprobada. Esta etapa quedo cerrada y ahora debes esperar la siguiente fase del proceso.',
            'RECHAZADA' => 'Tu inscripcion fue rechazada por el personal autorizado. Revisa el estado del proceso para consultar las observaciones registradas.',
            default => 'Esta inscripcion se encuentra bloqueada temporalmente y no puede modificarse en este momento.',
        };
    }

    private function canAccessDocument($user, DocumentoPostulante $documento): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->puedeGestionarPostulantes()) {
            return true;
        }

        return $user->esPostulante() && $user->postulante?->id === $documento->postulante_id;
    }
}
