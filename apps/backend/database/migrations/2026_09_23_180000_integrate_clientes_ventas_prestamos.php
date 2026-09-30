<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('telefono', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('direccion')->nullable();
        });

        Schema::table('ventas', function (Blueprint $table) {
            $table->foreignId('cliente_id')->nullable()->constrained('clientes');
        });

        Schema::table('prestamos', function (Blueprint $table) {
            $table->foreignId('venta_id')->nullable()->unique()->constrained('ventas');
            $table->decimal('saldo', 10, 2)->default(0);
        });
        
        DB::table('prestamos')->update(['saldo' => DB::raw("CASE WHEN estado = 'pagado' THEN 0 ELSE monto END")]);
        Schema::create('prestamo_abonos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestamo_id')->constrained('prestamos');
            $table->foreignId('usuario_id')->nullable()->constrained('users');
            $table->decimal('monto', 10, 2);
            $table->string('metodo_pago', 80);
            $table->text('observaciones')->nullable();
            $table->uuid('referencia')->unique();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('prestamo_abonos');
        Schema::table('prestamos', function (Blueprint $table) { $table->dropConstrainedForeignId('venta_id'); $table->dropColumn('saldo'); });
        Schema::table('ventas', fn (Blueprint $table) => $table->dropConstrainedForeignId('cliente_id'));
        Schema::table('clientes', fn (Blueprint $table) => $table->dropColumn(['telefono','email','direccion']));
    }
};
