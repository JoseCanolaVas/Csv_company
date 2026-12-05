<?php

use Illuminate\Support\Facades\Route;
use App\Http\Modules\Categorias\Controllers\CategoriaController;

Route::prefix('categorias')->group(function () {
    Route::controller(CategoriaController::class)->group(function () {
        Route::get('/listar', 'listarCategorias')->middleware('permission:categorias.ver|productos.ver|ventas.crear|panel.ver');
        Route::post('/crear', 'crearCategoria')->middleware('can:categorias.crear');
        Route::put('/actualizar/{id}', 'actualizarCategoria')->middleware('can:categorias.editar');
    });
});
