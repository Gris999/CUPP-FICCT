<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'El correo electronico es obligatorio.',
            'email.email' => 'Ingresa un correo electronico valido.',
            'password.required' => 'La contrasena es obligatoria.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user && ! $user->activo) {
            return back()
                ->withErrors([
                    'email' => 'Tu cuenta se encuentra inactiva. Contacta al administrador del sistema.',
                ])
                ->onlyInput('email');
        }

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'activo' => true,
        ])) {
            return back()
                ->withErrors([
                    'email' => 'Las credenciales proporcionadas no son validas.',
                ])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $request->user()->forceFill([
            'ultimo_acceso' => now(),
        ])->save();

        return redirect()->intended(route($request->user()->dashboardRoute()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
