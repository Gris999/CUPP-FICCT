<?php

namespace App\Http\Controllers\AcademicoDocenteGrupos;

use App\Http\Controllers\Controller;
use App\Models\Docente;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DocenteController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAuthorized($request);

        $docentes = Docente::query()
            ->with('user')
            ->when($request->filled('busqueda'), function ($query) use ($request) {
                $term = trim((string) $request->string('busqueda'));

                $query->where(function ($scoped) use ($term) {
                    $scoped->where('codigo_docente', 'like', "%{$term}%")
                        ->orWhere('especialidad', 'like', "%{$term}%")
                        ->orWhereHas('user', function ($userQuery) use ($term) {
                            $userQuery->where('name', 'like', "%{$term}%")
                                ->orWhere('apellidos', 'like', "%{$term}%")
                                ->orWhere('email', 'like', "%{$term}%")
                                ->orWhere('documento_identidad', 'like', "%{$term}%");
                        });
                });
            })
            ->when($request->filled('estado') && $request->string('estado')->value() !== 'TODOS', function ($query) use ($request) {
                $query->where('estado', $request->string('estado')->value());
            })
            ->orderByRaw("CASE estado WHEN 'HABILITADO' THEN 0 WHEN 'INHABILITADO' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $docenteEditar = $request->filled('editar')
            ? Docente::with('user')->find($request->integer('editar'))
            : null;

        return view('academico-docente-grupos.docentes', [
            'docentes' => $docentes,
            'docenteEditar' => $docenteEditar,
            'mostrarPanelNuevo' => $request->boolean('nuevo'),
            'filtros' => $request->only(['busqueda', 'estado']),
            'resumen' => [
                'total' => Docente::count(),
                'habilitados' => Docente::where('estado', 'HABILITADO')->count(),
                'inhabilitados' => Docente::where('estado', 'INHABILITADO')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAuthorized($request);

        $validated = $request->validate($this->rules(), $this->messages());
        $plainPassword = $validated['password'] ?? $this->generatePassword();

        $docente = DB::transaction(function () use ($validated, $plainPassword) {
            $rolDocente = Rol::where('nombre', 'Docente')->firstOrFail();

            $user = User::create([
                'rol_id' => $rolDocente->id,
                'name' => $validated['name'],
                'apellidos' => $validated['apellidos'],
                'email' => $validated['email'],
                'telefono' => $validated['telefono'],
                'documento_identidad' => strtoupper(trim($validated['documento_identidad'])),
                'direccion' => $validated['direccion'] ?? 'FICCT - CUP',
                'fecha_nacimiento' => $validated['fecha_nacimiento'] ?? null,
                'sexo' => $validated['sexo'] ?? 'N',
                'activo' => (bool) ($validated['activo'] ?? true),
                'password' => Hash::make($plainPassword),
            ]);

            return Docente::create([
                'user_id' => $user->id,
                'codigo_docente' => $validated['codigo_docente'],
                'especialidad' => $validated['especialidad'] ?? '',
                'estado' => $validated['estado'],
                'observaciones' => $validated['observaciones'] ?? '',
            ]);
        });

        return redirect()
            ->route('docentes.index')
            ->with('docentes_status', 'El docente y su cuenta de acceso fueron registrados correctamente.')
            ->with('docente_credentials', [
                'nombre' => $docente->user->nombre_completo,
                'email' => $docente->user->email,
                'password' => $plainPassword,
                'motivo' => 'Credenciales iniciales',
            ]);
    }

    public function update(Request $request, Docente $docente): RedirectResponse
    {
        $this->ensureAuthorized($request);

        $validated = $request->validate($this->rules($docente), $this->messages());

        DB::transaction(function () use ($validated, $docente) {
            $docente->user->update([
                'name' => $validated['name'],
                'apellidos' => $validated['apellidos'],
                'email' => $validated['email'],
                'telefono' => $validated['telefono'],
                'documento_identidad' => strtoupper(trim($validated['documento_identidad'])),
                'direccion' => $validated['direccion'] ?? 'FICCT - CUP',
                'fecha_nacimiento' => $validated['fecha_nacimiento'] ?? null,
                'sexo' => $validated['sexo'] ?? 'N',
                'activo' => (bool) ($validated['activo'] ?? true),
            ]);

            $docente->update([
                'codigo_docente' => $validated['codigo_docente'],
                'especialidad' => $validated['especialidad'] ?? '',
                'estado' => $validated['estado'],
                'observaciones' => $validated['observaciones'] ?? '',
            ]);
        });

        return redirect()
            ->route('docentes.index', ['editar' => $docente->id])
            ->with('docentes_status', 'El docente fue actualizado correctamente.');
    }

    public function toggleStatus(Request $request, Docente $docente): RedirectResponse
    {
        $this->ensureAuthorized($request);

        $docente->update([
            'estado' => $docente->estado === 'HABILITADO' ? 'INHABILITADO' : 'HABILITADO',
        ]);

        return back()->with('docentes_status', 'El estado del docente fue actualizado correctamente.');
    }

    public function resetPassword(Request $request, Docente $docente): RedirectResponse
    {
        $this->ensureAuthorized($request);

        $plainPassword = $this->generatePassword();

        $docente->user->update([
            'password' => Hash::make($plainPassword),
            'activo' => true,
        ]);

        return back()
            ->with('docentes_status', 'La contrasena del docente fue reiniciada correctamente.')
            ->with('docente_credentials', [
                'nombre' => $docente->user->nombre_completo,
                'email' => $docente->user->email,
                'password' => $plainPassword,
                'motivo' => 'Reset de contrasena',
            ]);
    }

    private function ensureAuthorized(Request $request): void
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);
    }

    private function rules(?Docente $docente = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($docente?->user_id),
            ],
            'telefono' => ['required', 'string', 'max:50'],
            'documento_identidad' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'documento_identidad')->ignore($docente?->user_id),
            ],
            'direccion' => ['nullable', 'string', 'max:255'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'sexo' => ['nullable', Rule::in(['M', 'F', 'N'])],
            'activo' => ['nullable', 'boolean'],
            'codigo_docente' => [
                'required',
                'string',
                'max:50',
                Rule::unique('docentes', 'codigo_docente')->ignore($docente?->id),
            ],
            'especialidad' => ['nullable', 'string', 'max:255'],
            'estado' => ['required', Rule::in(['HABILITADO', 'INHABILITADO'])],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Los nombres son obligatorios.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'email.required' => 'El correo electronico es obligatorio.',
            'email.email' => 'Ingresa un correo electronico valido.',
            'email.unique' => 'Ese correo ya esta registrado.',
            'telefono.required' => 'El telefono es obligatorio.',
            'documento_identidad.required' => 'El documento de identidad es obligatorio.',
            'documento_identidad.unique' => 'Ese documento ya esta registrado.',
            'codigo_docente.required' => 'Debes registrar el codigo docente.',
            'codigo_docente.unique' => 'Ese codigo docente ya esta registrado.',
            'estado.required' => 'Debes seleccionar el estado del docente.',
            'password.confirmed' => 'La confirmacion de contrasena no coincide.',
            'password.min' => 'La contrasena debe tener al menos 8 caracteres.',
        ];
    }

    private function generatePassword(): string
    {
        return 'Docente'.random_int(1000, 9999).'!';
    }
}
