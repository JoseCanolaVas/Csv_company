<?php

use App\Http\Modules\Marcas\Controllers\MarcaController;
use Illuminate\Support\Facades\Route;

Route::prefix('marcas')->group(function () {
    Route::controller(MarcaController::class)->group(function () {
        Route::get('/listar', 'listarMarcas')->middleware('permission:marcas.ver|productos.ver|ventas.crear|panel.ver');
        Route::post('/crear', 'crearMarca')->middleware(['auth:api', 'can:marcas.crear']);
        Route::put('/actualizar/{id}', 'actualizarMarca')->middleware(['auth:api', 'can:marcas.editar']);
    });
});
