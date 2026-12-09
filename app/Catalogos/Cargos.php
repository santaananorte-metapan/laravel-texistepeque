<?php

namespace App\Catalogos;

use App\Models\Cargo;
use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Models\Parametro;
use App\Models\Tributo;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Cuenta corriente: cargos pendientes y pagados (DIARI_F / HISTO). Aquí también se registran los cargos varios (FACTN001). */
class Cargos extends Catalogo
{
    public string $titulo = 'Cuenta corriente';
    public string $singular = 'cargo';
    public string|array $permiso = ['consultas.estado_cuenta', 'movimientos.cargos'];
    public string $modelo = Cargo::class;
    public array $buscar = ['clave', 'contribuyente.codigo', 'contribuyente.nombre', 'tributo.codigo', 'tributo.nombre'];
    public array $ordenInicial = ['fecha_tributo', 'desc'];
    public string $tamanoModal = 'modal-lg';

    public function parametros(): array
    {
        return ['contribuyente', 'inmueble', 'estado'];
    }

    public function etiquetaBotonNuevo(): string
    {
        return 'Cargo vario';
    }

    public function puedeCrear(): bool
    {
        return auth()->user()?->can('movimientos.cargos') ?? false;
    }

    public function puedeEditar(Model $r): bool
    {
        return $r->estado === 'pendiente' && $this->puedeCrear();
    }

    public function puedeBorrar(Model $r): bool
    {
        return $r->estado === 'pendiente' && $this->puedeCrear();
    }

    public function campos(): array
    {
        $enContribuyente = isset($this->params['contribuyente']);
        $contrib = $enContribuyente
            ? ['name' => 'contribuyente_id', 'type' => 'hidden', 'default' => fn ($p) => $p['contribuyente']]
            : self::campoContribuyente('contribuyente_id', 'Contribuyente (Cta. Cte.)', true, 12);
        $inmuebles = fn () => Inmueble::delSistema()->where('contribuyente_id', $this->params['contribuyente'] ?? 0)->get()
            ->mapWithKeys(fn ($i) => [$i->id => $i->etiqueta])->all();

        return [
            $contrib,
            $enContribuyente
                ? ['name' => 'inmueble_id', 'label' => Sistema::objeto(), 'type' => 'select', 'col' => 12, 'options' => $inmuebles, 'placeholder' => '—', 'default' => fn ($p) => $p['inmueble'] ?? null]
                : ['name' => 'inmueble_id', 'type' => 'hidden'],
            ['name' => 'tributo_id', 'label' => 'Tributo', 'type' => 'select', 'required' => true, 'col' => 8, 'options' => fn () => Tributo::opciones()],
            ['name' => 'fecha_tributo', 'label' => 'Mes que cubre', 'type' => 'date', 'required' => true, 'col' => 4, 'default' => fn () => today()->endOfMonth()->toDateString()],
            ['name' => 'monto_actual', 'label' => 'Monto', 'type' => 'money', 'required' => true, 'col' => 4],
            ['name' => 'fiestas', 'label' => 'Fiestas', 'type' => 'money', 'col' => 4, 'help' => 'Vacío: % de fiestas sobre el monto'],
        ];
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        $s = Sistema::actual();
        $c = Contribuyente::delSistema()->findOrFail($a['contribuyente_id']);
        $i = ! empty($a['inmueble_id']) ? Inmueble::where('contribuyente_id', $c->id)->findOrFail($a['inmueble_id']) : null;
        Tributo::delSistema()->findOrFail($a['tributo_id']);
        $p = Parametro::de($s);

        return array_merge($a, [
            'sistema' => $s,
            'inmueble_id' => $i?->id,
            'clave' => $i ? trim($i->zona.$i->sector.$i->manzana.$i->lote) : null,
            'fiestas' => $a['fiestas'] ?? round((float) $a['monto_actual'] * $p->fiestas_pct / 100, 2),
            'fecha_tributo' => Carbon::parse($a['fecha_tributo'])->toDateString(),
            'fecha' => $r?->fecha ?? today(),
            'estado' => 'pendiente',
            'origen' => 'web',
        ]);
    }

    public function consulta(array $filtros = []): Builder
    {
        $estado = $filtros['estado'] ?? ($this->params['estado'] ?? null);

        return Cargo::delSistema()->with(['tributo:id,codigo,nombre', 'contribuyente:id,codigo,nombre', 'recibo:id,numero'])
            ->when($this->params['contribuyente'] ?? null, fn ($q, $v) => $q->where('contribuyente_id', $v))
            ->when($this->params['inmueble'] ?? null, fn ($q, $v) => $q->where('inmueble_id', $v))
            ->when($estado, fn ($q, $v) => $q->where('estado', $v))
            ->when($filtros['anio'] ?? null, fn ($q, $v) => $q->whereYear('fecha_tributo', $v));
    }

    public function filtros(): array
    {
        $r = range((int) date('Y') + 1, 1998);

        return [
            ['name' => 'estado', 'label' => 'Estado', 'type' => 'select', 'placeholder' => 'Todos', 'col' => 3, 'options' => Cargo::ESTADOS, 'default' => $this->params['estado'] ?? null],
            ['name' => 'anio', 'label' => 'Año del tributo', 'type' => 'select', 'placeholder' => 'Todos', 'col' => 3, 'options' => array_combine($r, $r)],
        ];
    }

    public function resumen(Builder $q): ?string
    {
        $t = (clone $q)->reorder()->toBase()->selectRaw('sum(monto_actual + monto_mora) m, sum(fiestas) f')->first();

        return 'Monto: '.self::dinero($t->m).' · Fiestas: '.self::dinero($t->f).' · Total: '.self::dinero((float) $t->m + (float) $t->f);
    }

    public function columnas(): array
    {
        $c = [];
        if (! isset($this->params['contribuyente'])) {
            $c[] = ['titulo' => 'Contribuyente', 'html' => fn ($r) => '<a href="'.route('admin.ficha.contribuyente', $r->contribuyente_id).'">'.e($r->contribuyente?->codigo).'</a> '.e($r->contribuyente?->nombre)];
        }

        return array_merge($c, [
            ['titulo' => 'Clave', 'valor' => fn ($r) => $r->clave],
            ['titulo' => 'Tributo', 'valor' => fn ($r) => $r->tributo?->codigo.' '.$r->tributo?->nombre],
            ['titulo' => 'Mes', 'valor' => fn ($r) => self::fecha($r->fecha_tributo, 'm/Y'), 'orden' => 'fecha_tributo'],
            ['titulo' => 'Monto', 'valor' => fn ($r) => number_format($r->monto, 2), 'clase' => 'text-right'],
            ['titulo' => 'Fiestas', 'valor' => fn ($r) => number_format($r->fiestas, 2), 'clase' => 'text-right'],
            ['titulo' => 'Int. / multa', 'valor' => fn ($r) => $r->interes || $r->multa ? number_format($r->interes, 2).' / '.number_format($r->multa, 2) : '', 'clase' => 'text-right'],
            ['titulo' => 'Estado', 'html' => fn ($r) => self::badge(Cargo::ESTADOS[$r->estado] ?? $r->estado, self::colorEstado($r->estado))],
            ['titulo' => 'Recibo', 'html' => fn ($r) => $r->recibo ? '<a href="'.route('pdf.recibo', $r->recibo_id).'" target="_blank">'.$r->recibo->numero.'</a>' : ''],
            ['titulo' => 'Fecha', 'valor' => fn ($r) => self::fecha($r->fecha), 'orden' => 'fecha'],
        ]);
    }
}
