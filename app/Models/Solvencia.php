<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Solvencia o constancia emitida. Su número se imprime como 1125-S-26 (solvencia) o 3347-CS-26 (constancia). */
class Solvencia extends Model
{
    use Auditable;

    public const SOLVENCIA = 'solvencia';

    public const CONSTANCIA = 'constancia';

    public const TIPOS = [self::SOLVENCIA => 'Solvencia municipal', self::CONSTANCIA => 'Constancia (no figura como contribuyente)'];

    public const SERIE = [self::SOLVENCIA => 'S', self::CONSTANCIA => 'CS'];

    public const OBLIGACIONES = ['tasas' => 'Tasas por servicio', 'impuestos' => 'Impuestos', 'ambos' => 'Impuestos y tasas por servicio'];

    public const MOTIVOS = [
        'no_inscrito' => 'No figura como contribuyente',
        'rural' => 'Inmueble rural no inscrito (trámites en el CNR)',
    ];

    protected $table = 'solvencias';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'fecha_ultimo_pago' => 'date', 'fecha_expiracion' => 'date'];
    }

    public function contribuyente(): BelongsTo
    {
        return $this->belongsTo(Contribuyente::class)->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Número como se imprime: 1125-S-26. */
    public function getFolioAttribute(): string
    {
        return $this->numero.'-'.self::SERIE[$this->tipo].'-'.substr((string) $this->anio, -2);
    }

    public function getObligacionTextoAttribute(): ?string
    {
        return self::OBLIGACIONES[$this->obligacion] ?? null;
    }
}
