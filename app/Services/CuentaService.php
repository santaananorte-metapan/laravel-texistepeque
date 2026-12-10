<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Models\Parametro;
use App\Models\Recibo;
use App\Support\Sistema;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Abonos al contribuyente (recibo de pago), anulación y cargos varios. */
class CuentaService
{
    public function __construct(protected CalculadoraCuenta $calculadora) {}

    /** Cargos pendientes de un contribuyente; opcionalmente de un inmueble/empresa y hasta un mes. */
    public function pendientes(Contribuyente $c, ?int $inmuebleId = null, ?CarbonInterface $hasta = null): Collection
    {
        return Cargo::with(['tributo', 'inmueble'])
            ->where('contribuyente_id', $c->id)->where('estado', 'pendiente')
            ->when($inmuebleId, fn (Builder $q) => $q->where('inmueble_id', $inmuebleId))
            ->when($hasta, fn (Builder $q) => $q->where('fecha_tributo', '<=', Carbon::parse($hasta)->endOfMonth()->toDateString()))
            ->orderBy('fecha_tributo')->orderBy('tributo_id')->get();
    }

    public function calcular(Contribuyente $c, ?int $inmuebleId, ?CarbonInterface $hasta, ?CarbonInterface $fechaPago): array
    {
        return $this->calculadora->calcular($this->pendientes($c, $inmuebleId, $hasta), Parametro::de($c->sistema), $fechaPago);
    }

    /**
     * Inmuebles y empresas comparten un solo talonario (en FoxPro el número se digita en la misma pantalla para los dos
     * y en el historial las series van intercaladas): el siguiente es el número del último recibo emitido en cualquiera de los dos + 1.
     * No se usa el máximo porque el historial trae series de talonarios viejos (p. ej. 822017–907500 en 2025) y números
     * fuera de serie (166556, 111207359) que harían saltar la numeración.
     */
    public static function siguienteRecibo(): int
    {
        return (int) Recibo::where('numero', '<', 1000000)->orderByDesc('fecha')->orderByDesc('numero')->value('numero') + 1;
    }

    /** Registra el pago de los cargos pendientes seleccionados y devuelve el recibo. */
    public function abonar(Contribuyente $c, ?int $inmuebleId, ?CarbonInterface $hasta, CarbonInterface $fechaPago, ?int $numero = null, ?string $observacion = null): Recibo
    {
        return DB::transaction(function () use ($c, $inmuebleId, $hasta, $fechaPago, $numero, $observacion) {
            Contribuyente::whereKey($c->id)->lockForUpdate()->first();
            $calc = $this->calcular($c, $inmuebleId, $hasta, $fechaPago);
            if (! $calc['lineas']) {
                throw new RuntimeException('No hay cargos pendientes para cobrar en la selección.');
            }
            $numero ??= self::siguienteRecibo();
            $existe = Recibo::where('numero', $numero)->where('estado', 'aplicado')->value('sistema');
            if ($existe) {
                throw new RuntimeException("El recibo No. {$numero} ya existe en ".mb_strtolower(Sistema::nombre($existe)).'.');
            }

            $recibo = Recibo::create([
                'sistema' => $c->sistema, 'numero' => $numero, 'contribuyente_id' => $c->id, 'fecha' => $fechaPago->toDateString(),
                'monto' => $calc['monto'], 'fiestas' => $calc['fiestas'], 'interes' => $calc['interes'], 'multa' => $calc['multa'],
                'tasa_interes' => $calc['tasa'], 'total' => $calc['total'], 'estado' => 'aplicado', 'origen' => 'web', 'user_id' => auth()->id(), 'observacion' => $observacion,
            ]);

            foreach ($calc['lineas'] as $i => $l) {
                $l['cargo']->update([
                    'estado' => 'pagado', 'recibo_id' => $recibo->id, 'fecha' => $fechaPago->toDateString(),
                    'interes' => $l['interes'],
                    // El mínimo de multa se suma a la primera línea, como lo guardaba el sistema anterior
                    'multa' => $l['multa'] + ($i === 0 ? $calc['ajuste_multa'] : 0),
                ]);
            }

            $this->registrarUltimoPago($c, $recibo, collect($calc['lineas'])->pluck('cargo.inmueble_id')->filter()->unique());

            return $recibo;
        });
    }

