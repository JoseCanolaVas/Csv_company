<?php
namespace App\Http\Modules\Inventario\Models;
use Illuminate\Database\Eloquent\Model;
class Movimiento extends Model {
 protected $table='inventario_movimientos';
 protected $guarded=['id'];
 protected $casts=['stock_anterior'=>'integer','stock_actual'=>'integer','cantidad'=>'integer','precio_compra'=>'decimal:2'];
 public function usuario(){return $this->belongsTo(\App\Models\User::class,'usuario_id');}
}
