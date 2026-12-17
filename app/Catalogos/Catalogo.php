<?php

namespace App\Catalogos;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pantalla tipo "catálogo": tabla (DataTables del lado del servidor) + modal para crear/editar + acciones.
 * Cada pantalla del sistema es una subclase que describe sus campos, columnas y acciones.
 *
 * Campos (array): name, label, type (text|email|number|money|date|textarea|select|contribuyente|toggle|
 *   checkboxes|multiselect|file|repeater|hidden|info|month), options, required, col (1-12), default, help,
 *   readonly, placeholder, step, solo ('crear'|'editar'), relacion (multiselect/repeater), campos (repeater),
 *   mayus (guardar en mayúsculas), ajax (url de búsqueda para select).
 * Columnas: titulo, valor (fn($r) => texto), html (fn($r) => html), orden (columna SQL), clase.
 * Acciones: clave, titulo, icono, clase, visible (fn($r)), url (fn($r)), confirmar, campos, ejecutar (fn($r, $data, $params)).
 */
abstract class Catalogo
{
    public string $slug = '';
    public string $titulo = '';
    public string $singular = 'registro';
    public bool $femenino = false;             // "Nueva caja" en vez de "Nuevo caja"
    public string|array $permiso = '';
    /** @var class-string<Model> */
    public string $modelo = '';
    public string $tamanoModal = '';           // '', 'modal-lg', 'modal-xl'
    public array $buscar = [];                 // columnas para la búsqueda (admite relacion.columna)
    public array $ordenInicial = ['id', 'desc'];
    public ?string $descripcion = null;        // texto de ayuda bajo el título
    public ?string $script = null;             // vista con JS propio (recibe $p, el prefijo)
    public ?string $encabezado = null;         // vista que se muestra arriba de la lista en la página completa (recibe $cat)

    public array $params = [];                 // contexto (p. ej. inmueble al que pertenecen los servicios)

    /** Sistema en el que trabaja siempre la pantalla (null = el que eligió el usuario). */
    public const SISTEMA = null;

    /** Catálogos registrados: slug => clase. */
    public const REGISTRO = [
        // Maestros
        'contribuyentes' => Contribuyentes::class,
        'inmuebles' => Inmuebles::class,
        'cobros' => Cobros::class,
        'tributos' => Tributos::class,
        'tarifas-variables' => TarifasVariables::class,
        'tablas' => Tablas::class,
        'parametros' => Parametros::class,
        'tasas-interes' => TasasInteres::class,
        // Registro de empresas
        'empresas' => Empresas::class,
        'captura-masiva' => CapturaMasiva::class,
        'propietarios' => Propietarios::class,
        'bases-imponibles' => BasesImponibles::class,
        'traspasos' => Traspasos::class,
        'traslados' => Traslados::class,
        'codigos-empresa' => CodigosEmpresa::class,
        // Cuenta corriente
        'cargos' => Cargos::class,
        'cargos-futuros' => CargosFuturos::class,
        'cargos-anteriores' => CargosAnteriores::class,
        'recibos' => Recibos::class,
        'solvencias' => Solvencias::class,
        // Administración
        'bitacora' => Bitacora::class,
    ];

    public static function crear(string $slug, array $params = []): static
    {
        $clase = self::REGISTRO[$slug] ?? abort(404);
        // Pantallas propias de un sistema (p. ej. el registro de empresas): trabajan siempre en él
        if ($clase::SISTEMA && session('sistema') !== $clase::SISTEMA) {
            session(['sistema' => $clase::SISTEMA]);
        }
        $c = new $clase;
        $c->slug = $slug;
        $c->params = $c->limpiarParams($params);

        return $c;
    }

    /** Solo se conservan los parámetros de contexto que la pantalla declara. */
    protected function limpiarParams(array $params): array
    {
        return collect($params)->only($this->parametros())->filter(fn ($v) => $v !== null && $v !== '')->all();
    }

