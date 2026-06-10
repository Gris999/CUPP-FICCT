<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PerfilController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.perfil', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'telefono' => ['required', 'string', 'max:50'],
            'documento_identidad' => ['required', 'string', 'max:50'],
            'direccion' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Los nombres son obligatorios.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'email.required' => 'El correo electronico es obligatorio.',
            'email.email' => 'Ingresa un correo electronico valido.',
            'email.unique' => 'Ese correo electronico ya esta en uso.',
            'telefono.required' => 'El telefono es obligatorio.',
            'documento_identidad.required' => 'El documento de identidad es obligatorio.',
            'direccion.required' => 'La direccion es obligatoria.',
        ]);

        $user->update($validated);

        return back()->with('profile_status', 'La informacion personal fue actualizada correctamente.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRules::strong()],
        ], [
            'current_password.required' => 'La contrasena actual es obligatoria.',
            'password.required' => 'La nueva contrasena es obligatoria.',
            'password.confirmed' => 'La confirmacion de la nueva contrasena no coincide.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'La contrasena actual no es correcta.',
            ], 'passwordUpdate');
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('password_status', 'La contrasena fue actualizada correctamente.');
    }
}
