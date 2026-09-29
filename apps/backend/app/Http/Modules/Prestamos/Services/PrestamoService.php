<?php
namespace App\Http\Modules\Prestamos\Services;
use App\Http\Modules\Prestamos\Modules\Prestamos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class PrestamoService
{
    // Fixed interest, applied once to the capital. Store the rounded total in cents.
    public function totalPagar($monto, $interes): float
    {
        $capital = (int) round((float) $monto * 100);
        $puntos = (int) round((float) $interes * 100);
        $total = $capital + intdiv($capital * $puntos + 5000, 10000);
        if ($capital <= 0 || $total > 9999999999) {
            throw ValidationException::withMessages(['monto'=>'El total debe ser positivo y no superar 99.999.999,99.']);
        }
        return $total / 100;
    }

    public function registrar(\App\Http\Modules\Cliente\Modules\Cliente $cliente, array $data, ?int $usuarioId): Prestamos
    {
        $datos = Validator::make($data, [
            'monto'=>['required','numeric','decimal:0,2','gt:0','max:99999999.99'],
            'interes'=>['required','numeric','decimal:0,2','min:0','max:100'],
            'cuotas'=>['required','integer','min:1','max:120'],
            'fecha_prestamo'=>['required','date_format:Y-m-d','before_or_equal:today'],
            'fecha_vencimiento'=>['required','date_format:Y-m-d','after_or_equal:fecha_prestamo'],
            'referencia'=>['required','uuid'],
        ])->validate();
        return DB::transaction(function() use($cliente,$datos,$usuarioId) {
            $cliente = $cliente->newQuery()->whereKey($cliente->id)->lockForUpdate()->firstOrFail();
            $previo = Prestamos::where('referencia',$datos['referencia'])->first();
            if ($previo) {
                foreach (['monto','interes','cuotas','fecha_prestamo','fecha_vencimiento'] as $campo) {
                    if ($previo->cliente_id !== $cliente->id || (string)$previo->$campo != (string)$datos[$campo]) {
                        throw ValidationException::withMessages(['referencia'=>'La referencia ya pertenece a otro préstamo.']);
                    }
                }
                return $previo;
            }
            if (!$cliente->activo) throw ValidationException::withMessages(['cliente'=>'El cliente está inactivo.']);
            $total = $this->totalPagar($datos['monto'],$datos['interes']);
            return Prestamos::create($datos + ['cliente_id'=>$cliente->id,'usuario_id'=>$usuarioId,'total_pagar'=>$total,'saldo'=>$total,'estado'=>'pendiente']);
        });
    }

    public function editar(Prestamos $prestamo, array $data, int $usuarioId): Prestamos
    {
        $datos = Validator::make($data,[
            'monto'=>['required','numeric','decimal:0,2','gt:0','max:99999999.99'],
            'interes'=>['required','numeric','decimal:0,2','min:0','max:100'],
            'cuotas'=>['required','integer','min:1','max:120'],
            'fecha_prestamo'=>['required','date_format:Y-m-d','before_or_equal:today'],
            'fecha_vencimiento'=>['required','date_format:Y-m-d','after_or_equal:fecha_prestamo'],
            'version'=>['required','integer','min:0'],
            'motivo'=>['required','string','min:5','max:1000'],
        ])->validate();
        return DB::transaction(function() use($prestamo,$datos,$usuarioId) {
            $p=Prestamos::whereKey($prestamo->id)->lockForUpdate()->firstOrFail();
            if($p->estado!=='pendiente') throw ValidationException::withMessages(['estado'=>'Solo puedes editar préstamos pendientes.']);
            if((int)$p->version!==$datos['version']) throw ValidationException::withMessages(['version'=>'El préstamo cambió. Cierra y vuelve a abrir su cuenta antes de editarlo.']);
            if($p->venta_id && (int)round($datos['monto']*100)!==(int)round($p->monto*100)) throw ValidationException::withMessages(['monto'=>'El capital corresponde a una venta y no se puede modificar.']);
            $primerAbono=$p->abonos()->min('created_at');
            if($primerAbono && $datos['fecha_prestamo']>substr($primerAbono,0,10)) throw ValidationException::withMessages(['fecha_prestamo'=>'La fecha no puede ser posterior a un abono registrado.']);
            $total=$this->totalPagar($datos['monto'],$datos['interes']);
            $abonado=(int)round($p->abonos()->sum('monto')*100);
            $saldo=(int)round($total*100)-$abonado;
            if($saldo<0) throw ValidationException::withMessages(['monto'=>'El total no puede ser inferior a lo ya abonado.']);
            $antes=$p->only(['monto','interes','cuotas','fecha_prestamo','fecha_vencimiento','total_pagar','saldo','estado','version']);
            $motivo=$datos['motivo'];unset($datos['motivo'],$datos['version']);
            $p->fill($datos)->forceFill(['total_pagar'=>$total,'saldo'=>$saldo/100,'estado'=>$saldo===0?'pagado':'pendiente','version'=>$p->version+1])->save();
            DB::table('prestamo_ediciones')->insert(['prestamo_id'=>$p->id,'usuario_id'=>$usuarioId,'antes'=>json_encode($antes),'despues'=>json_encode($p->only(array_keys($antes))),'motivo'=>$motivo,'created_at'=>now(),'updated_at'=>now()]);
            return $p->fresh('abonos');
        });
    }

    public function abonar(Prestamos $prestamo, array $data, ?int $usuarioId): Prestamos
    {
        $datos = Validator::make($data, [
            'monto'=>['required','numeric','decimal:0,2','gt:0','max:99999999.99'],
            'metodo_pago'=>['required', Rule::in(['efectivo','transferencia','tarjeta','mixto','otro'])],
            'observaciones'=>['nullable','string','max:1000'],
            'referencia'=>['required','uuid'],
        ])->validate();
        return DB::transaction(function () use ($prestamo, $datos, $usuarioId) {
            $prestamo = Prestamos::whereKey($prestamo->id)->lockForUpdate()->firstOrFail();
            $previo = $prestamo->abonos()->where('referencia', $datos['referencia'])->first();
            if ($previo) {
                if ((string) $previo->monto !== number_format((float) $datos['monto'], 2, '.', '') || $previo->metodo_pago !== $datos['metodo_pago']) {
                    throw ValidationException::withMessages(['referencia'=>'Esta referencia ya fue utilizada para otro abono.']);
                }
                return $prestamo->load('abonos');
            }
            $centavos = (int) round((float) $datos['monto'] * 100);
            $saldo = (int) round((float) $prestamo->saldo * 100);
            if ($prestamo->estado !== 'pendiente' || $centavos > $saldo) {
                throw ValidationException::withMessages(['monto'=>'El abono no puede superar el saldo pendiente de un préstamo activo.']);
            }
            $prestamo->abonos()->create($datos + ['usuario_id'=>$usuarioId]);
            $prestamo->update(['saldo'=>($saldo-$centavos)/100, 'estado'=>$saldo === $centavos ? 'pagado' : 'pendiente']);
            return $prestamo->fresh('abonos');
        });
    }
}
