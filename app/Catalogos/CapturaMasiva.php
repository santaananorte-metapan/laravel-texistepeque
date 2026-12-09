<?php

namespace App\Catalogos;

use App\Models\BaseImponible;
use App\Models\CodigoEmpresa;
use App\Models\Contribuyente;
use App\Models\Tributo;
use App\Services\ImpuestoService;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Model;

/**
 * Captura masiva (EMPRESAS.EXE → Maestros → Captura masiva): en un solo paso el propietario (Cta. Cte.),
 * la empresa con su código correlativo y la base imponible de cada impuesto. Al guardar se generan los cobros de facturación.
 */
class CapturaMasiva extends Empresas
{
    public string $titulo = 'Captura masiva';
    public array $ordenInicial = ['id', 'desc'];
    public ?string $descripcion = 'Registro de una empresa nueva: propietario, datos del negocio y base imponible. La lista muestra las últimas empresas registradas.';

    public function etiquetaBotonNuevo(): string
    {
        return 'Nueva captura';
    }

    public function campos(): array
    {
        return $this->camposCaptura();
    }

    protected function camposCaptura(): array
    {
        $propietario = [
            ['type' => 'seccion', 'name' => 'p0', 'label' => '1. Propietario', 'solo' => 'crear'],
            self::campoContribuyente('contribuyente_id', 'Propietario existente (Cta. Cte.)', false, 12) + ['solo' => 'crear', 'help' => 'Si el propietario no existe, deje esto vacío y llene sus datos abajo: la Cta. Cte. se asigna con la inicial del apellido.'],
            ['name' => 'prop_nombre', 'label' => 'Nuevo propietario (APELLIDOS, NOMBRES)', 'col' => 6, 'mayus' => true, 'noGuardar' => true, 'solo' => 'crear'],
            ['name' => 'prop_nit', 'label' => 'N.I.T.', 'col' => 3, 'noGuardar' => true, 'solo' => 'crear'],
            ['name' => 'prop_dui', 'label' => 'DUI', 'col' => 3, 'noGuardar' => true, 'solo' => 'crear'],
            ['name' => 'prop_direccion', 'label' => 'Dirección del propietario', 'col' => 6, 'mayus' => true, 'noGuardar' => true, 'solo' => 'crear'],
            ['name' => 'prop_tipo', 'label' => 'Tipo de comerciante', 'type' => 'select', 'col' => 3, 'options' => fn () => CodigoEmpresa::opciones('comerciante'), 'validarOpciones' => false, 'placeholder' => '—', 'noGuardar' => true, 'solo' => 'crear'],
            ['name' => 'prop_matricula', 'label' => 'Matrícula de comerciante', 'col' => 3, 'noGuardar' => true, 'solo' => 'crear'],
            ['name' => 'representante_legal', 'label' => 'Representante legal (APELLIDO, NOMBRE)', 'col' => 12, 'mayus' => true],
        ];
        $empresa = $this->camposEmpresa();
        $empresa[0]['label'] = '2. Datos de la empresa';

        $bases = [
            ['type' => 'seccion', 'name' => 'b0', 'label' => '3. Base imponible', 'solo' => 'crear'],
            [
                'name' => 'bases', 'type' => 'repeater', 'col' => 12, 'noGuardar' => true, 'solo' => 'crear', 'agregar' => 'Agregar impuesto',
                'help' => 'Impuesto mensual: los variables se calculan con la tabla de tarifas; los fijos toman la tarifa del código.',
                'campos' => [
                    ['name' => 'tributo_id', 'label' => 'Impuesto', 'type' => 'select', 'options' => fn () => Tributo::opciones(Sistema::EMPRESAS, true), 'placeholder' => 'Seleccione...'],
                    ['name' => 'base_total', 'label' => 'Base total (activo)', 'type' => 'money', 'ancho' => '160px'],
                    ['name' => 'deducciones', 'label' => 'Deducciones', 'type' => 'money', 'ancho' => '140px'],
                ],
            ],
            ['name' => 'anio_base', 'label' => 'Año de la base', 'type' => 'number', 'col' => 3, 'default' => (int) date('Y'), 'noGuardar' => true, 'solo' => 'crear'],
            ['name' => 'transferir', 'label' => 'Generar los cobros en facturación', 'type' => 'toggle', 'col' => 5, 'default' => true, 'noGuardar' => true, 'solo' => 'crear'],
        ];
        $resto = $this->camposResto();
        array_unshift($resto, ['type' => 'seccion', 'name' => 's4', 'label' => 'Otros datos']);
        return array_merge($propietario, $empresa, $resto, $bases);
    }

    /** Al editar se usa el formulario normal de empresas. */
    public function camposPara(bool $editando): array
    {
        $lista = $editando ? parent::campos() : $this->camposCaptura();

        return array_values(array_filter($lista, fn ($c) => ! isset($c['solo']) || $c['solo'] === ($editando ? 'editar' : 'crear')));
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        if (! $r && empty($a['contribuyente_id'])) {
            $nombre = mb_strtoupper(trim((string) request('prop_nombre')));
            if ($nombre === '') {
                throw new \RuntimeException('Elija un propietario existente o escriba el nombre del nuevo propietario.');
            }
            $a['contribuyente_id'] = Contribuyente::create([
                'sistema' => Sistema::EMPRESAS, 'codigo' => Contribuyente::siguienteCodigo(Sistema::EMPRESAS, $nombre), 'nombre' => $nombre,
                'nit' => request('prop_nit') ?: null, 'dui' => request('prop_dui') ?: null,
                'direccion' => mb_strtoupper(trim((string) request('prop_direccion'))) ?: null,
                'tipo_comerciante' => request('prop_tipo') ?: null, 'matricula_comerciante' => request('prop_matricula') ?: null,
                'fecha_ingreso' => today(), 'activo' => true,
            ])->id;
        }

        return parent::antesDeGuardar($a, $r);
    }

    protected function despuesDeGuardar(Model $r, array $datos, bool $nuevo): void
    {
        if (! $nuevo) {
            return;
        }
        $anio = (int) ($datos['anio_base'] ?? date('Y')) ?: (int) date('Y');
        foreach ($datos['bases'] ?? [] as $b) {
            if (empty($b['tributo_id'])) {
                continue;
            }
            $total = (float) ($b['base_total'] ?? 0);
            $ded = (float) ($b['deducciones'] ?? 0);
            BaseImponible::updateOrCreate(
                ['inmueble_id' => $r->id, 'tributo_id' => $b['tributo_id'], 'anio' => $anio],
                ['base_total' => $total, 'deducciones' => $ded, 'base' => max(0, $total - $ded)],
            );
        }
        if (! empty($datos['transferir'])) {
            app(ImpuestoService::class)->transferir($anio, $r->id);
        }
    }
}
