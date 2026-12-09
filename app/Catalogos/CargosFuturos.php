<?php

namespace App\Catalogos;

/** Movimientos → Cargos de periodos futuros (pago adelantado). */
class CargosFuturos extends CargosPeriodos
{
    public string $titulo = 'Cargos de periodos futuros';
    public string $tipo = 'futuro';
    public ?string $descripcion = 'Genera los cargos de los meses siguientes para que el contribuyente pueda pagarlos por adelantado.';
}
