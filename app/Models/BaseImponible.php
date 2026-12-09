<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Base imponible de una empresa para un impuesto y un año (SERxxxxx). */
class BaseImponible extends Model
{
    use Auditable;

    protected $table = 'bases_imponibles';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['base' => 'float', 'base_total' => 'float', 'deducciones' => 'float', 'anio' => 'integer'];
    }

    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(Inmueble::class);
    }

    public function tributo(): BelongsTo
    {
        return $this->belongsTo(Tributo::class);
    }
}
