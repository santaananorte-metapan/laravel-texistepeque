<?php

namespace App\Catalogos;

use App\Models\TasaInteres;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Tasa de interés moratorio (% anual) que cambia cada miércoles. La usan inmuebles y empresas para calcular el interés
 * a la fecha de interés del estado de cuenta, del mandamiento de pago y del abono.
 */
class TasasInteres extends Catalogo
{
    public string $titulo = 'Tasa de interés';
    public string $singular = 'tasa';
    public bool $femenino = true;
    public string|array $permiso = ['maestros.parametros', 'movimientos.abonos'];
    public string $modelo = TasaInteres::class;
    public array $buscar = ['vigente_desde', 'observacion'];
    public array $ordenInicial = ['vigente_desde', 'desc'];
    public ?string $descripcion = 'La tasa cambia cada miércoles: registre la nueva tasa con la fecha del miércoles en que empieza a regir. '
        .'Cada tasa rige hasta el día antes de la siguiente y se aplica a inmuebles y empresas.';

    public function campos(): array
    {
        return [
            ['name' => 'vigente_desde', 'label' => 'Vigente desde (miércoles)', 'type' => 'date', 'required' => true, 'col' => 6,
                'default' => today()->isWednesday() ? today()->toDateString() : today()->previous(Carbon::WEDNESDAY)->toDateString()],
            ['name' => 'tasa', 'label' => 'Tasa de interés (% anual)', 'type' => 'number', 'step' => '0.01', 'required' => true, 'col' => 6,
                'help' => 'Ej.: 6.92'],
            ['name' => 'observacion', 'label' => 'Observación', 'col' => 12],
        ];
    }

    public function reglas(?int $id): array
    {
        return [
            'vigente_desde' => ['date', Rule::unique('tasas_interes', 'vigente_desde')->ignore($id)],
            'tasa' => ['numeric', 'min:0', 'max:100'],
        ];
    }

    public function puedeBorrar(Model $r): bool
    {
        return true;
    }

    public function consulta(array $filtros = []): Builder
    {
        return TasaInteres::query();
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Vigente desde', 'valor' => fn ($r) => $r->vigente_desde->format('d/m/Y').' ('.$r->vigente_desde->locale('es')->dayName.')', 'orden' => 'vigente_desde'],
            ['titulo' => 'Hasta', 'valor' => fn ($r) => $r->vigenteHasta()?->format('d/m/Y') ?? 'Vigente'],
            ['titulo' => 'Tasa anual', 'valor' => fn ($r) => number_format($r->tasa, 2).' %', 'orden' => 'tasa', 'clase' => 'text-right'],
            ['titulo' => 'Equivale a', 'valor' => fn ($r) => number_format($r->tasa / 12, 4).' % mensual', 'clase' => 'text-right'],
            ['titulo' => 'Observación', 'valor' => fn ($r) => $r->observacion],
        ];
    }
}
