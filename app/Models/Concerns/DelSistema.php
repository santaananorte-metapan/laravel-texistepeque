<?php

namespace App\Models\Concerns;

use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;

/** Registros que pertenecen a un sistema (I = Inmuebles, E = Empresas). */
trait DelSistema
{
    public function scopeDelSistema(Builder $q, ?string $sistema = null): Builder
    {
        return $q->where($this->qualifyColumn('sistema'), $sistema ?? Sistema::actual());
    }
}
