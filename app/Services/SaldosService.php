<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * ESPECIALES → Actualización de saldos. Recalcula desde los cargos y recibos:
 *  - del inmueble/empresa: saldo del año en curso y de años anteriores (monto sin fiestas, como PRSAAC/PRSAAN);
 *  - del contribuyente: último recibo y los dos anteriores (CONURP/COREC1/COREC2), solo cuando hay un recibo más
 *    reciente que el registrado o el registrado fue anulado. Los recibos anteriores al historial importado se conservan.
 * El último pago del inmueble (PRNURP) no se recalcula: lo actualiza cada abono.
 */
class SaldosService
{
    /** @return array{inmuebles:int, contribuyentes:int} filas que cambiaron */
    public function actualizar(?string $sistema = null, ?int $contribuyenteId = null): array
    {
        $anio = (int) date('Y');
        $filtroI = ($sistema ? ' and i.sistema = '.DB::getPdo()->quote($sistema) : '').($contribuyenteId ? ' and i.contribuyente_id = '.(int) $contribuyenteId : '');

        return DB::transaction(function () use ($anio, $filtroI, $sistema, $contribuyenteId) {
            // Los cargos se identifican por la clave del inmueble (los históricos pueden no estar ligados por id)
            $inm = DB::affectingStatement("
                update inmuebles i
                left join (
                    select sistema, clave,
                        round(sum(case when year(fecha_tributo) >= {$anio} then monto_actual + monto_mora else 0 end), 2) actual,
                        round(sum(case when year(fecha_tributo) < {$anio} then monto_actual + monto_mora else 0 end), 2) anterior
                    from cargos where estado = 'pendiente' group by sistema, clave
                ) s on s.sistema = i.sistema and s.clave = trim(concat(i.zona, i.sector, i.manzana, i.lote))
                set i.saldo_actual = coalesce(s.actual, 0), i.saldo_anterior = coalesce(s.anterior, 0)
                where 1 = 1 {$filtroI}");

            return ['inmuebles' => $inm, 'contribuyentes' => $this->ultimosRecibos($sistema, $contribuyenteId)];
        });
    }

    /** Último recibo y los dos anteriores: se mezclan los registrados con los recibos aplicados, por fecha. */
    protected function ultimosRecibos(?string $sistema, ?int $contribuyenteId): int
    {
        $recibos = DB::table('recibos')->when($sistema, fn ($q) => $q->where('sistema', $sistema))
            ->when($contribuyenteId, fn ($q) => $q->where('contribuyente_id', $contribuyenteId))
            ->get(['contribuyente_id', 'sistema', 'numero', 'fecha', 'monto', 'estado']);
        $anulados = $recibos->where('estado', 'anulado')->mapWithKeys(fn ($r) => [$r->sistema.'|'.$r->numero => true]);
        $aplicados = $recibos->where('estado', 'aplicado');
        foreach ($aplicados as $r) {
            unset($anulados[$r->sistema.'|'.$r->numero]);
        }
        $porContribuyente = $aplicados->groupBy('contribuyente_id');
        $ids = $porContribuyente->keys()->merge($recibos->where('estado', 'anulado')->pluck('contribuyente_id'))->unique();

        $n = 0;
        foreach (DB::table('contribuyentes')->whereIn('id', $ids)->get() as $c) {
            $lista = [];
            foreach ([['ultimo_recibo', 'fecha_ultimo_pago', 'monto_ultimo_pago'], ['recibo_anterior_1', 'fecha_anterior_1', 'monto_anterior_1'], ['recibo_anterior_2', 'fecha_anterior_2', 'monto_anterior_2']] as [$nr, $fe, $mo]) {
                if ($c->$nr && ! isset($anulados[$c->sistema.'|'.$c->$nr])) {
                    $lista[(string) $c->$nr] = ['numero' => $c->$nr, 'fecha' => (string) $c->$fe, 'monto' => $c->$mo, 'orden' => count($lista)];
                }
            }
            foreach ($porContribuyente[$c->id] ?? [] as $r) {
                // El registrado conserva su monto (así lo guardaba el sistema anterior)
                $lista[(string) $r->numero] ??= ['numero' => $r->numero, 'fecha' => (string) $r->fecha, 'monto' => $r->monto, 'orden' => 9];
            }
            // Más reciente primero; en la misma fecha se respeta el orden registrado
            usort($lista, fn ($a, $b) => [$b['fecha'], $a['orden'], $b['numero']] <=> [$a['fecha'], $b['orden'], $a['numero']]);
            $t = array_pad(array_slice($lista, 0, 3), 3, ['numero' => null, 'fecha' => null, 'monto' => null]);
            $nuevo = [
                'ultimo_recibo' => $t[0]['numero'], 'fecha_ultimo_pago' => $t[0]['fecha'], 'monto_ultimo_pago' => $t[0]['monto'],
                'recibo_anterior_1' => $t[1]['numero'], 'fecha_anterior_1' => $t[1]['fecha'], 'monto_anterior_1' => $t[1]['monto'],
                'recibo_anterior_2' => $t[2]['numero'], 'fecha_anterior_2' => $t[2]['fecha'], 'monto_anterior_2' => $t[2]['monto'],
            ];
            // Vacío, nulo y 0.00 cuentan como lo mismo (un espacio sin recibo)
            $norm = fn ($v) => $v === null || $v === '' || (is_numeric($v) && abs((float) $v) < 0.005) ? '' : (is_numeric($v) ? number_format((float) $v, 2, '.', '') : (string) $v);
            $cambia = collect($nuevo)->contains(fn ($v, $k) => $norm($v) !== $norm($c->$k));
            if ($cambia) {
                DB::table('contribuyentes')->where('id', $c->id)->update($nuevo);
                $n++;
            }
        }

        return $n;
    }

    /** Vista previa: ejecuta la actualización dentro de una transacción que se deshace y devuelve lo que cambiaría. */
    public function diferencias(): array
    {
        $cl = fn ($i) => trim($i->zona.$i->sector.$i->manzana.$i->lote);
        $ai = DB::table('inmuebles')->get()->keyBy('id');
        $ac = DB::table('contribuyentes')->get()->keyBy('id');
        DB::beginTransaction();
        try {
            $this->actualizar();
            $ni = DB::table('inmuebles')->get()->keyBy('id');
            $nc = DB::table('contribuyentes')->get()->keyBy('id');
        } finally {
            DB::rollBack();
        }
        $codigos = $ac->mapWithKeys(fn ($c) => [$c->id => $c->codigo.' '.$c->nombre]);

        $inmuebles = [];
        foreach ($ni as $id => $x) {
            $a = $ai[$id];
            if (abs($a->saldo_actual - $x->saldo_actual) >= 0.005 || abs($a->saldo_anterior - $x->saldo_anterior) >= 0.005) {
                $inmuebles[] = [$x->sistema, $cl($x), $codigos[$x->contribuyente_id] ?? '', $x->activo ? 'Activo' : 'Inactivo', $x->ultimo_recibo, $x->fecha_ultimo_pago,
                    (float) $a->saldo_actual, (float) $a->saldo_anterior, (float) $x->saldo_actual, (float) $x->saldo_anterior,
                    round($x->saldo_actual + $x->saldo_anterior - $a->saldo_actual - $a->saldo_anterior, 2)];
            }
        }
        $contribuyentes = [];
        foreach ($nc as $id => $x) {
            $a = $ac[$id];
            $f = fn ($c) => trim($c->ultimo_recibo.' '.$c->fecha_ultimo_pago.' | '.$c->recibo_anterior_1.' '.$c->fecha_anterior_1.' | '.$c->recibo_anterior_2.' '.$c->fecha_anterior_2);
            if ($f($a) !== $f($x) || (string) $a->monto_ultimo_pago !== (string) $x->monto_ultimo_pago) {
                $contribuyentes[] = [$x->sistema, $x->codigo, $x->nombre, $a->ultimo_recibo != $x->ultimo_recibo ? 'Cambia el último recibo' : 'Cambian los anteriores',
                    $a->ultimo_recibo, $a->fecha_ultimo_pago, $a->recibo_anterior_1, $a->fecha_anterior_1, $a->recibo_anterior_2, $a->fecha_anterior_2,
                    $x->ultimo_recibo, $x->fecha_ultimo_pago, $x->recibo_anterior_1, $x->fecha_anterior_1, $x->recibo_anterior_2, $x->fecha_anterior_2];
            }
        }

        return ['inmuebles' => $inmuebles, 'contribuyentes' => $contribuyentes];
    }

    /** Guarda la vista previa en un Excel con una hoja por tipo de cambio. */
    public function excelDiferencias(string $archivo): array
    {
        $d = $this->diferencias();
        $libro = new Spreadsheet;
        $hojas = [
            'Saldos inmuebles-empresas' => [['Sistema', 'Código', 'Contribuyente', 'Estado', 'Último recibo', 'Fecha último pago', 'Saldo año (antes)', 'Saldo anteriores (antes)', 'Saldo año (nuevo)', 'Saldo anteriores (nuevo)', 'Diferencia total'], $d['inmuebles']],
            'Últimos recibos contribuyentes' => [['Sistema', 'Cta. Cte.', 'Nombre', 'Cambio', 'Último (antes)', 'Fecha', 'Anterior 1 (antes)', 'Fecha', 'Anterior 2 (antes)', 'Fecha', 'Último (nuevo)', 'Fecha', 'Anterior 1 (nuevo)', 'Fecha', 'Anterior 2 (nuevo)', 'Fecha'], $d['contribuyentes']],
        ];
        $i = 0;
        foreach ($hojas as $titulo => [$cab, $filas]) {
            $h = $i++ ? $libro->createSheet() : $libro->getActiveSheet();
            $h->setTitle($titulo);
            $h->fromArray($cab, null, 'A1');
            $h->fromArray($filas ?: [['Sin cambios']], null, 'A2', true);
            $h->getStyle('1:1')->getFont()->setBold(true);
            $h->freezePane('A2');
            $h->setAutoFilter($h->calculateWorksheetDimension());
            foreach (range(1, count($cab)) as $c) {
                $h->getColumnDimensionByColumn($c)->setAutoSize(true);
            }
        }
        $libro->setActiveSheetIndex(0);
        (new Xlsx($libro))->save($archivo);

        return ['inmuebles' => count($d['inmuebles']), 'contribuyentes' => count($d['contribuyentes'])];
    }
}