    /** Último pago y los dos anteriores del contribuyente (CONURP/COREC1/COREC2) y del inmueble (PRNURP). */
    protected function registrarUltimoPago(Contribuyente $c, Recibo $r, Collection $inmuebles): void
    {
        $c->update([
            'recibo_anterior_2' => $c->recibo_anterior_1, 'fecha_anterior_2' => $c->fecha_anterior_1, 'monto_anterior_2' => $c->monto_anterior_1,
            'recibo_anterior_1' => $c->ultimo_recibo, 'fecha_anterior_1' => $c->fecha_ultimo_pago, 'monto_anterior_1' => $c->monto_ultimo_pago,
            // Como el sistema anterior (CONMUP): monto pagado sin fiestas, intereses ni multa
            'ultimo_recibo' => $r->numero, 'fecha_ultimo_pago' => $r->fecha, 'monto_ultimo_pago' => $r->monto,
        ]);
        foreach ($inmuebles as $id) {
            $monto = $r->cargos()->where('inmueble_id', $id)->get()->sum(fn ($x) => $x->monto + $x->fiestas + $x->interes + $x->multa);
            Inmueble::whereKey($id)->update(['ultimo_recibo' => $r->numero, 'fecha_ultimo_pago' => $r->fecha, 'monto_ultimo_pago' => round($monto, 2)]);
        }
    }

    /** Anula un recibo: sus cargos vuelven a quedar pendientes. */
    public function anular(Recibo $r, string $motivo): void
    {
        if ($r->estado === 'anulado') {
            throw new RuntimeException('El recibo ya está anulado.');
        }
        DB::transaction(function () use ($r, $motivo) {
            $detalle = $r->cargos()->get(['id', 'interes', 'multa', 'fecha'])
                ->map(fn ($c) => ['id' => $c->id, 'interes' => (float) $c->interes, 'multa' => (float) $c->multa, 'fecha' => $c->fecha?->toDateString()])->all();
            $r->cargos()->update(['estado' => 'pendiente', 'recibo_id' => null, 'interes' => 0, 'multa' => 0]);
            $r->update([
                'estado' => 'anulado', 'detalle_anulado' => $detalle,
                'observacion' => trim(($r->observacion ? $r->observacion.' | ' : '').'ANULADO: '.$motivo),
            ]);
            app(SaldosService::class)->actualizar($r->sistema, $r->contribuyente_id);
        });
    }

    /** PROCESOS DIARIOS → Reversión de recibo anulado: el recibo vuelve a aplicarse con los mismos cargos, interés y multa. */
    public function revertirAnulacion(Recibo $r, string $motivo): void
    {
        if ($r->estado !== 'anulado') {
            throw new RuntimeException('El recibo no está anulado.');
        }
        if (! $r->detalle_anulado) {
            throw new RuntimeException('Este recibo se anuló antes de que se guardara su detalle (o en el sistema anterior): no se puede revertir.');
        }
        DB::transaction(function () use ($r, $motivo) {
            $ids = array_column($r->detalle_anulado, 'id');
            $cargos = Cargo::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            $ocupados = $cargos->filter(fn ($c) => $c->estado !== 'pendiente');
            if ($cargos->count() !== count($ids) || $ocupados->isNotEmpty()) {
                throw new RuntimeException('Algunos cargos del recibo ya se pagaron con otro recibo o se anularon: no se puede revertir.');
            }
            $otro = Recibo::where('numero', $r->numero)->where('estado', 'aplicado')->whereKeyNot($r->id)->value('sistema');
            if ($otro) {
                throw new RuntimeException("El número de recibo {$r->numero} ya se usó en otro recibo aplicado de ".mb_strtolower(Sistema::nombre($otro)).'.');
            }
            foreach ($r->detalle_anulado as $d) {
                $cargos[$d['id']]->update(['estado' => 'pagado', 'recibo_id' => $r->id, 'interes' => $d['interes'], 'multa' => $d['multa'], 'fecha' => $d['fecha'] ?? $r->fecha]);
            }
            $r->update(['estado' => 'aplicado', 'detalle_anulado' => null, 'observacion' => trim($r->observacion.' | REVERTIDA LA ANULACIÓN: '.$motivo)]);
            app(SaldosService::class)->actualizar($r->sistema, $r->contribuyente_id);
        });
    }
}
