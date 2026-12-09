<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/** Escala de impuesto por activo de empresas (TARIFA): cuota fija + por millar sobre el excedente. */
class TarifaVariable extends Model
{
    use Auditable;

    protected $table = 'tarifas_variables';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rango_inicial' => 'float', 'rango_final' => 'float', 'cuota_fija' => 'float', 'por_millar' => 'float'];
    }

    /** Impuesto mensual para un activo según la escala de un código. */
    public static function calcular(string $codigo, float $activo): ?float
    {
        $t = static::where('codigo', $codigo)->where('rango_inicial', '<=', $activo)->where('rango_final', '>=', $activo)->first();

        return $t ? round($t->cuota_fija + max(0, $activo - $t->rango_inicial) / 1000 * $t->por_millar, 2) : null;
    }
}
