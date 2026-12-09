<?php

namespace App\Catalogos;

use App\Models\Cargo;
use App\Models\CodigoEmpresa;
use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Services\ImpuestoService;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Registro de empresas: mantenimiento de empresas (EMPRESAS.EXE → Maestros → Empresas).
 * Es el mismo registro que factura: lo que se cambia aquí se ve en facturación de Empresas.
 */
class Empresas extends Catalogo
{
    public const SISTEMA = Sistema::EMPRESAS;

    public string $titulo = 'Empresas';
    public string $singular = 'empresa';
    public bool $femenino = true;
    public string|array $permiso = 'registro.empresas';
    public string $modelo = Inmueble::class;
    public array $buscar = ['sector', 'nombre', 'direccion', 'giro', 'nit', 'contribuyente.nombre', 'contribuyente.codigo'];
    public array $ordenInicial = ['clave_orden', 'asc'];
    public string $tamanoModal = 'modal-xl';

    public const SN = ['S' => 'Sí', 'N' => 'No'];

    public function parametros(): array
    {
        return ['propietario'];
    }

    /** Campos de la empresa en el orden de la pantalla del sistema anterior. */
    protected function camposEmpresa(): array
    {
        $zonas = fn () => CodigoEmpresa::opciones('zona', 'U') + collect(CodigoEmpresa::opciones('zona', 'R'))->mapWithKeys(fn ($v, $k) => ['R'.$k => 'Rural '.$v])->all();

        return [
            ['type' => 'seccion', 'name' => 's1', 'label' => 'Datos de la empresa'],
            ['name' => 'codigo_empresa', 'label' => 'Código de empresa', 'col' => 3, 'noGuardar' => true, 'solo' => 'crear', 'placeholder' => 'Automático (correlativo)', 'help' => 'Vacío: siguiente número de la serie.'],
            ['name' => 'clave_info', 'label' => 'Código de empresa', 'type' => 'info', 'col' => 3, 'solo' => 'editar', 'valor' => fn ($r) => $r->clave],
            ['name' => 'urbano_rural', 'label' => 'Área', 'type' => 'select', 'col' => 3, 'options' => CodigoEmpresa::AREAS, 'default' => 'U', 'required' => true],
            ['name' => 'nit', 'label' => 'N.I.T.', 'col' => 3],
            ['name' => 'matricula', 'label' => 'Matrícula de empresa', 'col' => 3],
            ['name' => 'nombre', 'label' => 'Nombre de la empresa', 'col' => 6, 'mayus' => true, 'required' => true],
            ['name' => 'direccion', 'label' => 'Dirección', 'col' => 6, 'mayus' => true],
            ['name' => 'zona_empresa', 'label' => 'Zona', 'type' => 'select', 'col' => 4, 'options' => $zonas, 'validarOpciones' => false, 'placeholder' => '—'],
            ['name' => 'telefono', 'label' => 'Teléfono', 'col' => 2],
            ['name' => 'lleva_contabilidad', 'label' => 'Lleva contabilidad', 'type' => 'select', 'col' => 2, 'options' => self::SN, 'placeholder' => '—'],
            ['name' => 'registro_iva', 'label' => 'Registro I.V.A.', 'col' => 2],
            ['name' => 'activo', 'label' => 'Activa', 'type' => 'toggle', 'default' => true, 'col' => 2],
        ];
    }

    protected function camposPropietario(): array
    {
        return [
            ['type' => 'seccion', 'name' => 's2', 'label' => 'Propietario'],
            self::campoContribuyente('contribuyente_id', 'Propietario (Cta. Cte.)', true, 6),
            ['name' => 'representante_legal', 'label' => 'Representante legal (APELLIDO, NOMBRE)', 'col' => 6, 'mayus' => true],
        ];
    }

