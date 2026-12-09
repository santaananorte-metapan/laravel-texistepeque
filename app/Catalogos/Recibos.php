<?php

namespace App\Catalogos;

use App\Models\Recibo;
use App\Services\CuentaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Recibos de pago: consulta, reimpresión y anulación (FACTP311). */
class Recibos extends Catalogo
{
    public string $titulo = 'Recibos';
    public string $singular = 'recibo';
    public string|array $permiso = 'consultas.recibos';
    public string $modelo = Recibo::class;
    public array $buscar = ['numero', 'contribuyente.codigo', 'contribuyente.nombre'];
    public array $ordenInicial = ['fecha', 'desc'];

    public function parametros(): array
    {
        return ['contribuyente'];
    }

    public function campos(): array
    {
        return [];
    }

    public function puedeCrear(): bool
    {
        return false;
    }

    public function puedeEditar(Model $r): bool
    {
        return false;
    }

    public function consulta(array $filtros = []): Builder
    {
        return Recibo::delSistema()->with(['contribuyente:id,codigo,nombre', 'usuario:id,name'])
            ->when($this->params['contribuyente'] ?? null, fn ($q, $v) => $q->where('contribuyente_id', $v))
            ->when($filtros['desde'] ?? null, fn ($q, $v) => $q->where('fecha', '>=', $v))
            ->when($filtros['hasta'] ?? null, fn ($q, $v) => $q->where('fecha', '<=', $v))
            ->when($filtros['estado'] ?? null, fn ($q, $v) => $q->where('estado', $v));
    }

    public function filtros(): array
    {
        return [
            ['name' => 'desde', 'label' => 'Desde', 'type' => 'date', 'col' => 3],
            ['name' => 'hasta', 'label' => 'Hasta', 'type' => 'date', 'col' => 3],
            ['name' => 'estado', 'label' => 'Estado', 'type' => 'select', 'placeholder' => 'Todos', 'col' => 3, 'options' => ['aplicado' => 'Aplicado', 'anulado' => 'Anulado']],
        ];
    }

    public function resumen(Builder $q): ?string
    {
        $q = (clone $q)->reorder()->where('estado', 'aplicado');

        return (clone $q)->count().' recibos aplicados · Total: '.self::dinero((clone $q)->sum('total'));
    }

    public function columnas(): array
    {
        $c = [
            ['titulo' => 'No.', 'valor' => fn ($r) => $r->numero, 'orden' => 'numero'],
            ['titulo' => 'Fecha', 'valor' => fn ($r) => self::fecha($r->fecha), 'orden' => 'fecha'],
        ];
        if (! isset($this->params['contribuyente'])) {
            $c[] = ['titulo' => 'Contribuyente', 'html' => fn ($r) => '<a href="'.route('admin.ficha.contribuyente', $r->contribuyente_id).'">'.e($r->contribuyente?->codigo).'</a> '.e($r->contribuyente?->nombre)];
        }

        return array_merge($c, [
            ['titulo' => 'Monto', 'valor' => fn ($r) => number_format($r->monto, 2), 'clase' => 'text-right'],
            ['titulo' => 'Fiestas', 'valor' => fn ($r) => number_format($r->fiestas, 2), 'clase' => 'text-right'],
            ['titulo' => 'Interés', 'valor' => fn ($r) => number_format($r->interes, 2), 'clase' => 'text-right'],
            ['titulo' => 'Multa', 'valor' => fn ($r) => number_format($r->multa, 2), 'clase' => 'text-right'],
            ['titulo' => 'Total', 'valor' => fn ($r) => number_format($r->total, 2), 'clase' => 'text-right font-weight-bold', 'orden' => 'total'],
            ['titulo' => 'Estado', 'html' => fn ($r) => self::badge(ucfirst($r->estado), $r->estado === 'anulado' ? 'danger' : 'success')],
            ['titulo' => 'Cobró', 'valor' => fn ($r) => $r->origen === 'histo' ? 'Sistema anterior' : ($r->usuario?->name ?? '')],
        ]);
    }

    public function acciones(): array
    {
        return [
            ['clave' => 'pdf', 'titulo' => 'Imprimir', 'icono' => 'fas fa-print', 'clase' => 'btn-info', 'nuevaPestana' => true, 'url' => fn ($r) => route('pdf.recibo', $r)],
            [
                'clave' => 'anular', 'titulo' => 'Anular', 'icono' => 'fas fa-ban', 'clase' => 'btn-danger',
                'visible' => fn ($r) => $r->estado === 'aplicado' && auth()->user()->can('procesos.anular'),
                'confirmar' => 'Los cargos del recibo volverán a quedar pendientes.',
                'campos' => [['name' => 'motivo', 'label' => 'Motivo de la anulación', 'required' => true, 'col' => 12]],
                'ejecutar' => function ($r, $d) {
                    app(CuentaService::class)->anular($r, $d['motivo']);

                    return 'Recibo '.$r->numero.' anulado';
                },
            ],
            [
                'clave' => 'revertir', 'titulo' => 'Revertir anulación', 'icono' => 'fas fa-undo', 'clase' => 'btn-warning',
                'visible' => fn ($r) => $r->estado === 'anulado' && $r->detalle_anulado && auth()->user()->can('procesos.anular'),
                'confirmar' => 'El recibo vuelve a quedar aplicado con los mismos cargos, interés y multa.',
                'campos' => [['name' => 'motivo', 'label' => 'Motivo de la reversión', 'required' => true, 'col' => 12]],
                'ejecutar' => function ($r, $d) {
                    app(CuentaService::class)->revertirAnulacion($r, $d['motivo']);

                    return 'Se revirtió la anulación del recibo '.$r->numero;
                },
            ],
        ];
    }
}
