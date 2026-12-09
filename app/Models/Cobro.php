<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cobro programado de un tributo para un inmueble/empresa: base, tarifa y monto de cada mes (FACTU). */
class Cobro extends Model
{
    use Auditable;

    protected $table = 'cobros';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        $c = ['base' => 'float', 'monto' => 'float', 'monto_anterior' => 'float', 'ultima_aplicacion' => 'date', 'sin_fiestas' => 'boolean'];
        foreach (range(1, 12) as $m) {
            $c['mes_'.$m] = 'float';
        }

        return $c;
    }

    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(Inmueble::class);
    }

    public function tributo(): BelongsTo
    {
        return $this->belongsTo(Tributo::class);
    }

    /**
     * Monto que se carga en un mes: el monto mensual (FAMONT). Los campos mes_1..mes_12 (FASAL1..12) del sistema anterior
     * no son una programación: guardan el saldo sin pagar de cada mes del año (se ponían en cero al pagar).
     */
    public function montoDelMes(int $mes): float
    {
        return (float) $this->monto;
    }

    /** Suma de los 12 meses del año. */
    public function getTotalAnualAttribute(): float
    {
        return array_sum(array_map(fn ($m) => (float) $this->{'mes_'.$m}, range(1, 12)));
    }
}