    protected function camposResto(): array
    {
        return [
            ['name' => 'propietario_inmueble', 'label' => 'Propietario del inmueble', 'col' => 6, 'mayus' => true],
            ['name' => 'codigo_catastral', 'label' => 'Código catastral (hoja-parcela)', 'col' => 6],
            ['name' => 'auditor', 'label' => 'Nombre del auditor', 'col' => 6, 'mayus' => true],
            ['name' => 'telefono_auditor', 'label' => 'Teléfono del auditor', 'col' => 6],
            ['type' => 'seccion', 'name' => 's3', 'label' => 'Datos de actividad económica'],
            ['name' => 'actividad_general', 'label' => 'Act. económica general', 'type' => 'select', 'col' => 4, 'options' => fn () => CodigoEmpresa::opciones('actividad', 'U', true), 'validarOpciones' => false, 'placeholder' => '—'],
            ['name' => 'actividad_especifica', 'label' => 'Act. económica específica', 'type' => 'select', 'col' => 4, 'options' => fn () => CodigoEmpresa::opciones('actividad', 'U'), 'validarOpciones' => false, 'placeholder' => '—'],
            ['name' => 'giro', 'label' => 'Giro del negocio', 'col' => 4, 'mayus' => true],
            ['name' => 'observaciones', 'label' => 'Observaciones', 'type' => 'textarea', 'col' => 12, 'mayus' => true],
        ];
    }

    public function campos(): array
    {
        return array_merge($this->camposEmpresa(), $this->camposPropietario(), $this->camposResto());
    }

    public function reglas(?int $id): array
    {
        return ['codigo_empresa' => ['nullable', 'regex:/^\d{5}\/\d{2}$/']];
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        $a['sistema'] = Sistema::EMPRESAS;
        if (! Contribuyente::delSistema(Sistema::EMPRESAS)->whereKey($a['contribuyente_id'] ?? 0)->exists()) {
            throw new \RuntimeException('Elija un propietario del registro de empresas.');
        }
        if (! $r) {
            $a += $this->codigoNuevo(request('codigo_empresa'), $a['urbano_rural'] ?? 'U');
            $a['mes_alta'] = now()->format('m');
            $a['anio_alta'] = now()->format('Y');
        }
        if (isset($a['zona_empresa']) && str_starts_with((string) $a['zona_empresa'], 'R')) {
            $a['zona_empresa'] = substr($a['zona_empresa'], 1);
        }

        return $a;
    }

    /** Zona/sector/manzana del código escrito, o el correlativo; no se permite repetir un código. */
    protected function codigoNuevo(?string $codigo, string $area): array
    {
        if ($codigo) {
            $c = ['zona' => substr($codigo, 0, 2), 'sector' => substr($codigo, 2, 3), 'manzana' => substr($codigo, 5), 'lote' => ''];
        } else {
            $c = app(ImpuestoService::class)->siguienteCodigo($area);
            unset($c['clave']);
        }
        $existe = Inmueble::where('sistema', Sistema::EMPRESAS)->where('zona', $c['zona'])->where('sector', $c['sector'])->where('manzana', $c['manzana'])->exists();
        if ($existe) {
            throw new \RuntimeException('El código de empresa '.$c['zona'].$c['sector'].$c['manzana'].' ya está asignado.');
        }

        return $c;
    }

    public function consulta(array $filtros = []): Builder
    {
        return Inmueble::where('inmuebles.sistema', Sistema::EMPRESAS)->with('contribuyente:id,codigo,nombre')
            ->select('inmuebles.*')->selectRaw('concat(zona, sector, manzana, lote) as clave_orden')
            ->when($this->params['propietario'] ?? null, fn ($q, $v) => $q->where('contribuyente_id', $v))
            ->when($filtros['area'] ?? null, fn ($q, $v) => $q->where('urbano_rural', $v))
            ->when($filtros['actividad'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('actividad_general', $v)->orWhere('actividad_especifica', $v)))
            ->when(($filtros['estado'] ?? '') === 'activas', fn ($q) => $q->where('activo', true))
            ->when(($filtros['estado'] ?? '') === 'inactivas', fn ($q) => $q->where('activo', false));
    }

