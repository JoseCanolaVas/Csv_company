<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
return new class extends Migration {
 public function up(): void {
  Schema::table('productos',fn(Blueprint $t)=>$t->decimal('precio_compra',10,2)->nullable());
  Schema::table('prestamos',fn(Blueprint $t)=>$t->unsignedInteger('version')->default(0));
  Schema::create('prestamo_ediciones',function(Blueprint $t){$t->id();$t->foreignId('prestamo_id')->constrained('prestamos');$t->foreignId('usuario_id')->constrained('users');$t->json('antes');$t->json('despues');$t->text('motivo');$t->timestamps();});
  Permission::firstOrCreate(['name'=>'prestamos.editar','guard_name'=>'api'],['label'=>'Editar préstamos','grupo'=>'Clientes','descripcion'=>'Editar préstamos','estado'=>true]);
  app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
 }
 public function down(): void {
  Schema::dropIfExists('prestamo_ediciones');
  Schema::table('prestamos',fn(Blueprint $t)=>$t->dropColumn('version'));
  Schema::table('productos',fn(Blueprint $t)=>$t->dropColumn('precio_compra'));
 }
};
