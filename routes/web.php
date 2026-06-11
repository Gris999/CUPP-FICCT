<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PerfilController;
use App\Http\Controllers\Auth\UsuarioController;
use App\Http\Controllers\InscripcionPagos\InscripcionController;
use App\Http\Controllers\InscripcionPagos\PagoController;
use App\Http\Controllers\InscripcionPagos\PostulanteController;
use App\Http\Controllers\InscripcionPagos\PostulanteGestionController;
use App\Http\Controllers\InscripcionPagos\RequisitoController;
use App\Http\Controllers\InscripcionPagos\VerificacionPagoController;
use App\Http\Controllers\InscripcionPagos\VerificacionRequisitosController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\VoiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route(auth()->user()->dashboardRoute())
        : redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Paquete 1: Autenticación y Administración de Usuarios
|--------------------------------------------------------------------------
*/

Route::get('/recuperar-password', [PasswordController::class, 'create'])->name('password.recuperar');
Route::post('/recuperar-password', [PasswordController::class, 'store'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordController::class, 'edit'])->name('password.reset');
Route::post('/reset-password', [PasswordController::class, 'update'])->name('password.update');
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])->name('stripe.webhook');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::get('/registro-postulante', [PostulanteController::class, 'create'])->name('postulantes.registro');
    Route::post('/registro-postulante', [PostulanteController::class, 'store'])->name('postulantes.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/perfil', [PerfilController::class, 'show'])->name('perfil.index');
    Route::patch('/perfil', [PerfilController::class, 'update'])->name('perfil.update');
    Route::put('/perfil/password', [PerfilController::class, 'updatePassword'])->name('perfil.password');

    Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'toggleStatus'])->name('usuarios.estado');

    Route::get('/usuarios/importar', function () {
        return view('auth.importar-usuarios');
    })->name('usuarios.importar');

    /*
    |--------------------------------------------------------------------------
    | Paquete 2: Inscripción y Pagos de Postulantes
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard-postulante', [PostulanteController::class, 'dashboard'])->name('postulante.dashboard');
    Route::get('/inscripcion', [InscripcionController::class, 'index'])->name('inscripcion.index');
    Route::post('/inscripcion/borrador', [InscripcionController::class, 'saveDraft'])->name('inscripcion.borrador');
    Route::post('/inscripcion/enviar', [InscripcionController::class, 'submit'])->name('inscripcion.enviar');
    Route::get('/requisitos', [RequisitoController::class, 'index'])->name('requisitos.index');
    Route::post('/requisitos/{requisito}', [RequisitoController::class, 'store'])->name('requisitos.store');
    Route::get('/estado-inscripcion', [InscripcionController::class, 'status'])->name('inscripcion.estado');
    Route::get('/documentos/{documento}/ver', [InscripcionController::class, 'showDocument'])->name('documentos.show');
    Route::get('/documentos/{documento}/descargar', [InscripcionController::class, 'downloadDocument'])->name('documentos.download');
    Route::get('/postulantes', [PostulanteGestionController::class, 'index'])->name('postulantes.index');
    Route::post('/postulantes', [PostulanteGestionController::class, 'store'])->name('postulantes.admin.store');
    Route::put('/postulantes/{postulante}', [PostulanteGestionController::class, 'update'])->name('postulantes.update');
    Route::patch('/postulantes/{postulante}/estado', [PostulanteGestionController::class, 'toggleStatus'])->name('postulantes.estado');
    Route::delete('/postulantes/{postulante}', [PostulanteGestionController::class, 'destroy'])->name('postulantes.destroy');
    Route::get('/verificar-requisitos', [VerificacionRequisitosController::class, 'index'])->name('requisitos.verificacion');
    Route::patch('/verificar-requisitos/documentos/{documento}', [VerificacionRequisitosController::class, 'updateDocumento'])->name('requisitos.documentos.update');
    Route::patch('/verificar-requisitos/postulantes/{postulante}/documentos', [VerificacionRequisitosController::class, 'updateDocumentos'])->name('requisitos.documentos.bulk-update');
    Route::patch('/verificar-requisitos/postulantes/{postulante}', [VerificacionRequisitosController::class, 'updateRevision'])->name('requisitos.revision.update');

    Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
    Route::post('/pagos/manual', [PagoController::class, 'storeManual'])->name('pagos.manual.store');
    Route::post('/pagos/stripe/checkout', [PagoController::class, 'createStripeCheckout'])->name('pagos.stripe.checkout');
    Route::get('/pagos/stripe/success', [PagoController::class, 'stripeSuccess'])->name('pagos.stripe.success');
    Route::get('/pagos/stripe/cancel', [PagoController::class, 'stripeCancel'])->name('pagos.stripe.cancel');
    Route::get('/pagos/{pago}/comprobante', [PagoController::class, 'showComprobante'])->name('pagos.comprobante.show');
    Route::get('/pagos/{pago}/comprobante/descargar', [PagoController::class, 'downloadComprobante'])->name('pagos.comprobante.download');
    Route::get('/verificar-pagos', [VerificacionPagoController::class, 'index'])->name('pagos.verificacion');
    Route::patch('/verificar-pagos/{pago}', [VerificacionPagoController::class, 'updateRevision'])->name('pagos.revision.update');

    /*
    |--------------------------------------------------------------------------
    | Paquete 3: Gestión Académica, Docente y Grupos
    |--------------------------------------------------------------------------
    */

    Route::get('/academico/configuracion', function () {
        return view('academico-docente-grupos.configuracion-academica');
    })->name('academico.configuracion');

    Route::get('/docentes', function () {
        return view('academico-docente-grupos.docentes');
    })->name('docentes.index');

    Route::get('/grupos', function () {
        return view('academico-docente-grupos.grupos');
    })->name('grupos.index');

    Route::get('/asignaciones', function () {
        return view('academico-docente-grupos.asignacion-docente');
    })->name('asignaciones.index');

    Route::get('/horarios', function () {
        return view('academico-docente-grupos.horarios');
    })->name('horarios.index');

    Route::get('/carga-academica', function () {
        return view('academico-docente-grupos.carga-academica');
    })->name('carga-academica.index');

    /*
    |--------------------------------------------------------------------------
    | Paquete 4: Evaluación y Admisión por Cupos
    |--------------------------------------------------------------------------
    */

    Route::get('/asistencias', function () {
        return view('evaluacion-admision.asistencia');
    })->name('asistencias.index');

    Route::get('/notas', function () {
        return view('evaluacion-admision.notas');
    })->name('notas.index');

    Route::get('/notas/cierre', function () {
        return view('evaluacion-admision.cierre-notas');
    })->name('notas.cierre');

    Route::get('/resultados-academicos', function () {
        return view('evaluacion-admision.resultados-academicos');
    })->name('resultados-academicos.index');

    Route::get('/admision-cupos', function () {
        return view('evaluacion-admision.admision-cupos');
    })->name('admision-cupos.index');

    /*
    |--------------------------------------------------------------------------
    | Paquete 5: Resultados, Reportes y Auditoría
    |--------------------------------------------------------------------------
    */

    Route::get('/publicar-resultados', function () {
        return view('reportes-auditoria.publicar-resultados');
    })->name('publicar-resultados.index');

    Route::get('/resultado-final', function () {
        return view('reportes-auditoria.resultado-final');
    })->name('resultado-final.index');

    Route::get('/reportes', function () {
        return view('reportes-auditoria.reportes');
    })->name('reportes.index');

    Route::get('/bitacora', function () {
        return view('reportes-auditoria.bitacora');
    })->name('bitacora.index');

    /*
    |--------------------------------------------------------------------------
    | Asistente de Voz
    |--------------------------------------------------------------------------
    */

    Route::get('/voice/consultas', [VoiceController::class, 'index'])->name('voice.index');
    Route::post('/voice/query', [VoiceController::class, 'query'])->name('voice.query');
});
