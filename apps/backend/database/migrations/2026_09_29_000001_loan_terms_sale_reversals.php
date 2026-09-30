<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Support\PermissionCatalog;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
return new class extends Migration {
 public function up(): void {
  Schema::table('prestamos', function(Blueprint $t) {
   $t->decimal('total_pagar',10,2)->nullable();
   $t->uuid('referencia')->nullable()->unique();
   $t->foreignId('usuario_id')->nullable()->constrained('users');
  });
  // Preserve historical balances instead of applying new interest retroactively.
  DB::statement('UPDATE prestamos SET total_pagar = saldo + COALESCE((SELECT SUM(monto) FROM prestamo_abonos WHERE prestamo_id = prestamos.id), 0)');
  Schema::table('ventas', function(Blueprint $t) {
   $t->text('motivo_reversion')->nullable();
   $t->timestamp('revertida_at')->nullable();
   $t->foreignId('revertida_por')->nullable()->constrained('users');
   $t->decimal('devolucion_pendiente',12,2)->default(0);
   $t->decimal('devolucion_monto',12,2)->default(0);
   $t->string('devolucion_referencia')->nullable();
   $t->timestamp('devolucion_at')->nullable();
   $t->foreignId('devolucion_por')->nullable()->constrained('users');
  });
  foreach(PermissionCatalog::permisos() as $p) {
   if(!in_array($p['value'],['prestamos.crear','ventas.revertir'])) continue;
   Permission::firstOrCreate(['name'=>$p['value'],'guard_name'=>'api'],['label'=>$p['label'],'grupo'=>$p['grupo'],'descripcion'=>$p['label'],'estado'=>true]);
  }
  app(PermissionRegistrar::class)->forgetCachedPermissions();
 }
 public function down(): void {
  Schema::table('prestamos',function(Blueprint $t){$t->dropConstrainedForeignId('usuario_id');$t->dropColumn(['total_pagar','referencia']);});
  Schema::table('ventas',function(Blueprint $t){$t->dropConstrainedForeignId('revertida_por');$t->dropConstrainedForeignId('devolucion_por');$t->dropColumn(['motivo_reversion','revertida_at','devolucion_pendiente','devolucion_monto','devolucion_referencia','devolucion_at']);});
 }
};
