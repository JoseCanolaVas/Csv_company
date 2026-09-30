<?php
namespace App\Http\Modules\Cliente\Services;
use App\Http\Modules\Cliente\Modules\Cliente;

class ClienteService
{
    public function guardar(array $datos, ?Cliente $cliente = null): Cliente
    {
        $cliente ??= new Cliente;
        $cliente->fill($datos)->save();
        return $cliente->fresh();
    }
}