    public function filtros(): array
    {
        return [
            ['name' => 'area', 'label' => 'Área', 'type' => 'select', 'placeholder' => 'Urbano y rural', 'col' => 2, 'options' => CodigoEmpresa::AREAS],
            ['name' => 'actividad', 'label' => 'Actividad económica', 'type' => 'select', 'placeholder' => 'Todas', 'col' => 4, 'options' => fn () => CodigoEmpresa::opciones('actividad', 'U')],
            ['name' => 'estado', 'label' => 'Estado', 'type' => 'select', 'placeholder' => 'Todas', 'col' => 2, 'options' => ['activas' => 'Activas', 'inactivas' => 'Dadas de baja']],
        ];
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Código', 'html' => fn ($r) => '<a href="'.route('admin.ficha.inmueble', $r).'">'.e($r->clave).'</a>', 'orden' => 'clave_orden'],
            ['titulo' => 'Empresa', 'valor' => fn ($r) => $r->nombre, 'orden' => 'nombre'],
            ['titulo' => 'Propietario', 'valor' => fn ($r) => trim($r->contribuyente?->codigo.' '.$r->contribuyente?->nombre)],
            ['titulo' => 'Dirección', 'valor' => fn ($r) => $r->direccion],
            ['titulo' => 'Giro', 'valor' => fn ($r) => $r->giro],
            ['titulo' => 'Área', 'valor' => fn ($r) => CodigoEmpresa::AREAS[$r->urbano_rural] ?? ''],
            ['titulo' => 'Estado', 'html' => fn ($r) => $r->activo ? self::badge('Activa', 'success') : self::badge('De baja', 'danger')],
        ];
    }

    public function respuestaGuardar(Model $r, bool $nuevo): array
    {
        return $nuevo ? ['ir' => route('admin.ficha.inmueble', $r)] : [];
    }

    /** Se elimina solo si nunca tuvo cargos ni pagos; si tiene historial se da de baja. */
    public function puedeBorrar(Model $r): bool
    {
        return ! Cargo::where('inmueble_id', $r->id)->exists();
    }

    public function cabecera(): array
    {
        return [[
            'clave' => 'fichas', 'titulo' => 'Fichas por lote', 'icono' => 'fas fa-print', 'clase' => 'btn-outline-secondary',
            'campos' => [
                ['name' => 'desde', 'label' => 'Desde el código', 'required' => true, 'col' => 6, 'placeholder' => '00001/00'],
                ['name' => 'hasta', 'label' => 'Hasta el código', 'required' => true, 'col' => 6, 'placeholder' => '00100/00'],
            ],
            'ejecutar' => function ($r, $d) {
                foreach (['desde', 'hasta'] as $k) {
                    if (! preg_match('/^\d{5}\/\d{2}$/', (string) $d[$k])) {
                        throw new \RuntimeException('Escriba los códigos con el formato 00001/00.');
                    }
                }

                return ['abrir' => route('pdf.ficha-empresa', ['desde' => $d['desde'], 'hasta' => $d['hasta']])];
            },
        ]];
    }

    public function acciones(): array
    {
        return [
            ['clave' => 'ficha', 'titulo' => 'Ficha', 'icono' => 'fas fa-id-card', 'clase' => 'btn-info', 'url' => fn ($r) => route('admin.ficha.inmueble', $r)],
            ['clave' => 'imprimir', 'titulo' => 'Imprimir ficha', 'icono' => 'fas fa-print', 'clase' => 'btn-secondary', 'url' => fn ($r) => route('pdf.ficha-empresa', ['desde' => $r->clave, 'hasta' => $r->clave])],
            [
                'clave' => 'baja', 'titulo' => 'Dar de baja', 'icono' => 'fas fa-store-slash', 'clase' => 'btn-danger',
                'visible' => fn ($r) => $r->activo && ! $this->puedeBorrar($r),
                'confirmar' => 'La empresa tiene cargos o pagos, así que no se elimina: queda inactiva y deja de facturarse. Los cargos pendientes se conservan.',
                'ejecutar' => function ($r) {
                    $r->update(['activo' => false, 'observaciones' => trim($r->observaciones."\nDADA DE BAJA EL ".now()->format('d/m/Y'))]);

                    return 'Empresa dada de baja';
                },
            ],
            [
                'clave' => 'alta', 'titulo' => 'Reactivar', 'icono' => 'fas fa-store', 'clase' => 'btn-success',
                'visible' => fn ($r) => ! $r->activo, 'confirmar' => 'La empresa vuelve a facturarse.',
                'ejecutar' => fn ($r) => $r->update(['activo' => true]) ? 'Empresa reactivada' : '',
            ],
        ];
    }
}
