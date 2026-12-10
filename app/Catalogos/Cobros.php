<?php

namespace App\Catalogos;

use App\Models\Cobro;
use App\Models\Inmueble;
use App\Models\Tributo;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Maestro de cobros de un inmueble / empresa (FACTP130, FACTP131 / FACTU): tributo, base y monto de cada mes. */
class Cobros extends Catalogo
{
    public string $titulo = 'Cobros';
    // En la ficha el cobro se hace con todos los servicios a la vez (pantalla de cobro); aquí solo se agrega o edita un servicio del inmueble
    public string $singular = 'servicio';
    public string|array $permiso = 'maestros.cobros';
    public string $modelo = Cobro::class;
    public array $buscar = ['tributo.nombre', 'tributo.codigo'];
    public array $ordenInicial = ['id', 'asc'];
    public string $tamanoModal = 'modal-lg';

    public const MESES = [1 => 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    // Procesos → Otros: modificar cobros: se busca el expediente y se editan los servicios de su inmueble
    public ?string $encabezado = 'backend.cuenta.buscar-servicios';

    public function mostrarLista(): bool
    {
        return ! empty($this->params['inmueble']);
    }

    public function parametros(): array
    {
        return ['inmueble'];
    }

    public function campos(): array
    {
        $c = [
            ['name' => 'inmueble_id', 'type' => 'hidden', 'default' => fn ($p) => $p['inmueble'] ?? null],
            ['name' => 'tributo_id', 'label' => 'Tributo', 'type' => 'select', 'required' => true, 'col' => 8, 'options' => fn () => Tributo::opciones()],
            ['name' => 'sin_fiestas', 'label' => 'Sin fiestas patronales', 'type' => 'toggle', 'col' => 4],
            ['name' => 'base', 'label' => 'Base (m², ml, unidades o activo)', 'type' => 'number', 'col' => 4, 'default' => 0],
            ['name' => 'monto', 'label' => 'Monto mensual (lo que se carga cada mes)', 'type' => 'money', 'col' => 4, 'help' => 'Vacío: base × tarifa del tributo'],
            ['type' => 'seccion', 'name' => 'sm', 'label' => 'Saldo sin pagar por mes, como lo dejó el sistema anterior (solo informativo)'],
        ];
        foreach (self::MESES as $n => $m) {
            $c[] = ['name' => 'mes_'.$n, 'label' => $m, 'type' => 'money', 'col' => 2];
        }

        return $c;
    }

    public function reglas(?int $id): array
    {
        return ['tributo_id' => [Rule::unique('cobros', 'tributo_id')->where('inmueble_id', $this->params['inmueble'] ?? 0)->ignore($id)]];
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        $a['inmueble_id'] = (int) ($this->params['inmueble'] ?? $r?->inmueble_id);
        abort_unless(Inmueble::delSistema()->whereKey($a['inmueble_id'])->exists(), 404);
        $t = Tributo::delSistema()->findOrFail($a['tributo_id']);
        if ($a['monto'] === null || $a['monto'] === '') {
            $a['monto'] = round((float) $a['base'] * $t->tarifa, 2);
        }
        foreach (array_keys(self::MESES) as $n) {
            $a['mes_'.$n] = (float) ($a['mes_'.$n] ?? 0);
        }
        if ($r && (float) $r->monto !== (float) $a['monto']) {
            $a['monto_anterior'] = $r->monto;
        }
        $a['base'] = (float) ($a['base'] ?? 0);

        return $a;
    }

    public function puedeBorrar(Model $r): bool
    {
        return true;
    }

    public function consulta(array $filtros = []): Builder
    {
        return Cobro::with('tributo')->where('inmueble_id', $this->params['inmueble'] ?? 0)
            ->whereHas('inmueble', fn ($q) => $q->where('sistema', Sistema::actual()));
    }

    public function resumen(Builder $q): ?string
    {
        return 'Monto mensual: '.self::dinero((clone $q)->sum('monto'));
    }

    public function columnas(): array
    {
        $c = [
            ['titulo' => 'Tributo', 'valor' => fn ($r) => $r->tributo?->etiqueta],
            ['titulo' => 'Base', 'valor' => fn ($r) => number_format($r->base, 2), 'clase' => 'text-right'],
            ['titulo' => 'Tarifa', 'valor' => fn ($r) => number_format((float) $r->tributo?->tarifa, 3), 'clase' => 'text-right'],
            ['titulo' => 'Mensual', 'valor' => fn ($r) => number_format($r->monto, 2), 'clase' => 'text-right'],
        ];
        foreach (self::MESES as $n => $m) {
            $c[] = ['titulo' => 'Saldo '.$m, 'valor' => fn ($r) => number_format($r->{'mes_'.$n}, 2), 'clase' => 'text-right text-muted'];
        }
        $c[] = ['titulo' => 'Último cargo', 'valor' => fn ($r) => self::fecha($r->ultima_aplicacion, 'm/Y')];

        return $c;
    }
}
