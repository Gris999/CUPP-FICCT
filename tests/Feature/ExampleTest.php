<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guest_users_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_login_screen_is_displayed(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Iniciar sesi');
    }

    public function test_registration_screen_for_postulantes_is_displayed(): void
    {
        $response = $this->get(route('postulantes.registro'));

        $response->assertOk();
        $response->assertSee('Registrar cuenta');
    }

    public function test_postulantes_can_register_and_are_redirected_to_their_dashboard(): void
    {
        $response = $this->post(route('postulantes.store'), [
            'name' => 'Pedro',
            'apellidos' => 'Alaca',
            'documento_identidad' => '12345678 LP',
            'email' => 'pedro@cupficct.test',
            'telefono' => '+59171234567',
            'direccion' => 'Plan Tres Mil, Santa Cruz',
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
        ]);

        $response->assertRedirect(route('postulante.dashboard'));
        $response->assertSessionHas('postulante_status');

        $user = User::where('email', 'pedro@cupficct.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Postulante', $user->rol?->nombre);
        $this->assertTrue($user->activo);

        $this->assertDatabaseHas('postulantes', [
            'user_id' => $user->id,
            'estado_postulacion' => 'CUENTA_CREADA',
            'estado_inscripcion' => 'PENDIENTE',
            'estado_documentos' => 'NO_DISPONIBLE',
            'estado_pago' => 'NO_HABILITADO',
            'estado_resultado' => 'NO_DISPONIBLE',
        ]);
    }

    public function test_registration_requires_a_strong_password(): void
    {
        $response = $this->from(route('postulantes.registro'))->post(route('postulantes.store'), [
            'name' => 'Pedro',
            'apellidos' => 'Alaca',
            'documento_identidad' => '99887766 LP',
            'email' => 'debil@cupficct.test',
            'telefono' => '+59170000011',
            'direccion' => 'Zona Norte',
            'password' => 'debil123',
            'password_confirmation' => 'debil123',
        ]);

        $response->assertRedirect(route('postulantes.registro'));
        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_users_can_authenticate_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'postulante@cupficct.test',
            'password' => 'secret123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'postulante@cupficct.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route($user->dashboardRoute()));
        $this->assertAuthenticatedAs($user);
    }

    public function test_users_cannot_authenticate_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@cupficct.test',
            'password' => 'secret123',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'admin@cupficct.test',
            'password' => 'incorrecta',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_users_can_log_out(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_recovery_screen_is_displayed(): void
    {
        $response = $this->get(route('password.recuperar'));

        $response->assertOk();
        $response->assertSee('Recuperar Contrase');
    }

    public function test_password_reset_link_is_generated_for_existing_user(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@cupficct.test',
        ]);

        $response = $this->from(route('password.recuperar'))->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertRedirect(route('password.recuperar'));
        $response->assertSessionHas('status');
        $response->assertSessionHas('reset_link');
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@cupficct.test',
            'password' => 'secret123',
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NuevaClave123!',
            'password_confirmation' => 'NuevaClave123!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $loginResponse = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'NuevaClave123!',
        ]);

        $loginResponse->assertRedirect(route($user->dashboardRoute()));
        $this->assertAuthenticated();
    }

    public function test_authenticated_users_can_view_their_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Juan',
            'apellidos' => 'Perez',
        ]);

        $response = $this->actingAs($user)->get(route('perfil.index'));

        $response->assertOk();
        $response->assertSee('Gestionar perfil');
        $response->assertSee('Juan Perez');
    }

    public function test_authenticated_users_can_update_their_profile_information(): void
    {
        $user = User::factory()->create([
            'name' => 'Juan',
            'apellidos' => 'Perez',
            'email' => 'juan@cupficct.test',
        ]);

        $response = $this->actingAs($user)->patch(route('perfil.update'), [
            'name' => 'Carlos',
            'apellidos' => 'Rojas',
            'email' => 'carlos@cupficct.test',
            'telefono' => '+591 71122334',
            'documento_identidad' => 'CI-998877',
            'direccion' => 'Av. Universidad 123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('profile_status');

        $user->refresh();

        $this->assertSame('Carlos', $user->name);
        $this->assertSame('Rojas', $user->apellidos);
        $this->assertSame('carlos@cupficct.test', $user->email);
    }

    public function test_authenticated_users_can_change_their_password(): void
    {
        $user = User::factory()->create([
            'email' => 'perfil@cupficct.test',
            'password' => 'anterior123',
        ]);

        $response = $this->actingAs($user)->put(route('perfil.password'), [
            'current_password' => 'anterior123',
            'password' => 'NuevaClave123!',
            'password_confirmation' => 'NuevaClave123!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('password_status');

        auth()->logout();

        $loginResponse = $this->post(route('login.store'), [
            'email' => 'perfil@cupficct.test',
            'password' => 'NuevaClave123!',
        ]);

        $loginResponse->assertRedirect(route($user->dashboardRoute()));
        $this->assertAuthenticated();
    }

    public function test_authenticated_users_cannot_change_their_password_with_invalid_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'anterior123',
        ]);

        $response = $this->actingAs($user)->from(route('perfil.index'))->put(route('perfil.password'), [
            'current_password' => 'incorrecta',
            'password' => 'NuevaClave123!',
            'password_confirmation' => 'NuevaClave123!',
        ]);

        $response->assertRedirect(route('perfil.index'));
        $response->assertSessionHasErrors('current_password', null, 'passwordUpdate');
    }

    public function test_inactive_users_cannot_authenticate(): void
    {
        User::factory()->create([
            'email' => 'inactivo@cupficct.test',
            'password' => 'secret123',
            'activo' => false,
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'inactivo@cupficct.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_administrators_can_view_user_management_module(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->get(route('usuarios.index'));

        $response->assertOk();
        $response->assertSee('Gestionar usuarios y roles');
    }

    public function test_non_admin_users_cannot_view_user_management_module(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('usuarios.index'));

        $response->assertForbidden();
    }

    public function test_administrators_can_create_users_from_management_module(): void
    {
        $admin = $this->createAdminUser();
        $rol = Rol::where('nombre', 'Coordinador Academico')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('usuarios.store'), [
            'name' => 'Mario',
            'apellidos' => 'Lopez',
            'email' => 'mario@cupficct.test',
            'telefono' => '+59170001122',
            'documento_identidad' => 'CI-700011',
            'direccion' => 'Bloque Central FICCT',
            'rol_id' => $rol->id,
            'activo' => 1,
            'password' => 'ClaveNueva123!',
            'password_confirmation' => 'ClaveNueva123!',
        ]);

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('usuarios_status');

        $this->assertDatabaseHas('users', [
            'email' => 'mario@cupficct.test',
            'rol_id' => $rol->id,
            'activo' => true,
        ]);
    }

    public function test_administrators_can_update_user_role_and_status(): void
    {
        $admin = $this->createAdminUser();
        $usuario = User::factory()->create([
            'email' => 'usuario@cupficct.test',
        ]);
        $rol = Rol::where('nombre', 'Autoridad Academica')->firstOrFail();

        $response = $this->actingAs($admin)->put(route('usuarios.update', $usuario), [
            'name' => 'Lucia',
            'apellidos' => 'Mendez',
            'email' => 'lucia@cupficct.test',
            'telefono' => '+59175556677',
            'documento_identidad' => 'CI-555666',
            'direccion' => 'Edificio Academico',
            'rol_id' => $rol->id,
            'activo' => 0,
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertRedirect(route('usuarios.index', ['editar' => $usuario->id]));
        $response->assertSessionHas('usuarios_status');

        $usuario->refresh();

        $this->assertSame('Lucia', $usuario->name);
        $this->assertSame($rol->id, $usuario->rol_id);
        $this->assertFalse($usuario->activo);
    }

    public function test_postulante_can_open_inscripcion_screen(): void
    {
        $user = $this->createPostulanteUser();

        $response = $this->actingAs($user)->get(route('inscripcion.index'));

        $response->assertOk();
        $response->assertSee('Nueva inscripcion');
    }

    public function test_postulante_can_save_inscripcion_as_draft(): void
    {
        $user = $this->createPostulanteUser();

        $response = $this->actingAs($user)->post(route('inscripcion.borrador'), [
            'name' => $user->name,
            'apellidos' => $user->apellidos,
            'documento_identidad' => $user->documento_identidad,
            'email' => $user->email,
            'telefono' => $user->telefono,
            'direccion' => $user->direccion,
            'fecha_nacimiento' => '2004-05-18',
            'sexo' => 'M',
            'colegio_procedencia' => 'Colegio Florida',
            'ciudad_procedencia' => 'Santa Cruz',
            'turno_preferido' => 'MANANA',
            'carrera_primera_opcion_id' => 1,
            'carrera_segunda_opcion_id' => 2,
            'confirmo_datos' => '1',
            'observaciones' => 'Borrador inicial',
        ]);

        $response->assertRedirect(route('inscripcion.index'));
        $response->assertSessionHas('inscripcion_status');

        $this->assertDatabaseHas('inscripciones', [
            'postulante_id' => $user->postulante->id,
            'estado' => 'BORRADOR',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $user->postulante->id,
            'estado_postulacion' => 'INSCRIPCION_BORRADOR',
        ]);
    }

    public function test_postulante_can_submit_inscripcion(): void
    {
        $user = $this->createPostulanteUser();

        $response = $this->actingAs($user)->post(route('inscripcion.enviar'), [
            'name' => $user->name,
            'apellidos' => $user->apellidos,
            'documento_identidad' => $user->documento_identidad,
            'email' => $user->email,
            'telefono' => $user->telefono,
            'direccion' => $user->direccion,
            'fecha_nacimiento' => '2004-05-18',
            'sexo' => 'M',
            'colegio_procedencia' => 'Colegio Florida',
            'ciudad_procedencia' => 'Santa Cruz',
            'turno_preferido' => 'MANANA',
            'carrera_primera_opcion_id' => 1,
            'carrera_segunda_opcion_id' => 2,
            'confirmo_datos' => '1',
            'observaciones' => 'Formulario final',
            'documentos' => [
                1 => UploadedFile::fake()->create('ci.pdf', 120, 'application/pdf'),
                2 => UploadedFile::fake()->create('bachiller.pdf', 120, 'application/pdf'),
                3 => UploadedFile::fake()->create('notas.pdf', 120, 'application/pdf'),
            ],
        ]);

        $response->assertRedirect(route('inscripcion.estado'));
        $response->assertSessionHas('inscripcion_status');

        $this->assertDatabaseHas('inscripciones', [
            'postulante_id' => $user->postulante->id,
            'estado' => 'ENVIADA',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $user->postulante->id,
            'estado_postulacion' => 'INSCRIPCION_ENVIADA',
        ]);
    }

    public function test_postulante_cannot_modify_inscripcion_after_it_has_been_sent(): void
    {
        Storage::fake('local');
        $user = $this->createPostulanteUser();

        $this->actingAs($user)->post(route('inscripcion.enviar'), [
            'name' => $user->name,
            'apellidos' => $user->apellidos,
            'documento_identidad' => $user->documento_identidad,
            'email' => $user->email,
            'telefono' => $user->telefono,
            'direccion' => $user->direccion,
            'fecha_nacimiento' => '2004-05-18',
            'sexo' => 'M',
            'colegio_procedencia' => 'Colegio Florida',
            'ciudad_procedencia' => 'Santa Cruz',
            'turno_preferido' => 'MANANA',
            'carrera_primera_opcion_id' => 1,
            'carrera_segunda_opcion_id' => 2,
            'confirmo_datos' => '1',
            'documentos' => [
                1 => UploadedFile::fake()->create('ci.pdf', 120, 'application/pdf'),
                2 => UploadedFile::fake()->create('bachiller.pdf', 120, 'application/pdf'),
                3 => UploadedFile::fake()->create('notas.pdf', 120, 'application/pdf'),
            ],
        ]);

        $response = $this->actingAs($user)->post(route('inscripcion.enviar'), [
            'name' => 'Nombre cambiado',
            'apellidos' => $user->apellidos,
            'documento_identidad' => $user->documento_identidad,
            'email' => $user->email,
            'telefono' => $user->telefono,
            'direccion' => 'Otra direccion',
            'fecha_nacimiento' => '2004-05-18',
            'sexo' => 'M',
            'colegio_procedencia' => 'Otro colegio',
            'ciudad_procedencia' => 'Santa Cruz',
            'turno_preferido' => 'TARDE',
            'carrera_primera_opcion_id' => 1,
            'carrera_segunda_opcion_id' => 2,
            'confirmo_datos' => '1',
        ]);

        $response->assertRedirect(route('inscripcion.estado'));
        $response->assertSessionHas('inscripcion_status');

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
            'name' => 'Nombre cambiado',
            'direccion' => 'Otra direccion',
        ]);
    }

    public function test_requisitos_route_redirects_to_estado_de_inscripcion(): void
    {
        $user = $this->createPostulanteUser();

        $response = $this->actingAs($user)->get(route('requisitos.index'));

        $response->assertRedirect(route('inscripcion.estado'));
        $response->assertSessionHas('inscripcion_status');
    }

    public function test_admin_and_coordinator_can_view_postulante_management(): void
    {
        $admin = $this->createAdminUser();
        $coordinador = $this->createCoordinadorUser();

        $this->actingAs($admin)
            ->get(route('postulantes.index'))
            ->assertOk()
            ->assertSee('Gestion de postulantes');

        $this->actingAs($coordinador)
            ->get(route('postulantes.index'))
            ->assertOk()
            ->assertSee('Gestion de postulantes');
    }

    public function test_postulante_management_uses_compact_dashboard_pagination(): void
    {
        $admin = $this->createAdminUser();

        for ($index = 1; $index <= 9; $index++) {
            $this->createPostulanteUser([
                'email' => "pagina{$index}@cupficct.test",
                'documento_identidad' => "PAG-{$index}",
            ]);
        }

        $this->actingAs($admin)
            ->get(route('postulantes.index'))
            ->assertOk()
            ->assertSee('dashboard-pagination', false)
            ->assertSee('Siguiente')
            ->assertDontSee('pagination.previous')
            ->assertDontSee('pagination.next');
    }

    public function test_admin_and_coordinator_can_view_requirements_verification_module(): void
    {
        $admin = $this->createAdminUser();
        $coordinador = $this->createCoordinadorUser();

        $this->createSubmittedPostulanteWithDocuments();

        $this->actingAs($admin)
            ->get(route('requisitos.verificacion'))
            ->assertOk()
            ->assertSee('Verificar requisitos del postulante');

        $this->actingAs($coordinador)
            ->get(route('requisitos.verificacion'))
            ->assertOk()
            ->assertSee('Verificar requisitos del postulante');
    }

    public function test_requirements_verification_view_shows_real_required_approval_progress(): void
    {
        $admin = $this->createAdminUser();
        $postulanteUser = $this->createSubmittedPostulanteWithDocuments();
        $postulante = $postulanteUser->postulante()->with('documentos')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('requisitos.verificacion', ['postulante' => $postulante->id]))
            ->assertOk()
            ->assertSee('Documentos obligatorios aprobados')
            ->assertSee('0/3')
            ->assertSee('Guardar documentos');

        $payload = ['documentos' => []];

        foreach ($postulante->documentos()->whereIn('documento_requisito_id', [1, 2, 3])->get() as $documento) {
            $payload['documentos'][$documento->id] = [
                'estado' => 'APROBADO',
                'observacion' => '',
            ];
        }

        $this->actingAs($admin)
            ->patch(route('requisitos.documentos.bulk-update', $postulante), $payload)
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('requisitos.verificacion', ['postulante' => $postulante->id]))
            ->assertOk()
            ->assertSee('3/3');
    }

    public function test_postulante_cannot_view_postulante_management(): void
    {
        $user = $this->createPostulanteUser();

        $this->actingAs($user)
            ->get(route('postulantes.index'))
            ->assertForbidden();
    }

    public function test_postulante_cannot_view_requirements_verification_module(): void
    {
        $user = $this->createPostulanteUser();

        $this->actingAs($user)
            ->get(route('requisitos.verificacion'))
            ->assertForbidden();
    }

    public function test_coordinator_can_observe_a_postulante_revision_and_unlock_editing(): void
    {
        $coordinador = $this->createCoordinadorUser();
        $postulanteUser = $this->createSubmittedPostulanteWithDocuments();
        $postulante = $postulanteUser->postulante()->with('documentos', 'inscripcion')->firstOrFail();
        $documento = $postulante->documentos()->firstOrFail();

        $this->actingAs($coordinador)->patch(route('requisitos.documentos.update', $documento), [
            'estado' => 'OBSERVADO',
            'observacion' => 'La imagen del documento no es legible.',
        ])->assertRedirect();

        $this->actingAs($coordinador)->patch(route('requisitos.revision.update', $postulante), [
            'estado_revision' => 'OBSERVADA',
            'observaciones' => 'Debes reemplazar el documento observado y reenviar la inscripcion.',
        ])->assertRedirect();

        $this->assertDatabaseHas('inscripciones', [
            'postulante_id' => $postulante->id,
            'estado' => 'OBSERVADA',
        ]);

        $this->assertDatabaseHas('documento_postulantes', [
            'id' => $documento->id,
            'estado' => 'OBSERVADO',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $postulante->id,
            'estado_postulacion' => 'DOCUMENTOS_OBSERVADOS',
            'estado_inscripcion' => 'OBSERVADA',
        ]);

        $this->actingAs($postulanteUser)
            ->get(route('inscripcion.index'))
            ->assertOk()
            ->assertSee('Enviar inscripcion')
            ->assertSee('Guardar borrador')
            ->assertSee('OBSERVADA');
    }

    public function test_document_review_requires_observation_when_marked_as_observed_or_rejected(): void
    {
        $coordinador = $this->createCoordinadorUser();
        $postulanteUser = $this->createSubmittedPostulanteWithDocuments();
        $postulante = $postulanteUser->postulante()->with('documentos')->firstOrFail();
        $documento = $postulante->documentos()->firstOrFail();

        $response = $this->actingAs($coordinador)->patch(route('requisitos.documentos.update', $documento), [
            'estado' => 'OBSERVADO',
            'observacion' => '',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('observacion');

        $this->assertDatabaseHas('documento_postulantes', [
            'id' => $documento->id,
            'estado' => 'ENVIADO',
        ]);
    }

    public function test_admin_can_approve_a_postulante_revision_when_required_documents_are_approved(): void
    {
        $admin = $this->createAdminUser();
        $postulanteUser = $this->createSubmittedPostulanteWithDocuments();
        $postulante = $postulanteUser->postulante()->with('documentos', 'inscripcion')->firstOrFail();

        $payload = ['documentos' => []];

        foreach ($postulante->documentos as $documento) {
            $payload['documentos'][$documento->id] = [
                'estado' => 'APROBADO',
                'observacion' => '',
            ];
        }

        $this->actingAs($admin)
            ->patch(route('requisitos.documentos.bulk-update', $postulante), $payload)
            ->assertRedirect();

        $this->actingAs($admin)->patch(route('requisitos.revision.update', $postulante), [
            'estado_revision' => 'APROBADA',
            'observaciones' => 'Toda la documentacion obligatoria fue validada correctamente.',
        ])->assertRedirect();

        $this->assertDatabaseHas('inscripciones', [
            'postulante_id' => $postulante->id,
            'estado' => 'APROBADA',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $postulante->id,
            'estado_postulacion' => 'DOCUMENTOS_APROBADOS',
            'estado_documentos' => 'APROBADO',
        ]);
    }

    public function test_postulante_can_view_payment_screen_after_document_approval(): void
    {
        $user = $this->createApprovedPostulanteForPayment();

        $response = $this->actingAs($user)->get(route('pagos.index'));

        $response->assertOk();
        $response->assertSee('Pago de inscripcion');
        $response->assertSee('Mis documentos');
        $response->assertDontSee('Mi grupo');
        $response->assertSee('PENDIENTE');
    }

    public function test_postulante_dashboard_unlocks_academic_package_after_inscription_is_finalized(): void
    {
        $user = $this->createApprovedPostulanteForPayment();
        $postulante = $user->postulante()->with('inscripcion')->firstOrFail();

        \App\Models\Pago::create([
            'postulante_id' => $postulante->id,
            'inscripcion_id' => $postulante->inscripcion->id,
            'metodo_pago' => 'STRIPE',
            'estado' => 'VALIDADO',
            'monto' => 100,
            'moneda' => 'USD',
            'numero_transaccion' => 'pi_test_sidebar_unlock',
            'referencia_externa' => 'cs_test_sidebar_unlock',
            'archivo_comprobante' => '',
            'observacion_postulante' => '',
            'observacion_revision' => '',
            'fecha_pago' => now()->toDateString(),
            'fecha_envio' => now(),
            'fecha_revision' => now(),
            'revisado_por' => null,
            'stripe_payment_intent_id' => 'pi_test_sidebar_unlock',
            'stripe_checkout_session_id' => 'cs_test_sidebar_unlock',
            'payload_pasarela' => null,
        ]);

        \App\Support\PostulanteStateManager::sync($postulante->fresh());

        $response = $this->actingAs($user->fresh())->get(route('pagos.index'));

        $response->assertOk();
        $response->assertSee('Pago de inscripcion');
        $response->assertSee('Mis documentos');
        $response->assertSee('Mi grupo');
        $response->assertSee('Mi horario');
        $response->assertSee('Mis materias');
    }

    public function test_postulante_cannot_send_manual_payment_before_document_approval(): void
    {
        Storage::fake('local');
        $user = $this->createPostulanteUser();

        $response = $this->actingAs($user)->post(route('pagos.manual.store'), [
            'fecha_pago' => now()->toDateString(),
            'numero_transaccion' => 'DEP-001',
            'archivo_comprobante' => UploadedFile::fake()->create('pago.png', 120, 'image/png'),
        ]);

        $response->assertRedirect(route('pagos.index'));
        $response->assertSessionHas('inscripcion_status');

        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_postulante_can_submit_manual_payment_when_payment_is_enabled(): void
    {
        Storage::fake('local');
        $user = $this->createApprovedPostulanteForPayment();

        $response = $this->actingAs($user)->post(route('pagos.manual.store'), [
            'fecha_pago' => now()->toDateString(),
            'numero_transaccion' => 'DEP-002',
            'observacion_postulante' => 'Pago realizado en caja.',
            'archivo_comprobante' => UploadedFile::fake()->create('comprobante.png', 120, 'image/png'),
        ]);

        $response->assertRedirect(route('pagos.index'));
        $response->assertSessionHas('inscripcion_status');

        $this->assertDatabaseHas('pagos', [
            'postulante_id' => $user->postulante->id,
            'metodo_pago' => 'CAJA',
            'estado' => 'ENVIADO',
            'numero_transaccion' => 'DEP-002',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $user->postulante->id,
            'estado_pago' => 'EN_REVISION',
        ]);
    }

    public function test_admin_and_coordinator_can_view_payment_verification_module(): void
    {
        $admin = $this->createAdminUser();
        $coordinador = $this->createCoordinadorUser();
        $this->createManualPaymentForReview();

        $this->actingAs($admin)
            ->get(route('pagos.verificacion'))
            ->assertOk()
            ->assertSee('Verificar pagos');

        $this->actingAs($coordinador)
            ->get(route('pagos.verificacion'))
            ->assertOk()
            ->assertSee('Verificar pagos');
    }

    public function test_coordinator_can_observe_a_manual_payment(): void
    {
        $coordinador = $this->createCoordinadorUser();
        $user = $this->createManualPaymentForReview();
        $pago = $user->postulante->pagoActual()->firstOrFail();

        $response = $this->actingAs($coordinador)->patch(route('pagos.revision.update', $pago), [
            'estado' => 'OBSERVADO',
            'observacion_revision' => 'El comprobante no es legible.',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('pagos', [
            'id' => $pago->id,
            'estado' => 'OBSERVADO',
            'observacion_revision' => 'El comprobante no es legible.',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $user->postulante->id,
            'estado_pago' => 'OBSERVADO',
        ]);
    }

    public function test_admin_can_approve_a_manual_payment(): void
    {
        $admin = $this->createAdminUser();
        $user = $this->createManualPaymentForReview();
        $pago = $user->postulante->pagoActual()->firstOrFail();

        $response = $this->actingAs($admin)->patch(route('pagos.revision.update', $pago), [
            'estado' => 'VALIDADO',
            'observacion_revision' => 'Pago confirmado correctamente.',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('pagos', [
            'id' => $pago->id,
            'estado' => 'VALIDADO',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $user->postulante->id,
            'estado_pago' => 'APROBADO',
            'estado_postulacion' => 'INSCRIPCION_FINALIZADA',
        ]);
    }

    public function test_postulante_can_start_a_stripe_checkout_session(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_123',
                'url' => 'https://checkout.stripe.test/session/cs_test_123',
            ], 200),
        ]);

        config()->set('services.stripe.secret', 'sk_test_example');
        config()->set('services.stripe.currency', 'usd');
        config()->set('services.stripe.amount', 10000);

        $user = $this->createApprovedPostulanteForPayment();

        $response = $this->actingAs($user)->post(route('pagos.stripe.checkout'));

        $response->assertRedirect('https://checkout.stripe.test/session/cs_test_123');

        $this->assertDatabaseHas('pagos', [
            'postulante_id' => $user->postulante->id,
            'metodo_pago' => 'STRIPE',
            'estado' => 'BORRADOR',
            'stripe_checkout_session_id' => 'cs_test_123',
        ]);
    }

    public function test_stripe_checkout_handles_connection_errors_without_breaking_the_app(): void
    {
        Http::fake(function () {
            throw new ConnectionException('SSL certificate problem');
        });

        config()->set('services.stripe.secret', 'sk_test_example');
        config()->set('services.stripe.currency', 'usd');
        config()->set('services.stripe.amount', 10000);
        config()->set('services.stripe.verify_ssl', true);

        $user = $this->createApprovedPostulanteForPayment();

        $response = $this->actingAs($user)->from(route('pagos.index'))->post(route('pagos.stripe.checkout'));

        $response->assertRedirect(route('pagos.index'));
        $response->assertSessionHasErrors('stripe');
    }

    public function test_stripe_webhook_marks_payment_as_approved(): void
    {
        config()->set('services.stripe.webhook_secret', 'whsec_test');

        $user = $this->createApprovedPostulanteForPayment();

        \App\Models\Pago::create([
            'postulante_id' => $user->postulante->id,
            'inscripcion_id' => $user->postulante->inscripcion->id,
            'metodo_pago' => 'STRIPE',
            'estado' => 'BORRADOR',
            'monto' => 100,
            'moneda' => 'USD',
            'numero_transaccion' => '',
            'referencia_externa' => 'cs_test_789',
            'archivo_comprobante' => '',
            'observacion_postulante' => '',
            'observacion_revision' => '',
            'fecha_envio' => now(),
            'stripe_payment_intent_id' => '',
            'stripe_checkout_session_id' => 'cs_test_789',
            'payload_pasarela' => null,
        ]);

        $payload = json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_789',
                    'payment_intent' => 'pi_test_789',
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');

        $response = $this->call('POST', route('stripe.webhook'), [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$signature,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $response->assertOk();

        $this->assertDatabaseHas('pagos', [
            'stripe_checkout_session_id' => 'cs_test_789',
            'estado' => 'VALIDADO',
            'stripe_payment_intent_id' => 'pi_test_789',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $user->postulante->id,
            'estado_pago' => 'APROBADO',
            'estado_postulacion' => 'INSCRIPCION_FINALIZADA',
        ]);
    }

    public function test_payment_page_recovers_a_paid_stripe_session_when_webhook_was_not_received(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_recovery' => Http::response([
                'id' => 'cs_test_recovery',
                'status' => 'complete',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_recovery',
            ], 200),
        ]);

        config()->set('services.stripe.secret', 'sk_test_example');
        config()->set('services.stripe.verify_ssl', false);

        $user = $this->createApprovedPostulanteForPayment();

        \App\Models\Pago::create([
            'postulante_id' => $user->postulante->id,
            'inscripcion_id' => $user->postulante->inscripcion->id,
            'metodo_pago' => 'STRIPE',
            'estado' => 'BORRADOR',
            'monto' => 100,
            'moneda' => 'USD',
            'numero_transaccion' => '',
            'referencia_externa' => 'cs_test_recovery',
            'archivo_comprobante' => '',
            'observacion_postulante' => '',
            'observacion_revision' => '',
            'fecha_envio' => now(),
            'stripe_payment_intent_id' => '',
            'stripe_checkout_session_id' => 'cs_test_recovery',
            'payload_pasarela' => null,
        ]);

        $response = $this->actingAs($user)->get(route('pagos.index'));

        $response->assertOk();

        $this->assertDatabaseHas('pagos', [
            'stripe_checkout_session_id' => 'cs_test_recovery',
            'estado' => 'VALIDADO',
            'stripe_payment_intent_id' => 'pi_test_recovery',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $user->postulante->id,
            'estado_pago' => 'APROBADO',
            'estado_postulacion' => 'INSCRIPCION_FINALIZADA',
        ]);
    }

    public function test_stripe_success_route_confirms_the_paid_session_and_closes_the_payment_stage(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_success_route' => Http::response([
                'id' => 'cs_test_success_route',
                'status' => 'complete',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_success_route',
            ], 200),
        ]);

        config()->set('services.stripe.secret', 'sk_test_example');
        config()->set('services.stripe.verify_ssl', false);

        $user = $this->createApprovedPostulanteForPayment();

        \App\Models\Pago::create([
            'postulante_id' => $user->postulante->id,
            'inscripcion_id' => $user->postulante->inscripcion->id,
            'metodo_pago' => 'STRIPE',
            'estado' => 'BORRADOR',
            'monto' => 100,
            'moneda' => 'USD',
            'numero_transaccion' => '',
            'referencia_externa' => '',
            'archivo_comprobante' => '',
            'observacion_postulante' => '',
            'observacion_revision' => '',
            'fecha_envio' => now(),
            'stripe_payment_intent_id' => '',
            'stripe_checkout_session_id' => '',
            'payload_pasarela' => null,
        ]);

        $response = $this->actingAs($user)->get(route('pagos.stripe.success', [
            'session_id' => 'cs_test_success_route',
        ]));

        $response->assertRedirect(route('pagos.index'));
        $response->assertSessionHas('inscripcion_status');

        $this->assertDatabaseHas('pagos', [
            'postulante_id' => $user->postulante->id,
            'stripe_checkout_session_id' => 'cs_test_success_route',
            'stripe_payment_intent_id' => 'pi_test_success_route',
            'estado' => 'VALIDADO',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $user->postulante->id,
            'estado_pago' => 'APROBADO',
            'estado_postulacion' => 'INSCRIPCION_FINALIZADA',
        ]);
    }

    public function test_payment_page_hides_new_payment_options_after_stripe_payment_is_approved(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_paid_ui' => Http::response([
                'id' => 'cs_test_paid_ui',
                'status' => 'complete',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_paid_ui',
            ], 200),
        ]);

        config()->set('services.stripe.secret', 'sk_test_example');
        config()->set('services.stripe.verify_ssl', false);

        $user = $this->createApprovedPostulanteForPayment();

        \App\Models\Pago::create([
            'postulante_id' => $user->postulante->id,
            'inscripcion_id' => $user->postulante->inscripcion->id,
            'metodo_pago' => 'STRIPE',
            'estado' => 'BORRADOR',
            'monto' => 100,
            'moneda' => 'USD',
            'numero_transaccion' => '',
            'referencia_externa' => 'cs_test_paid_ui',
            'archivo_comprobante' => '',
            'observacion_postulante' => '',
            'observacion_revision' => '',
            'fecha_envio' => now(),
            'stripe_payment_intent_id' => '',
            'stripe_checkout_session_id' => 'cs_test_paid_ui',
            'payload_pasarela' => null,
        ]);

        $response = $this->actingAs($user)->get(route('pagos.index'));

        $response->assertOk();
        $response->assertSee('Pago confirmado');
        $response->assertSee('Pago confirmado por Stripe');
        $response->assertSee('Etapa cerrada');
        $response->assertDontSee('Intento registrado');
    }

    public function test_expired_stripe_session_is_marked_as_observed_and_allows_retry(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_expired_ui' => Http::response([
                'id' => 'cs_test_expired_ui',
                'status' => 'expired',
                'payment_status' => 'unpaid',
                'payment_intent' => null,
            ], 200),
        ]);

        config()->set('services.stripe.secret', 'sk_test_example');
        config()->set('services.stripe.verify_ssl', false);

        $user = $this->createApprovedPostulanteForPayment();

        \App\Models\Pago::create([
            'postulante_id' => $user->postulante->id,
            'inscripcion_id' => $user->postulante->inscripcion->id,
            'metodo_pago' => 'STRIPE',
            'estado' => 'BORRADOR',
            'monto' => 100,
            'moneda' => 'USD',
            'numero_transaccion' => '',
            'referencia_externa' => 'cs_test_expired_ui',
            'archivo_comprobante' => '',
            'observacion_postulante' => '',
            'observacion_revision' => '',
            'fecha_envio' => now(),
            'stripe_payment_intent_id' => '',
            'stripe_checkout_session_id' => 'cs_test_expired_ui',
            'payload_pasarela' => null,
        ]);

        $response = $this->actingAs($user)->get(route('pagos.index'));

        $response->assertOk();
        $response->assertSee('Pagar con Stripe');
        $response->assertDontSee('Actualizar estado del pago');

        $this->assertDatabaseHas('pagos', [
            'stripe_checkout_session_id' => 'cs_test_expired_ui',
            'estado' => 'OBSERVADO',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'id' => $user->postulante->id,
            'estado_pago' => 'OBSERVADO',
        ]);
    }

    public function test_revision_cannot_be_observed_without_documents_marked_as_observed_or_rejected(): void
    {
        $coordinador = $this->createCoordinadorUser();
        $postulanteUser = $this->createSubmittedPostulanteWithDocuments();
        $postulante = $postulanteUser->postulante()->with('documentos', 'inscripcion')->firstOrFail();

        $response = $this->actingAs($coordinador)->patch(route('requisitos.revision.update', $postulante), [
            'estado_revision' => 'OBSERVADA',
            'observaciones' => 'Se requiere una correccion general.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('estado_revision');

        $this->assertDatabaseHas('inscripciones', [
            'postulante_id' => $postulante->id,
            'estado' => 'ENVIADA',
        ]);
    }

    public function test_revision_cannot_be_rejected_without_a_rejected_document(): void
    {
        $coordinador = $this->createCoordinadorUser();
        $postulanteUser = $this->createSubmittedPostulanteWithDocuments();
        $postulante = $postulanteUser->postulante()->with('documentos', 'inscripcion')->firstOrFail();
        $documento = $postulante->documentos()->firstOrFail();

        $this->actingAs($coordinador)->patch(route('requisitos.documentos.update', $documento), [
            'estado' => 'OBSERVADO',
            'observacion' => 'Debes reenviar este requisito.',
        ])->assertRedirect();

        $response = $this->actingAs($coordinador)->patch(route('requisitos.revision.update', $postulante), [
            'estado_revision' => 'RECHAZADA',
            'observaciones' => 'No corresponde aprobar esta etapa.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('estado_revision');

        $this->assertDatabaseHas('inscripciones', [
            'postulante_id' => $postulante->id,
            'estado' => 'ENVIADA',
        ]);
    }

    public function test_closed_requirements_review_cannot_be_modified_again_on_same_submission(): void
    {
        $admin = $this->createAdminUser();
        $postulanteUser = $this->createApprovedPostulanteForPayment();
        $postulante = $postulanteUser->postulante()->with('documentos', 'inscripcion')->firstOrFail();
        $documento = $postulante->documentos()->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('requisitos.documentos.update', $documento), [
                'estado' => 'RECHAZADO',
                'observacion' => 'No deberia cambiarse despues del cierre.',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->patch(route('requisitos.revision.update', $postulante), [
                'estado_revision' => 'RECHAZADA',
                'observaciones' => 'No deberia permitir una segunda decision.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('inscripciones', [
            'postulante_id' => $postulante->id,
            'estado' => 'APROBADA',
        ]);

        $this->assertDatabaseHas('documento_postulantes', [
            'id' => $documento->id,
            'estado' => 'APROBADO',
        ]);
    }

    public function test_academic_group_generation_creates_eleven_groups_for_701_finalized_postulantes(): void
    {
        $this->seedAcademicBase();
        $this->createFinalizedPostulantesForGroups(701, 'MANANA');

        $result = app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $this->assertSame(701, $result['postulantes_asignados']);
        $this->assertSame(11, $result['grupos_creados']);
        $this->assertDatabaseCount('grupos', 11);
        $this->assertDatabaseCount('grupo_postulantes', 701);
        $this->assertDatabaseCount('horarios', 110);
        $this->assertDatabaseHas('grupos', [
            'codigo' => 'M-011',
            'cantidad_postulantes' => 1,
        ]);
    }

    public function test_admin_can_generate_academic_groups_from_dashboard(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $this->createFinalizedPostulantesForGroups(71, 'TARDE');

        $response = $this->actingAs($admin)->post(route('grupos.generar'));

        $response->assertRedirect(route('grupos.index'));
        $response->assertSessionHas('academico_status');

        $this->assertDatabaseCount('grupos', 2);
        $this->assertDatabaseCount('grupo_postulantes', 71);
        $this->assertDatabaseHas('grupos', [
            'codigo' => 'T-002',
            'cantidad_postulantes' => 1,
        ]);
    }

    public function test_group_generation_uses_total_capacity_before_turn_preference(): void
    {
        $this->seedAcademicBase();
        $this->createFinalizedPostulantesForGroups(5, 'MANANA', 1);
        $this->createFinalizedPostulantesForGroups(4, 'TARDE', 100);
        $this->createFinalizedPostulantesForGroups(4, 'NOCHE', 200);

        $result = app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $this->assertSame(13, $result['postulantes_asignados']);
        $this->assertSame(1, $result['grupos_creados']);
        $this->assertDatabaseCount('grupos', 1);
        $this->assertDatabaseCount('grupo_postulantes', 13);
        $this->assertDatabaseHas('grupos', [
            'codigo' => 'M-001',
            'cantidad_postulantes' => 13,
        ]);
    }

    public function test_admin_can_view_and_update_academic_configuration(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $gestion = \App\Models\GestionAcademica::query()->activa()->firstOrFail();
        $materia = \App\Models\Materia::query()->where('codigo', 'MAT')->firstOrFail();
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $turno = \App\Models\Turno::query()->where('codigo', 'MANANA')->firstOrFail();
        $plantilla = \App\Models\PlantillaHorario::query()->where('turno_id', $turno->id)->firstOrFail();
        $fisica = \App\Models\Materia::query()->where('codigo', 'FIS')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('academico.configuracion'))
            ->assertOk()
            ->assertSee('Configuracion academica')
            ->assertSee('Matematica')
            ->assertSee('Aula');

        $response = $this->actingAs($admin)->patch(route('academico.configuracion.gestion', $gestion), [
            'nombre' => 'CUP I-2026 Actualizado',
            'codigo' => 'CUP-I-2026',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2026-06-30',
            'capacidad_maxima_grupo' => 65,
            'estado' => 'ACTIVA',
            'activa' => '1',
        ]);

        $response->assertRedirect(route('academico.configuracion'));
        $response->assertSessionHas('academico_status');

        $this->assertDatabaseHas('gestiones_academicas', [
            'id' => $gestion->id,
            'nombre' => 'CUP I-2026 Actualizado',
            'capacidad_maxima_grupo' => 65,
            'estado' => 'ACTIVA',
            'activa' => true,
        ]);

        $this->actingAs($admin)->patch(route('academico.configuracion.materias.update', $materia), [
            'codigo' => 'MAT',
            'nombre' => 'Matematica CUP',
            'descripcion' => 'Materia ajustada desde configuracion.',
            'orden' => 1,
            'activa' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('materias', [
            'id' => $materia->id,
            'nombre' => 'Matematica CUP',
        ]);

        $this->actingAs($admin)->patch(route('academico.configuracion.aulas.update', $aula), [
            'codigo' => '11',
            'piso' => 1,
            'capacidad' => 80,
            'activa' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('aulas', [
            'id' => $aula->id,
            'capacidad' => 80,
        ]);

        $this->actingAs($admin)->patch(route('academico.configuracion.turnos.update', $turno), [
            'codigo' => 'MANANA',
            'nombre' => 'Manana CUP',
            'hora_inicio' => '07:00',
            'hora_fin' => '11:45',
            'orden' => 1,
            'activo' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('turnos', [
            'id' => $turno->id,
            'nombre' => 'Manana CUP',
            'hora_fin' => '11:45',
        ]);

        $this->actingAs($admin)->patch(route('academico.configuracion.plantillas.update', $plantilla), [
            'materia_id' => $fisica->id,
            'dia' => 'LUNES',
            'hora_inicio' => '10:00',
            'hora_fin' => '11:30',
            'orden' => 3,
        ])->assertRedirect();

        $this->assertDatabaseHas('plantilla_horarios', [
            'id' => $plantilla->id,
            'materia_id' => $fisica->id,
            'hora_inicio' => '10:00',
            'hora_fin' => '11:30',
            'orden' => 3,
        ]);
    }

    public function test_postulante_can_view_assigned_schedule_after_group_generation(): void
    {
        $this->seedAcademicBase();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $postulante = User::where('email', 'grupo1@cupficct.test')->firstOrFail();

        $this->actingAs($postulante)
            ->get(route('horarios.index'))
            ->assertOk()
            ->assertSee('Mi horario')
            ->assertSee('Grupo M-001')
            ->assertSee('Matematica')
            ->assertSee('07:00 - 08:30')
            ->assertSee('Docente pendiente')
            ->assertSee('Aula pendiente');
    }

    public function test_postulante_can_view_assigned_group_details_after_group_generation(): void
    {
        $this->seedAcademicBase();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $postulante = User::where('email', 'grupo1@cupficct.test')->firstOrFail();

        $this->actingAs($postulante)
            ->get(route('grupos.index'))
            ->assertOk()
            ->assertSee('Mi grupo')
            ->assertSee('Grupo M-001')
            ->assertSee('Codigo de grupo')
            ->assertSee('M-001')
            ->assertSee('Manana')
            ->assertSee('Matematica')
            ->assertSee('07:00 - 08:30')
            ->assertSee('Docente pendiente')
            ->assertSee('Aula pendiente');
    }

    public function test_admin_can_auto_program_group_with_available_teachers_and_rooms(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $this->createDocenteForSchedule(['email' => 'mat@cupficct.test'], 'Matematica');
        $this->createDocenteForSchedule(['email' => 'fis@cupficct.test'], 'Fisica');
        $this->createDocenteForSchedule(['email' => 'ing@cupficct.test'], 'Ingles');
        $this->createDocenteForSchedule(['email' => 'com@cupficct.test'], 'Computacion');
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $grupo = \App\Models\Grupo::query()->firstOrFail();

        $response = $this->actingAs($admin)->post(route('grupos.programar-auto', $grupo));

        $response->assertRedirect(route('grupos.index'));
        $response->assertSessionHas('academico_status');

        $this->assertSame(0, \App\Models\Horario::query()->whereNull('docente_id')->orWhereNull('aula_id')->count());
        $this->assertDatabaseHas('grupos', [
            'id' => $grupo->id,
            'estado' => 'PROGRAMADO',
        ]);
    }

    public function test_postulante_can_view_subjects_after_group_generation(): void
    {
        $this->seedAcademicBase();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $postulante = User::where('email', 'grupo1@cupficct.test')->firstOrFail();

        $this->actingAs($postulante)
            ->get(route('carga-academica.index'))
            ->assertOk()
            ->assertSee('Mis materias')
            ->assertSee('Matematica')
            ->assertSee('Fisica')
            ->assertSee('Ingles')
            ->assertSee('Computacion');
    }

    public function test_docente_can_view_assigned_academic_load(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docente = $this->createDocenteForSchedule([
            'name' => 'Laura',
            'apellidos' => 'Morales',
        ]);
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $horario = \App\Models\Horario::query()
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();
        $estudianteAsignado = $horario->grupo->postulantes->firstOrFail()->postulante->user->nombre_completo;

        $this->actingAs($admin)->patch(route('horarios.update', $horario), [
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
        ])->assertRedirect(route('grupos.index'));

        $this->actingAs($docente->user)
            ->get(route('carga-academica.index'))
            ->assertOk()
            ->assertSee('Carga academica')
            ->assertSee('Laura Morales')
            ->assertSee('Grupo M-001')
            ->assertSee('Matematica')
            ->assertSee('Aula 11')
            ->assertSee('1 estudiantes')
            ->assertSee('Estudiantes asignados')
            ->assertSee($estudianteAsignado);
    }

    public function test_docente_can_view_attendance_module_for_assigned_schedule(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docente = $this->createDocenteForSchedule(['name' => 'Mario', 'apellidos' => 'Perez'], 'Matematica');
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $horario = \App\Models\Horario::query()
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();

        $this->actingAs($admin)->patch(route('horarios.update', $horario), [
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
        ])->assertRedirect(route('grupos.index'));

        $fecha = $this->attendanceDateForDay($horario->dia);

        $this->actingAs($docente->user)
            ->get(route('asistencias.index', ['horario' => $horario->id, 'fecha' => $fecha]))
            ->assertOk()
            ->assertSee('Registrar asistencia')
            ->assertSee('Grupo M-001')
            ->assertSee('Matematica')
            ->assertSee('Mario Perez');
    }

    public function test_docente_can_register_attendance_for_group_students(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docente = $this->createDocenteForSchedule(['name' => 'Mario', 'apellidos' => 'Perez'], 'Matematica');
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(2, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $horario = \App\Models\Horario::query()
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();

        $this->actingAs($admin)->patch(route('horarios.update', $horario), [
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
        ])->assertRedirect(route('grupos.index'));

        $grupoPostulantes = $horario->grupo->postulantes()->with('postulante.user')->get()->values();
        $fecha = $this->attendanceDateForDay($horario->dia);

        $response = $this->actingAs($docente->user)->post(route('asistencias.store'), [
            'horario_id' => $horario->id,
            'fecha' => $fecha,
            'estados' => [
                $grupoPostulantes[0]->postulante_id => 'PRESENTE',
                $grupoPostulantes[1]->postulante_id => 'AUSENTE',
            ],
            'observaciones' => [
                $grupoPostulantes[0]->postulante_id => '',
                $grupoPostulantes[1]->postulante_id => 'Falto con aviso.',
            ],
        ]);

        $response->assertRedirect(route('asistencias.index', ['horario' => $horario->id, 'fecha' => $fecha]));
        $response->assertSessionHas('academico_status');

        $this->assertTrue(
            \App\Models\Asistencia::query()
                ->where('horario_id', $horario->id)
                ->where('postulante_id', $grupoPostulantes[0]->postulante_id)
                ->whereDate('fecha', $fecha)
                ->where('estado', 'PRESENTE')
                ->where('registrado_por', $docente->user_id)
                ->exists()
        );

        $this->assertTrue(
            \App\Models\Asistencia::query()
                ->where('horario_id', $horario->id)
                ->where('postulante_id', $grupoPostulantes[1]->postulante_id)
                ->whereDate('fecha', $fecha)
                ->where('estado', 'AUSENTE')
                ->where('observacion', 'Falto con aviso.')
                ->where('registrado_por', $docente->user_id)
                ->exists()
        );
    }

    public function test_docente_cannot_register_attendance_for_schedule_not_assigned_to_them(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docenteAsignado = $this->createDocenteForSchedule(['email' => 'asignado@cupficct.test'], 'Matematica');
        $docenteAjeno = $this->createDocenteForSchedule(['email' => 'ajeno@cupficct.test'], 'Fisica');
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $horario = \App\Models\Horario::query()
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();

        $this->actingAs($admin)->patch(route('horarios.update', $horario), [
            'docente_id' => $docenteAsignado->id,
            'aula_id' => $aula->id,
        ])->assertRedirect(route('grupos.index'));

        $postulanteId = $horario->grupo->postulantes()->firstOrFail()->postulante_id;
        $fecha = $this->attendanceDateForDay($horario->dia);

        $this->actingAs($docenteAjeno->user)
            ->post(route('asistencias.store'), [
                'horario_id' => $horario->id,
                'fecha' => $fecha,
                'estados' => [$postulanteId => 'PRESENTE'],
                'observaciones' => [$postulanteId => ''],
            ])
            ->assertForbidden();
    }

    public function test_docente_can_view_grade_module_for_assigned_schedule(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docente = $this->createDocenteForSchedule(['name' => 'Laura', 'apellidos' => 'Morales Vargas'], 'Matematica');
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $horario = \App\Models\Horario::query()
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();

        $this->actingAs($admin)->patch(route('horarios.update', $horario), [
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
        ])->assertRedirect(route('grupos.index'));

        $this->actingAs($docente->user)
            ->get(route('notas.index', ['asignacion' => "{$horario->grupo_id}:{$horario->materia_id}", 'tipo' => 'PARCIAL_1']))
            ->assertOk()
            ->assertSee('Registrar notas')
            ->assertSee('Grupo M-001')
            ->assertSee('Matematica')
            ->assertSee('PARCIAL_1');
    }

    public function test_docente_can_register_grades_for_group_students(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docente = $this->createDocenteForSchedule(['name' => 'Laura', 'apellidos' => 'Morales Vargas'], 'Matematica');
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(2, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $horario = \App\Models\Horario::query()
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();

        $this->actingAs($admin)->patch(route('horarios.update', $horario), [
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
        ])->assertRedirect(route('grupos.index'));

        $grupoPostulantes = $horario->grupo->postulantes()->with('postulante.user')->get()->values();

        $response = $this->actingAs($docente->user)->post(route('notas.store'), [
            'grupo_id' => $horario->grupo_id,
            'materia_id' => $horario->materia_id,
            'tipo_evaluacion' => 'PARCIAL_1',
            'fecha_evaluacion' => now()->toDateString(),
            'notas' => [
                $grupoPostulantes[0]->postulante_id => 78.5,
                $grupoPostulantes[1]->postulante_id => 64,
            ],
            'observaciones' => [
                $grupoPostulantes[0]->postulante_id => 'Buen desempeño.',
                $grupoPostulantes[1]->postulante_id => 'Debe reforzar ejercicios.',
            ],
        ]);

        $response->assertRedirect(route('notas.index', [
            'asignacion' => "{$horario->grupo_id}:{$horario->materia_id}",
            'tipo' => 'PARCIAL_1',
            'fecha' => now()->toDateString(),
        ]));
        $response->assertSessionHas('academico_status');

        $this->assertTrue(
            \App\Models\Nota::query()
                ->where('grupo_id', $horario->grupo_id)
                ->where('materia_id', $horario->materia_id)
                ->where('postulante_id', $grupoPostulantes[0]->postulante_id)
                ->where('tipo_evaluacion', 'PARCIAL_1')
                ->where('nota', 78.5)
                ->where('observacion', 'Buen desempeño.')
                ->where('registrado_por', $docente->user_id)
                ->exists()
        );

        $this->assertTrue(
            \App\Models\Nota::query()
                ->where('grupo_id', $horario->grupo_id)
                ->where('materia_id', $horario->materia_id)
                ->where('postulante_id', $grupoPostulantes[1]->postulante_id)
                ->where('tipo_evaluacion', 'PARCIAL_1')
                ->where('nota', 64)
                ->where('observacion', 'Debe reforzar ejercicios.')
                ->where('registrado_por', $docente->user_id)
                ->exists()
        );
    }

    public function test_docente_cannot_register_grades_for_schedule_not_assigned_to_them(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docenteAsignado = $this->createDocenteForSchedule(['email' => 'mat-grade@cupficct.test'], 'Matematica');
        $docenteAjeno = $this->createDocenteForSchedule(['email' => 'fis-grade@cupficct.test'], 'Fisica');
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $horario = \App\Models\Horario::query()
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();

        $this->actingAs($admin)->patch(route('horarios.update', $horario), [
            'docente_id' => $docenteAsignado->id,
            'aula_id' => $aula->id,
        ])->assertRedirect(route('grupos.index'));

        $postulanteId = $horario->grupo->postulantes()->firstOrFail()->postulante_id;

        $this->actingAs($docenteAjeno->user)
            ->post(route('notas.store'), [
                'grupo_id' => $horario->grupo_id,
                'materia_id' => $horario->materia_id,
                'tipo_evaluacion' => 'PARCIAL_1',
                'fecha_evaluacion' => now()->toDateString(),
                'notas' => [$postulanteId => 70],
                'observaciones' => [$postulanteId => ''],
            ])
            ->assertForbidden();
    }

    public function test_coordinador_can_view_grade_closure_module(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();

        $this->actingAs($coordinador)
            ->get(route('notas.cierre'))
            ->assertOk()
            ->assertSee('Cerrar registro de notas')
            ->assertSee('Acta global de notas de la gestion');
    }

    public function test_coordinador_can_close_grades_when_all_students_have_scores(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $coordinador = $this->createCoordinadorUser();
        $this->createCupTeacherRoster();
        $this->createFinalizedPostulantesForGroups(2, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $grupo = \App\Models\Grupo::query()->firstOrFail();
        $gestion = $grupo->gestionAcademica()->firstOrFail();
        app(\App\Support\AcademicGroupProgrammingService::class)->programGroup($grupo);
        $this->registerCompleteCupGrades($admin, $grupo);

        $response = $this->actingAs($coordinador)->post(route('notas.cierre.store'), [
            'gestion_academica_id' => $gestion->id,
            'observacion' => 'Cierre validado por coordinacion.',
        ]);

        $response->assertRedirect(route('notas.cierre'));
        $response->assertSessionHas('academico_status');

        $this->assertDatabaseHas('cierre_notas', [
            'gestion_academica_id' => $gestion->id,
            'cerrado_por' => $coordinador->id,
            'estado' => 'CERRADO',
            'observacion' => 'Cierre validado por coordinacion.',
        ]);
    }

    public function test_coordinador_cannot_close_grades_when_some_students_are_missing_scores(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $coordinador = $this->createCoordinadorUser();
        $this->createCupTeacherRoster();
        $this->createFinalizedPostulantesForGroups(2, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $grupo = \App\Models\Grupo::query()->firstOrFail();
        $gestion = $grupo->gestionAcademica()->firstOrFail();
        app(\App\Support\AcademicGroupProgrammingService::class)->programGroup($grupo);

        $horario = \App\Models\Horario::query()
            ->where('grupo_id', $grupo->id)
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();
        $postulanteId = $grupo->postulantes()->firstOrFail()->postulante_id;

        $this->actingAs($horario->docente->user)->post(route('notas.store'), [
            'grupo_id' => $grupo->id,
            'materia_id' => $horario->materia_id,
            'tipo_evaluacion' => 'PARCIAL_1',
            'fecha_evaluacion' => now()->toDateString(),
            'notas' => [
                $postulanteId => 75,
            ],
            'observaciones' => [
                $postulanteId => '',
            ],
        ])->assertRedirect();

        $response = $this->actingAs($coordinador)->from(route('notas.cierre'))
            ->post(route('notas.cierre.store'), [
                'gestion_academica_id' => $gestion->id,
                'observacion' => '',
            ]);

        $response->assertRedirect(route('notas.cierre'));
        $response->assertSessionHasErrors('cierre');

        $this->assertDatabaseMissing('cierre_notas', [
            'gestion_academica_id' => $gestion->id,
            'estado' => 'CERRADO',
        ]);
    }

    public function test_docente_cannot_edit_grades_after_closure(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $coordinador = $this->createCoordinadorUser();
        $this->createCupTeacherRoster();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $grupo = \App\Models\Grupo::query()->firstOrFail();
        $gestion = $grupo->gestionAcademica()->firstOrFail();
        app(\App\Support\AcademicGroupProgrammingService::class)->programGroup($grupo);

        $horario = \App\Models\Horario::query()
            ->where('grupo_id', $grupo->id)
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();
        $postulanteId = $horario->grupo->postulantes()->firstOrFail()->postulante_id;

        $this->registerCompleteCupGrades($admin, $grupo);

        $this->actingAs($coordinador)->post(route('notas.cierre.store'), [
            'gestion_academica_id' => $gestion->id,
            'observacion' => 'Cierre final.',
        ])->assertRedirect();

        $response = $this->actingAs($horario->docente->user)->from(route('notas.index', ['asignacion' => "{$horario->grupo_id}:{$horario->materia_id}", 'tipo' => 'PARCIAL_1']))
            ->post(route('notas.store'), [
                'grupo_id' => $horario->grupo_id,
                'materia_id' => $horario->materia_id,
                'tipo_evaluacion' => 'PARCIAL_1',
                'fecha_evaluacion' => now()->toDateString(),
                'notas' => [
                    $postulanteId => 95,
                ],
                'observaciones' => [
                    $postulanteId => 'Intento de cambio.',
                ],
            ]);

        $response->assertRedirect(route('notas.index', [
            'asignacion' => "{$horario->grupo_id}:{$horario->materia_id}",
            'tipo' => 'PARCIAL_1',
            'fecha' => now()->toDateString(),
        ]));
        $response->assertSessionHasErrors('notas');

        $this->assertTrue(
            \App\Models\Nota::query()
                ->where('grupo_id', $horario->grupo_id)
                ->where('materia_id', $horario->materia_id)
                ->where('postulante_id', $postulanteId)
                ->where('tipo_evaluacion', 'PARCIAL_1')
                ->where('nota', 61)
                ->where('observacion', 'P1 registrada.')
                ->exists()
        );
    }

    public function test_coordinador_can_view_academic_results_module(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();

        $this->actingAs($coordinador)
            ->get(route('resultados-academicos.index'))
            ->assertOk()
            ->assertSee('Resultados academicos');
    }

    public function test_coordinador_cannot_calculate_results_without_global_grade_closure(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();
        $gestion = \App\Models\GestionAcademica::query()->activa()->firstOrFail();

        $response = $this->actingAs($coordinador)->from(route('resultados-academicos.index'))
            ->post(route('resultados-academicos.store'), [
                'gestion_academica_id' => $gestion->id,
            ]);

        $response->assertRedirect(route('resultados-academicos.index'));
        $response->assertSessionHasErrors('resultados');
    }

    public function test_coordinador_can_calculate_academic_results_after_global_closure(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $coordinador = $this->createCoordinadorUser();
        $this->createCupTeacherRoster();
        $this->createFinalizedPostulantesForGroups(2, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $grupo = \App\Models\Grupo::query()->firstOrFail();
        $gestion = $grupo->gestionAcademica()->firstOrFail();
        app(\App\Support\AcademicGroupProgrammingService::class)->programGroup($grupo);
        $this->registerCompleteCupGrades($admin, $grupo);

        $this->actingAs($coordinador)->post(route('notas.cierre.store'), [
            'gestion_academica_id' => $gestion->id,
            'observacion' => 'Acta cerrada para calculo.',
        ])->assertRedirect();

        $response = $this->actingAs($coordinador)->post(route('resultados-academicos.store'), [
            'gestion_academica_id' => $gestion->id,
        ]);

        $response->assertRedirect(route('resultados-academicos.index'));
        $response->assertSessionHas('academico_status');

        $postulante = \App\Models\Postulante::query()->orderBy('id')->firstOrFail();

        $this->assertDatabaseHas('resultado_academicos', [
            'gestion_academica_id' => $gestion->id,
            'postulante_id' => $postulante->id,
            'promedio_matematica' => 71.00,
            'promedio_fisica' => 71.00,
            'promedio_ingles' => 71.00,
            'promedio_computacion' => 71.00,
            'promedio_final' => 71.00,
            'estado_academico' => 'APROBADO',
        ]);
    }

    public function test_results_can_mark_student_as_reprobado_when_average_is_50_or_less(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $coordinador = $this->createCoordinadorUser();
        $this->createCupTeacherRoster();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $grupo = \App\Models\Grupo::query()->firstOrFail();
        $gestion = $grupo->gestionAcademica()->firstOrFail();
        app(\App\Support\AcademicGroupProgrammingService::class)->programGroup($grupo);
        $this->registerCompleteCupGrades($admin, $grupo, lowGrades: true);

        $this->actingAs($coordinador)->post(route('notas.cierre.store'), [
            'gestion_academica_id' => $gestion->id,
            'observacion' => 'Acta cerrada para calculo.',
        ])->assertRedirect();

        $this->actingAs($coordinador)->post(route('resultados-academicos.store'), [
            'gestion_academica_id' => $gestion->id,
        ])->assertRedirect();

        $postulante = \App\Models\Postulante::query()->firstOrFail();

        $this->assertDatabaseHas('resultado_academicos', [
            'gestion_academica_id' => $gestion->id,
            'postulante_id' => $postulante->id,
            'promedio_matematica' => 45.00,
            'promedio_fisica' => 45.00,
            'promedio_ingles' => 45.00,
            'promedio_computacion' => 45.00,
            'promedio_final' => 45.00,
            'estado_academico' => 'REPROBADO',
        ]);
    }

    public function test_coordinador_can_view_admision_by_quotas_module(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();

        $this->actingAs($coordinador)
            ->get(route('admision-cupos.index'))
            ->assertOk()
            ->assertSee('Admision por cupos')
            ->assertSee('Configurar cupos por carrera');
    }

    public function test_coordinador_can_save_career_quotas_for_active_gestion(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();
        $gestion = \App\Models\GestionAcademica::query()->activa()->firstOrFail();

        $response = $this->actingAs($coordinador)->post(route('admision-cupos.cupos.store'), [
            'gestion_academica_id' => $gestion->id,
            'cupos' => [
                1 => 100,
                2 => 80,
                3 => 60,
                4 => 40,
            ],
        ]);

        $response->assertRedirect(route('admision-cupos.index'));
        $response->assertSessionHas('academico_status');

        $this->assertDatabaseHas('cupo_carreras', [
            'gestion_academica_id' => $gestion->id,
            'carrera_id' => 1,
            'cupos_habilitados' => 100,
        ]);
    }

    public function test_coordinador_can_assign_admissions_respecting_first_and_second_option(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();
        $gestion = \App\Models\GestionAcademica::query()->activa()->firstOrFail();

        $this->createAdmissionCandidate('admision1@cupficct.test', 'ADM-001', 1, 2, 95, $coordinador);
        $this->createAdmissionCandidate('admision2@cupficct.test', 'ADM-002', 1, 2, 90, $coordinador);
        $this->createAdmissionCandidate('admision3@cupficct.test', 'ADM-003', 1, 2, 85, $coordinador);
        $this->createAdmissionCandidate('admision4@cupficct.test', 'ADM-004', 3, 4, 45, $coordinador);

        \App\Models\CierreNota::create([
            'gestion_academica_id' => $gestion->id,
            'horario_id' => null,
            'tipo_evaluacion' => 'ACTA_GLOBAL',
            'cerrado_por' => $coordinador->id,
            'fecha_cierre' => now(),
            'estado' => 'CERRADO',
            'observacion' => 'Cierre para admision.',
            'total_postulantes' => 4,
            'total_registros_esperados' => 48,
            'total_registros_completos' => 48,
        ]);

        $this->actingAs($coordinador)->post(route('admision-cupos.cupos.store'), [
            'gestion_academica_id' => $gestion->id,
            'cupos' => [
                1 => 1,
                2 => 1,
                3 => 1,
                4 => 1,
            ],
        ])->assertRedirect();

        $response = $this->actingAs($coordinador)->post(route('admision-cupos.store'), [
            'gestion_academica_id' => $gestion->id,
        ]);

        $response->assertRedirect(route('admision-cupos.index'));
        $response->assertSessionHas('academico_status');

        $postulante1 = \App\Models\Postulante::query()->where('codigo_postulante', 'ADM-001')->firstOrFail();
        $postulante2 = \App\Models\Postulante::query()->where('codigo_postulante', 'ADM-002')->firstOrFail();
        $postulante3 = \App\Models\Postulante::query()->where('codigo_postulante', 'ADM-003')->firstOrFail();
        $postulante4 = \App\Models\Postulante::query()->where('codigo_postulante', 'ADM-004')->firstOrFail();

        $this->assertDatabaseHas('admisiones', [
            'gestion_academica_id' => $gestion->id,
            'postulante_id' => $postulante1->id,
            'carrera_asignada_id' => 1,
            'preferencia_asignada' => 'PRIMERA_OPCION',
            'estado_admision' => 'ADMITIDO',
        ]);

        $this->assertDatabaseHas('admisiones', [
            'gestion_academica_id' => $gestion->id,
            'postulante_id' => $postulante2->id,
            'carrera_asignada_id' => 2,
            'preferencia_asignada' => 'SEGUNDA_OPCION',
            'estado_admision' => 'ADMITIDO',
        ]);

        $this->assertDatabaseHas('admisiones', [
            'gestion_academica_id' => $gestion->id,
            'postulante_id' => $postulante3->id,
            'carrera_asignada_id' => null,
            'estado_admision' => 'APROBADO_SIN_CUPO',
        ]);

        $this->assertDatabaseHas('admisiones', [
            'gestion_academica_id' => $gestion->id,
            'postulante_id' => $postulante4->id,
            'carrera_asignada_id' => null,
            'estado_admision' => 'REPROBADO',
        ]);

        $this->assertDatabaseHas('cupo_carreras', [
            'gestion_academica_id' => $gestion->id,
            'carrera_id' => 1,
            'cupos_habilitados' => 1,
            'cupos_ocupados' => 1,
        ]);

        $this->assertDatabaseHas('cupo_carreras', [
            'gestion_academica_id' => $gestion->id,
            'carrera_id' => 2,
            'cupos_habilitados' => 1,
            'cupos_ocupados' => 1,
        ]);
    }

    public function test_coordinador_can_view_results_publication_module(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();

        $this->actingAs($coordinador)
            ->get(route('publicar-resultados.index'))
            ->assertOk()
            ->assertSee('Publicar resultados');
    }

    public function test_coordinador_cannot_publish_results_without_admissions_generated(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();
        $gestion = \App\Models\GestionAcademica::query()->activa()->firstOrFail();

        \App\Models\CierreNota::create([
            'gestion_academica_id' => $gestion->id,
            'horario_id' => null,
            'tipo_evaluacion' => 'ACTA_GLOBAL',
            'cerrado_por' => $coordinador->id,
            'fecha_cierre' => now(),
            'estado' => 'CERRADO',
            'observacion' => 'Cierre para publicacion.',
            'total_postulantes' => 1,
            'total_registros_esperados' => 12,
            'total_registros_completos' => 12,
        ]);

        $this->createAdmissionCandidate('pub1@cupficct.test', 'PUB-001', 1, 2, 90, $coordinador);

        $response = $this->actingAs($coordinador)->from(route('publicar-resultados.index'))
            ->post(route('publicar-resultados.store'), [
                'gestion_academica_id' => $gestion->id,
                'observacion' => 'Publicacion anticipada.',
            ]);

        $response->assertRedirect(route('publicar-resultados.index'));
        $response->assertSessionHasErrors('publicacion');
    }

    public function test_coordinador_can_publish_results_after_admission_execution(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();
        $gestion = \App\Models\GestionAcademica::query()->activa()->firstOrFail();

        $this->createAdmissionCandidate('pub2@cupficct.test', 'PUB-002', 1, 2, 95, $coordinador);
        $this->createAdmissionCandidate('pub3@cupficct.test', 'PUB-003', 1, 2, 90, $coordinador);
        $this->createAdmissionCandidate('pub4@cupficct.test', 'PUB-004', 3, 4, 45, $coordinador);

        \App\Models\CierreNota::create([
            'gestion_academica_id' => $gestion->id,
            'horario_id' => null,
            'tipo_evaluacion' => 'ACTA_GLOBAL',
            'cerrado_por' => $coordinador->id,
            'fecha_cierre' => now(),
            'estado' => 'CERRADO',
            'observacion' => 'Cierre para publicacion.',
            'total_postulantes' => 3,
            'total_registros_esperados' => 36,
            'total_registros_completos' => 36,
        ]);

        $this->actingAs($coordinador)->post(route('admision-cupos.cupos.store'), [
            'gestion_academica_id' => $gestion->id,
            'cupos' => [1 => 1, 2 => 1, 3 => 1, 4 => 1],
        ])->assertRedirect();

        $this->actingAs($coordinador)->post(route('admision-cupos.store'), [
            'gestion_academica_id' => $gestion->id,
        ])->assertRedirect();

        $response = $this->actingAs($coordinador)->post(route('publicar-resultados.store'), [
            'gestion_academica_id' => $gestion->id,
            'observacion' => 'Publicacion oficial.',
        ]);

        $response->assertRedirect(route('publicar-resultados.index'));
        $response->assertSessionHas('academico_status');

        $this->assertDatabaseHas('publicacion_resultados', [
            'gestion_academica_id' => $gestion->id,
            'publicado_por' => $coordinador->id,
            'estado' => 'PUBLICADO',
            'total_resultados' => 3,
            'total_admitidos' => 2,
            'total_aprobados_sin_cupo' => 0,
            'total_reprobados' => 1,
        ]);

        $this->assertDatabaseHas('postulantes', [
            'codigo_postulante' => 'PUB-002',
            'estado_postulacion' => 'RESULTADO_PUBLICADO',
        ]);
    }

    public function test_postulante_cannot_view_final_result_before_publication(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();
        $postulante = $this->createAdmissionCandidate('pub5@cupficct.test', 'PUB-005', 1, 2, 92, $coordinador);

        $this->actingAs($postulante->user)
            ->get(route('resultado-final.index'))
            ->assertOk()
            ->assertSee('Resultado pendiente de publicacion');
    }

    public function test_postulante_can_view_final_result_after_publication(): void
    {
        $this->seedAcademicBase();
        $coordinador = $this->createCoordinadorUser();
        $gestion = \App\Models\GestionAcademica::query()->activa()->firstOrFail();
        $postulante = $this->createAdmissionCandidate('pub6@cupficct.test', 'PUB-006', 1, 2, 93, $coordinador);

        \App\Models\CierreNota::create([
            'gestion_academica_id' => $gestion->id,
            'horario_id' => null,
            'tipo_evaluacion' => 'ACTA_GLOBAL',
            'cerrado_por' => $coordinador->id,
            'fecha_cierre' => now(),
            'estado' => 'CERRADO',
            'observacion' => 'Cierre para consulta final.',
            'total_postulantes' => 1,
            'total_registros_esperados' => 12,
            'total_registros_completos' => 12,
        ]);

        $this->actingAs($coordinador)->post(route('admision-cupos.cupos.store'), [
            'gestion_academica_id' => $gestion->id,
            'cupos' => [1 => 1, 2 => 1, 3 => 0, 4 => 0],
        ])->assertRedirect();

        $this->actingAs($coordinador)->post(route('admision-cupos.store'), [
            'gestion_academica_id' => $gestion->id,
        ])->assertRedirect();

        $this->actingAs($coordinador)->post(route('publicar-resultados.store'), [
            'gestion_academica_id' => $gestion->id,
            'observacion' => 'Publicacion final.',
        ])->assertRedirect();

        $this->actingAs($postulante->user)
            ->get(route('resultado-final.index'))
            ->assertOk()
            ->assertSee('Resultado final oficial')
            ->assertSee('PUB-006')
            ->assertSee('93.00')
            ->assertSee('APROBADO')
            ->assertSee('ADMITIDO_PRIMERA_OPCION');
    }

    public function test_admin_can_view_bitacora_module(): void
    {
        $admin = $this->createAdminUser();

        \App\Models\Bitacora::create([
            'user_id' => $admin->id,
            'rol_nombre' => 'Administrador',
            'accion' => 'PRUEBA',
            'modulo' => 'Testing',
            'descripcion' => 'Registro de prueba.',
            'fecha_accion' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('bitacora.index'))
            ->assertOk()
            ->assertSee('Consultar bitacora')
            ->assertSee('PRUEBA');
    }

    public function test_authorized_users_can_export_reports_as_csv_and_xlsx(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->get(route('reportes.index', ['tipo' => 'postulantes', 'export' => 'csv']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($admin)
            ->get(route('reportes.index', ['tipo' => 'postulantes', 'export' => 'xlsx']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_admin_can_import_users_from_csv_file(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $gestion = \App\Models\GestionAcademica::query()->activa()->firstOrFail();
        $csv = implode("\n", [
            'name,apellidos,email,documento_identidad,telefono,direccion,rol,activo,password,especialidad',
            'Mario,Lopez,csvdocente@cupficct.test,CSV-001,+59170000111,Santa Cruz,Docente,1,ClaveTemporal123!,Fisica',
        ]);

        $response = $this->actingAs($admin)->post(route('usuarios.importar.store'), [
            'gestion_academica_id' => $gestion->id,
            'archivo' => UploadedFile::fake()->createWithContent('usuarios.csv', $csv),
        ]);

        $response->assertRedirect(route('usuarios.importar'));
        $response->assertSessionHas('usuarios_status');

        $this->assertDatabaseHas('users', [
            'email' => 'csvdocente@cupficct.test',
            'documento_identidad' => 'CSV-001',
        ]);

        $this->assertDatabaseHas('docentes', [
            'especialidad' => 'Fisica',
        ]);

        $this->assertDatabaseHas('importacion_usuarios', [
            'gestion_academica_id' => $gestion->id,
            'formato' => 'csv',
            'total_creadas' => 1,
        ]);

        $this->assertDatabaseHas('bitacora', [
            'accion' => 'IMPORTAR_USUARIOS',
            'modulo' => 'Autenticacion y Administracion',
        ]);
    }

    public function test_docente_without_teacher_profile_sees_pending_profile_message(): void
    {
        $docenteUser = $this->createDocenteUserForManagement();

        $this->actingAs($docenteUser)
            ->get(route('carga-academica.index'))
            ->assertOk()
            ->assertSee('Ficha docente pendiente');
    }

    public function test_finalized_postulante_without_group_sees_pending_academic_assignment(): void
    {
        $this->seedAcademicBase();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        $postulante = User::where('email', 'grupo1@cupficct.test')->firstOrFail();

        $this->actingAs($postulante)
            ->get(route('horarios.index'))
            ->assertOk()
            ->assertSee('Asignacion pendiente');
    }

    public function test_admin_can_assign_docente_and_aula_to_group_schedule_block(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docente = $this->createDocenteForSchedule();
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $horario = \App\Models\Horario::query()
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();

        $response = $this->actingAs($admin)->patch(route('horarios.update', $horario), [
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
        ]);

        $response->assertRedirect(route('grupos.index'));
        $response->assertSessionHas('academico_status');

        $this->assertDatabaseHas('horarios', [
            'id' => $horario->id,
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
            'estado' => 'COMPLETO',
        ]);

    }

    public function test_admin_can_assign_teachers_from_dedicated_assignment_module(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docente = $this->createDocenteForSchedule();
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $grupo = \App\Models\Grupo::query()->firstOrFail();
        $horario = \App\Models\Horario::query()
            ->whereHas('materia', fn ($query) => $query->where('nombre', 'Matematica'))
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('asignaciones.index', ['grupo' => $grupo->id]))
            ->assertOk()
            ->assertSee('Asignar docentes')
            ->assertSee($grupo->codigo)
            ->assertSee($horario->materia->nombre);

        $response = $this->actingAs($admin)->patch(route('horarios.update', $horario), [
            'source' => 'asignaciones',
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
        ]);

        $response->assertRedirect(route('asignaciones.index', ['grupo' => $grupo->id]));
        $response->assertSessionHas('academico_status');

        $this->assertDatabaseHas('horarios', [
            'id' => $horario->id,
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
            'estado' => 'COMPLETO',
        ]);

        $this->assertSame(
            3,
            \App\Models\Horario::query()
                ->where('grupo_id', $grupo->id)
                ->where('materia_id', $horario->materia_id)
                ->where('docente_id', $docente->id)
                ->where('aula_id', $aula->id)
                ->where('estado', 'COMPLETO')
                ->count()
        );
    }

    public function test_admin_can_manage_schedules_from_dedicated_schedule_module(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docente = $this->createDocenteForSchedule();
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(1, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $grupo = \App\Models\Grupo::query()->firstOrFail();
        $horario = \App\Models\Horario::query()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('horarios.gestion', ['grupo' => $grupo->id]))
            ->assertOk()
            ->assertSee('Gestionar horarios')
            ->assertSee($grupo->codigo)
            ->assertSee($horario->materia->nombre);

        $response = $this->actingAs($admin)->patch(route('horarios.update', $horario), [
            'source' => 'horarios',
            'grupo_filtro' => $grupo->id,
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
        ]);

        $response->assertRedirect(route('horarios.gestion', ['grupo' => $grupo->id]));
        $response->assertSessionHas('academico_status');

        $this->assertDatabaseHas('horarios', [
            'id' => $horario->id,
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
            'estado' => 'COMPLETO',
        ]);
    }

    public function test_schedule_assignment_rejects_docente_and_aula_conflicts(): void
    {
        $this->seedAcademicBase();
        $admin = $this->createAdminUser();
        $docente = $this->createDocenteForSchedule();
        $aula = \App\Models\Aula::query()->where('codigo', '11')->firstOrFail();
        $this->createFinalizedPostulantesForGroups(71, 'MANANA');

        app(\App\Support\AcademicGroupGenerationService::class)->generate();

        $horarios = \App\Models\Horario::query()
            ->where('dia', 'LUNES')
            ->where('hora_inicio', '07:00')
            ->orderBy('grupo_id')
            ->take(2)
            ->get();

        $this->assertCount(2, $horarios);

        $this->actingAs($admin)->patch(route('horarios.update', $horarios[0]), [
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
        ])->assertRedirect(route('grupos.index'));

        $response = $this->actingAs($admin)->patch(route('horarios.update', $horarios[1]), [
            'docente_id' => $docente->id,
            'aula_id' => $aula->id,
        ]);

        $response->assertRedirect(route('grupos.index'));
        $response->assertSessionHasErrors("horario_{$horarios[1]->id}");

        $this->assertDatabaseHas('horarios', [
            'id' => $horarios[1]->id,
            'docente_id' => null,
            'aula_id' => null,
            'estado' => 'PENDIENTE',
        ]);
    }

    public function test_admin_and_coordinator_can_view_teacher_management_module(): void
    {
        $admin = $this->createAdminUser();
        $coordinador = $this->createCoordinadorUser();

        $this->actingAs($admin)
            ->get(route('docentes.index'))
            ->assertOk()
            ->assertSee('Gestionar docentes');

        $this->actingAs($coordinador)
            ->get(route('docentes.index'))
            ->assertOk()
            ->assertSee('Gestionar docentes');
    }

    public function test_admin_can_register_a_teacher_profile_for_docente_user(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->post(route('docentes.store'), [
            'name' => 'Mariela',
            'apellidos' => 'Rojas',
            'email' => 'mariela.rojas@cupficct.test',
            'telefono' => '+59170030001',
            'documento_identidad' => 'DOC-MAR-001',
            'direccion' => 'FICCT - CUP',
            'codigo_docente' => 'DOC-CUP-001',
            'especialidad' => 'Matematica',
            'estado' => 'HABILITADO',
            'activo' => '1',
            'observaciones' => 'Docente habilitado para el CUP.',
        ]);

        $response->assertRedirect(route('docentes.index'));
        $response->assertSessionHas('docentes_status');
        $response->assertSessionHas('docente_credentials');

        $docenteUser = User::where('email', 'mariela.rojas@cupficct.test')->firstOrFail();

        $this->assertDatabaseHas('docentes', [
            'user_id' => $docenteUser->id,
            'codigo_docente' => 'DOC-CUP-001',
            'especialidad' => 'Matematica',
            'estado' => 'HABILITADO',
        ]);

        $this->assertTrue($docenteUser->esDocente());
    }

    public function test_coordinator_can_update_and_toggle_teacher_status(): void
    {
        $coordinador = $this->createCoordinadorUser();
        $docente = $this->createDocenteForSchedule([
            'email' => 'docente-editar@cupficct.test',
        ]);

        $response = $this->actingAs($coordinador)->put(route('docentes.update', $docente), [
            'name' => $docente->user->name,
            'apellidos' => $docente->user->apellidos,
            'email' => $docente->user->email,
            'telefono' => $docente->user->telefono,
            'documento_identidad' => $docente->user->documento_identidad,
            'direccion' => $docente->user->direccion,
            'codigo_docente' => 'DOC-CUP-EDIT',
            'especialidad' => 'Fisica',
            'estado' => 'HABILITADO',
            'activo' => '1',
            'observaciones' => 'Actualizado por coordinacion.',
        ]);

        $response->assertRedirect(route('docentes.index', ['editar' => $docente->id]));
        $response->assertSessionHas('docentes_status');

        $this->assertDatabaseHas('docentes', [
            'id' => $docente->id,
            'codigo_docente' => 'DOC-CUP-EDIT',
            'especialidad' => 'Fisica',
        ]);

        $this->actingAs($coordinador)
            ->patch(route('docentes.estado', $docente))
            ->assertRedirect();

        $this->assertDatabaseHas('docentes', [
            'id' => $docente->id,
            'estado' => 'INHABILITADO',
        ]);
    }

    public function test_admin_can_reset_teacher_password_and_receive_new_credentials(): void
    {
        $admin = $this->createAdminUser();
        $docente = $this->createDocenteForSchedule([
            'email' => 'reset-docente@cupficct.test',
        ]);
        $oldPassword = $docente->user->password;

        $response = $this->actingAs($admin)->patch(route('docentes.password', $docente));

        $response->assertRedirect();
        $response->assertSessionHas('docente_credentials');

        $docente->user->refresh();

        $this->assertNotSame($oldPassword, $docente->user->password);
        $this->assertTrue($docente->user->activo);
    }

    private function createAdminUser(array $attributes = []): User
    {
        $rolAdministrador = Rol::where('nombre', 'Administrador')->firstOrFail();

        return User::factory()->create(array_merge([
            'rol_id' => $rolAdministrador->id,
            'activo' => true,
        ], $attributes));
    }

    private function createCoordinadorUser(array $attributes = []): User
    {
        $rol = Rol::where('nombre', 'Coordinador Academico')->firstOrFail();

        return User::factory()->create(array_merge([
            'rol_id' => $rol->id,
            'activo' => true,
        ], $attributes));
    }

    private function createDocenteForSchedule(array $attributes = [], string $especialidad = 'Docente CUP'): \App\Models\Docente
    {
        $user = $this->createDocenteUserForManagement($attributes);

        return \App\Models\Docente::create([
            'user_id' => $user->id,
            'codigo_docente' => 'DOC-'.$user->id,
            'especialidad' => $especialidad,
            'estado' => 'HABILITADO',
            'observaciones' => '',
        ]);
    }

    private function createDocenteUserForManagement(array $attributes = []): User
    {
        $rol = Rol::where('nombre', 'Docente')->firstOrFail();

        return User::factory()->create(array_merge([
            'rol_id' => $rol->id,
            'activo' => true,
        ], $attributes));
    }

    private function createPostulanteUser(array $attributes = []): User
    {
        $rol = Rol::where('nombre', 'Postulante')->firstOrFail();

        $user = User::factory()->create(array_merge([
            'rol_id' => $rol->id,
            'activo' => true,
        ], $attributes));

        \App\Models\Postulante::create([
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

        return $user->fresh();
    }

    private function createSubmittedPostulanteWithDocuments(array $attributes = []): User
    {
        Storage::fake('local');

        $user = $this->createPostulanteUser($attributes);

        $this->actingAs($user)->post(route('inscripcion.enviar'), [
            'name' => $user->name,
            'apellidos' => $user->apellidos,
            'documento_identidad' => $user->documento_identidad,
            'email' => $user->email,
            'telefono' => $user->telefono,
            'direccion' => $user->direccion,
            'fecha_nacimiento' => '2004-05-18',
            'sexo' => 'M',
            'colegio_procedencia' => 'Colegio Florida',
            'ciudad_procedencia' => 'Santa Cruz',
            'turno_preferido' => 'MANANA',
            'carrera_primera_opcion_id' => 1,
            'carrera_segunda_opcion_id' => 2,
            'confirmo_datos' => '1',
            'documentos' => [
                1 => UploadedFile::fake()->create('ci.pdf', 120, 'application/pdf'),
                2 => UploadedFile::fake()->create('bachiller.pdf', 120, 'application/pdf'),
                3 => UploadedFile::fake()->create('notas.pdf', 120, 'application/pdf'),
            ],
        ]);

        auth()->logout();

        return $user->fresh();
    }

    private function createApprovedPostulanteForPayment(array $attributes = []): User
    {
        $admin = $this->createAdminUser();
        $user = $this->createSubmittedPostulanteWithDocuments($attributes);
        $postulante = $user->postulante()->with('documentos', 'inscripcion')->firstOrFail();

        foreach ($postulante->documentos as $documento) {
            $this->actingAs($admin)->patch(route('requisitos.documentos.update', $documento), [
                'estado' => 'APROBADO',
                'observacion' => '',
            ])->assertRedirect();
        }

        $this->actingAs($admin)->patch(route('requisitos.revision.update', $postulante), [
            'estado_revision' => 'APROBADA',
            'observaciones' => 'Documentos aprobados para habilitar pago.',
        ])->assertRedirect();

        auth()->logout();

        return $user->fresh();
    }

    private function seedAcademicBase(): void
    {
        $this->seed([
            \Database\Seeders\GestionAcademicaSeeder::class,
            \Database\Seeders\MateriasSeeder::class,
            \Database\Seeders\AulasSeeder::class,
            \Database\Seeders\TurnosSeeder::class,
            \Database\Seeders\PlantillaHorariosSeeder::class,
        ]);
    }

    private function createFinalizedPostulantesForGroups(int $total, string $turnoPreferido, int $startIndex = 1): void
    {
        $rolId = Rol::where('nombre', 'Postulante')->firstOrFail()->id;

        for ($index = $startIndex; $index < $startIndex + $total; $index++) {
            $user = User::factory()->create([
                'rol_id' => $rolId,
                'email' => "grupo{$index}@cupficct.test",
                'documento_identidad' => "GRP-{$index}",
                'activo' => true,
            ]);

            $postulante = \App\Models\Postulante::create([
                'user_id' => $user->id,
                'codigo_postulante' => sprintf('PST-GRP-%05d', $index),
                'estado_postulacion' => 'INSCRIPCION_FINALIZADA',
                'estado_inscripcion' => 'APROBADA',
                'estado_documentos' => 'APROBADO',
                'estado_pago' => 'APROBADO',
                'estado_resultado' => 'NO_DISPONIBLE',
                'estado_grupo' => 'NO_ASIGNADO',
                'estado_evaluacion' => 'NO_HABILITADA',
                'observaciones' => '',
            ]);

            \App\Models\Inscripcion::create([
                'postulante_id' => $postulante->id,
                'codigo_inscripcion' => sprintf('INS-GRP-%05d', $index),
                'estado' => 'APROBADA',
                'colegio_procedencia' => 'Colegio de prueba',
                'ciudad_procedencia' => 'Santa Cruz',
                'turno_preferido' => $turnoPreferido,
                'carrera_primera_opcion_id' => 1,
                'carrera_segunda_opcion_id' => 2,
                'confirmo_datos' => true,
                'fecha_envio' => now(),
                'observaciones' => '',
            ]);
        }
    }

    private function createAdmissionCandidate(string $email, string $codigoPostulante, int $primeraOpcionId, int $segundaOpcionId, float $promedioFinal, User $actor): \App\Models\Postulante
    {
        $user = $this->createPostulanteUser([
            'email' => $email,
            'documento_identidad' => $codigoPostulante,
        ]);

        $postulante = $user->postulante()->firstOrFail();

        $postulante->forceFill([
            'codigo_postulante' => $codigoPostulante,
            'estado_postulacion' => 'INSCRIPCION_FINALIZADA',
            'estado_inscripcion' => 'APROBADA',
            'estado_documentos' => 'APROBADO',
            'estado_pago' => 'APROBADO',
            'estado_resultado' => 'NO_DISPONIBLE',
        ])->save();

        \App\Models\Inscripcion::updateOrCreate(
            ['postulante_id' => $postulante->id],
            [
                'codigo_inscripcion' => 'INS-'.$codigoPostulante,
                'estado' => 'APROBADA',
                'colegio_procedencia' => 'Colegio de prueba',
                'ciudad_procedencia' => 'Santa Cruz',
                'turno_preferido' => 'MANANA',
                'carrera_primera_opcion_id' => $primeraOpcionId,
                'carrera_segunda_opcion_id' => $segundaOpcionId,
                'confirmo_datos' => true,
                'fecha_envio' => now(),
                'observaciones' => '',
            ]
        );

        \App\Models\ResultadoAcademico::create([
            'gestion_academica_id' => \App\Models\GestionAcademica::query()->activa()->firstOrFail()->id,
            'postulante_id' => $postulante->id,
            'calculado_por' => $actor->id,
            'fecha_calculo' => now(),
            'promedio_matematica' => $promedioFinal,
            'promedio_fisica' => $promedioFinal,
            'promedio_ingles' => $promedioFinal,
            'promedio_computacion' => $promedioFinal,
            'promedio_final' => $promedioFinal,
            'estado_academico' => $promedioFinal >= 51 ? 'APROBADO' : 'REPROBADO',
            'observacion' => 'Resultado de prueba para admision.',
        ]);

        return $postulante->fresh();
    }

    private function createManualPaymentForReview(array $attributes = []): User
    {
        Storage::fake('local');
        $user = $this->createApprovedPostulanteForPayment($attributes);

        $this->actingAs($user)->post(route('pagos.manual.store'), [
            'fecha_pago' => now()->toDateString(),
            'numero_transaccion' => 'DEP-REVIEW-01',
            'observacion_postulante' => 'Comprobante enviado para revision.',
            'archivo_comprobante' => UploadedFile::fake()->create('pago-review.png', 120, 'image/png'),
        ])->assertRedirect();

        auth()->logout();

        return $user->fresh();
    }

    private function createCupTeacherRoster(): void
    {
        $this->createDocenteForSchedule(['email' => 'mat-roster@cupficct.test'], 'Matematica');
        $this->createDocenteForSchedule(['email' => 'fis-roster@cupficct.test'], 'Fisica');
        $this->createDocenteForSchedule(['email' => 'ing-roster@cupficct.test'], 'Ingles');
        $this->createDocenteForSchedule(['email' => 'com-roster@cupficct.test'], 'Computacion');
    }

    private function registerCompleteCupGrades(User $admin, \App\Models\Grupo $grupo, bool $lowGrades = false): void
    {
        $grupo->loadMissing('postulantes');

        foreach ($grupo->horarios()->with(['docente.user', 'materia'])->get()->groupBy(fn ($horario) => $horario->grupo_id.':'.$horario->materia_id) as $bloques) {
            $horario = $bloques->first();

            foreach (['PARCIAL_1', 'PARCIAL_2', 'FINAL'] as $tipo) {
                $notas = [];
                $observaciones = [];

                foreach ($grupo->postulantes as $index => $asignacionGrupo) {
                    $notas[$asignacionGrupo->postulante_id] = $lowGrades
                        ? 45
                        : match ($tipo) {
                            'PARCIAL_1' => 61 + $index,
                            'PARCIAL_2' => 71 + $index,
                            default => 81 + $index,
                        };
                    $observaciones[$asignacionGrupo->postulante_id] = match ($tipo) {
                        'PARCIAL_1' => 'P1 registrada.',
                        'PARCIAL_2' => 'P2 registrada.',
                        default => 'Final registrada.',
                    };
                }

                $this->actingAs($horario->docente->user)->post(route('notas.store'), [
                    'grupo_id' => $horario->grupo_id,
                    'materia_id' => $horario->materia_id,
                    'tipo_evaluacion' => $tipo,
                    'fecha_evaluacion' => now()->toDateString(),
                    'notas' => $notas,
                    'observaciones' => $observaciones,
                ])->assertRedirect();
            }
        }

        auth()->logout();
        $this->actingAs($admin);
    }

    private function attendanceDateForDay(string $dia): string
    {
        $base = now()->startOfWeek();
        $offsets = [
            'LUNES' => 0,
            'MARTES' => 1,
            'MIERCOLES' => 2,
            'JUEVES' => 3,
            'VIERNES' => 4,
            'SABADO' => 5,
        ];

        return $base->copy()->addDays($offsets[$dia] ?? 0)->toDateString();
    }
}
