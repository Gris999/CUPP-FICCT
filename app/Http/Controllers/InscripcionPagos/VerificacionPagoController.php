<?php

namespace App\Http\Controllers\InscripcionPagos;

use App\Http\Controllers\Controller;
use App\Models\Carrera;
use App\Models\Pago;
use App\Support\PostulanteStateManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VerificacionPagoController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAuthorized($request);

        $query = Pago::query()
            ->with([
                'postulante.user',
                'postulante.inscripcion.carreraPrimeraOpcion',
                'postulante.inscripcion.carreraSegundaOpcion',
                'revisor',
            ])
            ->when($request->filled('busqueda'), function ($builder) use ($request) {
                $term = trim((string) $request->string('busqueda'));

                $builder->where(function ($scoped) use ($term) {
                    $scoped->where('numero_transaccion', 'like', "%{$term}%")
                        ->orWhere('referencia_externa', 'like', "%{$term}%")
                        ->orWhereHas('postulante', function ($postulanteQuery) use ($term) {
                            $postulanteQuery->where('codigo_postulante', 'like', "%{$term}%")
                                ->orWhereHas('user', function ($userQuery) use ($term) {
                                    $userQuery->where('name', 'like', "%{$term}%")
                                        ->orWhere('apellidos', 'like', "%{$term}%")
                                        ->orWhere('email', 'like', "%{$term}%")
                                        ->orWhere('documento_identidad', 'like', "%{$term}%");
                                });
                        });
                });
            })
            ->when($request->filled('estado') && $request->string('estado')->value() !== 'TODOS', function ($builder) use ($request) {
                $builder->where('estado', $request->string('estado')->value());
            })
            ->when($request->filled('metodo_pago') && $request->string('metodo_pago')->value() !== 'TODOS', function ($builder) use ($request) {
                $builder->where('metodo_pago', $request->string('metodo_pago')->value());
            })
            ->when($request->filled('carrera_id'), function ($builder) use ($request) {
                $carreraId = $request->integer('carrera_id');

                $builder->whereHas('postulante.inscripcion', function ($inscripcionQuery) use ($carreraId) {
                    $inscripcionQuery
                        ->where('carrera_primera_opcion_id', $carreraId)
                        ->orWhere('carrera_segunda_opcion_id', $carreraId);
                });
            })
            ->orderByRaw("CASE estado WHEN 'BORRADOR' THEN 0 WHEN 'ENVIADO' THEN 1 WHEN 'OBSERVADO' THEN 2 WHEN 'VALIDADO' THEN 3 WHEN 'RECHAZADO' THEN 4 ELSE 5 END")
            ->latest();

        $pagos = $query->paginate(8)->withQueryString();
        $selectedId = $request->integer('pago');
        $pagoSeleccionado = $selectedId ? $pagos->getCollection()->firstWhere('id', $selectedId) : $pagos->first();

        if ($selectedId && ! $pagoSeleccionado) {
            $pagoSeleccionado = Pago::query()
                ->with(['postulante.user', 'postulante.inscripcion.carreraPrimeraOpcion', 'postulante.inscripcion.carreraSegundaOpcion', 'revisor'])
                ->find($selectedId);
        }

        return view('inscripcion-pagos.verificar-pagos', [
            'pagos' => $pagos,
            'pagoSeleccionado' => $pagoSeleccionado,
            'carreras' => Carrera::query()->activas()->orderBy('nombre')->get(),
            'filtros' => $request->only(['busqueda', 'estado', 'metodo_pago', 'carrera_id', 'pago']),
            'estadosPago' => [
                'BORRADOR' => 'Pendiente de confirmacion',
                'ENVIADO' => 'En revision',
                'OBSERVADO' => 'Observado',
                'VALIDADO' => 'Aprobado',
                'RECHAZADO' => 'Rechazado',
            ],
            'metodosPago' => [
                'CAJA' => 'Pago en caja',
                'STRIPE' => 'Stripe',
            ],
            'resumen' => [
                'pendientes' => Pago::whereIn('estado', ['BORRADOR', 'ENVIADO'])->count(),
                'observados' => Pago::where('estado', 'OBSERVADO')->count(),
                'aprobados' => Pago::where('estado', 'VALIDADO')->count(),
                'rechazados' => Pago::where('estado', 'RECHAZADO')->count(),
            ],
        ]);
    }

    public function updateRevision(Request $request, Pago $pago): RedirectResponse
    {
        $this->ensureAuthorized($request);

        if ($pago->metodo_pago === 'STRIPE') {
            return redirect()
                ->route('pagos.verificacion', $this->buildRedirectQuery($request, $pago->id))
                ->withErrors([
                    'estado' => 'Los pagos por Stripe se validan automaticamente y no pueden revisarse manualmente desde este panel.',
                ]);
        }

        $validated = $request->validate([
            'estado' => ['required', Rule::in(['VALIDADO', 'OBSERVADO', 'RECHAZADO'])],
            'observacion_revision' => ['nullable', 'string', 'max:1000'],
        ], [
            'estado.required' => 'Debes seleccionar una decision para el pago.',
        ]);

        if (in_array($validated['estado'], ['OBSERVADO', 'RECHAZADO'], true) && blank($validated['observacion_revision'] ?? '')) {
            return redirect()
                ->route('pagos.verificacion', $this->buildRedirectQuery($request, $pago->id))
                ->withErrors([
                    'observacion_revision' => 'Debes registrar una observacion para observar o rechazar el pago.',
                ]);
        }

        $pago->update([
            'estado' => $validated['estado'],
            'observacion_revision' => $validated['observacion_revision'] ?? '',
            'fecha_revision' => now(),
            'revisado_por' => $request->user()->id,
        ]);

        PostulanteStateManager::sync($pago->postulante()->firstOrFail()->fresh());

        return redirect()
            ->route('pagos.verificacion', $this->buildRedirectQuery($request, $pago->id))
            ->with('postulantes_status', 'La revision del pago fue actualizada correctamente.');
    }

    private function ensureAuthorized(Request $request): void
    {
        abort_unless($request->user()?->puedeGestionarPostulantes(), 403);
    }

    private function buildRedirectQuery(Request $request, int $pagoId): array
    {
        return array_filter([
            'busqueda' => $request->input('busqueda'),
            'estado' => $request->input('estado'),
            'metodo_pago' => $request->input('metodo_pago'),
            'carrera_id' => $request->input('carrera_id'),
            'pago' => $pagoId,
        ], fn ($value) => filled($value));
    }
}
