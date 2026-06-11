<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use App\Models\User;
use App\Support\PasswordRules;
use App\Support\BitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAdmin($request);

        $usuariosQuery = User::with('rol')
            ->when($request->filled('busqueda'), function ($query) use ($request) {
                $term = trim((string) $request->string('busqueda'));

                $query->where(function ($nested) use ($term) {
                    $nested->where('name', 'like', "%{$term}%")
                        ->orWhere('apellidos', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('rol_id'), fn ($query) => $query->where('rol_id', $request->integer('rol_id')))
            ->when($request->filled('estado'), function ($query) use ($request) {
                $estado = $request->string('estado')->value();

                if ($estado === 'activos') {
                    $query->where('activo', true);
                }

                if ($estado === 'inactivos') {
                    $query->where('activo', false);
                }
            })
            ->orderByDesc('activo')
            ->orderBy('name')
            ->orderBy('apellidos');

        $usuarios = $usuariosQuery->paginate(8)->withQueryString();
        $roles = Rol::where('activo', true)->orderBy('nombre')->get();

        $usuarioEditar = null;

        if ($request->filled('editar')) {
            $usuarioEditar = User::with('rol')->find($request->integer('editar'));
        }

        return view('auth.usuarios', [
            'usuarios' => $usuarios,
            'roles' => $roles,
            'usuarioEditar' => $usuarioEditar,
            'mostrarPanelNuevo' => $request->boolean('nuevo'),
            'filtros' => $request->only(['busqueda', 'rol_id', 'estado']),
            'resumen' => [
                'total' => User::count(),
                'activos' => User::where('activo', true)->count(),
                'inactivos' => User::where('activo', false)->count(),
                'administradores' => User::whereHas('rol', fn ($query) => $query->where('nombre', 'Administrador'))->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);

        $validated = $request->validate($this->rules(), $this->messages());

        $usuario = User::create([
            'name' => $validated['name'],
            'apellidos' => $validated['apellidos'],
            'email' => $validated['email'],
            'telefono' => $validated['telefono'],
            'documento_identidad' => $validated['documento_identidad'],
            'direccion' => $validated['direccion'],
            'rol_id' => $validated['rol_id'],
            'activo' => (bool) ($validated['activo'] ?? true),
            'password' => Hash::make($validated['password']),
        ]);

        app(BitacoraService::class)->log($request->user(), 'CREAR_USUARIO', 'Autenticacion y Administracion', "Creo usuario {$usuario->email}.", User::class, $usuario->id, [], $request);

        return redirect()
            ->route('usuarios.index')
            ->with('usuarios_status', 'El usuario fue creado correctamente.');
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $this->ensureAdmin($request);

        $validated = $request->validate(
            $this->rules($usuario),
            $this->messages()
        );

        if ($request->user()->is($usuario)) {
            $rolAdministrador = Rol::where('nombre', 'Administrador')->value('id');

            if ((int) $validated['rol_id'] !== (int) $rolAdministrador) {
                return back()->withErrors([
                    'editar' => 'No puedes cambiar tu propio rol de administrador desde este modulo.',
                ], 'usuarioUpdate');
            }

            if (! ($validated['activo'] ?? true)) {
                return back()->withErrors([
                    'editar' => 'No puedes inactivar tu propia cuenta desde este modulo.',
                ], 'usuarioUpdate');
            }
        }

        $payload = [
            'name' => $validated['name'],
            'apellidos' => $validated['apellidos'],
            'email' => $validated['email'],
            'telefono' => $validated['telefono'],
            'documento_identidad' => $validated['documento_identidad'],
            'direccion' => $validated['direccion'],
            'rol_id' => $validated['rol_id'],
            'activo' => (bool) ($validated['activo'] ?? true),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $usuario->update($payload);

        app(BitacoraService::class)->log($request->user(), 'ACTUALIZAR_USUARIO', 'Autenticacion y Administracion', "Actualizo usuario {$usuario->email}.", User::class, $usuario->id, [], $request);

        return redirect()
            ->route('usuarios.index', ['editar' => $usuario->id])
            ->with('usuarios_status', 'El usuario fue actualizado correctamente.');
    }

    public function toggleStatus(Request $request, User $usuario): RedirectResponse
    {
        $this->ensureAdmin($request);

        if ($request->user()->is($usuario)) {
            return back()->withErrors([
                'estado' => 'No puedes inactivar tu propia cuenta desde este modulo.',
            ], 'estadoUpdate');
        }

        $usuario->update([
            'activo' => ! $usuario->activo,
        ]);

        app(BitacoraService::class)->log($request->user(), 'CAMBIAR_ESTADO_USUARIO', 'Autenticacion y Administracion', "Cambio estado de usuario {$usuario->email}.", User::class, $usuario->id, ['activo' => $usuario->activo], $request);

        $mensaje = $usuario->activo
            ? 'El usuario fue activado correctamente.'
            : 'El usuario fue inactivado correctamente.';

        return back()->with('usuarios_status', $mensaje);
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->esAdministrador(), 403);
    }

    private function rules(?User $usuario = null): array
    {
        $passwordRules = $usuario
            ? ['nullable', 'confirmed', PasswordRules::strong()]
            : ['required', 'confirmed', PasswordRules::strong()];

        return [
            'name' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($usuario?->id),
            ],
            'telefono' => ['required', 'string', 'max:50'],
            'documento_identidad' => ['required', 'string', 'max:50'],
            'direccion' => ['required', 'string', 'max:255'],
            'rol_id' => ['required', 'integer', Rule::exists('roles', 'id')],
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
            'direccion.required' => 'La direccion es obligatoria.',
            'rol_id.required' => 'Debes seleccionar un rol.',
            'password.required' => 'La contrasena es obligatoria.',
            'password.confirmed' => 'La confirmacion de la contrasena no coincide.',
        ];
    }
}
