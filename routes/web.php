<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ImportacionUsuarioController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PerfilController;
use App\Http\Controllers\Auth\UsuarioController;
use App\Http\Controllers\AcademicoDocenteGrupos\AsignacionController;
use App\Http\Controllers\AcademicoDocenteGrupos\CargaAcademicaController;
use App\Http\Controllers\AcademicoDocenteGrupos\ConfiguracionAcademicaController;
use App\Http\Controllers\AcademicoDocenteGrupos\DocenteController;
use App\Http\Controllers\AcademicoDocenteGrupos\GrupoAcademicoController;
use App\Http\Controllers\AcademicoDocenteGrupos\GrupoHorarioController;
use App\Http\Controllers\AcademicoDocenteGrupos\HorarioController;
use App\Http\Controllers\AcademicoDocenteGrupos\PostulanteAcademicoController;
use App\Http\Controllers\EvaluacionAdmision\AsistenciaController;
use App\Http\Controllers\EvaluacionAdmision\AdmisionCuposController;
use App\Http\Controllers\EvaluacionAdmision\CierreNotaController;
use App\Http\Controllers\EvaluacionAdmision\NotaController;
use App\Http\Controllers\EvaluacionAdmision\ResultadoAcademicoController;
use App\Http\Controllers\InscripcionPagos\InscripcionController;
use App\Http\Controllers\InscripcionPagos\PagoController;
use App\Http\Controllers\InscripcionPagos\PostulanteController;
use App\Http\Controllers\InscripcionPagos\PostulanteGestionController;
use App\Http\Controllers\InscripcionPagos\RequisitoController;
use App\Http\Controllers\InscripcionPagos\VerificacionPagoController;
use App\Http\Controllers\InscripcionPagos\VerificacionRequisitosController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\ReportesAuditoria\ConsultaResultadoController;
use App\Http\Controllers\ReportesAuditoria\BitacoraController;
use App\Http\Controllers\ReportesAuditoria\PublicacionResultadoController;
use App\Http\Controllers\ReportesAuditoria\ReporteController;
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

    Route::get('/usuarios/importar', [ImportacionUsuarioController::class, 'index'])->name('usuarios.importar');
    Route::post('/usuarios/importar', [ImportacionUsuarioController::class, 'store'])->name('usuarios.importar.store');
    Route::get('/usuarios/importar/plantilla', [ImportacionUsuarioController::class, 'plantilla'])->name('usuarios.importar.plantilla');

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

    Route::get('/academico/configuracion', [ConfiguracionAcademicaController::class, 'index'])->name('academico.configuracion');
    Route::patch('/academico/configuracion/gestiones/{gestion}', [ConfiguracionAcademicaController::class, 'updateGestion'])->name('academico.configuracion.gestion');
    Route::post('/academico/configuracion/materias', [ConfiguracionAcademicaController::class, 'storeMateria'])->name('academico.configuracion.materias.store');
    Route::patch('/academico/configuracion/materias/{materia}', [ConfiguracionAcademicaController::class, 'updateMateria'])->name('academico.configuracion.materias.update');
    Route::post('/academico/configuracion/aulas', [ConfiguracionAcademicaController::class, 'storeAula'])->name('academico.configuracion.aulas.store');
    Route::patch('/academico/configuracion/aulas/{aula}', [ConfiguracionAcademicaController::class, 'updateAula'])->name('academico.configuracion.aulas.update');
    Route::post('/academico/configuracion/turnos', [ConfiguracionAcademicaController::class, 'storeTurno'])->name('academico.configuracion.turnos.store');
    Route::patch('/academico/configuracion/turnos/{turno}', [ConfiguracionAcademicaController::class, 'updateTurno'])->name('academico.configuracion.turnos.update');
    Route::patch('/academico/configuracion/plantillas/{plantilla}', [ConfiguracionAcademicaController::class, 'updatePlantilla'])->name('academico.configuracion.plantillas.update');

    Route::get('/docentes', [DocenteController::class, 'index'])->name('docentes.index');
    Route::post('/docentes', [DocenteController::class, 'store'])->name('docentes.store');
    Route::put('/docentes/{docente}', [DocenteController::class, 'update'])->name('docentes.update');
    Route::patch('/docentes/{docente}/estado', [DocenteController::class, 'toggleStatus'])->name('docentes.estado');
    Route::patch('/docentes/{docente}/password', [DocenteController::class, 'resetPassword'])->name('docentes.password');

    Route::get('/grupos', [GrupoAcademicoController::class, 'index'])->name('grupos.index');
    Route::post('/grupos/generar', [GrupoAcademicoController::class, 'generate'])->name('grupos.generar');
    Route::post('/grupos/{grupo}/programar-auto', [GrupoAcademicoController::class, 'autoProgram'])->name('grupos.programar-auto');
    Route::patch('/horarios/{horario}', [GrupoHorarioController::class, 'update'])->name('horarios.update');

    Route::get('/asignaciones', [AsignacionController::class, 'index'])->name('asignaciones.index');
    Route::get('/academico/horarios', [HorarioController::class, 'index'])->name('horarios.gestion');

    Route::get('/horarios', [PostulanteAcademicoController::class, 'horario'])->name('horarios.index');
    Route::get('/carga-academica', [CargaAcademicaController::class, 'index'])->name('carga-academica.index');

    /*
    |--------------------------------------------------------------------------
    | Paquete 4: Evaluación y Admisión por Cupos
    |--------------------------------------------------------------------------
    */

    Route::get('/asistencias', [AsistenciaController::class, 'index'])->name('asistencias.index');
    Route::post('/asistencias', [AsistenciaController::class, 'store'])->name('asistencias.store');

    Route::get('/notas', [NotaController::class, 'index'])->name('notas.index');
    Route::post('/notas', [NotaController::class, 'store'])->name('notas.store');

    Route::get('/notas/cierre', [CierreNotaController::class, 'index'])->name('notas.cierre');
    Route::post('/notas/cierre', [CierreNotaController::class, 'store'])->name('notas.cierre.store');

    Route::get('/resultados-academicos', [ResultadoAcademicoController::class, 'index'])->name('resultados-academicos.index');
    Route::post('/resultados-academicos', [ResultadoAcademicoController::class, 'store'])->name('resultados-academicos.store');

    Route::get('/admision-cupos', [AdmisionCuposController::class, 'index'])->name('admision-cupos.index');
    Route::post('/admision-cupos/cupos', [AdmisionCuposController::class, 'storeCupos'])->name('admision-cupos.cupos.store');
    Route::post('/admision-cupos', [AdmisionCuposController::class, 'store'])->name('admision-cupos.store');

    /*
    |--------------------------------------------------------------------------
    | Paquete 5: Resultados, Reportes y Auditoría
    |--------------------------------------------------------------------------
    */

    Route::get('/publicar-resultados', [PublicacionResultadoController::class, 'index'])->name('publicar-resultados.index');
    Route::post('/publicar-resultados', [PublicacionResultadoController::class, 'store'])->name('publicar-resultados.store');

    Route::get('/resultado-final', [ConsultaResultadoController::class, 'index'])->name('resultado-final.index');

    Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');

    Route::get('/bitacora', [BitacoraController::class, 'index'])->name('bitacora.index');
});
