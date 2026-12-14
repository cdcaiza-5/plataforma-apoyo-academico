<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ArchivoController;
use App\Http\Controllers\AutenticacionController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ComentarioController;
use App\Http\Controllers\FavoritoController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\MateriaController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PresenciaController;
use App\Http\Controllers\ProfesorController;
use App\Http\Controllers\ReaccionController;
use App\Http\Controllers\RecursoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ResenaController;
use App\Http\Middleware\CuentaActiva;
use Illuminate\Support\Facades\Route;

/*
| Rutas públicas: visitantes consultan el catálogo, reseñas y recursos.
*/
Route::get('/', [InicioController::class, 'index'])->name('inicio');
Route::get('/buscar', [InicioController::class, 'buscar'])->name('buscar');
Route::get('/estado', [InicioController::class, 'estado'])->name('estado');
Route::view('/normas', 'normas')->name('normas');

Route::get('/profesores', [ProfesorController::class, 'index'])->name('profesores.index');
Route::get('/profesores/{profesor}', [ProfesorController::class, 'show'])->name('profesores.show');
Route::get('/materias', [MateriaController::class, 'index'])->name('materias.index');
Route::get('/materias/semestres', [MateriaController::class, 'semestres'])->name('materias.semestres');
Route::view('/malla-software', 'materias.malla')->name('materias.malla');
Route::get('/materias/{materia}', [MateriaController::class, 'show'])->name('materias.show');
Route::get('/recursos/{recurso}', [RecursoController::class, 'show'])->name('recursos.show');
Route::get('/resenas/{resena}', [ResenaController::class, 'show'])->whereNumber('resena')->name('resenas.show');
Route::get('/archivos/{archivo}', [ArchivoController::class, 'ver'])->name('archivos.ver');
Route::get('/archivos/{archivo}/descargar', [ArchivoController::class, 'descargar'])->name('archivos.descargar');

/*
| Solo sin sesión.
*/
Route::middleware('guest')->group(function () {
    Route::get('/registro', [AutenticacionController::class, 'mostrarRegistro'])->name('registro');
    Route::post('/registro', [AutenticacionController::class, 'registrar'])->middleware('throttle:10,1,registro');
    Route::get('/registro/codigo', [AutenticacionController::class, 'mostrarCodigo'])->name('registro.codigo');
    Route::post('/registro/codigo', [AutenticacionController::class, 'confirmarRegistro'])->middleware('throttle:10,1,registro-codigo');
    Route::get('/login', [AutenticacionController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AutenticacionController::class, 'iniciarSesion'])->middleware('throttle:5,1,login');
});

