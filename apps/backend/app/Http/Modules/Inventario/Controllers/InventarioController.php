<?php
namespace App\Http\Modules\Inventario\Controllers;
use App\Http\Controllers\Controller;
use App\Http\Modules\Inventario\Models\Movimiento;
use App\Http\Modules\Inventario\Services\InventarioService;
use App\Http\Modules\Productos\Models\Productos;
use Illuminate\Http\Request;
class InventarioController extends Controller {
 public function resumen(){
  $p=Productos::get(['stock','precio_compra','estado']);
  return response()->json(['productos'=>$p->count(),'unidades'=>$p->sum('stock'),'agotados'=>$p->where('estado',true)->where('stock',0)->count(),'bajo_stock'=>$p->filter(fn($r)=>$r->estado&&$r->stock>0&&$r->stock<=5)->count(),'valor_compra'=>$p->sum(fn($r)=>$r->stock*($r->precio_compra??0)),'sin_costo'=>$p->whereNull('precio_compra')->count(),'mes'=>Movimiento::where('created_at','>=',now()->startOfMonth())->where('tipo','!=','inicial')->selectRaw('tipo, COUNT(*) as registros')->groupBy('tipo')->pluck('registros','tipo')]);
 }
 public function movimientos(Request $r){
  $d=$r->validate(['tipo'=>'nullable|in:entrada,salida,ajuste,traslado,venta,reversion,inicial','producto_id'=>'nullable|integer','desde'=>'nullable|date_format:Y-m-d','hasta'=>'nullable|date_format:Y-m-d|after_or_equal:desde','page'=>'nullable|integer|min:1']);
  $q=Movimiento::with('usuario:id,nombre,apellido')->latest('id');
  foreach(['tipo','producto_id'] as $f)if(!empty($d[$f]))$q->where($f,$d[$f]);
  if(!empty($d['desde']))$q->whereDate('created_at','>=',$d['desde']);
  if(!empty($d['hasta']))$q->whereDate('created_at','<=',$d['hasta']);
  return response()->json($q->paginate(20));
 }
 public function registrar(Request $r,InventarioService $s){return response()->json($s->registrar($r->all()),201);}
}
