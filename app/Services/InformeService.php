<?php

namespace App\Services;

use App\Models\BaseImponible;
use App\Models\Cargo;
use App\Models\Cobro;
use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Models\Recibo;
use App\Models\Traslado;
use App\Models\Traspaso;
use App\Models\Tributo;
use App\Support\Sistema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Consultas e informes del sistema anterior (FACTURAR → CONSULTAS / INFORMES y EMPRESAS.EXE → INFORMES).
 * Cada informe se ve en pantalla o se imprime en PDF. Parámetros posibles: desde/hasta, tributo, anio, meses, zona, mes, actividad.
 */
class InformeService
{
    /** clave => [título, grupo, parámetros] */
    public const DEFINICIONES = [
        // Contribuyentes
        'contribuyentes' => ['Contribuyentes (alfabético)', 'Contribuyentes', []],
        'contribuyentes-numerico' => ['Contribuyentes (numérico)', 'Contribuyentes', []],
        'contribuyentes-zona' => ['Contribuyentes por zona', 'Contribuyentes', ['zona']],
        'contribuyentes-cobro' => ['Contribuyentes y su cobro', 'Contribuyentes', []],
        'contribuyentes-saldo' => ['Contribuyentes y su saldo', 'Contribuyentes', []],
        'saldo-inmueble' => ['Contribuyentes y saldo por inmueble / empresa', 'Contribuyentes', []],
        'deben-tributo' => ['Contribuyentes que deben un tributo', 'Contribuyentes', ['tributo']],
        'pagan-tributo' => ['Contribuyentes que pagan un tributo', 'Contribuyentes', ['tributo']],
        'morosos' => ['Contribuyentes morosos', 'Contribuyentes', ['meses']],
        'inmuebles' => ['Inmuebles / empresas por código', 'Contribuyentes', ['zona']],
        'duplicados' => ['Posibles duplicados (nombre, DUI, NIT, clave)', 'Contribuyentes', ['criterio']],
        // Ingresos
        'ingresos' => ['Estado de ingresos por tributo', 'Ingresos', ['desde', 'hasta']],
        'recibos' => ['Recibos abonados', 'Ingresos', ['desde', 'hasta']],
        'tesoreria' => ['Recibos abonados para tesorería (resumen por día)', 'Ingresos', ['desde', 'hasta']],
        'ultimos-pagos' => ['Últimos recibos pagados', 'Ingresos', []],
        // Tributos
        'tributos' => ['Tributos (por código)', 'Tributos', []],
        'pendiente' => ['Pendiente de cobro por tributo', 'Tributos', []],
        'antiguedad' => ['Antigüedad de saldos', 'Tributos', []],
        'avisos' => ['Avisos emitidos de un mes', 'Tributos', ['mes']],
        // Registro de empresas
        'empresas' => ['Empresas por código', 'Registro de empresas', ['actividad']],
        'pagan-impuesto' => ['Empresas que pagan un impuesto', 'Registro de empresas', ['tributo', 'anio']],
        'bases' => ['Impuesto y base imponible por empresa', 'Registro de empresas', ['anio']],
        'traspasos' => ['Traspasos en un rango de fechas', 'Registro de empresas', ['desde', 'hasta']],
        'traslados' => ['Traslados en un rango de fechas', 'Registro de empresas', ['desde', 'hasta']],
    ];

    public const REGISTRO = 'Registro de empresas';

    public static function titulo(string $clave): string
    {
        return self::DEFINICIONES[$clave][0] ?? $clave;
    }

    public function esRegistro(string $informe): bool
    {
        return (self::DEFINICIONES[$informe][1] ?? '') === self::REGISTRO;
    }

