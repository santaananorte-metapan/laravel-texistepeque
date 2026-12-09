<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Códigos del registro de empresas (TABxxxxx), de 3 dígitos:
 * 110-159 actividad económica (x10 general, x11-x19 específica), 210-249 tipo de comerciante, 001-099 zona (colonia o caserío).
 */
class CodigoEmpresa extends Model
{
    use Auditable;

    protected $table = 'codigos_empresa';

    protected $guarded = ['id'];

    public const AREAS = ['U' => 'Urbano', 'R' => 'Rural'];

    public static function tipo(string $codigo): string
    {
        $n = (int) $codigo;

        return match (true) {
            $n >= 100 && $n < 200 => 'actividad',
            $n >= 200 && $n < 300 => 'comerciante',
            default => 'zona',
        };
    }

    /** @return array<string, string> codigo => "codigo descripcion" */
    public static function opciones(string $tipo, string $area = 'U', bool $soloGenerales = false): array
    {
        return static::where('area', $area)->orderBy('codigo')->get()
            ->filter(fn ($c) => self::tipo($c->codigo) === $tipo && (! $soloGenerales || str_ends_with($c->codigo, '0')))
            ->mapWithKeys(fn ($c) => [$c->codigo => $c->codigo.' '.$c->descripcion])->all();
    }

    public static function descripcion(?string $codigo, string $area = 'U'): ?string
    {
        return $codigo ? static::where('area', $area)->where('codigo', $codigo)->value('descripcion') : null;
    }
}
