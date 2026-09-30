<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
return new class extends Migration {
 public function up(): void {
  Schema::create('inventario_movimientos',function(Blueprint $t){
   $t->id();$t->foreignId('producto_id')->constrained('productos');$t->string('producto_nombre');
   $t->string('tipo',30);$t->integer('stock_anterior');$t->integer('stock_actual');$t->integer('cantidad');
   $t->unsignedBigInteger('bodega_origen_id')->nullable();$t->unsignedBigInteger('bodega_destino_id')->nullable();
   $t->string('bodega_origen')->nullable();$t->string('bodega_destino')->nullable();
   $t->decimal('precio_compra',10,2)->nullable();$t->text('motivo');$t->foreignId('usuario_id')->nullable()->constrained('users');
   $t->uuid('referencia')->unique();$t->string('solicitud_hash',64)->nullable();$t->timestamps();$t->index(['tipo','created_at']);
  });
  DB::table('productos')->orderBy('id')->chunkById(200,function($rows){foreach($rows as $p){
   $nombre=$p->bodega_id ? DB::table('bodegas')->where('id',$p->bodega_id)->value('nombre'):null;
   DB::table('inventario_movimientos')->insert(['producto_id'=>$p->id,'producto_nombre'=>$p->nombre,'tipo'=>'inicial','stock_anterior'=>0,'stock_actual'=>$p->stock??0,'cantidad'=>$p->stock??0,'bodega_destino_id'=>$p->bodega_id,'bodega_destino'=>$nombre,'precio_compra'=>$p->precio_compra,'motivo'=>'Existencias al activar el módulo. No representa una entrada histórica.','referencia'=>(string)Str::uuid(),'created_at'=>now(),'updated_at'=>now()]);
  }});
  foreach(['inventario.ver'=>'Ver inventario','inventario.crear'=>'Registrar movimientos de inventario'] as $name=>$label) Permission::firstOrCreate(['name'=>$name,'guard_name'=>'api'],['label'=>$label,'grupo'=>'Inventario','descripcion'=>$label,'estado'=>true]);
  app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
 }
 public function down():void {Schema::dropIfExists('inventario_movimientos');}
};
