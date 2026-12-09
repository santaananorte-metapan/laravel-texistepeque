<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Traspaso de una empresa a otro propietario (TRPxxxxx). */
class Traspaso extends Model
{
    use Auditable;

    protected $table = 'traspasos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(Inmueble::class);
    }

    public function anterior(): BelongsTo
    {
        return $this->belongsTo(Contribuyente::class, 'anterior_id')->withTrashed();
    }

    public function nuevo(): BelongsTo
    {
        return $this->belongsTo(Contribuyente::class, 'nuevo_id')->withTrashed();
    }
}
