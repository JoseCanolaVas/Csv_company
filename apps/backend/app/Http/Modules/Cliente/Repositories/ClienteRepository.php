<?php
namespace App\Http\Modules\Cliente\Repositories;
use App\Http\Modules\Cliente\Modules\Cliente;

class ClienteRepository
{
    public function listarClientes(array $filters = [])
    {
        return Cliente::withCount('prestamos')->withSum('prestamos', 'saldo')->orderBy('nombre')->orderBy('apellido')->get();
    }
}
