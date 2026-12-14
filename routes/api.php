<?php

use App\Http\Controllers\Api\AutenticacionController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\InteraccionController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\ResenaController;
use App\Http\Middleware\CuentaActiva;
use Illuminate\Support\Facades\Route;

/*
| API JSON (prefijo /api). Sin sesión ni cookies: el cliente envía
| Authorization: Bearer <token> y el guard "api" lo verifica en cada petición.
*/

Route::post('/auth/registro', [AutenticacionController::class, 'registrar'])->middleware('throttle:10,1,registro');
Route::post('/auth/registro/codigo', [AutenticacionController::class, 'confirmarRegistro'])->middleware('throttle:10,1,registro-codigo');
Route::post('/auth/login', [AutenticacionController::class, 'iniciarSesion'])->middleware('throttle:5,1,login');

Route::get('/profesores', [CatalogoController::class, 'profesores']);
Route::get('/profesores/{profesor}', [CatalogoController::class, 'profesor']);
Route::get('/profesores/{profesor}/resenas', [CatalogoController::class, 'resenasProfesor']);
Route::get('/materias', [CatalogoController::class, 'materias']);
Route::get('/materias/{materia}', [CatalogoController::class, 'materia']);
Route::get('/materias/{materia}/resenas', [CatalogoController::class, 'resenasMateria']);
Route::get('/materias/{materia}/recursos', [CatalogoController::class, 'recursos']);

Route::middleware(['auth:api', CuentaActiva::class])->group(function () {
    Route::get('/auth/yo', [AutenticacionController::class, 'yo']);
    Route::post('/auth/logout', [AutenticacionController::class, 'cerrarSesion'])->withoutMiddleware(CuentaActiva::class);

    Route::post('/resenas', [ResenaController::class, 'store']);
    Route::put('/resenas/{resena}', [ResenaController::class, 'update']);
    Route::delete('/resenas/{resena}', [ResenaController::class, 'destroy']);

    Route::post('/resenas/{resena}/comentarios', [InteraccionController::class, 'comentar']);
    Route::delete('/comentarios/{comentario}', [InteraccionController::class, 'eliminarComentario']);
    Route::put('/resenas/{resena}/reaccion', [InteraccionController::class, 'reaccionar']);
    Route::delete('/resenas/{resena}/reaccion', [InteraccionController::class, 'retirarReaccion']);

    Route::get('/admin/reportes', [ReporteController::class, 'pendientes'])->middleware('admin');
});
