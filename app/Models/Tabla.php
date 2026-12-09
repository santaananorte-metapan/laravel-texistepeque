<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DelSistema;
use Illuminate\Database\Eloquent\Model;

/** Tablas de códigos del sistema anterior: colonias, usos del inmueble, tipo de calle (TABLAS). */
class Tabla extends Model
{
    use Auditable, DelSistema;

    protected $table = 'tablas';

    protected $guarded = ['id'];

    /** codigo => "codigo - descripción" del sistema actual. */
    public static function opciones(?string $sistema = null): array
    {
        return static::delSistema($sistema)->orderBy('codigo')->get()
            ->mapWithKeys(fn ($t) => [$t->codigo => $t->codigo.' - '.$t->descripcion])->all();
    }
}
