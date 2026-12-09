<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DelSistema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de la cuenta corriente: un tributo de un mes para un inmueble/empresa (DIARI_F y HISTO).
 * El monto es monto_actual (DIPRAC) + monto_mora (DIPRAN); fiestas (DIFIMO) ya viene calculado por línea.
 */
class Cargo extends Model
{
    use Auditable, DelSistema;

    protected $table = 'cargos';

    protected $guarded = ['id'];

    public const ESTADOS = ['pendiente' => 'Pendiente', 'pagado' => 'Pagado', 'anulado' => 'Anulado'];

    protected function casts(): array
    {
        return [
            'monto_actual' => 'float', 'monto_mora' => 'float', 'fiestas' => 'float', 'interes' => 'float', 'multa' => 'float',
            'fecha' => 'date', 'fecha_tributo' => 'date',
        ];
    }

    public function contribuyente(): BelongsTo
    {
        return $this->belongsTo(Contribuyente::class)->withTrashed();
    }

    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(Inmueble::class);
    }

    public function tributo(): BelongsTo
    {
        return $this->belongsTo(Tributo::class);
    }

    public function recibo(): BelongsTo
    {
        return $this->belongsTo(Recibo::class);
    }

    public function getMontoAttribute(): float
    {
        return round((float) $this->monto_actual + (float) $this->monto_mora, 2);
    }
}
