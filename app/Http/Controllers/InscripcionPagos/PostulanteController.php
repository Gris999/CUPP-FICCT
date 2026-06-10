<?php

namespace App\Http\Controllers\InscripcionPagos;

use App\Http\Controllers\Controller;
use App\Models\Postulante;
use App\Models\Rol;
use App\Models\User;
use App\Support\PostulanteStateManager;
use App\Support\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PostulanteController extends Controller
{
    public function create(): View
    {
        return view('inscripcion-pagos.registro-postulante');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'documento_identidad' => ['required', 'string', 'max:50', 'unique:users,documento_identidad'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'telefono' => ['required', 'string', 'max:50'],
            'direccion' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRules::strong()],
        ], [
            'name.required' => 'Los nombres son obligatorios.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'documento_identidad.required' => 'El documento de identidad es obligatorio.',
            'documento_identidad.unique' => 'Ese documento de identidad ya se encuentra registrado.',
            'email.required' => 'El correo electronico es obligatorio.',
            'email.email' => 'Ingresa un correo electronico valido.',
            'email.unique' => 'Ese correo electronico ya se encuentra registrado.',
            'telefono.required' => 'El telefono es obligatorio.',
            'direccion.required' => 'La direccion es obligatoria.',
            'password.required' => 'La contrasena es obligatoria.',
            'password.confirmed' => 'La confirmacion de la contrasena no coincide.',
        ]);

        $postulanteRole = Rol::query()
            ->where('nombre', 'Postulante')
            ->where('activo', true)
            ->firstOrFail();

        $user = DB::transaction(function () use ($validated, $postulanteRole) {
            $user = User::create([
                'rol_id' => $postulanteRole->id,
                'name' => $validated['name'],
                'apellidos' => $validated['apellidos'],
                'email' => $validated['email'],
                'telefono' => $validated['telefono'],
                'documento_identidad' => strtoupper(trim($validated['documento_identidad'])),
                'direccion' => $validated['direccion'],
                'activo' => true,
                'password' => $validated['password'],
                'ultimo_acceso' => now(),
            ]);

            Postulante::create($this->postulanteDefaults($user));

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('postulante.dashboard')
            ->with('postulante_status', 'Tu cuenta fue creada correctamente. Ya puedes continuar con tu proceso de admision.');
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->esPostulante(), 403);

        $postulante = Postulante::firstOrCreate(
            ['user_id' => $user->id],
            $this->postulanteDefaults($user)
        );

        PostulanteStateManager::sync($postulante->fresh());

        $postulante = $user->postulante()->with([
            'inscripcion.carreraPrimeraOpcion',
            'inscripcion.carreraSegundaOpcion',
            'documentos.requisito',
            'pagoActual',
        ])->firstOrFail();

        return view('inscripcion-pagos.dashboard-postulante', [
            'user' => $user,
            'postulante' => $postulante,
            'inscripcion' => $postulante->inscripcion,
            'steps' => $this->buildSteps($postulante),
            'nextAction' => $this->nextAction($postulante),
        ]);
    }

    private function postulanteDefaults(User $user): array
    {
        return [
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
        ];
    }

    private function buildSteps(Postulante $postulante): array
    {
        $hasInscripcion = (bool) $postulante->inscripcion;
        $inscripcionEstado = $postulante->inscripcion?->estado;
        $inscripcionFinalizada = in_array($inscripcionEstado, ['ENVIADA', 'APROBADA', 'RECHAZADA'], true);
        $documentosEnviados = $postulante->documentos->isNotEmpty();
        $paymentStatus = match ($postulante->estado_pago) {
            'APROBADO' => 'done',
            'PENDIENTE', 'EN_REVISION', 'OBSERVADO', 'RECHAZADO' => 'current',
            default => 'locked',
        };

        return [
            ['label' => 'Cuenta', 'status' => 'done'],
            ['label' => 'Inscripcion', 'status' => $hasInscripcion ? ($inscripcionFinalizada ? 'done' : 'current') : 'current'],
            ['label' => 'Documentos', 'status' => $documentosEnviados ? ($postulante->estado_documentos === 'APROBADO' ? 'done' : 'current') : ($hasInscripcion ? 'current' : 'locked')],
            ['label' => 'Pago', 'status' => $paymentStatus],
            ['label' => 'Grupo', 'status' => 'locked'],
            ['label' => 'Evaluacion', 'status' => 'locked'],
            ['label' => 'Resultado', 'status' => 'locked'],
        ];
    }

    private function nextAction(Postulante $postulante): array
    {
        if (! $postulante->inscripcion) {
            return [
                'title' => 'Completar inscripcion',
                'description' => 'Registra tus datos academicos, ciudad, colegio y carreras de preferencia para avanzar en el proceso.',
                'route' => route('inscripcion.index'),
                'button' => 'Ir a mi inscripcion',
            ];
        }

        if ($postulante->inscripcion->estado !== 'ENVIADA') {
            if ($postulante->inscripcion->estado === 'OBSERVADA') {
                return [
                    'title' => 'Corregir inscripcion observada',
                    'description' => 'El personal autorizado dejo observaciones sobre tu postulacion. Revisa el estado, corrige lo necesario y vuelve a enviarla.',
                    'route' => route('inscripcion.estado'),
                    'button' => 'Revisar observaciones',
                ];
            }

            if ($postulante->inscripcion->estado === 'APROBADA') {
                if (in_array($postulante->estado_pago, ['PENDIENTE', 'OBSERVADO', 'RECHAZADO'], true)) {
                    return [
                        'title' => 'Registrar pago de inscripcion',
                        'description' => 'Tus requisitos ya fueron aprobados. Ahora debes registrar el pago de inscripcion para seguir avanzando en el proceso.',
                        'route' => route('pagos.index'),
                        'button' => 'Ir al pago',
                    ];
                }

                if ($postulante->estado_pago === 'EN_REVISION') {
                    return [
                        'title' => 'Pago en revision',
                        'description' => 'Tu comprobante ya fue enviado y ahora esta siendo verificado por el personal autorizado.',
                        'route' => route('pagos.index'),
                        'button' => 'Ver pago',
                    ];
                }

                if ($postulante->estado_pago === 'APROBADO') {
                    return [
                        'title' => 'Pago aprobado',
                        'description' => 'Tu pago ya fue validado correctamente. Espera la siguiente etapa del proceso academico.',
                        'route' => route('inscripcion.estado'),
                        'button' => 'Ver estado',
                    ];
                }

                return [
                    'title' => 'Requisitos aprobados',
                    'description' => 'Tu inscripcion y los documentos obligatorios ya fueron aprobados. Revisa el estado del proceso para conocer el siguiente paso habilitado.',
                    'route' => route('inscripcion.estado'),
                    'button' => 'Ver estado',
                ];
            }

            if ($postulante->inscripcion->estado === 'RECHAZADA') {
                return [
                    'title' => 'Inscripcion rechazada',
                    'description' => 'La revision de tu postulacion fue rechazada. Consulta el estado del proceso para revisar las observaciones registradas.',
                    'route' => route('inscripcion.estado'),
                    'button' => 'Ver estado',
                ];
            }

            return [
                'title' => 'Enviar inscripcion',
                'description' => 'Tu formulario existe como borrador. Revisalo, confirma tus datos y envialo para continuar con la revision.',
                'route' => route('inscripcion.index'),
                'button' => 'Revisar borrador',
            ];
        }

        return [
            'title' => 'Consultar estado del proceso',
            'description' => 'Tu inscripcion ya fue enviada. Desde aqui puedes revisar tus carreras elegidas, documentos cargados y el estado general del proceso.',
            'route' => route('inscripcion.estado'),
            'button' => 'Ver estado',
        ];
    }
}
