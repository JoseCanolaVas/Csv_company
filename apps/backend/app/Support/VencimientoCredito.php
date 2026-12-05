<?php
namespace App\Support;

use Carbon\CarbonImmutable;

class VencimientoCredito
{
    public static function proximoDiaCinco(?CarbonImmutable $ahora = null): string
    {
        $hoy = ($ahora ?? CarbonImmutable::now('America/Bogota'))->setTimezone('America/Bogota');
        $vencimiento = $hoy->startOfMonth()->day(5);
        if ($hoy->day > 5) $vencimiento = $vencimiento->addMonthNoOverflow();
        return $vencimiento->toDateString();
    }
}
