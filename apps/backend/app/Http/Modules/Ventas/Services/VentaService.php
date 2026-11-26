<?php

namespace App\Http\Modules\Ventas\Services;

use App\Http\Modules\Productos\Models\Productos;
use App\Http\Modules\Ventas\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Http\Modules\Cliente\Modules\Cliente;
use App\Http\Modules\Prestamos\Modules\Prestamos;
use Illuminate\Validation\ValidationException;

class VentaService
{
    public function registrarVenta(array $data, ?int $usuarioId = null): Venta
    {
        $data = $this->normalizarDatosFormulario($data);
        if (($data['metodo_pago'] ?? null) === 'credito') {
            $data['fecha_vencimiento'] = \App\Support\VencimientoCredito::proximoDiaCinco();
        }
        $hoyNegocio = \Carbon\CarbonImmutable::now('America/Bogota')->toDateString();

        $validator = Validator::make($data, [
            'cliente_id' => ['nullable', 'required_if:metodo_pago,credito', 'integer', 'exists:clientes,id'],
            'fecha_vencimiento' => ['required_if:metodo_pago,credito', 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.$hoyNegocio],
            'interes' => ['nullable','numeric','decimal:0,2','min:0','max:100'],
            'cuotas' => ['required_if:metodo_pago,credito', 'nullable', 'integer', 'min:1', 'max:120'],
            'cliente_nombre' => ['nullable', 'string', 'max:255'],
            'cliente_documento' => ['nullable', 'string', 'max:80'],
            'cliente_telefono' => ['nullable', 'string', 'max:80'],
            'metodo_pago' => ['required', 'string', 'max:80'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'productos' => ['required', 'array', 'min:1'],
            'productos.*.producto_id' => ['required', 'exists:productos,id'],
            'productos.*.cantidad' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $datosValidados = $validator->validated();

        return DB::transaction(function () use ($datosValidados, $usuarioId) {
            if (!empty($datosValidados['cliente_id'])) {
                $cliente = Cliente::whereKey($datosValidados['cliente_id'])->lockForUpdate()->firstOrFail();
                if (!$cliente->activo) throw ValidationException::withMessages(['cliente_id'=>'Selecciona un cliente activo.']);
                $datosValidados['cliente_nombre'] = trim($cliente->nombre.' '.$cliente->apellido);
                $datosValidados['cliente_documento'] = $cliente->identificacion;
                $datosValidados['cliente_telefono'] = $cliente->telefono;
            }
            $codigoVenta = $this->generarCodigoVenta();
            $subtotalVenta = 0;
            $detalles = [];

            foreach ($datosValidados['productos'] as $item) {
                $producto = Productos::whereKey($item['producto_id'])->lockForUpdate()->firstOrFail();
                $cantidad = (int) $item['cantidad'];
                $stockDisponible = (int) ($producto->stock ?? 0);

                if (! $producto->estado) {
                    throw ValidationException::withMessages([
                        'productos' => ["El producto {$producto->nombre} no está activo."],
                    ]);
                }

                if ($stockDisponible <= 0) {
                    throw ValidationException::withMessages([
                        'productos' => ["El producto {$producto->nombre} está agotado."],
                    ]);
                }

                if ($cantidad > $stockDisponible) {
                    throw ValidationException::withMessages([
                        'productos' => ["Solo hay {$stockDisponible} unidades disponibles de {$producto->nombre}."],
                    ]);
                }

                $precioUnitario = (float) ($producto->precio ?? 0);
                $subtotalDetalle = $precioUnitario * $cantidad;
                $subtotalVenta += $subtotalDetalle;

                $producto->inventoryContext=['tipo'=>'venta','motivo'=>'Venta '.$codigoVenta];
                $producto->decrement('stock', $cantidad);

                $detalles[] = [
                    'producto_id' => $producto->id,
                    'producto_nombre' => $producto->nombre,
                    'producto_unidad_medida' => $producto->unidad_medida,
                    'precio_unitario' => $precioUnitario,
                    'cantidad' => $cantidad,
                    'subtotal' => $subtotalDetalle,
                ];
            }

            $descuento = min((float) ($datosValidados['descuento'] ?? 0), $subtotalVenta);

            $venta = Venta::create([
                'cliente_id' => $datosValidados['cliente_id'] ?? null,
                'codigo' => $codigoVenta,
                'cliente_nombre' => $datosValidados['cliente_nombre'] ?? null,
                'cliente_documento' => $datosValidados['cliente_documento'] ?? null,
                'cliente_telefono' => $datosValidados['cliente_telefono'] ?? null,
                'metodo_pago' => $datosValidados['metodo_pago'],
                'subtotal' => $subtotalVenta,
                'descuento' => $descuento,
                'total' => $subtotalVenta - $descuento,
                'observaciones' => $datosValidados['observaciones'] ?? null,
                'estado' => 'registrada',
                'usuario_id' => $usuarioId,
            ]);

            $venta->detalles()->createMany($detalles);
            if ($datosValidados['metodo_pago'] === 'credito') {
                if ($venta->total <= 0 || $venta->total > 99999999.99) throw ValidationException::withMessages(['productos'=>'El crédito debe ser mayor a cero y no superar 99.999.999,99.']);
                $interes = $datosValidados['interes'] ?? 0;
                $totalPagar = app(\App\Http\Modules\Prestamos\Services\PrestamoService::class)->totalPagar($venta->total, $interes);
                Prestamos::create([
                    'cliente_id'=>$cliente->id, 'venta_id'=>$venta->id,
                    'monto'=>$venta->total, 'saldo'=>$totalPagar, 'total_pagar'=>$totalPagar, 'usuario_id'=>$usuarioId,
                    'fecha_prestamo'=>today()->toDateString(), 'fecha_vencimiento'=>$datosValidados['fecha_vencimiento'],
                    'cuotas'=>$datosValidados['cuotas'], 'interes'=>$interes, 'estado'=>'pendiente',
                ]);
            }

            return $venta->fresh(['detalles', 'usuario:id,nombre,apellido,email']);
        });
    }

    public function revertir(Venta $venta, array $data, int $usuarioId): Venta
    {
        $datos = Validator::make($data, [
            'estado'=>['required',\Illuminate\Validation\Rule::in(['rechazada','revertida'])],
            'motivo'=>['required','string','min:5','max:1000'],
            'productos_recuperados'=>['required','accepted'],
        ])->validate();
        return DB::transaction(function() use($venta,$datos,$usuarioId) {
            $venta = Venta::whereKey($venta->id)->lockForUpdate()->firstOrFail();
            if ($venta->estado !== 'registrada') {
                if ($venta->estado === $datos['estado']) return $venta->load('detalles');
                throw ValidationException::withMessages(['estado'=>'La venta ya fue cancelada.']);
            }
            $prestamo = Prestamos::where('venta_id',$venta->id)->lockForUpdate()->first();
            if ($venta->metodo_pago === 'credito' && !$prestamo) {
                throw ValidationException::withMessages(['estado'=>'No se encontró el préstamo asociado. Revisa la venta antes de revertirla.']);
            }
            $devolucion = $prestamo ? $prestamo->abonos()->sum('monto') : $venta->total;
            $detalles = $venta->detalles()->orderBy('producto_id')->get();
            foreach ($detalles as $detalle) {
                $producto = Productos::whereKey($detalle->producto_id)->lockForUpdate()->first();
                if (!$producto) throw ValidationException::withMessages(['productos'=>'Un producto de esta venta ya no existe. No se modificó la venta.']);
                $producto->inventoryContext=['tipo'=>'reversion','motivo'=>'Reversión '.$venta->codigo.': '.$datos['motivo']];
                $producto->increment('stock',$detalle->cantidad);
            }
            if ($prestamo) $prestamo->update(['saldo'=>0,'estado'=>'cancelado']);
            $venta->forceFill(['estado'=>$datos['estado'],'motivo_reversion'=>$datos['motivo'],
                'revertida_por'=>$usuarioId,'revertida_at'=>now(),'devolucion_pendiente'=>$devolucion])->save();
            return $venta->fresh('detalles');
        });
    }

    public function confirmarDevolucion(Venta $venta, array $data, int $usuarioId): Venta
    {
        $datos = Validator::make($data,['referencia'=>['required','string','min:3','max:255'],'confirmado'=>['required','accepted']])->validate();
        return DB::transaction(function() use($venta,$datos,$usuarioId) {
            $venta = Venta::whereKey($venta->id)->lockForUpdate()->firstOrFail();
            if (!in_array($venta->estado,['rechazada','revertida'])) throw ValidationException::withMessages(['estado'=>'La venta no está cancelada.']);
            if ($venta->devolucion_at) return $venta->load('detalles');
            if ($venta->devolucion_pendiente <= 0) throw ValidationException::withMessages(['referencia'=>'Esta venta no tiene devolución pendiente.']);
            $venta->forceFill(['devolucion_monto'=>$venta->devolucion_pendiente,'devolucion_pendiente'=>0,
                'devolucion_at'=>now(),'devolucion_por'=>$usuarioId,'devolucion_referencia'=>$datos['referencia']])->save();
            return $venta->load('detalles');
        });
    }

    private function generarCodigoVenta(): string
    {
        do {
            $codigo = 'VEN-' . now()->format('Ymd-His') . '-' . Str::upper(Str::random(4));
        } while (Venta::where('codigo', $codigo)->exists());

        return $codigo;
    }

    private function normalizarDatosFormulario(array $data): array
    {
        foreach (['cliente_nombre', 'cliente_documento', 'cliente_telefono', 'observaciones'] as $campo) {
            if (array_key_exists($campo, $data) && $data[$campo] === '') {
                $data[$campo] = null;
            }
        }

        if (array_key_exists('descuento', $data) && ($data['descuento'] === '' || $data['descuento'] === null)) {
            $data['descuento'] = 0;
        }

        return $data;
    }
}
