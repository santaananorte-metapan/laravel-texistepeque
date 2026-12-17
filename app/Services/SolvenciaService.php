<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Contribuyente;
use App\Models\Recibo;
use App\Models\Solvencia;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Reglas para emitir solvencias y constancias.
 * - Solvente: no tiene cargos pendientes de meses anteriores al de la emisión (los del mes en curso se pueden pagar todavía).
 * - Vencimiento: fecha del último pago + 30 días (tasas), 60 (impuestos y tasas) o 90 (impuestos), como la plantilla de la alcaldía;
 *   si con esa regla ya estaría vencida, se cuenta desde la fecha de emisión.
 * - Constancia de "no figura como contribuyente": no se emite si el DUI ya está registrado en Inmuebles o Empresas.
 */
class SolvenciaService
{
    /** Situación del contribuyente a la fecha de emisión. */
    public function estado(Contribuyente $c, ?Carbon $fecha = null): array
    {
        $fecha = ($fecha ?? today())->copy()->startOfDay();
        $mesActual = $fecha->copy()->startOfMonth();
        $resumen = fn (bool $vencido) => Cargo::where('contribuyente_id', $c->id)->where('estado', 'pendiente')
            ->where('fecha_tributo', $vencido ? '<' : '>=', $mesActual->toDateString())
            ->selectRaw('count(*) n, sum(monto_actual + monto_mora + fiestas) monto, min(fecha_tributo) desde')->toBase()->first();
        $vencidos = ($v = $resumen(true)) && $v->n ? $v : null;
        $delMes = ($d = $resumen(false)) && $d->n ? $d : null;

        $ultimoRecibo = Recibo::where('contribuyente_id', $c->id)->where('estado', 'aplicado')->max('fecha');
        $ultimoPago = collect([$ultimoRecibo, $c->fecha_ultimo_pago?->toDateString()])->filter()->max();

        return [
            'solvente' => ! $vencidos,
            'vencidos' => $vencidos ? ['cargos' => (int) $vencidos->n, 'monto' => round((float) $vencidos->monto, 2), 'desde' => Carbon::parse($vencidos->desde)] : null,
            'del_mes' => $delMes ? ['cargos' => (int) $delMes->n, 'monto' => round((float) $delMes->monto, 2)] : null,
            'ultimo_pago' => $ultimoPago ? Carbon::parse($ultimoPago) : null,
        ];
    }

    public function vencimiento(?Carbon $ultimoPago, Carbon $emision, string $obligacion): Carbon
    {
        $dias = (int) (config('texis.solvencia.dias')[$obligacion] ?? 30);
        $vence = ($ultimoPago ?? $emision)->copy()->addDays($dias);

        return $vence->lt($emision) ? $emision->copy()->addDays($dias) : $vence;
    }

    /** Siguiente número de la serie del tipo en el año (se llama dentro de la transacción de guardado). */
    public function siguienteNumero(string $tipo, int $anio): int
    {
        $ultimo = Solvencia::where('tipo', $tipo)->where('anio', $anio)->lockForUpdate()->max('numero');
        $inicial = (int) (config('texis.solvencia.inicial')[$tipo] ?? 1);

        return $ultimo ? $ultimo + 1 : max(1, $inicial);
    }

    /** Contribuyentes (de los dos módulos) con el mismo DUI. */
    public function registradosConDui(?string $dui)
    {
        $d = preg_replace('/\D/', '', (string) $dui);
        if (strlen(ltrim($d, '0')) < 6) {
            return collect();
        }

        return Contribuyente::query()->whereNotNull('dui')
            ->whereRaw("replace(replace(replace(dui, '-', ''), ' ', ''), '.', '') = ?", [$d])
            ->get(['id', 'sistema', 'codigo', 'nombre']);
    }

    /** Datos que completan una solvencia o constancia nueva. Lanza RuntimeException si no se puede emitir. */
    public function preparar(array $a): array
    {
        $fecha = today();
        $a['fecha'] = $fecha->toDateString();
        $a['anio'] = $fecha->year;

        if ($a['tipo'] === Solvencia::SOLVENCIA) {
            $c = Contribuyente::findOrFail($a['contribuyente_id'] ?? 0);
            $e = $this->estado($c, $fecha);
            if (! $e['solvente']) {
                $v = $e['vencidos'];
                throw new RuntimeException("{$c->codigo} {$c->nombre} no está solvente: debe {$v['cargos']} cargos desde "
                    .$v['desde']->format('m/Y').' por $'.number_format($v['monto'], 2).' (sin intereses ni multa). Cobre primero en Cobros.');
            }
            $a['obligacion'] ??= 'tasas';
            $a = array_merge($a, [
                'sistema' => $c->sistema, 'codigo' => $c->codigo, 'nombre' => $c->nombre, 'dui' => $c->dui, 'direccion' => $c->direccion,
                'fecha_ultimo_pago' => $e['ultimo_pago']?->toDateString(),
                'fecha_expiracion' => $this->vencimiento($e['ultimo_pago'], $fecha, $a['obligacion'])->toDateString(),
            ]);
            $a['motivo'] = $a['matricula'] = null;
        } else {
            if (blank($a['nombre'] ?? null)) {
                throw new RuntimeException('Escriba el nombre de la persona.');
            }
            $reg = $this->registradosConDui($a['dui'] ?? null);
            if ($reg->isNotEmpty()) {
                throw new RuntimeException('El DUI ya está registrado como contribuyente: '
                    .$reg->map(fn ($c) => $c->codigo.' '.$c->nombre.' ('.($c->sistema === 'E' ? 'Empresas' : 'Inmuebles').')')->implode(', ')
                    .'. Emita una solvencia en su lugar.');
            }
            $a['motivo'] ??= 'no_inscrito';
            $a['contribuyente_id'] = $a['obligacion'] = $a['fecha_ultimo_pago'] = null;
            $a['fecha_expiracion'] = $fecha->copy()->addDays((int) config('texis.solvencia.dias.tasas', 30))->toDateString();
            $a['sistema'] = session('sistema', 'I');
        }

        $a['numero'] = $this->siguienteNumero($a['tipo'], $a['anio']);
        $a['user_id'] = auth()->id();
        $a['estado'] = 'emitida';

        return $a;
    }
}