    public function generar(string $informe, array $f): array
    {
        abort_unless(isset(self::DEFINICIONES[$informe]), 404);
        $metodo = lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $informe))));

        return $this->{$metodo}($f) + [
            'informe' => $informe, 'orientacion' => 'portrait', 'enteras' => [],
            'sistema' => $this->esRegistro($informe) ? self::REGISTRO : Sistema::nombre(),
        ];
    }

    // ---------------------------------------------------------------- utilidades

    protected function rango(array $f): array
    {
        $desde = Carbon::parse($f['desde'] ?? today()->startOfMonth())->startOfDay();
        $hasta = Carbon::parse($f['hasta'] ?? today())->startOfDay();

        return [$desde, $hasta];
    }

    protected function del(Carbon $d, Carbon $h): string
    {
        return $d->equalTo($h) ? 'DEL '.$d->format('d/m/Y') : 'DEL '.$d->format('d/m/Y').' AL '.$h->format('d/m/Y');
    }

    protected function tributo(array $f): Tributo
    {
        return Tributo::delSistema()->findOrFail((int) ($f['tributo'] ?? 0));
    }

    /** Saldo pendiente (monto + fiestas, sin intereses ni multa) por contribuyente. */
    protected function pendientes()
    {
        return Cargo::where('sistema', Sistema::actual())->where('estado', 'pendiente')
            ->groupBy('contribuyente_id')->selectRaw('contribuyente_id, sum(monto_actual + monto_mora + fiestas) saldo, min(fecha_tributo) desde')
            ->toBase()->get()->keyBy('contribuyente_id');
    }

    // ---------------------------------------------------------------- contribuyentes

    protected function listaContribuyentes(string $orden): array
    {
        $filas = Contribuyente::delSistema()->withCount('inmuebles')->orderBy($orden)->get();

        return [
            'titulo' => 'CONTRIBUYENTES EN ORDEN '.($orden === 'nombre' ? 'ALFABÉTICO' : 'NUMÉRICO'),
            'columnas' => ['Cta. Cte.', 'Contribuyente', 'NIT', 'Dirección', Sistema::esEmpresas() ? 'Empresas' : 'Inmuebles'],
            'numericas' => [], 'enteras' => [4],
            'filas' => $filas->map(fn ($c) => [$c->codigo, $c->nombre.($c->activo ? '' : ' (inactivo)'), $c->nit, $c->direccion, $c->inmuebles_count])->all(),
            'totales' => [],
        ];
    }

    protected function contribuyentes(array $f): array
    {
        return $this->listaContribuyentes('nombre');
    }

    protected function contribuyentesNumerico(array $f): array
    {
        return $this->listaContribuyentes('codigo');
    }

    protected function contribuyentesZona(array $f): array
    {
        $filas = Inmueble::delSistema()->with('contribuyente:id,codigo,nombre')
            ->when($f['zona'] ?? null, fn ($q, $v) => $q->where('zona', $v))
            ->orderBy('zona')->orderBy('sector')->orderBy('manzana')->orderBy('lote')->get();

        return [
            'titulo' => 'CONTRIBUYENTES POR ZONA'.(! empty($f['zona']) ? ' '.$f['zona'] : ''),
            'columnas' => ['Zona', 'Código', 'Cta. Cte.', 'Contribuyente', 'Dirección'],
            'numericas' => [],
            'filas' => $filas->map(fn ($i) => [$i->zona, $i->clave, $i->contribuyente?->codigo, $i->contribuyente?->nombre, $i->nombre ?: $i->direccion])->all(),
            'totales' => [],
        ];
    }

    /** Criterios del informe de posibles duplicados. */
    public const CRITERIOS_DUPLICADOS = ['nombre' => 'Nombre', 'dui' => 'DUI', 'nit' => 'NIT', 'clave' => 'Clave / código'];

    /**
     * Contribuyentes que podrían ser la misma persona con dos o más cuentas corrientes:
     * mismo nombre (sin importar mayúsculas, tildes, comas ni el orden de las palabras), mismo DUI, mismo NIT,
     * o un mismo inmueble / empresa registrado bajo cuentas distintas. Sirve para revisar antes de congelar la numeración.
     */
    protected function duplicados(array $f): array
    {
        $criterio = array_key_exists($f['criterio'] ?? '', self::CRITERIOS_DUPLICADOS) ? $f['criterio'] : null;
        $contribs = Contribuyente::delSistema()->withCount('inmuebles')->get()->keyBy('id');
        $saldos = $this->pendientes();

        $nombre = function (?string $v): ?string {
            $palabras = preg_split('/\s+/', trim(preg_replace('/[^A-Z0-9 ]/', ' ', strtoupper(\Illuminate\Support\Str::ascii((string) $v)))), -1, PREG_SPLIT_NO_EMPTY);
            sort($palabras);

            return $palabras ? implode(' ', $palabras) : null;
        };
        $documento = function (?string $v): ?string {
            $d = preg_replace('/\D/', '', (string) $v);

            return strlen(ltrim($d, '0')) >= 6 && count(array_unique(str_split($d))) > 1 ? $d : null;
        };

        // grupo [criterio, valor mostrado] => ids de contribuyente
        $grupos = [];
        $agrupar = function (string $c, callable $llave, callable $mostrar) use ($contribs, &$grupos) {
            $porLlave = [];
            foreach ($contribs as $k) {
                if (($l = $llave($k)) !== null) {
                    $porLlave[$l][] = $k;
                }
            }
            foreach ($porLlave as $lista) {
                if (count($lista) > 1) {
                    $grupos[] = [$c, $mostrar($lista[0]), array_map(fn ($k) => $k->id, $lista)];
                }
            }
        };

        if (! $criterio || $criterio === 'nombre') {
            $agrupar('nombre', fn ($k) => $nombre($k->nombre), fn ($k) => $k->nombre);
        }
        if (! $criterio || $criterio === 'dui') {
            $agrupar('dui', fn ($k) => $documento($k->dui), fn ($k) => $k->dui);
        }
        if (! $criterio || $criterio === 'nit') {
            $agrupar('nit', fn ($k) => $documento($k->nit), fn ($k) => $k->nit);
        }
        if (! $criterio || $criterio === 'clave') {
            $porClave = [];
            foreach (Inmueble::delSistema()->get(['id', 'sistema', 'contribuyente_id', 'zona', 'sector', 'manzana', 'lote']) as $i) {
                $crudo = $i->zona.$i->sector.$i->manzana.$i->lote;
                if (trim(str_replace(['0', '/'], '', $crudo)) !== '' && isset($contribs[$i->contribuyente_id])) {
                    $porClave[$i->clave][$i->contribuyente_id] = true;
                }
            }
            foreach ($porClave as $clave => $ids) {
                if (count($ids) > 1) {
                    $grupos[] = ['clave', $clave, array_keys($ids)];
                }
            }
        }

        usort($grupos, fn ($a, $b) => [array_search($a[0], array_keys(self::CRITERIOS_DUPLICADOS)), $a[1]] <=> [array_search($b[0], array_keys(self::CRITERIOS_DUPLICADOS)), $b[1]]);

        $filas = [];
        foreach ($grupos as $n => [$c, $valor, $ids]) {
            $lista = collect($ids)->map(fn ($id) => $contribs[$id])->sortBy('codigo');
            foreach ($lista as $k) {
                $filas[] = [
                    $n + 1, self::CRITERIOS_DUPLICADOS[$c], $valor,
                    $k->codigo, $k->nombre.($k->activo ? '' : ' (inactivo)'), $k->dui, $k->nit, $k->inmuebles_count,
                    $k->fecha_ultimo_pago?->format('d/m/Y'), (float) ($saldos[$k->id]->saldo ?? 0),
                ];
            }
        }

        return [
            'titulo' => 'POSIBLES DUPLICADOS'.($criterio ? ' POR '.mb_strtoupper(self::CRITERIOS_DUPLICADOS[$criterio]) : '').' — '.count($grupos).' GRUPOS',
            'columnas' => ['Grupo', 'Coincide por', 'Valor', 'Cta. Cte.', 'Contribuyente', 'DUI', 'NIT', Sistema::esEmpresas() ? 'Empresas' : 'Inmuebles', 'Último pago', 'Saldo'],
            'numericas' => [9], 'enteras' => [0, 7],
            'filas' => $filas,
            'totales' => [9],
            'orientacion' => 'landscape',
        ];
    }

    protected function contribuyentesCobro(array $f): array
    {
        $filas = Cobro::query()->join('inmuebles', 'inmuebles.id', '=', 'cobros.inmueble_id')
            ->join('contribuyentes', 'contribuyentes.id', '=', 'inmuebles.contribuyente_id')
            ->where('inmuebles.sistema', Sistema::actual())->where('inmuebles.activo', true)
            ->groupBy('contribuyentes.id', 'contribuyentes.codigo', 'contribuyentes.nombre')->orderBy('contribuyentes.codigo')
            ->selectRaw('contribuyentes.codigo, contribuyentes.nombre, count(distinct inmuebles.id) inm, count(*) tributos, sum(cobros.monto) monto')
            ->toBase()->get();

        return [
            'titulo' => 'CONTRIBUYENTES Y SU COBRO MENSUAL',
            'columnas' => ['Cta. Cte.', 'Contribuyente', Sistema::esEmpresas() ? 'Empresas' : 'Inmuebles', 'Tributos', 'Cobro mensual'],
            'numericas' => [4], 'enteras' => [2, 3],
            'filas' => $filas->map(fn ($r) => [$r->codigo, $r->nombre, $r->inm, $r->tributos, $r->monto])->all(),
            'totales' => [4],
        ];
    }

    protected function contribuyentesSaldo(array $f): array
    {
        $p = $this->pendientes();
        $filas = Contribuyente::delSistema()->whereIn('id', $p->keys())->orderBy('codigo')->get();

        return [
            'titulo' => 'CONTRIBUYENTES Y SU SALDO PENDIENTE (MONTO + FIESTAS, SIN INTERESES NI MULTAS)',
            'columnas' => ['Cta. Cte.', 'Contribuyente', 'Pendiente desde', 'Último pago', 'Saldo'],
            'numericas' => [4],
            'filas' => $filas->map(fn ($c) => [$c->codigo, $c->nombre, Carbon::parse($p[$c->id]->desde)->format('m/Y'), $c->fecha_ultimo_pago?->format('d/m/Y'), $p[$c->id]->saldo])->all(),
            'totales' => [4],
        ];
    }

    protected function saldoInmueble(array $f): array
    {
        $filas = Cargo::query()->join('contribuyentes', 'contribuyentes.id', '=', 'cargos.contribuyente_id')
            ->where('cargos.sistema', Sistema::actual())->where('cargos.estado', 'pendiente')
            ->groupBy('contribuyentes.codigo', 'contribuyentes.nombre', 'cargos.clave')->orderBy('contribuyentes.codigo')->orderBy('cargos.clave')
            ->selectRaw('contribuyentes.codigo, contribuyentes.nombre, cargos.clave, count(distinct date_format(fecha_tributo, "%Y%m")) meses, sum(monto_actual + monto_mora + cargos.fiestas) saldo')
            ->toBase()->get();

        return [
            'titulo' => 'CONTRIBUYENTES Y SALDO POR '.mb_strtoupper(Sistema::objeto()),
            'columnas' => ['Cta. Cte.', 'Contribuyente', 'Código', 'Meses', 'Saldo'],
            'numericas' => [4], 'enteras' => [3],
            'filas' => $filas->map(fn ($r) => [$r->codigo, $r->nombre, $r->clave, $r->meses, $r->saldo])->all(),
            'totales' => [4],
        ];
    }

    protected function debenTributo(array $f): array
    {
        $t = $this->tributo($f);
        $filas = Cargo::query()->join('contribuyentes', 'contribuyentes.id', '=', 'cargos.contribuyente_id')
            ->where('cargos.tributo_id', $t->id)->where('cargos.estado', 'pendiente')
            ->groupBy('contribuyentes.codigo', 'contribuyentes.nombre', 'contribuyentes.direccion')->orderBy('contribuyentes.codigo')
            ->selectRaw('contribuyentes.codigo, contribuyentes.nombre, contribuyentes.direccion, count(*) meses, min(fecha_tributo) desde, sum(monto_actual + monto_mora + cargos.fiestas) saldo')
            ->toBase()->get();

        return [
            'titulo' => 'CONTRIBUYENTES QUE DEBEN '.$t->codigo.' '.$t->nombre,
            'columnas' => ['Cta. Cte.', 'Contribuyente', 'Dirección', 'Cargos', 'Desde', 'Saldo'],
            'numericas' => [5], 'enteras' => [3],
            'filas' => $filas->map(fn ($r) => [$r->codigo, $r->nombre, $r->direccion, $r->meses, Carbon::parse($r->desde)->format('m/Y'), $r->saldo])->all(),
            'totales' => [5],
        ];
    }

    protected function paganTributo(array $f): array
    {
        $t = $this->tributo($f);
        $filas = Cobro::with('inmueble.contribuyente:id,codigo,nombre')->where('tributo_id', $t->id)
            ->whereHas('inmueble', fn ($q) => $q->where('activo', true))->get()
            ->sortBy(fn ($c) => $c->inmueble->contribuyente?->codigo.$c->inmueble->clave);

        return [
            'titulo' => 'CONTRIBUYENTES QUE PAGAN '.$t->codigo.' '.$t->nombre,
            'columnas' => ['Cta. Cte.', 'Contribuyente', 'Código', 'Base', 'Cobro mensual'],
            'numericas' => [3, 4],
            'filas' => $filas->map(fn ($c) => [$c->inmueble->contribuyente?->codigo, $c->inmueble->contribuyente?->nombre, $c->inmueble->clave, $c->base, $c->monto])->values()->all(),
            'totales' => [4],
        ];
    }

    protected function morosos(array $f): array
    {
        $meses = max(1, (int) ($f['meses'] ?? 3));
        $filas = DB::table('cargos')->join('contribuyentes', 'contribuyentes.id', '=', 'cargos.contribuyente_id')
            ->where('cargos.sistema', Sistema::actual())->where('cargos.estado', 'pendiente')
            ->groupBy('contribuyentes.id', 'contribuyentes.codigo', 'contribuyentes.nombre', 'contribuyentes.direccion')
            ->havingRaw('count(distinct date_format(cargos.fecha_tributo, "%Y%m")) >= ?', [$meses])
            ->orderBy('contribuyentes.codigo')
            ->selectRaw('contribuyentes.codigo, contribuyentes.nombre, contribuyentes.direccion, count(distinct date_format(cargos.fecha_tributo, "%Y%m")) meses, min(cargos.fecha_tributo) desde, sum(cargos.monto_actual + cargos.monto_mora) monto, sum(cargos.fiestas) fiestas')
            ->get();

        return [
            'titulo' => "CONTRIBUYENTES CON {$meses} O MÁS MESES PENDIENTES (SIN INTERESES NI MULTAS)",
            'columnas' => ['Cta. Cte.', 'Contribuyente', 'Dirección', 'Meses', 'Desde', 'Monto', 'Fiestas', 'Total'],
            'numericas' => [5, 6, 7], 'enteras' => [3],
            'filas' => $filas->map(fn ($r) => [$r->codigo, $r->nombre, $r->direccion, $r->meses, Carbon::parse($r->desde)->format('m/Y'), $r->monto, $r->fiestas, $r->monto + $r->fiestas])->all(),
            'totales' => [5, 6, 7],
            'orientacion' => 'landscape',
        ];
    }

    protected function inmuebles(array $f): array
    {
        $filas = Inmueble::delSistema()->with('contribuyente:id,codigo,nombre')->withSum('cobros', 'monto')
            ->when($f['zona'] ?? null, fn ($q, $v) => $q->where('zona', $v))
            ->orderBy('zona')->orderBy('sector')->orderBy('manzana')->orderBy('lote')->get();

        return [
            'titulo' => mb_strtoupper(Sistema::nombre()).' POR CÓDIGO',
            'columnas' => ['Código', Sistema::esEmpresas() ? 'Empresa' : 'Dirección', 'Cta. Cte.', 'Contribuyente', 'Estado', 'Cobro mensual'],
            'numericas' => [5],
            'filas' => $filas->map(fn ($i) => [$i->clave, $i->nombre ?: $i->direccion, $i->contribuyente?->codigo, $i->contribuyente?->nombre, $i->activo ? 'Activo' : 'Inactivo', (float) $i->cobros_sum_monto])->all(),
            'totales' => [5],
            'orientacion' => 'landscape',
        ];
    }

    // ---------------------------------------------------------------- ingresos

    protected function ingresos(array $f): array
    {
        [$desde, $hasta] = $this->rango($f);
        $filas = Cargo::query()->from('cargos')
            ->join('recibos', 'recibos.id', '=', 'cargos.recibo_id')
            ->join('tributos', 'tributos.id', '=', 'cargos.tributo_id')
            ->where('cargos.sistema', Sistema::actual())->where('recibos.estado', 'aplicado')
            ->whereBetween('recibos.fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->groupBy('tributos.codigo', 'tributos.nombre')->orderBy('tributos.codigo')
            ->selectRaw('tributos.codigo, tributos.nombre, count(*) cargos, sum(cargos.monto_actual + cargos.monto_mora) monto, sum(cargos.fiestas) fiestas, sum(cargos.interes) interes, sum(cargos.multa) multa')
            ->toBase()->get();

        return [
            'titulo' => 'ESTADO DE INGRESOS POR TRIBUTO '.$this->del($desde, $hasta),
            'columnas' => ['Código', 'Tributo', 'Cargos', 'Monto', 'Fiestas', 'Interés', 'Multa', 'Total'],
            'numericas' => [3, 4, 5, 6, 7], 'enteras' => [2],
            'filas' => $filas->map(fn ($r) => [$r->codigo, $r->nombre, $r->cargos, $r->monto, $r->fiestas, $r->interes, $r->multa, $r->monto + $r->fiestas + $r->interes + $r->multa])->all(),
            'totales' => [3, 4, 5, 6, 7],
        ];
    }

    protected function recibos(array $f): array
    {
        [$desde, $hasta] = $this->rango($f);
        $filas = Recibo::delSistema()->with('contribuyente:id,codigo,nombre')->where('estado', 'aplicado')
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])->orderBy('fecha')->orderBy('numero')->get();

        return [
            'titulo' => 'RECIBOS ABONADOS '.$this->del($desde, $hasta),
            'columnas' => ['Recibo', 'Fecha', 'Cta. Cte.', 'Contribuyente', 'Monto', 'Fiestas', 'Interés', 'Multa', 'Total'],
            'numericas' => [4, 5, 6, 7, 8],
            'filas' => $filas->map(fn ($r) => [$r->numero, $r->fecha->format('d/m/Y'), $r->contribuyente?->codigo, $r->contribuyente?->nombre, $r->monto, $r->fiestas, $r->interes, $r->multa, $r->total])->all(),
            'totales' => [4, 5, 6, 7, 8],
            'orientacion' => 'landscape',
        ];
    }

    protected function tesoreria(array $f): array
    {
        [$desde, $hasta] = $this->rango($f);
        $filas = Recibo::delSistema()->where('estado', 'aplicado')->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->groupBy('fecha')->orderBy('fecha')
            ->selectRaw('fecha, count(*) recibos, min(numero) del, max(numero) al, sum(monto) monto, sum(fiestas) fiestas, sum(interes) interes, sum(multa) multa, sum(total) total')
            ->toBase()->get();

        return [
            'titulo' => 'RECIBOS ABONADOS PARA TESORERÍA '.$this->del($desde, $hasta),
            'columnas' => ['Fecha', 'Recibos', 'Del No.', 'Al No.', 'Monto', 'Fiestas', 'Interés', 'Multa', 'Total'],
            'numericas' => [4, 5, 6, 7, 8], 'enteras' => [1],
            'filas' => $filas->map(fn ($r) => [Carbon::parse($r->fecha)->format('d/m/Y'), $r->recibos, $r->del, $r->al, $r->monto, $r->fiestas, $r->interes, $r->multa, $r->total])->all(),
            'totales' => [4, 5, 6, 7, 8],
            'orientacion' => 'landscape',
        ];
    }

    protected function ultimosPagos(array $f): array
    {
        $recibos = Recibo::delSistema()->with('contribuyente:id,codigo,nombre')->where('estado', 'aplicado')
            ->orderByDesc('fecha')->orderByDesc('numero')->get()->unique('contribuyente_id')
            ->sortBy(fn ($r) => $r->contribuyente?->codigo);

        return [
            'titulo' => 'ÚLTIMO RECIBO PAGADO POR CONTRIBUYENTE',
            'columnas' => ['Cta. Cte.', 'Contribuyente', 'Recibo', 'Fecha', 'Total'],
            'numericas' => [4],
            'filas' => $recibos->map(fn ($r) => [$r->contribuyente?->codigo, $r->contribuyente?->nombre, $r->numero, $r->fecha->format('d/m/Y'), $r->total])->values()->all(),
            'totales' => [],
        ];
    }

    // ---------------------------------------------------------------- tributos

    protected function tributos(array $f): array
    {
        $filas = Tributo::delSistema()->withCount('cobros')->orderBy('codigo')->get();

        return [
            'titulo' => 'TRIBUTOS POR CÓDIGO',
            'columnas' => ['Código', 'Nombre', 'Reducido', 'Unidad', 'Tarifa', 'Cobros', 'Estado'],
            'numericas' => [4], 'enteras' => [5],
            'filas' => $filas->map(fn ($t) => [$t->codigo, $t->nombre, $t->nombre_corto, $t->unidad, $t->tarifa, $t->cobros_count, $t->activo ? 'Activo' : 'Inactivo'])->all(),
            'totales' => [],
        ];
    }

    protected function pendiente(array $f): array
    {
        $filas = Cargo::query()->join('tributos', 'tributos.id', '=', 'cargos.tributo_id')
            ->where('cargos.sistema', Sistema::actual())->where('cargos.estado', 'pendiente')
            ->groupBy('tributos.codigo', 'tributos.nombre')->orderBy('tributos.codigo')
            ->selectRaw('tributos.codigo, tributos.nombre, count(distinct cargos.contribuyente_id) contrib, sum(monto_actual + monto_mora) monto, sum(cargos.fiestas) fiestas')
            ->toBase()->get();

        return [
            'titulo' => 'PENDIENTE DE COBRO POR TRIBUTO AL '.today()->format('d/m/Y').' (SIN INTERESES NI MULTAS)',
            'columnas' => ['Código', 'Tributo', 'Contribuyentes', 'Monto', 'Fiestas', 'Total'],
            'numericas' => [3, 4, 5], 'enteras' => [2],
            'filas' => $filas->map(fn ($r) => [$r->codigo, $r->nombre, $r->contrib, $r->monto, $r->fiestas, $r->monto + $r->fiestas])->all(),
            'totales' => [3, 4, 5],
        ];
    }

    /** Antigüedad de saldos: pendiente por contribuyente repartido según la edad del cargo. */
    protected function antiguedad(array $f): array
    {
        $hoy = today()->startOfMonth();
        $tramos = ['0-3 meses' => [0, 3], '4-6 meses' => [4, 6], '7-12 meses' => [7, 12], 'Más de 1 año' => [13, PHP_INT_MAX]];
        $cargos = Cargo::query()->join('contribuyentes', 'contribuyentes.id', '=', 'cargos.contribuyente_id')
            ->where('cargos.sistema', Sistema::actual())->where('cargos.estado', 'pendiente')
            ->selectRaw('contribuyentes.codigo, contribuyentes.nombre, cargos.fecha_tributo, monto_actual + monto_mora + cargos.fiestas valor')
            ->toBase()->get();
        $filas = [];
        foreach ($cargos as $c) {
            $edad = max(0, (int) Carbon::parse($c->fecha_tributo)->startOfMonth()->diffInMonths($hoy));
            $filas[$c->codigo] ??= [$c->codigo, $c->nombre, 0, 0, 0, 0, 0];
            foreach (array_values($tramos) as $i => [$a, $b]) {
                if ($edad >= $a && $edad <= $b) {
                    $filas[$c->codigo][2 + $i] += $c->valor;
                }
            }
            $filas[$c->codigo][6] += $c->valor;
        }
        ksort($filas);

        return [
            'titulo' => 'ANTIGÜEDAD DE SALDOS AL '.today()->format('d/m/Y').' (MONTO + FIESTAS)',
            'columnas' => array_merge(['Cta. Cte.', 'Contribuyente'], array_keys($tramos), ['Total']),
            'numericas' => [2, 3, 4, 5, 6],
            'filas' => array_values($filas),
            'totales' => [2, 3, 4, 5, 6],
            'orientacion' => 'landscape',
        ];
    }

    protected function avisos(array $f): array
    {
        $mes = Carbon::createFromFormat('Y-m-d', ($f['mes'] ?? today()->format('Y-m')).'-01');
        $filas = Cargo::query()->join('contribuyentes', 'contribuyentes.id', '=', 'cargos.contribuyente_id')
            ->where('cargos.sistema', Sistema::actual())->where('cargos.estado', '<>', 'anulado')->whereNotNull('cargos.aviso')
            ->whereBetween('fecha_tributo', [$mes->toDateString(), $mes->copy()->endOfMonth()->toDateString()])
            ->groupBy('cargos.aviso', 'contribuyentes.codigo', 'contribuyentes.nombre', 'cargos.clave')->orderBy('cargos.aviso')
            ->selectRaw('cargos.aviso, contribuyentes.codigo, contribuyentes.nombre, cargos.clave, sum(monto_actual + monto_mora + cargos.fiestas) total, sum(cargos.estado = "pagado") pagados, count(*) lineas')
            ->toBase()->get();

        return [
            'titulo' => 'AVISOS DE COBRO EMITIDOS DE '.mb_strtoupper($mes->translatedFormat('F Y')),
            'columnas' => ['Aviso', 'Cta. Cte.', 'Contribuyente', 'Código', 'Estado', 'Total'],
            'numericas' => [5],
            'filas' => $filas->map(fn ($r) => [$r->aviso, $r->codigo, $r->nombre, $r->clave, $r->pagados == $r->lineas ? 'Abonado' : ($r->pagados ? 'Abono parcial' : 'Pendiente'), $r->total])->all(),
            'totales' => [5],
        ];
    }

    // ---------------------------------------------------------------- registro de empresas

    protected function empresas(array $f): array
    {
        $filas = Inmueble::where('sistema', Sistema::EMPRESAS)->with('contribuyente:id,codigo,nombre')
            ->when($f['actividad'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('actividad_general', $v)->orWhere('actividad_especifica', $v)))
            ->orderBy('zona')->orderBy('sector')->get();

        return [
            'titulo' => 'EMPRESAS POR CÓDIGO'.(! empty($f['actividad']) ? ' — ACTIVIDAD '.$f['actividad'] : ''),
            'columnas' => ['Código', 'Empresa', 'Dirección', 'Cta. Cte.', 'Propietario', 'Giro', 'Estado'],
            'numericas' => [],
            'filas' => $filas->map(fn ($e) => [$e->clave, $e->nombre, $e->direccion, $e->contribuyente?->codigo, $e->contribuyente?->nombre, $e->giro, $e->activo ? 'Activa' : 'De baja'])->all(),
            'totales' => [],
            'orientacion' => 'landscape',
        ];
    }

    protected function basesDe(array $f, ?Tributo $t): array
    {
        $anio = (int) ($f['anio'] ?? date('Y'));
        $filas = BaseImponible::with(['tributo', 'inmueble:id,zona,sector,manzana,lote,nombre,direccion,sistema'])
            ->where('anio', $anio)->when($t, fn ($q) => $q->where('tributo_id', $t->id))
            ->whereHas('inmueble', fn ($q) => $q->where('sistema', Sistema::EMPRESAS))->get()
            ->sortBy(fn ($b) => $b->inmueble->clave.$b->tributo?->codigo);
        $calc = app(ImpuestoService::class);

        return [
            'anio' => $anio,
            'columnas' => ['Código', 'Empresa', 'Dirección', 'Año', 'Impuesto', 'Base imponible', 'Impuesto mensual'],
            'numericas' => [5, 6],
            'filas' => $filas->map(fn ($b) => [$b->inmueble->clave, $b->inmueble->nombre, $b->inmueble->direccion, $b->anio, $b->tributo?->codigo.' '.$b->tributo?->nombre_corto, $b->base, $b->tributo ? $calc->mensual($b->tributo, $b->base) : 0])->values()->all(),
            'totales' => [5, 6],
            'orientacion' => 'landscape',
        ];
    }

    protected function bases(array $f): array
    {
        $r = $this->basesDe($f, null);

        return ['titulo' => 'IMPUESTO Y BASE IMPONIBLE POR EMPRESA — AÑO '.$r['anio']] + $r;
    }

    protected function paganImpuesto(array $f): array
    {
        $t = Tributo::where('sistema', Sistema::EMPRESAS)->findOrFail((int) ($f['tributo'] ?? 0));
        $r = $this->basesDe($f, $t);

        return ['titulo' => 'EMPRESAS QUE PAGAN '.$t->codigo.' '.$t->nombre.' — AÑO '.$r['anio']] + $r;
    }

    protected function traspasos(array $f): array
    {
        [$desde, $hasta] = $this->rango($f);
        $filas = Traspaso::with(['inmueble:id,zona,sector,manzana,lote,nombre,sistema', 'nuevo:id,codigo,nombre'])
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])->orderBy('fecha')->get();

        return [
            'titulo' => 'TRASPASOS '.$this->del($desde, $hasta),
            'columnas' => ['Fecha', 'Código', 'Empresa', 'Propietario anterior', 'Nuevo propietario'],
            'numericas' => [],
            'filas' => $filas->map(fn ($t) => [$t->fecha?->format('d/m/Y'), $t->inmueble?->clave, $t->inmueble?->nombre, trim($t->anterior_codigo.' '.$t->anterior_nombre), trim($t->nuevo?->codigo.' '.$t->nuevo?->nombre)])->all(),
            'totales' => [],
            'orientacion' => 'landscape',
        ];
    }

    protected function traslados(array $f): array
    {
        [$desde, $hasta] = $this->rango($f);
        $filas = Traslado::with('inmueble:id,zona,sector,manzana,lote,nombre,sistema')
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])->orderBy('fecha')->get();

        return [
            'titulo' => 'TRASLADOS '.$this->del($desde, $hasta),
            'columnas' => ['Fecha', 'Código', 'Empresa', 'Dirección anterior', 'Dirección nueva'],
            'numericas' => [],
            'filas' => $filas->map(fn ($t) => [$t->fecha?->format('d/m/Y'), $t->inmueble?->clave, $t->inmueble?->nombre, $t->direccion_anterior, $t->direccion_nueva])->all(),
            'totales' => [],
            'orientacion' => 'landscape',
        ];
    }
}
