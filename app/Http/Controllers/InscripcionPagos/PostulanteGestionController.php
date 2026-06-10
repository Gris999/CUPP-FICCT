<?php

namespace App\Http\Controllers\InscripcionPagos;

use App\Http\Controllers\Controller;
use App\Models\Carrera;
use App\Models\Inscripcion;
use App\Models\Postulante;
use App\Models\Rol;
use App\Models\User;
use App\Support\PasswordRules;
use App\Support\PostulanteStateManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostulanteGestionController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAuthorized($request);

        $postulantesQuery = Postulante::query()
            ->with([
                'user.rol',
                'inscripcion.carreraPrimeraOpcion',
                'inscripcion.carreraSegundaOpcion',
            ])
            ->when($request->filled('busqueda'), function ($query) use ($request) {
                $term = trim((string) $request->string('busqueda'));

                $query->whereHas('user', function ($userQuery) use ($term) {
                    $userQuery->where('name', 'like', "%{$term}%")
                        ->orWhere('apellidos', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('documento_identidad', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('estado'), fn ($query) => $query->where('estado_postulacion', $request->string('estado')->value()))
            ->when($request->filled('carrera_id'), function ($query) use ($request) {
                $carreraId = $request->integer('carrera_id');

                $query->whereHas('inscripcion', function ($inscripcionQuery) use ($carreraId) {
                    $inscripcionQuery
                        ->where('carrera_primera_opcion_id', $carreraId)
                        ->orWhere('carrera_segunda_opcion_id', $carreraId);
                });
            })
            ->orderByDesc('updated_at');

        $postulantes = $postulantesQuery->paginate(8)->withQueryString();
        $carreras = Carrera::query()->activas()->orderBy('nombre')->get();

        $postulanteEditar = null;

        if ($request->filled('editar')) {
            $postulanteEditar = Postulante::query()
                ->with(['user', 'inscripcion'])
                ->find($request->integer('editar'));
        }

        return view('inscripcion-pagos.postulantes', [
            'postulantes' => $postulantes,
            'carreras' => $carreras,
            'postulanteEditar' => $postulanteEditar,
            'mostrarPanelNuevo' => $request->boolean('nuevo'),
            'filtros' => $request->only(['busqueda', 'estado', 'carrera_id']),
            'resumen' => [
                'total' => Postulante::count(),
                'borrador' => Postulante::where('estado_postulacion', 'INSCRIPCION_BORRADOR')->count(),
                'enviadas' => Postulante::where('estado_postulacion', 'INSCRIPCION_ENVIADA')->count(),
                'documentos' => Postulante::where('estado_documentos', 'ENVIADO')->count(),
                'activos' => User::whereHas('rol', fn ($query) => $query->where('nombre', 'Postulante'))
                    ->where('activo', true)
                    ->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAuthorized($request);

        $validated = $request->validate($this->rules(), $this->messages());
        $rolPostulante = Rol::query()->where('nombre', 'Postulante')->firstOrFail();

        DB::transaction(function () use ($validated, $rolPostulante) {
            $user = User::create([
                'rol_id' => $rolPostulante->id,
                'name' => $validated['name'],
                'apellidos' => $validated['apellidos'],
                'email' => $validated['email'],
                'telefono' => $validated['telefono'],
                'documento_identidad' => strtoupper(trim($validated['documento_identidad'])),
                'direccion' => $validated['direccion'],
                'activo' => (bool) ($validated['activo'] ?? true),
                'password' => Hash::make($validated['password']),
            ]);

            $postulante = Postulante::create([
                'user_id' => $user->id,
                'codigo_postulante' => sprintf('PST-%05d', $user->id),
                'estado_postulacion' => 'CUENTA_CREADA',
                'estado_inscripcion' => 'PENDIENTE',
                'estado_documentos' => 'NO_DISPONIBLE',
                'estado_pago' => 'NO_HABILITADO',
                'estado_resultado' => 'NO_DISPONIBLE',
                'estado_grupo' => 'NO_ASIGNADO',
                'estado_evaluacion' => 'NO_HABILITADA',
                'observaciones' => '',
            ]);

            if ($this->hasAdministrativeInscriptionData($validated)) {
                $inscripcion = new Inscripcion([
                    'codigo_inscripcion' => sprintf('INS-%05d', $postulante->id),
                    'estado' => ! empty($validated['enviar_inscripcion']) ? 'ENVIADA' : 'BORRADOR',
                    'colegio_procedencia' => $validated['colegio_procedencia'] ?? '',
                    'ciudad_procedencia' => $validated['ciudad_procedencia'] ?? '',
                    'carrera_primera_opcion_id' => $validated['carrera_primera_opcion_id'] ?? null,
                    'carrera_segunda_opcion_id' => $validated['carrera_segunda_opcion_id'] ?? null,
                    'confirmo_datos' => (bool) ($validated['confirmo_datos'] ?? false),
                    'fecha_envio' => ! empty($validated['enviar_inscripcion']) ? now() : null,
                    'observaciones' => $validated['observaciones'] ?? '',
                ]);

                $postulante->inscripcion()->save($inscripcion);
            }

            PostulanteStateManager::sync($postulante->fresh());
        });

        return redirect()
            ->route('postulantes.index')
            ->with('postulantes_status', 'El postulante fue registrado correctamente.');
    }

    public function update(Request $request, Postulante $postulante): RedirectResponse
    {
        $this->ensureAuthorized($request);

        $validated = $request->validate($this->rules($postulante), $this->messages());

        DB::transaction(function () use ($validated, $postulante) {
            $postulante->user->update([
                'name' => $validated['name'],
                'apellidos' => $validated['apellidos'],
                'email' => $validated['email'],
                'telefono' => $validated['telefono'],
                'documento_identidad' => strtoupper(trim($validated['documento_identidad'])),
                'direccion' => $validated['direccion'],
                'activo' => (bool) ($validated['activo'] ?? true),
            ]);

            if (! empty($validated['password'])) {
                $postulante->user->update([
                    'password' => Hash::make($validated['password']),
                ]);
            }

            $inscripcion = $postulante->inscripcion()->firstOrNew();
            $inscripcion->fill([
                'codigo_inscripcion' => $inscripcion->codigo_inscripcion ?: sprintf('INS-%05d', $postulante->id),
                'estado' => ! empty($validated['enviar_inscripcion']) ? 'ENVIADA' : 'BORRADOR',
                'colegio_procedencia' => $validated['colegio_procedencia'] ?? '',
                'ciudad_procedencia' => $validated['ciudad_procedencia'] ?? '',
                'carrera_primera_opcion_id' => $validated['carrera_primera_opcion_id'] ?? null,
                'carrera_segunda_opcion_id' => $validated['carrera_segunda_opcion_id'] ?? null,
                'confirmo_datos' => (bool) ($validated['confirmo_datos'] ?? false),
                'fecha_envio' => ! empty($validated['enviar_inscripcion']) ? now() : null,
                'observaciones' => $validated['observaciones'] ?? '',
            ]);
            $postulante->inscripcion()->save($inscripcion);

            PostulanteStateManager::sync($postulante->fresh());
        });

        return redirect()
            ->route('postulantes.index', ['editar' => $postulante->id])
            ->with('postulantes_status', 'El postulante fue actualizado correctamente.');
    }

    public function toggleStatus(Request $request, Postulante $postulante): RedirectResponse
    {
        $this->ensureAuthorized($request);

        $postulante->user->update([
            'activo' => ! $postulante->user->activo,
        ]);

        return back()->with(
            'postulantes_status',
            $postulante->user->activo
                ? 'El postulante fue activado correctamente.'
                : 'El postulante fue inactivado correctamente.'
        );
    }

    public function destroy(Request $request, Postulante $postulante): RedirectResponse
    {
        $this->ensureAuthorized($request);

        DB::transaction(function () use ($postulante) {
            $postulante->documentos()->delete();
            $postulante->inscripcion()->delete();
            $postulante->user()->delete();
            $postulante->delete();
        });

        return redirect()
            ->route('postulantes.index')
            ->with('postulantes_status', 'El postulante fue eliminado correctamente.');
    }

    private function ensureAuthorized(Request $request): void
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);
    }

    private function hasAdministrativeInscriptionData(array $validated): bool
    {
        return filled($validated['colegio_procedencia'] ?? null)
            || filled($validated['ciudad_procedencia'] ?? null)
            || filled($validated['carrera_primera_opcion_id'] ?? null)
            || filled($validated['carrera_segunda_opcion_id'] ?? null);
    }

    private function rules(?Postulante $postulante = null): array
    {
        $passwordRules = $postulante
            ? ['nullable', 'confirmed', PasswordRules::strong()]
            : ['required', 'confirmed', PasswordRules::strong()];

        return [
            'name' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($postulante?->user_id),
            ],
            'telefono' => ['required', 'string', 'max:50'],
            'documento_identidad' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'documento_identidad')->ignore($postulante?->user_id),
            ],
            'direccion' => ['required', 'string', 'max:255'],
            'colegio_procedencia' => ['nullable', 'string', 'max:255'],
            'ciudad_procedencia' => ['nullable', 'string', 'max:255'],
            'carrera_primera_opcion_id' => ['nullable', 'integer', Rule::exists('carreras', 'id')],
            'carrera_segunda_opcion_id' => ['nullable', 'integer', 'different:carrera_primera_opcion_id', Rule::exists('carreras', 'id')],
            'confirmo_datos' => ['nullable', 'accepted'],
            'enviar_inscripcion' => ['nullable', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'activo' => ['nullable', 'boolean'],
            'password' => $passwordRules,
        ];
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Los nombres son obligatorios.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'email.required' => 'El correo electronico es obligatorio.',
            'email.email' => 'Ingresa un correo electronico valido.',
            'email.unique' => 'Ese correo electronico ya esta en uso.',
            'telefono.required' => 'El telefono es obligatorio.',
            'documento_identidad.required' => 'El documento de identidad es obligatorio.',
            'documento_identidad.unique' => 'Ese documento de identidad ya esta en uso.',
            'direccion.required' => 'La direccion es obligatoria.',
            'carrera_segunda_opcion_id.different' => 'La segunda opcion de carrera debe ser diferente a la primera.',
            'password.required' => 'La contrasena es obligatoria.',
            'password.confirmed' => 'La confirmacion de la contrasena no coincide.',
        ];
    }
}
