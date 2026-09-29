<?php

namespace App\Http\Modules\Cliente\Modules;

use App\Http\Modules\Prestamos\Modules\Prestamos;
use App\Http\Modules\Ventas\Models\Venta;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $table = 'clientes';
    protected $fillable = ['nombre', 'apellido', 'identificacion', 'telefono', 'email', 'direccion', 'activo'];
    protected $casts = ['activo' => 'boolean'];
    public function prestamos()
    {
        return $this->hasMany(Prestamos::class, 'cliente_id');
    }
    public function ventas()
    {
        return $this->hasMany(Venta::class, 'cliente_id');
    }
}
