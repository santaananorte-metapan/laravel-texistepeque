<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Cobro;
use App\Models\Parametro;
use App\Support\Sistema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Avisos de cobro mensuales con la misma distribución que el sistema anterior:
 *  - preimpreso (FACT800A.PRG): formulario continuo con dos copias lado a lado, solo los datos.
 *  - simple (TIRAJE.PRG): papel en blanco, una copia, con las etiquetas impresas.
 * Las posiciones están en filas y columnas de la impresora matricial (8 líneas y 17 caracteres por pulgada).
 */
class AvisoService
{
    // Columnas de FACT800A / TIRAJE
    public const K = ['ka' => 32, 'kb' => 115, 'kc' => 25, 'kd' => 107, 'k1' => 0, 'k2' => 68, 'k3' => 84, 'k4' => 151,
        'k5' => 63, 'k6' => 146, 'k7' => 38, 'k8' => 125, 'k9' => 33, 'k10' => 121, 'k11' => 16, 'k12' => 97];

    public const MESES = [1 => 'ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'];

    /** Datos de cada aviso: encabezado, renglones de detalle y totales. */
    public function avisos(Carbon $mes, ?string $desde, ?string $hasta, Carbon $emision): Collection
    {
        $ini = $mes->copy()->startOfMonth();
        $fin = $mes->copy()->endOfMonth();
        $p = Parametro::de();

        $cargos = Cargo::delSistema()->with(['tributo', 'inmueble', 'contribuyente'])
            ->where('estado', 'pendiente')->where('fecha_tributo', '<=', $fin->toDateString())
            ->whereHas('contribuyente', fn ($q) => $q
                ->when($desde, fn ($x, $v) => $x->where('codigo', '>=', mb_strtoupper($v)))
                ->when($hasta, fn ($x, $v) => $x->where('codigo', '<=', mb_strtoupper($v))))
            ->whereIn('contribuyente_id', Cargo::delSistema()->where('estado', 'pendiente')
                ->whereBetween('fecha_tributo', [$ini->toDateString(), $fin->toDateString()])->select('contribuyente_id'))
            ->get();

        $bases = Cobro::whereIn('inmueble_id', $cargos->pluck('inmueble_id')->filter()->unique())->get()
            ->keyBy(fn ($c) => $c->inmueble_id.'|'.$c->tributo_id);

        return $cargos->groupBy('contribuyente_id')->map(function (Collection $g) use ($ini, $p, $bases, $emision) {
            $c = $g->first()->contribuyente;
            $mesActual = $g->filter(fn ($x) => $x->fecha_tributo->gte($ini));
            $anteriores = $g->filter(fn ($x) => $x->fecha_tributo->lt($ini));

            // Renglones: por cada inmueble su clave y dirección, luego sus tributos del mes
            $renglones = [];
            foreach ($mesActual->sortBy(fn ($x) => ($x->inmueble?->clave ?? 'zzz').$x->tributo?->codigo)->groupBy('inmueble_id') as $lineas) {
                $i = $lineas->first()->inmueble;
                if ($i) {
                    $renglones[] = ['tipo' => 'inmueble', 'clave' => $i->clave, 'direccion' => trim($i->nombre ?: (string) $i->direccion)];
                }
                foreach ($lineas as $l) {
                    $cobro = $bases[$l->inmueble_id.'|'.$l->tributo_id] ?? null;
                    $renglones[] = [
                        'tipo' => 'tributo',
                        'concepto' => self::codigo($l->tributo?->codigo).'  '.mb_strtoupper(trim($l->tributo?->nombre_corto ?: $l->tributo?->nombre)),
                        'base' => $cobro?->base, 'tarifa' => $l->tributo?->tarifa, 'monto' => $l->monto,
                    ];
                }
            }
            $monto = round($mesActual->sum(fn ($x) => $x->monto), 2);
            $fiestas = round($mesActual->sum('fiestas'), 2);
            $renglones[] = ['tipo' => 'fiestas', 'concepto' => rtrim(rtrim(number_format($p->fiestas_pct, 2), '0'), '.').'% DE FIESTAS', 'monto' => $fiestas];

            // Saldo de meses anteriores (preimpreso) y saldo por mora con intereses y multas (simple)
            $anterior = round($anteriores->sum(fn ($x) => $x->monto + $x->fiestas), 2);
            $mora = 0.0;
            if ($anteriores->isNotEmpty()) {
                $calc = app(CalculadoraCuenta::class)->calcular($g, $p, $emision);
                $mora = $calc['total'];
            }

            return [
                'c' => $c, 'renglones' => $renglones, 'total' => round($monto + $fiestas, 2),
                'anterior' => $anterior, 'mora' => $mora,
            ];
        })->sortBy(fn ($a) => $a['c']->codigo)->values();
    }

