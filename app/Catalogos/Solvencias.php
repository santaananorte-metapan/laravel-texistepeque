<?php

namespace App\Catalogos;

use App\Models\Contribuyente;
use App\Models\Solvencia;
use App\Services\SolvenciaService;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Solvencias municipales y constancias: emisión e impresión, y la bitácora de lo emitido (reemplaza la plantilla de Excel,
 * su bitácora REPSOLVENCIAS y la constancia FACTP600 del sistema anterior). Una solvencia solo se emite si el contribuyente
 * no tiene cargos vencidos; los datos salen de su cuenta corriente.
 */
class Solvencias extends Catalogo
{
    public string $titulo = 'Solvencias y constancias';
    public string $singular = 'solvencia';
    public bool $femenino = true;
    public string|array $permiso = 'solvencias';
    public string $modelo = Solvencia::class;
    public array $buscar = ['numero', 'codigo', 'nombre', 'dui', 'solicitante'];
    public array $ordenInicial = ['id', 'desc'];
    public string $tamanoModal = 'modal-lg';
    public ?string $script = 'backend.solvencias.js';
    public ?string $descripcion = 'La solvencia se emite solo si el contribuyente no tiene cargos pendientes de meses anteriores. '
        .'Vence 30 días después del último pago (tasas), 60 (impuestos y tasas) o 90 (impuestos). '
        .'La constancia es para quien no figura como contribuyente: no se emite si su DUI ya está registrado.';

    public function etiquetaBotonNuevo(): string
    {
        return 'Emitir solvencia o constancia';
    }

    public function campos(): array
    {
        return [
            ['name' => 'tipo', 'label' => 'Documento', 'type' => 'select', 'required' => true, 'col' => 6, 'options' => Solvencia::TIPOS, 'default' => Solvencia::SOLVENCIA],
            ['name' => 'obligacion', 'label' => 'Obligación tributaria', 'type' => 'select', 'col' => 6, 'options' => Solvencia::OBLIGACIONES,
                'default' => Sistema::esEmpresas() ? 'ambos' : 'tasas'],
            self::campoContribuyente('contribuyente_id', 'Contribuyente (N° de expediente / Cta. Cte.)', false, 12),
            ['name' => 'estado_info', 'label' => 'Situación', 'type' => 'info', 'col' => 12, 'noGuardar' => true],
            ['name' => 'motivo', 'label' => 'Motivo', 'type' => 'select', 'col' => 6, 'options' => Solvencia::MOTIVOS, 'default' => 'no_inscrito'],
            ['name' => 'matricula', 'label' => 'Matrícula CNR del inmueble', 'col' => 6, 'placeholder' => 'Ej.: 20316060-00000'],
            ['name' => 'nombre', 'label' => 'Nombre (APELLIDOS, NOMBRES)', 'col' => 8, 'mayus' => true],
            ['name' => 'dui', 'label' => 'DUI', 'col' => 4, 'placeholder' => '00000000-0'],
            ['name' => 'direccion', 'label' => 'Dirección', 'col' => 12, 'mayus' => true],
            ['name' => 'solicitante', 'label' => 'Solicitante (quien la pide)', 'col' => 8, 'required' => true, 'mayus' => true],
            ['name' => 'solicitante_dui', 'label' => 'DUI del solicitante', 'col' => 4, 'required' => true],
            ['name' => 'observacion', 'label' => 'Observación', 'col' => 12],
        ];
    }

    public function reglas(?int $id): array
    {
        return [
            'tipo' => ['in:'.implode(',', array_keys(Solvencia::TIPOS))],
            'obligacion' => ['nullable', 'in:'.implode(',', array_keys(Solvencia::OBLIGACIONES))],
            'motivo' => ['nullable', 'in:'.implode(',', array_keys(Solvencia::MOTIVOS))],
            'contribuyente_id' => ['required_if:tipo,'.Solvencia::SOLVENCIA],
        ];
    }

    public function puedeEditar(Model $r): bool
    {
        return false;
    }

    public function puedeBorrar(Model $r): bool
    {
        return false;
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        unset($a['estado_info']);

        return app(SolvenciaService::class)->preparar($a);
    }

    public function respuestaGuardar(Model $r, bool $nuevo): array
    {
        return ['abrir' => route('pdf.solvencia', $r), 'mensaje' => $r->folio.' emitida'];
    }