    /** Nombres de parámetros de contexto aceptados. */
    /** En la página completa: si es false solo se muestra el encabezado (p. ej. falta elegir el inmueble). */
    public function mostrarLista(): bool
    {
        return true;
    }

    public function parametros(): array
    {
        return [];
    }

    // ---------------------------------------------------------------- definición

    abstract public function campos(): array;

    abstract public function columnas(): array;

    /** Filtros sobre la tabla (mismos tipos que los campos). */
    public function filtros(): array
    {
        return [];
    }

    public function acciones(): array
    {
        return [];
    }

    /** Acciones en la cabecera (no dependen de un registro). */
    public function cabecera(): array
    {
        return [];
    }

    public function consulta(array $filtros = []): Builder
    {
        return $this->modelo::query();
    }

    public function puedeCrear(): bool
    {
        return true;
    }

    public function puedeEditar(Model $r): bool
    {
        return true;
    }

    public function puedeBorrar(Model $r): bool
    {
        return false;
    }

    /** Texto bajo la tabla (totales), calculado con la misma consulta filtrada. */
    public function resumen(Builder $query): ?string
    {
        return null;
    }

    /** Reglas adicionales de validación ($id = registro que se edita). */
    public function reglas(?int $id): array
    {
        return [];
    }

    public function etiquetaBotonNuevo(): string
    {
        return ($this->femenino ? 'Nueva ' : 'Nuevo ').$this->singular;
    }

    // ---------------------------------------------------------------- permisos

    public function permitido(): bool
    {
        $u = auth()->user();

        return $u !== null && $u->canAny((array) $this->permiso);
    }

    // ---------------------------------------------------------------- campos

    /** Campos visibles para crear o editar. */
    public function camposPara(bool $editando): array
    {
        return array_values(array_filter($this->campos(), fn ($c) => ! isset($c['solo']) || $c['solo'] === ($editando ? 'editar' : 'crear')));
    }

    public static function opciones(array $campo): array
    {
        $o = $campo['options'] ?? [];

        return $o instanceof Closure ? $o() : $o;
    }

    public function valorInicial(array $campo): mixed
    {
        $d = $campo['default'] ?? null;

        return $d instanceof Closure ? $d($this->params) : $d;
    }

    /** Reglas generadas a partir de los campos. */
    public function reglasDeCampos(array $campos, ?int $id, string $prefijo = ''): array
    {
        $reglas = [];
        foreach ($campos as $c) {
            $tipo = $c['type'] ?? 'text';
            if (in_array($tipo, ['info', 'seccion'])) {
                continue;
            }
            $n = $prefijo.$c['name'];
            $r = [($c['required'] ?? false) ? 'required' : 'nullable'];
            match ($tipo) {
                'number', 'money' => $r[] = 'numeric',
                'date' => $r[] = 'date',
                'month' => $r[] = 'date_format:Y-m',
                'email' => $r[] = 'email',
                'toggle' => $r[] = 'boolean',
                'file' => array_push($r, 'file', 'max:'.($c['max'] ?? 20480)),
                'checkboxes', 'multiselect', 'repeater' => $r[] = 'array',
                default => null,
            };
            if (in_array($tipo, ['number', 'money']) && isset($c['min'])) {
                $r[] = 'min:'.$c['min'];
            }
            if (in_array($tipo, ['text', 'textarea', 'email']) && ! isset($c['sinMax'])) {
                $r[] = 'max:'.($tipo === 'textarea' ? 5000 : 255);
            }
            if ($tipo === 'select' && ! isset($c['ajax']) && ($c['validarOpciones'] ?? true)) {
                $r[] = 'in:'.implode(',', array_map('strval', array_keys(static::opciones($c))));
            }
            if (isset($c['exists'])) {
                $r[] = 'exists:'.$c['exists'];
            }
            if ($tipo === 'repeater' && ($c['required'] ?? false)) {
                $r[] = 'min:1';
            }
            $reglas[$n] = $r;
            if ($tipo === 'repeater') {
                $reglas += $this->reglasDeCampos($c['campos'], $id, $n.'.*.');
            }
            if (in_array($tipo, ['checkboxes', 'multiselect'])) {
                $reglas[$n.'.*'] = ['nullable'];
            }
        }

        return $reglas;
    }

