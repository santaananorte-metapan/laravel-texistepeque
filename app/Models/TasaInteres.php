<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Tasa de interés moratorio (% anual). Cambia cada miércoles; rige desde vigente_desde hasta el día antes de la siguiente.
 * Es la misma para inmuebles y empresas.
 */
class TasaInteres extends Model
{
    use Auditable;

    protected $table = 'tasas_interes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['vigente_desde' => 'date', 'tasa' => 'float'];
    }

    /** Tasa que rige en la fecha (la última registrada con vigente_desde ≤ fecha). */
    public static function vigente(?CarbonInterface $fecha = null): ?self
    {
        return static::where('vigente_desde', '<=', Carbon::parse($fecha ?? today())->toDateString())
            ->orderByDesc('vigente_desde')->first();
    }

    /** Último día en que rige: el día antes de la siguiente tasa registrada (null si es la última). */
    public function vigenteHasta(): ?Carbon
    {
        $siguiente = static::where('vigente_desde', '>', $this->vigente_desde->toDateString())->min('vigente_desde');

        return $siguiente ? Carbon::parse($siguiente)->subDay() : null;
    }

    /** Martes en que vence el estado de cuenta (la tasa cambia el miércoles): el mismo día si ya es martes. */
    public static function proximoMartes(?CarbonInterface $desde = null): Carbon
    {
        $d = Carbon::parse($desde ?? today())->startOfDay();

        return $d->isTuesday() ? $d : $d->next(Carbon::TUESDAY);
    }
}
