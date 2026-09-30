<?php
namespace App\Http\Modules\Inventario\Services;
use App\Http\Modules\Inventario\Models\Movimiento;
use App\Http\Modules\Productos\Models\Productos;
use App\Http\Modules\Bodegas\Models\Bodegas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class InventarioService {
 public function registrar(array $data):Movimiento {
  $d=Validator::make($data,[
   'producto_id'=>['required','integer','exists:productos,id'],
   'tipo'=>['required',Rule::in(['entrada','salida','ajuste','traslado'])],
   'cantidad'=>['required_if:tipo,entrada,salida','nullable','integer','min:1','max:2147483647'],
   'stock_contado'=>['required_if:tipo,ajuste','nullable','integer','min:0','max:2147483647'],
   'stock_esperado'=>['required','integer','min:0'],
   'bodega_destino_id'=>['required_if:tipo,traslado','nullable','integer','exists:bodegas,id'],
   'motivo'=>['required','string','min:5','max:1000'],'referencia'=>['required','uuid'],
  ])->validate();
  $hash=hash('sha256',json_encode($d));
  return DB::transaction(function()use($d,$hash){
   $p=Productos::whereKey($d['producto_id'])->lockForUpdate()->firstOrFail();
   $prev=Movimiento::where('referencia',$d['referencia'])->first();
   if($prev){if($prev->solicitud_hash!==$hash)throw ValidationException::withMessages(['referencia'=>'La referencia ya pertenece a otro movimiento.']);return $prev;}
   if(!$p->estado)throw ValidationException::withMessages(['producto_id'=>'Selecciona un producto activo.']);
   if((int)$p->stock!==$d['stock_esperado'])throw ValidationException::withMessages(['stock_esperado'=>'El stock cambió. Cierra el formulario, actualiza y vuelve a intentarlo.']);
   $stock=(int)$p->stock;
   if($d['tipo']==='entrada')$stock+=$d['cantidad'];
   if($d['tipo']==='salida')$stock-=$d['cantidad'];
   if($d['tipo']==='ajuste')$stock=$d['stock_contado'];
   if($stock<0||$stock>2147483647)throw ValidationException::withMessages(['cantidad'=>'La cantidad supera el stock disponible o el límite permitido.']);
   if($d['tipo']==='traslado'){
    $b=Bodegas::whereKey($d['bodega_destino_id'])->lockForUpdate()->firstOrFail();
    if(!$b->estado||$b->id==$p->bodega_id||$stock===0)throw ValidationException::withMessages(['bodega_destino_id'=>'Elige otra bodega activa y un producto con existencias.']);
    $p->bodega_id=$b->id;
   }elseif($stock===(int)$p->stock)throw ValidationException::withMessages(['stock_contado'=>'El conteo coincide con las existencias. No hay ajuste que registrar.']);
   $p->inventoryContext=['tipo'=>$d['tipo'],'motivo'=>$d['motivo'],'referencia'=>$d['referencia'],'hash'=>$hash];
   $p->stock=$stock;$p->save();
   return Movimiento::where('referencia',$d['referencia'])->firstOrFail();
  });
 }
}
