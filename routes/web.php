<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Paquete 1: Autenticación y Administración de Usuarios
|--------------------------------------------------------------------------
*/

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/recuperar-password', function () {
    return view('auth.recuperar-password');
})->name('password.recuperar');

Route::get('/perfil', function () {
    return view('auth.perfil');
})->name('perfil.index');

Route::get('/usuarios', function () {
    return view('auth.usuarios');
})->name('usuarios.index');

Route::get('/usuarios/importar', function () {
    return view('auth.importar-usuarios');
})->name('usuarios.importar');

/*
|--------------------------------------------------------------------------
| Paquete 2: Inscripción y Pagos de Postulantes
|--------------------------------------------------------------------------
*/

Route::get('/registro-postulante', function () {
    return view('inscripcion-pagos.registro-postulante');
})->name('postulantes.registro');

Route::get('/inscripcion', function () {
    return view('inscripcion-pagos.inscripcion');
})->name('inscripcion.index');

Route::get('/requisitos', function () {
    return view('inscripcion-pagos.documentos');
})->name('requisitos.index');

Route::get('/pagos', function () {
    return view('inscripcion-pagos.pagos');
})->name('pagos.index');

Route::get('/estado-inscripcion', function () {
    return view('inscripcion-pagos.estado-inscripcion');
})->name('inscripcion.estado');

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
