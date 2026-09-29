<?php
namespace App\Http\Modules\Prestamos\Modules;
use Illuminate\Database\Eloquent\Model;
class Abono extends Model
{
    protected $table = 'prestamo_abonos';
    protected $fillable = ['prestamo_id','usuario_id','monto','metodo_pago','observaciones','referencia'];
    protected $casts = ['monto'=>'decimal:2'];
}
