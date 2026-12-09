<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DelSistema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Contribuyente (CONTR). El código (NCONTR) es la cuenta corriente: letra + 4 dígitos, p. ej. C0009. */
class Contribuyente extends Model
{
    use Auditable, DelSistema, SoftDeletes;

    protected $table = 'contribuyentes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fecha_ultimo_pago' => 'date', 'fecha_anterior_1' => 'date', 'fecha_anterior_2' => 'date', 'fecha_ingreso' => 'date',
            'monto_ultimo_pago' => 'float', 'monto_anterior_1' => 'float', 'monto_anterior_2' => 'float', 'activo' => 'boolean',
        ];
    }

    public function inmuebles(): HasMany
    {
        return $this->hasMany(Inmueble::class);
    }

    public function cargos(): HasMany
    {
        return $this->hasMany(Cargo::class);
    }

    public function recibos(): HasMany
    {
        return $this->hasMany(Recibo::class);
    }

    public function getEtiquetaAttribute(): string
    {
        return $this->codigo.' — '.$this->nombre;
    }

    /** Siguiente código libre para una letra (la inicial del apellido), como en el sistema anterior. */
    public static function siguienteCodigo(string $sistema, string $letra): string
    {
        $letra = mb_strtoupper(mb_substr($letra, 0, 1)) ?: 'X';
        $ultimo = static::withTrashed()->where('sistema', $sistema)->where('codigo', 'like', $letra.'%')->max('codigo');

        return $letra.str_pad((string) ((int) substr((string) $ultimo, 1) + 1), 4, '0', STR_PAD_LEFT);
    }
}