    /** 12109001 → 1210-9001, como lo imprimía el sistema anterior. */
    public static function codigo(?string $c): string
    {
        return $c ? substr($c, 0, 4).'-'.substr($c, 4) : '';
    }

    /** Número con la máscara de FoxPro (p. ej. 999,999,999.99), alineado a la derecha. */
    public static function pic(?float $v, int $ancho = 14, int $dec = 2): string
    {
        return str_pad(number_format((float) $v, $dec), $ancho, ' ', STR_PAD_LEFT);
    }

    /** Arma las páginas: cada una es una lista de [fila, columna, texto]. */
    public function paginas(array $a, string $formato, array $ctx): array
    {
        return $formato === 'preimpreso' ? $this->preimpreso($a, $ctx) : $this->simple($a, $ctx);
    }

    protected function encabezadoPreimpreso(array $a, array $ctx, int $copia): array
    {
        extract(self::K);
        $o = $copia ? $k3 : $k1;                  // origen de la copia
        $m = [$copia ? $kb : $ka, $copia ? $k4 : $k2, $copia ? $kd : $kc];
        $c = $a['c'];
        [$n1, $n2] = self::partirNombre($c->nombre);
        $t = [
            [1, $m[0], mb_substr($ctx['municipio'], 0, 12)], [1, $m[1], $c->codigo],
            [2, $o, $ctx['emision']], [2, $m[0] - 12, mb_substr($ctx['municipio'], 12)],
            [3, $o, $ctx['rotulo']], [3, $m[2], $ctx['departamento']], [3, $m[1], $ctx['periodo']],
            [5, $m[2], $n1], [6, $m[2], $n2],
            [7, $o + 10, mb_substr((string) $c->direccion, 0, 45)], [7, $m[1], (string) $c->colonia],
            [8, $o + 10, mb_substr((string) $c->direccion, 45)],
        ];
        if ($ctx['inmuebles']) {
            $t[] = [10, $o + 33, 'BASE'];
            $t[] = [10, $o + 48, 'TARIFA'];
        }

        return $t;
    }

    protected function renglon(array $r, int $fila, int $o, int $colMonto, bool $inmuebles): array
    {
        return match ($r['tipo']) {
            'inmueble' => [[$fila, $o, $r['clave']], [$fila, $o + 20, mb_substr($r['direccion'], 0, $colMonto - $o - 20 + 14)]],
            'fiestas' => [[$fila, $o, $r['concepto']], [$fila, $colMonto, self::pic($r['monto'])]],
            default => array_merge(
                [[$fila, $o, mb_substr($r['concepto'], 0, $inmuebles ? 26 : $colMonto - $o)]],
                $inmuebles ? [[$fila, $o + 26, self::pic($r['base'], 13)], [$fila, $o + 40, self::pic($r['tarifa'], 13, 3)]] : [],
                [[$fila, $colMonto, self::pic($r['monto'])]],
            ),
        };
    }

    /** FACT800A: renglones de la fila 11 a la 36; total en la 38; fecha límite 40; saldo 41-42; mensaje 45. */
    protected function preimpreso(array $a, array $ctx): array
    {
        extract(self::K);
        $paginas = [];
        $bloques = array_chunk($a['renglones'], 26);
        foreach ($bloques as $n => $renglones) {
            $ultima = $n === count($bloques) - 1;
            $t = array_merge($this->encabezadoPreimpreso($a, $ctx, 0), $this->encabezadoPreimpreso($a, $ctx, 1));
            foreach ($renglones as $i => $r) {
                $t = array_merge($t, $this->renglon($r, 11 + $i, $k1, $k5, $ctx['inmuebles']), $this->renglon($r, 11 + $i, $k3, $k6, $ctx['inmuebles']));
            }
            $t[] = [38, $k5, $ultima ? self::pic($a['total']) : 'Pasan.........'];
            $t[] = [38, $k6, $ultima ? self::pic($a['total']) : 'Pasan.........'];
            array_push($t, [40, $k7, $ctx['fecha_pago']], [40, $k8, $ctx['fecha_pago']],
                [41, $k9, $ctx['mes_anterior']], [41, $k5, $ctx['anio']], [41, $k10, $ctx['mes_anterior']], [41, $k6, $ctx['anio']],
                [42, $k11, self::pic($a['anterior'])], [42, $k12, self::pic($a['anterior'])]);
            if ($ultima && $ctx['mensaje']) {
                array_push($t, [45, $k1, mb_substr($ctx['mensaje'], 0, 80)], [45, $k3, mb_substr($ctx['mensaje'], 0, 80)]);
            }
            $paginas[] = $t;
        }

        return $paginas;
    }

