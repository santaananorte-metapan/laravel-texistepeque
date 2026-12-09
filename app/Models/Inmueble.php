<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DelSistema;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Inmueble o empresa de un contribuyente (PROPIE). Se identifica por zona-sector-manzana-lote. */
class Inmueble extends Model
{
    use Auditable, DelSistema;

    protected $table = 'inmuebles';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'area' => 'float', 'frente_1' => 'float', 'frente_2' => 'float', 'frente_3' => 'float', 'frente_4' => 'float',
            'fondo' => 'float', 'area_construida' => 'float', 'valor' => 'float', 'deduccion' => 'float', 'valor_imponible' => 'float',
            'saldo_actual' => 'float', 'saldo_anterior' => 'float', 'monto_ultimo_pago' => 'float',
            'fecha_ultimo_pago' => 'date', 'activo' => 'boolean',
        ];
    }

    public function contribuyente(): BelongsTo
    {
        return $this->belongsTo(Contribuyente::class)->withTrashed();
    }

    public function cobros(): HasMany
    {
        return $this->hasMany(Cobro::class);
    }

    public function cargos(): HasMany
    {
        return $this->hasMany(Cargo::class);
    }

    public function bases(): HasMany
    {
        return $this->hasMany(BaseImponible::class);
    }

    public function traspasos(): HasMany
    {
        return $this->hasMany(Traspaso::class);
    }

    public function traslados(): HasMany
    {
        return $this->hasMany(Traslado::class);
    }

    /** Clave como la imprimía el aviso de cobro: 38 3-01-192-0001/00 (inmuebles) o 00005/00 (empresas). */
    public function getClaveAttribute(): string
    {
        if (Sistema::esEmpresas($this->sistema)) {
            return trim($this->zona.$this->sector.$this->manzana.$this->lote);
        }

        return trim($this->zona.' '.substr($this->sector, 0, 1).'-'.substr($this->sector, 1).'-'.$this->manzana.'-'.$this->lote, ' -');
    }

    public function getEtiquetaAttribute(): string
    {
        return $this->clave.' '.($this->nombre ?: $this->direccion);
    }

    public function getFrenteTotalAttribute(): float
    {
        return (float) $this->frente_1 + (float) $this->frente_2 + (float) $this->frente_3 + (float) $this->frente_4;
    }
}
