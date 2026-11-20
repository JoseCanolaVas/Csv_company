<?php
namespace App\Http\Modules\Prestamos\Controllers;
use App\Http\Controllers\Controller;
use App\Http\Modules\Cliente\Modules\Cliente;
use App\Http\Modules\Prestamos\Modules\Prestamos;
use App\Http\Modules\Prestamos\Services\PrestamoService;
use Illuminate\Http\Request;
class PrestamoController extends Controller
{
    public function abonarTotal(Request $request, Cliente $cliente, \App\Http\Modules\Prestamos\Services\AbonoTotalService $service)
    {
        return response()->json($service->abonar($cliente, $request->all(), $request->user()->id));
    }
    public function editar(Request $request, Cliente $cliente, Prestamos $prestamo, PrestamoService $service)
    {
        abort_unless($prestamo->cliente_id === $cliente->id, 404);
        return response()->json($service->editar($prestamo,$request->all(),$request->user()->id));
    }
    public function registrar(Request $request, Cliente $cliente, PrestamoService $service)
    {
        return response()->json($service->registrar($cliente, $request->all(), $request->user()->id), 201);
    }
    public function abonar(Request $request, Cliente $cliente, Prestamos $prestamo, PrestamoService $service)
    {
        abort_unless($prestamo->cliente_id === $cliente->id, 404);
        return response()->json($service->abonar($prestamo, $request->all(), $request->user()->id));
    }
}
