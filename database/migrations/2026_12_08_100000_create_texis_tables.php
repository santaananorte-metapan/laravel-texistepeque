<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas del sistema FACTURAR de Texistepeque (FoxPro). Entre paréntesis, la tabla y el campo DBF de origen.
 * "sistema" separa los dos sistemas del anterior: I = Inmuebles (FACTURAR.BAT), E = Empresas (FACTUEMP.BAT).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('usuario')->nullable()->unique()->after('name');
            $table->boolean('activo')->default(true)->after('password');
        });

        // Parámetros generales (GENER)
        Schema::create('parametros', function (Blueprint $table) {
            $table->id();
            $table->char('sistema', 1)->unique();
            $table->string('municipio');                                   // GEMUNI
            $table->string('departamento')->nullable();                    // GDEPTO
            $table->string('contador')->nullable();                        // GECONT
            $table->char('periodo_facturacion', 6);                        // GEPFAC (AAAAMM)
            $table->decimal('fiestas_pct', 6, 2)->default(5);              // GEFIESTA
            $table->decimal('interes_pct', 6, 2)->default(0.60);           // GEPINT (mensual)
            $table->unsignedSmallInteger('dias_gracia')->default(60);      // GEDGRAI
            $table->unsignedSmallInteger('dias_multa')->default(150);      // GEDGRAM
            $table->decimal('multa_inicial_pct', 6, 2)->default(5);        // GEPMUL0 (de gracia a dias_multa)
            $table->decimal('multa_pct', 6, 2)->default(10);               // GEPMUL  (después de dias_multa)
            $table->decimal('multa_minima', 10, 2)->default(2.86);         // GEMOMIM
            $table->unsignedSmallInteger('dias_pago')->default(15);        // GENDIAS
            $table->string('mensaje_cobro')->nullable();                   // GEMSGCOB
            $table->char('codigo_fiestas', 8)->nullable();                 // FCODFIESTA
            $table->char('codigo_interes', 8)->nullable();                 // GECOIN
            $table->char('codigo_multa', 8)->nullable();                   // GECOMU
            $table->timestamps();
        });

        // Tablas de códigos: colonias, usos, calles (TABLAS)
        Schema::create('tablas', function (Blueprint $table) {
            $table->id();
            $table->char('sistema', 1);
            $table->string('codigo', 2);                                   // TACODI
            $table->string('descripcion', 40);                             // TADESC
            $table->timestamps();
            $table->unique(['sistema', 'codigo']);
        });

        // Tributos / codificadores (CODIF)
        Schema::create('tributos', function (Blueprint $table) {
            $table->id();
            $table->char('sistema', 1);
            $table->char('codigo', 8);                                     // CDCOD1+CDCOD2+CDCOD3+CDCOD4
            $table->string('nombre', 60);                                  // CDDNOR
            $table->string('nombre_corto', 20)->nullable();                // CDDRED
            $table->string('unidad', 2)->nullable();                       // CDUMED (M2, ML, UN, PJ)
            $table->decimal('tarifa', 12, 3)->default(0);                  // CDTARI
            $table->decimal('tarifa_anterior', 12, 3)->default(0);         // CDTARA
            $table->string('periodo_reajuste', 6)->nullable();             // CDPERE (MMAAAA)
            $table->char('tipo_cobro', 1)->nullable();                     // CDTCON (M = mensual, F = fijo)
            $table->char('forma_cobro', 1)->nullable();                    // CDTCOB (V = variable, A = adicional)
            $table->string('campo_envio', 10)->nullable();                 // CAMPO (columna en el archivo para la distribuidora)
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['sistema', 'codigo']);
        });

        // Tarifas variables por activo de empresas (TARIFA)
        Schema::create('tarifas_variables', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 2);                                   // FCOD
            $table->string('descripcion', 40)->nullable();                 // FDES
            $table->decimal('rango_inicial', 15, 2);                       // RANGOINI
            $table->decimal('rango_final', 15, 2);                         // RANGOFIN
            $table->decimal('cuota_fija', 12, 2);                          // FVALOR
            $table->decimal('por_millar', 8, 2);                           // FVALEXE (por millar sobre el excedente)
            $table->timestamps();
        });

        // Contribuyentes (CONTR)
        Schema::create('contribuyentes', function (Blueprint $table) {
            $table->id();
            $table->char('sistema', 1);
            $table->string('codigo', 5);                                   // NCONTR (cuenta corriente)
            $table->string('nombre', 60);                                  // CONOMB
            $table->string('dui', 15)->nullable();                         // COCEDU
            $table->string('nit', 20)->nullable();                         // CONNIT
            $table->string('direccion', 80)->nullable();                   // CODIRE
            $table->string('telefono', 15)->nullable();                    // COTELE
            $table->string('colonia', 2)->nullable();                      // CODIST (TABLAS)
            $table->unsignedInteger('ultimo_recibo')->nullable();          // CONURP
            $table->date('fecha_ultimo_pago')->nullable();                 // COFUPA
            $table->decimal('monto_ultimo_pago', 12, 2)->nullable();       // COUMON
            $table->unsignedInteger('recibo_anterior_1')->nullable();      // COREC1
            $table->date('fecha_anterior_1')->nullable();                  // COFEC1
            $table->decimal('monto_anterior_1', 12, 2)->nullable();        // COMON1
            $table->unsignedInteger('recibo_anterior_2')->nullable();      // COREC2
            $table->date('fecha_anterior_2')->nullable();                  // COFEC2
            $table->decimal('monto_anterior_2', 12, 2)->nullable();        // COMON2
            $table->date('fecha_ingreso')->nullable();                     // FECHA
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['sistema', 'codigo']);
            $table->index(['sistema', 'nombre']);
        });

        // Inmuebles y empresas del contribuyente (PROPIE)
        Schema::create('inmuebles', function (Blueprint $table) {
            $table->id();
            $table->char('sistema', 1);
            $table->foreignId('contribuyente_id')->constrained('contribuyentes');
            $table->string('zona', 2)->default('');                        // PRZONA
            $table->string('sector', 3)->default('');                      // PRSECT
            $table->string('manzana', 3)->default('');                     // PRMANZ
            $table->string('lote', 7)->default('');                        // PRLOTE
            $table->string('direccion', 80)->nullable();                   // PRDIRE
            $table->string('nombre', 60)->nullable();                      // PRNOMB (nombre comercial de la empresa)
            $table->decimal('area', 12, 2)->nullable();                    // PRAREA (m²)
            $table->decimal('frente_1', 8, 2)->nullable();                 // PRFRENTE1
            $table->decimal('frente_2', 8, 2)->nullable();                 // PRFRENTE2
            $table->decimal('frente_3', 8, 2)->nullable();                 // PRFRENTE3
            $table->decimal('frente_4', 8, 2)->nullable();                 // PRFRENTE4
            $table->decimal('fondo', 8, 2)->nullable();                    // PRFONDO
            $table->decimal('area_construida', 10, 2)->nullable();         // PRAREAC
            $table->string('descripcion', 60)->nullable();                 // PRDESCR
            $table->decimal('valor', 15, 2)->nullable();                   // PRVALO (activo de la empresa)
            $table->decimal('deduccion', 12, 2)->nullable();               // PRDEDU
            $table->decimal('valor_imponible', 15, 2)->nullable();         // PRAIMP
            $table->string('uso_1', 1)->nullable();                        // PRUSO1
            $table->unsignedTinyInteger('numero_1')->nullable();           // PRNUM1
            $table->string('uso_2', 1)->nullable();                        // PRUSO2
            $table->unsignedTinyInteger('numero_2')->nullable();           // PRNUM2
            $table->string('uso_3', 1)->nullable();                        // PRUSO3
            $table->unsignedTinyInteger('numero_3')->nullable();           // PRNUM3
            $table->string('caracteristica', 2)->nullable();               // PRCARA (TABLAS: DE, DV, DO...)
            $table->char('urbano_rural', 1)->nullable();                   // FUR_RU (U / R)
            $table->string('nis', 7)->nullable();                          // NIS (distribuidora de energía)
            $table->char('cobro_energia', 1)->nullable();                  // MR (S = se cobra en el recibo de luz)
            $table->char('letra_cuenta', 1)->nullable();                   // ID (prefijo de la cuenta en ENVIO)
            $table->decimal('saldo_actual', 12, 2)->default(0);            // PRSAAC
            $table->decimal('saldo_anterior', 12, 2)->default(0);          // PRSAAN
            $table->unsignedInteger('ultimo_recibo')->nullable();          // PRNURP
            $table->date('fecha_ultimo_pago')->nullable();                 // PRFUPA
            $table->decimal('monto_ultimo_pago', 12, 2)->nullable();       // PRUMON
            $table->string('mes_alta', 2)->nullable();                     // PMES
            $table->string('anio_alta', 4)->nullable();                    // PANO
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['contribuyente_id', 'zona', 'sector', 'manzana', 'lote'], 'inmuebles_clave');
        });

        // Cobro programado por inmueble y tributo: monto de cada mes del año (FACTU)
        Schema::create('cobros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inmueble_id')->constrained('inmuebles')->cascadeOnDelete();
            $table->foreignId('tributo_id')->constrained('tributos');
            $table->decimal('base', 15, 2)->default(0);                    // FANSER (m², ml, unidades o activo)
            $table->decimal('monto', 12, 2)->default(0);                   // FAMONT
            $table->decimal('monto_anterior', 12, 2)->default(0);          // FAMONA
            foreach (range(1, 12) as $m) {
                $table->decimal('mes_'.$m, 12, 2)->default(0);             // FASAL1 ... FASAL12
            }
            $table->date('ultima_aplicacion')->nullable();                 // FECUAPLI (último mes cargado)
            $table->boolean('sin_fiestas')->default(false);                // SINFIESTA
            $table->timestamps();
            $table->unique(['inmueble_id', 'tributo_id']);
        });

        // Recibos de pago (agrupan las líneas de HISTO por DINREM)
        Schema::create('recibos', function (Blueprint $table) {
            $table->id();
            $table->char('sistema', 1);
            $table->unsignedInteger('numero');                             // DINREM
            $table->foreignId('contribuyente_id')->constrained('contribuyentes');
            $table->date('fecha');                                         // DIFECH
            $table->decimal('monto', 12, 2)->default(0);
            $table->decimal('fiestas', 12, 2)->default(0);
            $table->decimal('interes', 12, 2)->default(0);
            $table->decimal('multa', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('estado', 10)->default('aplicado');             // aplicado, anulado
            $table->string('origen', 10)->default('web');                  // histo (importado) o web
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('observacion')->nullable();
            $table->timestamps();
            $table->index(['sistema', 'numero']);
            $table->index(['sistema', 'fecha']);
        });

        // Cuenta corriente: cargos pendientes (DIARI_F) y pagados (HISTO)
        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->char('sistema', 1);
            $table->foreignId('contribuyente_id')->constrained('contribuyentes');
            $table->foreignId('inmueble_id')->nullable()->constrained('inmuebles')->nullOnDelete();
            $table->foreignId('tributo_id')->constrained('tributos');
            $table->foreignId('recibo_id')->nullable()->constrained('recibos')->nullOnDelete();
            $table->string('clave', 20)->nullable();                       // PRZONA+PRSECT+PRMANZ+PRLOTE (aunque el inmueble ya no exista)
            $table->unsignedInteger('aviso')->nullable();                  // DINREM del aviso de cobro (pendientes)
            $table->decimal('monto_actual', 12, 2)->default(0);            // DIPRAC
            $table->decimal('monto_mora', 12, 2)->default(0);              // DIPRAN
            $table->decimal('fiestas', 12, 4)->default(0);                 // DIFIMO
            $table->decimal('interes', 12, 2)->default(0);                 // DIINMO
            $table->decimal('multa', 12, 2)->default(0);                   // FMULTA
            $table->date('fecha');                                         // DIFECH (emisión o pago)
            $table->date('fecha_tributo');                                 // FECTRIB (mes que cubre)
            $table->string('estado', 10)->default('pendiente');            // pendiente, pagado, anulado
            $table->string('origen', 10)->default('web');                  // diari, histo, web
            $table->timestamps();
            $table->index(['contribuyente_id', 'estado', 'fecha_tributo']);
            $table->index(['sistema', 'estado']);
        });
    }

    public function down(): void
    {
        foreach (['cargos', 'recibos', 'cobros', 'inmuebles', 'contribuyentes', 'tarifas_variables', 'tributos', 'tablas', 'parametros'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['usuario', 'activo']));
    }
};
