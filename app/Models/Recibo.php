<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DelSistema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Recibo de pago: agrupa los cargos que se cancelaron juntos (en el sistema anterior, las líneas de HISTO con el mismo DINREM). */
class Recibo extends Model
{
    use Auditable, DelSistema;

    protected $table = 'recibos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'monto' => 'float', 'fiestas' => 'float', 'interes' => 'float', 'multa' => 'float', 'tasa_interes' => 'float', 'total' => 'float', 'detalle_anulado' => 'array'];
    }

    public function contribuyente(): BelongsTo
    {
        return $this->belongsTo(Contribuyente::class)->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cargos(): HasMany
    {
        return $this->hasMany(Cargo::class);
    }
}