/*
| Estudiantes y administradores autenticados (JWT en la cookie).
*/
Route::middleware(['auth', CuentaActiva::class])->group(function () {
    Route::post('/logout', [AutenticacionController::class, 'cerrarSesion'])->withoutMiddleware(CuentaActiva::class)->name('logout');

    Route::get('/usuarios/en-linea', [PresenciaController::class, 'index'])->name('presencia.index');
    Route::post('/usuarios/en-linea/estado', [PresenciaController::class, 'actualizar'])->middleware('throttle:30,1,presencia')->name('presencia.actualizar');

    Route::prefix('mensajes')->name('chat.')->group(function () {
        Route::get('/', [ChatController::class, 'index'])->name('index');
        Route::post('/personas/{destinatario}', [ChatController::class, 'directo'])->middleware('throttle:30,1,chat-abrir')->name('directo');
        Route::post('/publicaciones/{tipo}/{publicacion}', [ChatController::class, 'publicacion'])
            ->whereIn('tipo', ['resena', 'recurso'])->whereNumber('publicacion')
            ->middleware('throttle:30,1,chat-abrir')->name('publicacion');
        Route::get('/{chat}', [ChatController::class, 'show'])->whereNumber('chat')->name('show');
        Route::post('/{chat}', [ChatController::class, 'enviar'])->whereNumber('chat')->middleware('throttle:60,1,chat-enviar')->name('enviar');
        Route::match(['put', 'delete'], '/{chat}/bloqueo', [ChatController::class, 'cambiarBloqueo'])->whereNumber('chat')->name('bloqueo');
        Route::get('/{chat}/adjuntos/{adjunto}', [ChatController::class, 'adjunto'])->whereNumber(['chat', 'adjunto'])->name('adjunto');
        Route::get('/{chat}/gif/{mensaje}', [ChatController::class, 'gif'])->whereNumber(['chat', 'mensaje'])->name('gif');
    });

    Route::get('/resenas/crear', [ResenaController::class, 'create'])->name('resenas.create');
    Route::post('/resenas', [ResenaController::class, 'store'])->name('resenas.store');
    Route::get('/resenas/{resena}/editar', [ResenaController::class, 'edit'])->name('resenas.edit');
    Route::put('/resenas/{resena}', [ResenaController::class, 'update'])->name('resenas.update');
    Route::delete('/resenas/{resena}', [ResenaController::class, 'destroy'])->name('resenas.destroy');

    Route::post('/resenas/{resena}/comentarios', [ComentarioController::class, 'store'])->name('comentarios.store');
    Route::delete('/comentarios/{comentario}', [ComentarioController::class, 'destroy'])->name('comentarios.destroy');
    Route::post('/resenas/{resena}/reaccion', [ReaccionController::class, 'store'])->name('reacciones.store');

    Route::post('/favoritos', [FavoritoController::class, 'alternar'])->name('favoritos.alternar');
    Route::delete('/favoritos/{favorito}', [FavoritoController::class, 'destroy'])->name('favoritos.destroy');
    Route::post('/reportes', [ReporteController::class, 'store'])->name('reportes.store');

    Route::get('/recursos/crear', [RecursoController::class, 'create'])->name('recursos.create');
    Route::post('/recursos', [RecursoController::class, 'store'])->name('recursos.store');
    Route::delete('/recursos/{recurso}', [RecursoController::class, 'destroy'])->name('recursos.destroy');

    Route::get('/perfil', [PerfilController::class, 'show'])->withoutMiddleware(CuentaActiva::class)->name('perfil');
    Route::put('/perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    Route::put('/perfil/foto', [PerfilController::class, 'actualizarFoto'])->name('perfil.foto.actualizar');
    Route::delete('/perfil/bienvenida', [PerfilController::class, 'ocultarBienvenida'])->name('perfil.bienvenida.ocultar');
    Route::get('/perfiles/{usuario}/foto', [PerfilController::class, 'foto'])->whereNumber('usuario')->withoutMiddleware(CuentaActiva::class)->name('perfil.foto');
    Route::put('/perfil/contrasena', [PerfilController::class, 'cambiarContrasena'])->name('perfil.contrasena');
    Route::get('/perfil/historial', [PerfilController::class, 'historial'])->name('perfil.historial');
    Route::get('/perfil/favoritos', [PerfilController::class, 'favoritos'])->name('perfil.favoritos');
});

/*
| Administración: el middleware "admin" verifica el rol en el servidor.
*/
Route::middleware(['auth', CuentaActiva::class, 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\PanelController::class, 'index'])->name('panel');

    Route::resource('profesores', Admin\ProfesorController::class)
        ->parameters(['profesores' => 'profesor'])->except(['show', 'destroy']);
    Route::patch('/profesores/{profesor}/estado', [Admin\ProfesorController::class, 'cambiarEstado'])->name('profesores.estado');

    Route::resource('materias', Admin\MateriaController::class)->except(['show', 'destroy']);
    Route::patch('/materias/{materia}/estado', [Admin\MateriaController::class, 'cambiarEstado'])->name('materias.estado');

    Route::get('/usuarios', [Admin\UsuarioController::class, 'index'])->name('usuarios.index');
    Route::delete('/usuarios/{usuario}/advertencia', [Admin\UsuarioController::class, 'quitarAdvertencia'])->whereNumber('usuario')->name('usuarios.advertencia.quitar');
    Route::delete('/usuarios/{usuario}/bloqueo', [Admin\UsuarioController::class, 'desbloquear'])->whereNumber('usuario')->name('usuarios.desbloquear');
    Route::get('/reportes/{reporte}/adjuntos/{adjunto}', [Admin\ReporteController::class, 'adjunto'])->whereNumber('adjunto')->name('reportes.adjunto');
    Route::get('/reportes/{reporte}/gif', [Admin\ReporteController::class, 'gif'])->name('reportes.gif');
    Route::get('/reportes', [Admin\ReporteController::class, 'index'])->name('reportes.index');
    Route::get('/reportes/{reporte}', [Admin\ReporteController::class, 'show'])->name('reportes.show');
    Route::post('/reportes/{reporte}/resolver', [Admin\ReporteController::class, 'resolver'])->name('reportes.resolver');

    Route::delete('/resenas/{resena}', [Admin\ModeracionController::class, 'retirarResena'])->name('resenas.retirar');
    Route::delete('/comentarios/{comentario}', [Admin\ModeracionController::class, 'retirarComentario'])->name('comentarios.retirar');
});
