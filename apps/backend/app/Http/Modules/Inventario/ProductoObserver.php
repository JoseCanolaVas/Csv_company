<?php
namespace App\Http\Modules\Inventario;
use App\Http\Modules\Productos\Models\Productos;
use App\Http\Modules\Inventario\Models\Movimiento;
use App\Http\Modules\Bodegas\Models\Bodegas;
use Illuminate\Support\Str;
class ProductoObserver {
 public function created(Productos $p):void {$this->registrar($p,true);}
 public function updated(Productos $p):void {
  if($p->wasChanged(['stock','bodega_id'])) $this->registrar($p,false);
 }
 private function registrar(Productos $p,bool $nuevo):void {
  $ctx=$p->inventoryContext??[];
  $antes=$nuevo?0:(int)$p->getOriginal('stock');$actual=(int)$p->stock;
  $origen=$nuevo?null:$p->getOriginal('bodega_id');$destino=$p->bodega_id;
  Movimiento::create([
   'producto_id'=>$p->id,'producto_nombre'=>$p->nombre,
   'tipo'=>$ctx['tipo']??($nuevo?'entrada':($origen!=$destino?'traslado':'ajuste')),
   'stock_anterior'=>$antes,'stock_actual'=>$actual,'cantidad'=>$actual-$antes,
   'bodega_origen_id'=>$origen,'bodega_destino_id'=>$destino,
   'bodega_origen'=>$origen?Bodegas::whereKey($origen)->value('nombre'):null,
   'bodega_destino'=>$destino?Bodegas::whereKey($destino)->value('nombre'):null,
   'precio_compra'=>$p->precio_compra,'motivo'=>$ctx['motivo']??($nuevo?'Alta de producto':'Actualización desde productos'),
   'usuario_id'=>auth('api')->id(),'referencia'=>$ctx['referencia']??(string)Str::uuid(),'solicitud_hash'=>$ctx['hash']??null,
  ]);
  $p->inventoryContext=null;
 }
}
