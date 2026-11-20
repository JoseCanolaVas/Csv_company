<?php
use App\Http\Modules\Cliente\Controllers\ClienteController;
use App\Http\Modules\Prestamos\Controllers\PrestamoController;
use Illuminate\Support\Facades\Route;

Route::prefix('clientes')->group(function () {
    Route::post('/{cliente}/abonos-total', [PrestamoController::class, 'abonarTotal'])->middleware('can:prestamos.abonar');
    Route::put('/{cliente}/prestamos/{prestamo}',[PrestamoController::class,'editar'])->middleware('can:prestamos.editar');
    Route::post('/{cliente}/prestamos', [PrestamoController::class, 'registrar'])->middleware('can:prestamos.crear');
    Route::get('/listar', [ClienteController::class, 'listarClientes'])->middleware('can:clientes.ver');
    Route::get('/opciones', [ClienteController::class, 'opciones'])->middleware('can:ventas.ver');
    Route::post('/crear', [ClienteController::class, 'crearCliente'])->middleware('can:clientes.crear');
    Route::put('/{cliente}', [ClienteController::class, 'actualizarCliente'])->middleware('can:clientes.editar');
    Route::get('/{cliente}', [ClienteController::class, 'detalle'])->middleware('can:clientes.ver');
    Route::post('/{cliente}/prestamos/{prestamo}/abonos', [PrestamoController::class, 'abonar'])->middleware('can:prestamos.abonar');
});
