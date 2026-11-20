<?php
namespace App\Http\Modules\Prestamos\Services;

use App\Http\Modules\Cliente\Modules\Cliente;
use App\Http\Modules\Prestamos\Modules\Abono;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AbonoTotalService
{
    public function abonar(Cliente $cliente, array $data, int $usuarioId): Cliente
    {
        $datos = Validator::make($data, [
            'metodo_pago' => ['required', Rule::in(['efectivo','transferencia','tarjeta','mixto','otro'])],
            'observaciones' => ['nullable','string','max:1000'],
            'prestamos' => ['required','array','min:1','max:1000'],
            'prestamos.*.id' => ['required','integer','distinct','min:1'],
            'prestamos.*.monto' => ['required','numeric','decimal:0,2','gt:0','max:99999999.99'],
            'prestamos.*.referencia' => ['required','uuid','distinct'],
        ])->validate();

        return DB::transaction(function () use ($cliente, $datos, $usuarioId) {
            $cliente = Cliente::whereKey($cliente->id)->lockForUpdate()->firstOrFail();
            $prestamos = $cliente->prestamos()->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $pagos = collect($datos['prestamos'])->keyBy('id');
            $previos = Abono::whereIn('referencia', $pagos->pluck('referencia'))->get()->keyBy('referencia');
            $centavos = fn ($valor) => (int) round((float) $valor * 100);
            $error = function ($mensaje) { throw ValidationException::withMessages(['prestamos' => $mensaje]); };

            // A retry must replay the exact completed operation, without paying newer loans.
            if ($previos->isNotEmpty()) {
                if ($previos->count() !== $pagos->count()) $error('Las referencias no corresponden a un único abono total.');
                foreach ($pagos as $id => $pago) {
                    $previo = $previos->get($pago['referencia']);
                    if (!$prestamos->has($id) || (int) $previo->prestamo_id !== (int) $id
                        || $centavos($previo->monto) !== $centavos($pago['monto'])
                        || $previo->metodo_pago !== $datos['metodo_pago']) {
                        $error('Una referencia ya fue utilizada para otro abono.');
                    }
                }
            } else {
                $pendientes = $prestamos->filter(fn ($p) => $p->estado === 'pendiente' && $centavos($p->saldo) > 0);
                if ($pendientes->keys()->sort()->values()->all() !== $pagos->keys()->sort()->values()->all()) {
                    $error('La deuda cambió. Cierra y vuelve a abrir la cuenta para confirmar el total actualizado.');
                }
                foreach ($pagos as $id => $pago) {
                    if ($centavos($pendientes->get($id)->saldo) !== $centavos($pago['monto'])) {
                        $error('La deuda cambió. Cierra y vuelve a abrir la cuenta para confirmar el total actualizado.');
                    }
                }
                $service = app(PrestamoService::class);
                foreach ($pagos->sortKeys() as $id => $pago) {
                    $service->abonar($prestamos->get($id), [
                        'monto' => $pago['monto'],
                        'referencia' => $pago['referencia'],
                        'metodo_pago' => $datos['metodo_pago'],
                        'observaciones' => $datos['observaciones'] ?? null,
                    ], $usuarioId);
                }
            }
            return $cliente->load(['prestamos' => fn ($q) => $q->with('abonos')->latest(), 'ventas']);
        }, 3);
    }
}