    /** TIRAJE: aviso simple con etiquetas; renglones de la fila 10 a la 32; total en la 34. */
    protected function simple(array $a, array $ctx): array
    {
        extract(self::K);
        $c = $a['c'];
        [$n1, $n2] = self::partirNombre($c->nombre);
        $paginas = [];
        $bloques = array_chunk($a['renglones'], 23);
        foreach ($bloques as $n => $renglones) {
            $ultima = $n === count($bloques) - 1;
            $t = [
                [0, $k1 + 20, 'AVISO DE COBRO', 'doble'],
                [1, $k1, 'Fecha'], [1, $ka - 16, 'Municipalidad: '.$ctx['municipio']],
                [2, $k1, $ctx['emision']], [2, $k2 - 10, 'No Cuenta '.$c->codigo],
                [3, $k1, $ctx['rotulo']], [3, $kc - 6, 'Depto:'.$ctx['departamento']], [3, $k2 - 22, 'Período de Facturación '.$ctx['periodo']],
                [5, $k1, 'Nombre '.$n1], [5, $k2, $ctx['mes']], [6, $k1, $n2],
                [7, $k1, 'Dirección:'.mb_substr((string) $c->direccion, 0, 45)], [7, $k2 - 6, 'Zona :'.$c->colonia],
                [8, $k1, mb_substr((string) $c->direccion, 45)],
                [9, $k1, 'Concepto'], [9, $k5 + 8, 'Monto'],
            ];
            if ($ctx['inmuebles']) {
                array_push($t, [9, $k1 + 26, 'BASE'], [9, $k1 + 40, 'TARIFA']);
            }
            foreach ($renglones as $i => $r) {
                $t = array_merge($t, $this->renglon($r, 10 + $i, $k1, $k5, $ctx['inmuebles']));
            }
            $t[] = [34, $k5, $ultima ? self::pic($a['total']) : 'Pasan.........'];
            $t[] = [36, $k7 - 21, 'Fecha Limite de Pago '.$ctx['fecha_pago']];
            if ($a['mora'] > 0) {
                $t[] = [37, 0, 'Su saldo por mora al mes de '.$ctx['mes'].' De '.$ctx['anio']];
                $t[] = [38, $k11 - 6, 'Es de '.self::pic($a['mora'])];
            }
            if (! $ultima) {
                array_push($t, [39, $k1, 'Sr(a) Contribuyente se le sugiere pasar a cancelar el TRIBUTO DE PERIODO'],
                    [40, $k1, 'y al mismo tiempo, acordar con la municipalidad su plan de pago de mora.']);
            } elseif ($ctx['mensaje']) {
                $t[] = [40, $k1, mb_substr($ctx['mensaje'], 0, 80)];
            }
            $paginas[] = $t;
        }

        return $paginas;
    }

    /** El nombre se parte en la coma, como en el sistema anterior (APELLIDOS, NOMBRES). */
    protected static function partirNombre(?string $nombre): array
    {
        $nombre = (string) $nombre;
        $p = mb_strpos($nombre, ',');

        return $p === false ? [$nombre, ''] : [mb_substr($nombre, 0, $p + 1), trim(mb_substr($nombre, $p + 1))];
    }

    /** Variables del encabezado (WGEMUNI, WGDEPTO, PERIODO, FEMI, FEPAGO, ME, ME2). */
    public function contexto(Carbon $mes, Carbon $emision, Carbon $fechaPago): array
    {
        $p = Parametro::de();

        return [
            'municipio' => (string) $p->municipio,
            'departamento' => (string) $p->departamento,
            'periodo' => $mes->format('mY'),
            'emision' => $emision->format('d/m/Y'),
            'fecha_pago' => $fechaPago->format('d/m/Y'),
            'mes' => self::MESES[$mes->month],
            'mes_anterior' => self::MESES[$mes->copy()->subMonthNoOverflow()->month],
            'anio' => (string) $mes->year,
            'rotulo' => mb_strtoupper(Sistema::nombre()),
            'inmuebles' => ! Sistema::esEmpresas(),
            'mensaje' => (string) $p->mensaje_cobro,
        ];
    }
}
