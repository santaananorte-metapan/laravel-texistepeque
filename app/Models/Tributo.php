<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DelSistema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tributo o codificador (CODIF): código presupuestario de 8 dígitos, unidad y tarifa mensual. */
class Tributo extends Model
{
    use Auditable, DelSistema;

    protected $table = 'tributos';

    protected $guarded = ['id'];

    public const UNIDADES = ['M2' => 'M2 - Metro cuadrado', 'ML' => 'ML - Metro lineal', 'UN' => 'UN - Unidad', 'PJ' => 'PJ - Porcentaje'];
    public const TIPOS_COBRO = ['M' => 'M - Mensual', 'F' => 'F - Fijo'];
    public const FORMAS_COBRO = ['V' => 'V - Variable', 'A' => 'A - Adicional'];

    protected function casts(): array
    {
        return ['tarifa' => 'float', 'tarifa_anterior' => 'float', 'activo' => 'boolean'];
    }

    public function cobros(): HasMany
    {
        return $this->hasMany(Cobro::class);
    }

    /** Código con el formato del sistema anterior: 1-21-0-8-001 → "12108001". */
    public function getEtiquetaAttribute(): string
    {
        return $this->codigo.' '.$this->nombre;
    }

    public static function opciones(?string $sistema = null, bool $soloActivos = false): array
    {
        return static::delSistema($sistema)->when($soloActivos, fn ($q) => $q->where('activo', true))->orderBy('codigo')->get()
            ->mapWithKeys(fn ($t) => [$t->id => $t->etiqueta])->all();
    }
}
