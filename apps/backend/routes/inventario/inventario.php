<?php
use Illuminate\Support\Facades\Route;
use App\Http\Modules\Inventario\Controllers\InventarioController;
Route::prefix('inventario')->middleware('can:inventario.ver')->group(function(){
 Route::get('/resumen',[InventarioController::class,'resumen']);
 Route::get('/movimientos',[InventarioController::class,'movimientos']);
 Route::post('/movimientos',[InventarioController::class,'registrar'])->middleware('can:inventario.crear');
});
