<?php

use App\Http\Modules\SitioPublico\Controllers\CatalogoPublicoController;
use App\Http\Modules\SitioPublico\Controllers\SiteConfigController;
use Illuminate\Support\Facades\Route;

Route::prefix('publico')->group(function () {
    Route::get('/sitio-publico/configuracion', [SiteConfigController::class, 'mostrar']);
    Route::get('/categorias/listar', [CatalogoPublicoController::class, 'categorias']);
    Route::get('/marcas/listar', [CatalogoPublicoController::class, 'marcas']);
    Route::get('/imagenes/listar', [CatalogoPublicoController::class, 'imagenes']);
    Route::post('/productos/listar', [CatalogoPublicoController::class, 'productos']);
});
