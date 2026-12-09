<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Model;

/** Parámetros generales de cada sistema (GENER). */
class Parametro extends Model
{
    use Auditable;

    protected $table = 'parametros';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fiestas_pct' => 'float', 'interes_pct' => 'float', 'multa_inicial_pct' => 'float',
            'multa_pct' => 'float', 'multa_minima' => 'float',
        ];
    }

    public static function de(?string $sistema = null): self
    {
        $s = $sistema ?? Sistema::actual();

        return static::firstOrCreate(['sistema' => $s], [
            'municipio' => 'SANTA ANA NORTE / DISTRITO TEXISTEPEQUE',
            'departamento' => 'SANTA ANA',
            'periodo_facturacion' => now()->format('Ym'),
        ]);
    }

    /** Año y mes del periodo de facturación (GEPFAC = AAAAMM). */
    public function anio(): int
    {
        return (int) substr($this->periodo_facturacion, 0, 4);
    }

    public function mes(): int
    {
        return (int) substr($this->periodo_facturacion, 4, 2);
    }
}