    /** Situación del contribuyente elegido, para mostrarla en el formulario antes de emitir. */
    public function dato(string $clave, array $datos): array
    {
        abort_unless($clave === 'estado', 404);
        $c = Contribuyente::delSistema()->findOrFail((int) ($datos['contribuyente_id'] ?? 0));
        $s = app(SolvenciaService::class);
        $e = $s->estado($c);
        $obligacion = array_key_exists($datos['obligacion'] ?? '', Solvencia::OBLIGACIONES) ? $datos['obligacion'] : 'tasas';

        return [
            'solvente' => $e['solvente'],
            'texto' => $e['solvente']
                ? 'Al día. Último pago: '.($e['ultimo_pago']?->format('d/m/Y') ?? 'sin registro')
                    .'. Vence el '.$s->vencimiento($e['ultimo_pago'], today(), $obligacion)->format('d/m/Y').'.'
                    .($e['del_mes'] ? ' Tiene '.$e['del_mes']['cargos'].' cargos del mes en curso por $'.number_format($e['del_mes']['monto'], 2).', que aún puede pagar.' : '')
                : 'NO ESTÁ SOLVENTE: debe '.$e['vencidos']['cargos'].' cargos desde '.$e['vencidos']['desde']->format('m/Y')
                    .' por $'.number_format($e['vencidos']['monto'], 2).' (sin intereses ni multa). Cobre primero en Cobros.',
        ];
    }

    public function consulta(array $filtros = []): Builder
    {
        return Solvencia::with('usuario:id,name')
            ->when($filtros['desde'] ?? null, fn ($q, $v) => $q->where('fecha', '>=', $v))
            ->when($filtros['hasta'] ?? null, fn ($q, $v) => $q->where('fecha', '<=', $v))
            ->when($filtros['tipo'] ?? null, fn ($q, $v) => $q->where('tipo', $v))
            ->when($filtros['estado'] ?? null, fn ($q, $v) => $q->where('estado', $v));
    }

    public function filtros(): array
    {
        return [
            ['name' => 'desde', 'label' => 'Desde', 'type' => 'date', 'col' => 2],
            ['name' => 'hasta', 'label' => 'Hasta', 'type' => 'date', 'col' => 2],
            ['name' => 'tipo', 'label' => 'Documento', 'type' => 'select', 'placeholder' => 'Todos', 'col' => 3, 'options' => [Solvencia::SOLVENCIA => 'Solvencias', Solvencia::CONSTANCIA => 'Constancias']],
            ['name' => 'estado', 'label' => 'Estado', 'type' => 'select', 'placeholder' => 'Todos', 'col' => 2, 'options' => ['emitida' => 'Emitida', 'anulada' => 'Anulada']],
        ];
    }

    public function resumen(Builder $q): ?string
    {
        $q = (clone $q)->reorder()->where('estado', 'emitida');

        return (clone $q)->where('tipo', Solvencia::SOLVENCIA)->count().' solvencias y '
            .(clone $q)->where('tipo', Solvencia::CONSTANCIA)->count().' constancias emitidas';
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Número', 'valor' => fn ($r) => $r->folio, 'orden' => 'id'],
            ['titulo' => 'Fecha', 'valor' => fn ($r) => self::fecha($r->fecha), 'orden' => 'fecha'],
            ['titulo' => 'Cta. Cte.', 'html' => fn ($r) => $r->contribuyente_id
                ? '<a href="'.route('admin.ficha.contribuyente', $r->contribuyente_id).'">'.e($r->codigo).'</a> <small class="text-muted">'.($r->sistema === Sistema::EMPRESAS ? 'Empresas' : 'Inmuebles').'</small>'
                : '<span class="text-muted">No inscrito</span>'],
            ['titulo' => 'Nombre', 'valor' => fn ($r) => $r->nombre, 'orden' => 'nombre'],
            ['titulo' => 'Obligación', 'valor' => fn ($r) => $r->obligacion_texto ?? Solvencia::MOTIVOS[$r->motivo] ?? ''],
            ['titulo' => 'Último pago', 'valor' => fn ($r) => self::fecha($r->fecha_ultimo_pago)],
            ['titulo' => 'Vence', 'valor' => fn ($r) => self::fecha($r->fecha_expiracion)],
            ['titulo' => 'Solicitante', 'valor' => fn ($r) => $r->solicitante],
            ['titulo' => 'Emitió', 'valor' => fn ($r) => $r->usuario?->name],
            ['titulo' => 'Estado', 'html' => fn ($r) => self::badge(ucfirst($r->estado), $r->estado === 'anulada' ? 'danger' : 'success')],
        ];
    }

    public function acciones(): array
    {
        return [
            ['clave' => 'pdf', 'titulo' => 'Imprimir', 'icono' => 'fas fa-print', 'clase' => 'btn-info', 'nuevaPestana' => true, 'url' => fn ($r) => route('pdf.solvencia', $r)],
            [
                'clave' => 'anular', 'titulo' => 'Anular', 'icono' => 'fas fa-ban', 'clase' => 'btn-danger',
                'visible' => fn ($r) => $r->estado === 'emitida',
                'confirmar' => 'El documento queda anulado en la bitácora; su número no se vuelve a usar.',
                'campos' => [['name' => 'motivo_anulacion', 'label' => 'Motivo de la anulación', 'required' => true, 'col' => 12]],
                'ejecutar' => function ($r, $d) {
                    if ($r->estado !== 'emitida') {
                        throw new RuntimeException('Ya está anulada.');
                    }
                    $r->update(['estado' => 'anulada', 'motivo_anulacion' => $d['motivo_anulacion']]);

                    return $r->folio.' anulada';
                },
            ],
        ];
    }
}