    public function atributos(array $campos, string $prefijo = ''): array
    {
        $a = [];
        foreach ($campos as $c) {
            if (($c['type'] ?? '') === 'seccion') {
                continue;
            }
            $a[$prefijo.$c['name']] = mb_strtolower($c['label'] ?? $c['name']);
            if (($c['type'] ?? '') === 'repeater') {
                $a += $this->atributos($c['campos'], $prefijo.$c['name'].'.*.');
            }
        }

        return $a;
    }

    // ---------------------------------------------------------------- lectura para el formulario

    /** Valores de un registro para llenar el formulario de edición. */
    public function valores(Model $r): array
    {
        $v = ['id' => $r->getKey()];
        $etiquetas = [];
        foreach ($this->camposPara(true) as $c) {
            $n = $c['name'];
            $tipo = $c['type'] ?? 'text';
            if ($tipo === 'seccion') {
                continue;
            }
            $v[$n] = match ($tipo) {
                'date' => $r->{$n} ? Carbon::parse($r->{$n})->format('Y-m-d') : null,
                'toggle' => (bool) $r->{$n},
                'multiselect' => isset($c['relacion']) ? $r->{$c['relacion']}()->pluck($r->{$c['relacion']}()->getRelated()->getTable().'.id')->all() : ($r->{$n} ?? []),
                'checkboxes' => $r->{$n} ?? [],
                'repeater' => isset($c['relacion'])
                    ? $r->{$c['relacion']}->map(fn ($h) => collect($c['campos'])->mapWithKeys(fn ($s) => [$s['name'] => $this->formatear($s, $h->{$s['name']})])->all())->values()->all()
                    : array_values($r->{$n} ?? []),
                'file' => $r->{$n} ? ($c['url'] ?? fn ($x) => null)($r) : null,
                'info' => isset($c['valor']) ? $c['valor']($r) : $r->{$n},
                'money', 'number' => $r->{$n} !== null ? (float) $r->{$n} : null,
                default => $r->{$n},
            };
            if (isset($c['etiqueta']) && $r->{$n}) {
                $etiquetas[$n] = $c['etiqueta']($r->{$n});
            }
        }
        $v['_etiquetas'] = $etiquetas;

        return $v;
    }

    protected function formatear(array $campo, mixed $valor): mixed
    {
        return match ($campo['type'] ?? 'text') {
            'date' => $valor ? Carbon::parse($valor)->format('Y-m-d') : null,
            'money', 'number' => $valor !== null ? (float) $valor : null,
            'toggle' => (bool) $valor,
            default => $valor,
        };
    }

    // ---------------------------------------------------------------- guardar

    /** Guarda (crea o actualiza). Devuelve el registro. */
    public function guardar(array $datos, ?Model $r, array $archivos = []): Model
    {
        return DB::transaction(function () use ($datos, $r, $archivos) {
            $editando = $r !== null;
            $campos = $this->camposPara($editando);
            $atributos = [];
            $relaciones = [];

            foreach ($campos as $c) {
                $n = $c['name'];
                $tipo = $c['type'] ?? 'text';
                if (in_array($tipo, ['info', 'seccion']) || ($c['noGuardar'] ?? false)) {
                    continue;
                }
                if ($tipo === 'file') {
                    if (isset($archivos[$n]) && $archivos[$n] instanceof UploadedFile) {
                        $atributos[$n] = $archivos[$n]->store($c['directorio'] ?? 'archivos', $c['disco'] ?? 'public');
                    }
                    continue;
                }
                if (in_array($tipo, ['multiselect', 'repeater']) && isset($c['relacion'])) {
                    $relaciones[] = [$c, $datos[$n] ?? []];
                    continue;
                }
                $valor = $datos[$n] ?? null;
                if ($tipo === 'toggle') {
                    $valor = (bool) $valor;
                }
                if ($tipo === 'repeater') {
                    $valor = array_values($valor ?? []);
                }
                if (($c['mayus'] ?? false) && is_string($valor)) {
                    $valor = mb_strtoupper(trim($valor));
                }
                if (is_string($valor)) {
                    $valor = trim($valor);
                    $valor = $valor === '' ? null : $valor;
                }
                $atributos[$n] = $valor;
            }

            $atributos = $this->antesDeGuardar($atributos, $r);
            $r ??= new $this->modelo;
            $r->fill($atributos);
            $r->save();

            foreach ($relaciones as [$c, $valor]) {
                if (($c['type'] ?? '') === 'multiselect') {
                    $r->{$c['relacion']}()->sync(array_filter((array) $valor));
                } else {
                    $this->guardarHijos($r, $c, array_values($valor ?? []));
                }
            }

            $this->despuesDeGuardar($r, $datos, ! $editando);

            return $r;
        });
    }

