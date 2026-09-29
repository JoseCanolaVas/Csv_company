<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use App\Models\User;
use App\Http\Modules\Cliente\Modules\Cliente;
use App\Http\Modules\Productos\Models\Productos;
use App\Http\Modules\Prestamos\Modules\Prestamos;
use App\Http\Modules\Ventas\Models\Venta;

class ClientesPrestamosTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $user = User::create(['nombre'=>'Prueba','apellido'=>'Clientes','telefono'=>'3000000000','email'=>Str::uuid().'@example.test','password'=>bcrypt('test-only'),'es_super_admin'=>true]);
        $this->actingAs($user, 'api');
        return $user;
    }
    private function cliente(): Cliente
    {
        return Cliente::create(['nombre'=>'Cliente','apellido'=>'Prueba','identificacion'=>(string) Str::uuid(),'activo'=>true]);
    }
    private function producto(): Productos
    {
        return Productos::create(['nombre'=>'Producto prueba','descripcion'=>'Prueba transaccional','ruta_imagen'=>'/test.png','estado'=>true,'unidad_medida'=>'unidad','precio'=>100,'stock'=>5]);
    }
    private function payload(Cliente $c, Productos $p): array
    {
        return ['cliente_id'=>$c->id,'metodo_pago'=>'credito','fecha_vencimiento'=>today()->addDays(30)->toDateString(),'cuotas'=>2,'productos'=>[['producto_id'=>$p->id,'cantidad'=>2]]];
    }
    public function test_cliente_crud_validation_and_access(): void
    {
        $this->getJson('/api/clientes/listar')->assertUnauthorized();
        $u=$this->admin();
        $data=['nombre'=>'Ana','apellido'=>'Prueba','identificacion'=>(string)Str::uuid(),'telefono'=>'3000000000','activo'=>true];
        $id=$this->postJson('/api/clientes/crear',$data)->assertCreated()->json('id');
        $this->postJson('/api/clientes/crear',$data)->assertUnprocessable()->assertJsonValidationErrors('identificacion');
        $this->putJson('/api/clientes/'.$id,$data+['email'=>'ana@example.test'])->assertOk();
        $this->getJson('/api/clientes/'.$id)->assertOk()->assertJsonStructure(['prestamos','ventas']);
        $u->update(['es_super_admin'=>false]);
        $this->getJson('/api/clientes/listar')->assertForbidden();
    }
    public function test_credit_sale_abonos_and_idempotency(): void
    {
        $this->admin(); $c=$this->cliente(); $p=$this->producto();
        $sale=$this->postJson('/api/ventas/registrar',$this->payload($c,$p))->assertCreated()->json();
        $this->assertSame($c->id,$sale['cliente_id']);
        $this->assertSame(3,(int)$p->fresh()->stock);
        $loan=Prestamos::where('venta_id',$sale['id'])->firstOrFail();
        $this->assertEquals(200,$loan->saldo);
        $url="/api/clientes/{$c->id}/prestamos/{$loan->id}/abonos";
        $abono=['monto'=>50,'metodo_pago'=>'efectivo','referencia'=>(string)Str::uuid()];
        $this->postJson($url,$abono)->assertOk()->assertJsonPath('saldo','150.00');
        $this->postJson($url,$abono)->assertOk()->assertJsonPath('saldo','150.00');
        $this->assertSame(1,$loan->abonos()->count());
        $this->postJson($url,['monto'=>151,'metodo_pago'=>'efectivo','referencia'=>(string)Str::uuid()])->assertUnprocessable();
        $other=$this->cliente();
        $this->postJson("/api/clientes/{$other->id}/prestamos/{$loan->id}/abonos",$abono)->assertNotFound();
        $this->postJson($url,['monto'=>150,'metodo_pago'=>'transferencia','referencia'=>(string)Str::uuid()])->assertOk()->assertJsonPath('estado','pagado')->assertJsonPath('saldo','0.00');
        $this->getJson('/api/clientes/'.$c->id)->assertOk()->assertJsonCount(1,'ventas')->assertJsonCount(1,'prestamos');
    }
    public function test_invalid_credit_rolls_back_stock_and_sale(): void
    {
        $this->admin();$c=$this->cliente();$p=$this->producto();$count=Venta::count();
        $data=$this->payload($c,$p);unset($data['cliente_id']);
        $this->postJson('/api/ventas/registrar',$data)->assertUnprocessable();
        $data=$this->payload($c,$p);$data['descuento']=200;
        $this->postJson('/api/ventas/registrar',$data)->assertUnprocessable();
        $this->assertEquals(5,$p->fresh()->stock);$this->assertEquals($count,Venta::count());
        $c->update(['activo'=>false]);
        $this->postJson('/api/ventas/registrar',$this->payload($c,$p))->assertUnprocessable();
        $this->assertEquals(5,$p->fresh()->stock);
    }
    public function test_manual_loan_interest_and_duplicate_submission(): void
    {
        $this->admin(); $c=$this->cliente();
        $data=['monto'=>1000,'interes'=>12.5,'cuotas'=>3,'fecha_prestamo'=>today()->toDateString(),'fecha_vencimiento'=>today()->addMonth()->toDateString(),'referencia'=>(string)Str::uuid()];
        $url="/api/clientes/{$c->id}/prestamos";
        $loan=$this->postJson($url,$data)->assertCreated()->assertJsonPath('total_pagar','1125.00')->assertJsonPath('saldo','1125.00')->json();
        $this->postJson($url,$data)->assertCreated()->assertJsonPath('id',$loan['id']);
        $this->assertSame(1,$c->prestamos()->count());
        $this->postJson($url,array_replace($data,['monto'=>2000]))->assertUnprocessable();
        $this->postJson($url,array_replace($data,['referencia'=>(string)Str::uuid(),'interes'=>-1]))->assertUnprocessable();
        $this->postJson($url,array_replace($data,['referencia'=>(string)Str::uuid(),'fecha_vencimiento'=>today()->subDay()->toDateString()]))->assertUnprocessable();
        $this->assertEquals(11.11,app(\App\Http\Modules\Prestamos\Services\PrestamoService::class)->totalPagar('10.10','10'));
    }
    public function test_reversing_credit_preserves_abonos_and_records_refund(): void
    {
        $this->admin();$c=$this->cliente();$p=$this->producto();
        $sale=$this->postJson('/api/ventas/registrar',$this->payload($c,$p)+['interes'=>10])->assertCreated()->json();
        $loan=Prestamos::where('venta_id',$sale['id'])->firstOrFail();
        $this->assertEquals(220,$loan->total_pagar);
        $this->postJson("/api/clientes/{$c->id}/prestamos/{$loan->id}/abonos",['monto'=>50,'metodo_pago'=>'efectivo','referencia'=>(string)Str::uuid()])->assertOk();
        $url='/api/ventas/'.$sale['id'].'/revertir';
        $data=['estado'=>'revertida','motivo'=>'Devolución de productos','productos_recuperados'=>true];
        $this->postJson($url,array_replace($data,['productos_recuperados'=>false]))->assertUnprocessable();
        $this->postJson($url,$data)->assertOk()->assertJsonPath('estado','revertida')->assertJsonPath('devolucion_pendiente','50.00');
        $this->assertEquals(5,$p->fresh()->stock);
        $this->assertEquals(0,$loan->fresh()->saldo);
        $this->assertEquals('cancelado',$loan->fresh()->estado);
        $this->assertSame(1,$loan->abonos()->count());
        $this->postJson($url,$data)->assertOk();
        $this->assertEquals(5,$p->fresh()->stock);
        $this->postJson("/api/clientes/{$c->id}/prestamos/{$loan->id}/abonos",['monto'=>1,'metodo_pago'=>'efectivo','referencia'=>(string)Str::uuid()])->assertUnprocessable();
        $refund='/api/ventas/'.$sale['id'].'/devolucion';
        $this->postJson($refund,['referencia'=>'REC-001','confirmado'=>false])->assertUnprocessable();
        $this->postJson($refund,['referencia'=>'REC-001','confirmado'=>true])->assertOk()->assertJsonPath('devolucion_monto','50.00')->assertJsonPath('devolucion_pendiente','0.00');
        $this->postJson($refund,['referencia'=>'REC-001','confirmado'=>true])->assertOk()->assertJsonPath('devolucion_monto','50.00');
        $this->getJson('/api/clientes/'.$c->id)->assertOk()->assertJsonPath('prestamos.0.estado','cancelado');
    }
    public function test_rejected_cash_sale_refund_and_permission_check(): void
    {
        $u=$this->admin();$c=$this->cliente();$p=$this->producto();
        $sale=$this->postJson('/api/ventas/registrar',array_replace($this->payload($c,$p),['metodo_pago'=>'efectivo']))->assertCreated()->json();
        $url='/api/ventas/'.$sale['id'].'/revertir';
        $data=['estado'=>'rechazada','motivo'=>'Cliente rechazó la compra','productos_recuperados'=>true];
        $u->update(['es_super_admin'=>false]);
        $this->postJson($url,$data)->assertForbidden();
        $this->postJson('/api/clientes/'.$c->id.'/prestamos',[])->assertForbidden();
        $u->update(['es_super_admin'=>true]);
        $before=$this->postJson('/api/ventas/resumen',[])->assertOk()->json('total_vendido');
        $this->postJson($url,$data)->assertOk()->assertJsonPath('devolucion_pendiente','200.00');
        $this->assertEquals(5,$p->fresh()->stock);
        $after=$this->postJson('/api/ventas/resumen',[])->assertOk()->json('total_vendido');
        $this->assertEquals(200,$before-$after);
    }
    public function test_edit_loan_preserves_payments_and_audit(): void
    {
        $this->admin(); $c=$this->cliente();
        $data=['monto'=>100,'interes'=>10,'cuotas'=>2,'fecha_prestamo'=>today()->toDateString(),'fecha_vencimiento'=>today()->addMonth()->toDateString(),'referencia'=>(string)Str::uuid()];
        $loan=$this->postJson("/api/clientes/{$c->id}/prestamos",$data)->assertCreated()->json();
        $base="/api/clientes/{$c->id}/prestamos/{$loan['id']}";
        $this->postJson($base.'/abonos',['monto'=>50,'metodo_pago'=>'efectivo','referencia'=>(string)Str::uuid()])->assertOk();
        $edit=array_replace($data,['interes'=>20,'version'=>0,'motivo'=>'Ajuste acordado con cliente']);
        $this->putJson($base,$edit)->assertOk()->assertJsonPath('saldo','70.00')->assertJsonPath('total_pagar','120.00');
        $this->assertDatabaseHas('prestamo_ediciones',['prestamo_id'=>$loan['id'],'motivo'=>$edit['motivo']]);
        $this->putJson($base,$edit)->assertUnprocessable();
        $this->putJson($base,array_replace($edit,['version'=>1,'monto'=>10]))->assertUnprocessable();
        $other=$this->cliente();$this->putJson("/api/clientes/{$other->id}/prestamos/{$loan['id']}",$edit)->assertNotFound();
        $p=$this->producto();$sale=$this->postJson('/api/ventas/registrar',$this->payload($c,$p))->assertCreated()->json();
        $linked=Prestamos::where('venta_id',$sale['id'])->firstOrFail();
        $this->putJson("/api/clientes/{$c->id}/prestamos/{$linked->id}",array_replace($edit,['monto'=>201]))->assertUnprocessable();
    }
    public function test_purchase_price_separate_from_sale_price(): void
    {
        $this->admin();$p=$this->producto();
        $this->postJson('/api/productos/'.$p->id,['precio_compra'=>60.25,'precio'=>100,'stock'=>5])->assertOk();
        $this->assertEquals(60.25,$p->fresh()->precio_compra);$this->assertEquals(100,$p->fresh()->precio);
        $rows=$this->postJson('/api/productos/listar',['id'=>$p->id])->assertOk()->json();
        $this->assertEquals(60.25,$rows[0]['precio_compra']);
        $this->postJson('/api/productos/'.$p->id,['precio_compra'=>-1])->assertUnprocessable();
        $this->assertEquals(60.25,$p->fresh()->precio_compra);
        $this->postJson('/api/productos/'.$p->id,['precio_compra'=>null])->assertOk();
        $this->assertNull($p->fresh()->precio_compra);
    }
}
