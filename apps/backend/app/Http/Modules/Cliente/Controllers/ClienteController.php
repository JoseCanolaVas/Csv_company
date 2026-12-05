<?php
namespace App\Http\Modules\Cliente\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Modules\Cliente\Modules\Cliente;
use App\Http\Modules\Cliente\Repositories\ClienteRepository;
use App\Http\Modules\Cliente\Requests\CrearClienteRequest;
use App\Http\Modules\Cliente\Services\ClienteService;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function __construct(protected ClienteService $clienteService, protected ClienteRepository $clienteRepository) {}
    public function listarClientes(Request $request) { return response()->json($this->clienteRepository->listarClientes($request->all())); }
    public function opciones()
    {
        return response()->json(Cliente::where('activo', true)->orderBy('nombre')->get(['id','nombre','apellido','identificacion','telefono']));
    }
    public function crearCliente(CrearClienteRequest $request) { return response()->json($this->clienteService->guardar($request->validated()), 201); }
    public function actualizarCliente(CrearClienteRequest $request, Cliente $cliente) { return response()->json($this->clienteService->guardar($request->validated(), $cliente)); }
    public function detalle(Cliente $cliente)
    {
        return response()->json($cliente->load(['prestamos' => fn ($q) => $q->with('abonos')->latest(), 'ventas' => fn ($q) => $q->with(['detalles', 'usuario:id,nombre,apellido'])->latest()]));
    }
}