    /** Reemplaza las filas hijas de un repeater ligado a una relación hasMany. */
    protected function guardarHijos(Model $r, array $campo, array $filas): void
    {
        $rel = $r->{$campo['relacion']}();
        $rel->delete();
        foreach ($filas as $f) {
            $rel->create(collect($campo['campos'])->mapWithKeys(fn ($s) => [$s['name'] => ($v = $f[$s['name']] ?? null) === '' ? null : $v])->all());
        }
        $r->unsetRelation($campo['relacion']);
    }

    protected function antesDeGuardar(array $atributos, ?Model $r): array
    {
        return $atributos;
    }

    protected function despuesDeGuardar(Model $r, array $datos, bool $nuevo): void
    {
    }

    /** Datos auxiliares que pide el JS del formulario (ver CatalogoController::dato). */
    public function dato(string $clave, array $datos): array
    {
        abort(404);
    }

    /** Datos extra en la respuesta al guardar (p. ej. ['abrir' => url del PDF] o ['ir' => url]). */
    public function respuestaGuardar(Model $r, bool $nuevo): array
    {
        return [];
    }

    public function borrar(Model $r): void
    {
        $r->delete();
    }

    // ---------------------------------------------------------------- utilidades para las subclases

    protected static function dinero(mixed $v): string
    {
        return '$'.number_format((float) $v, 2);
    }

    protected static function fecha(mixed $v, string $f = 'd/m/Y'): string
    {
        return $v ? Carbon::parse($v)->format($f) : '';
    }

    protected static function badge(?string $texto, string $color = 'secondary'): string
    {
        return $texto === null || $texto === '' ? '' : '<span class="badge badge-'.$color.'">'.e($texto).'</span>';
    }

    protected static function si(mixed $v): string
    {
        return $v ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-times-circle text-danger"></i>';
    }

    protected static function colorEstado(?string $estado): string
    {
        return match ($estado) {
            'pagado', 'pagada', 'vigente', 'emitido', 'cobrado', 'aprobada' => 'success',
            'pendiente', 'pendiente_pago' => 'warning',
            'anulado', 'anulada' => 'danger',
            default => 'secondary',
        };
    }

    /** Campo de búsqueda de contribuyente (select2 con AJAX). */
    protected static function campoContribuyente(string $name = 'contribuyente_id', string $label = 'Contribuyente', bool $required = true, int $col = 12): array
    {
        return [
            'name' => $name, 'label' => $label, 'type' => 'select', 'required' => $required, 'col' => $col,
            'ajax' => route('admin.buscar.contribuyentes'), 'exists' => 'contribuyentes,id',
            'etiqueta' => fn ($id) => \App\Models\Contribuyente::withTrashed()->find($id)?->etiqueta,
            'placeholder' => 'Escriba Cta. Cte., nombre o DUI',
        ];
    }

    public function idHtml(): string
    {
        return 'cat-'.Str::slug($this->slug);
    }
}
