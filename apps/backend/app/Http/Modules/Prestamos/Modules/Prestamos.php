<?php
namespace App\Http\Modules\Prestamos\Modules;
use Illuminate\Database\Eloquent\Model;

class Prestamos extends Model
{
    protected $table = 'prestamos';
    protected $fillable = ['total_pagar','referencia','usuario_id','cliente_id','venta_id','monto','saldo','fecha_prestamo','cuotas','interes','fecha_vencimiento','estado'];
    protected $casts = ['total_pagar'=>'decimal:2','monto'=>'decimal:2','saldo'=>'decimal:2','interes'=>'decimal:2','cuotas'=>'integer'];
    public function abonos() { return $this->hasMany(Abono::class, 'prestamo_id')->latest(); }
}
