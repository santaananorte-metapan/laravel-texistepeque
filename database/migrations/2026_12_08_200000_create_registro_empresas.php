<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de empresas (sistema EMPRESAS.EXE, carpetas EMPRESAS\MUN02131 urbano y EMPRESRU\MUN02132 rural).
 * La empresa es el mismo registro que factura (inmuebles con sistema E) y el propietario es el contribuyente (sistema E):
 * así lo que se registra aquí ya queda en facturación sin "transferir" archivos.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Datos de la empresa (EMPxxxxx)
        Schema::table('inmuebles', function (Blueprint $table) {
            $table->string('nit', 20)->nullable()->after('nombre');                       // EMNIT
            $table->string('matricula', 20)->nullable()->after('nit');                   // EMMATR (matrícula de empresa)
            $table->char('lleva_contabilidad', 1)->nullable()->after('matricula');       // EMCONTB (S/N)
            $table->string('registro_iva', 15)->nullable()->after('lleva_contabilidad'); // EMIVA
            $table->string('telefono', 15)->nullable()->after('registro_iva');           // EMTELE
            $table->string('zona_empresa', 3)->nullable()->after('telefono');            // EMZONA1 (colonia / caserío)
            $table->string('representante_legal', 60)->nullable()->after('zona_empresa'); // EMNREPL
            $table->string('auditor', 60)->nullable()->after('representante_legal');     // EMAUDI
            $table->string('telefono_auditor', 15)->nullable()->after('auditor');        // EMTELA
            $table->string('propietario_inmueble', 60)->nullable()->after('telefono_auditor'); // PRNOMB
            $table->string('codigo_catastral', 20)->nullable()->after('propietario_inmueble'); // PRZONA+PRSECT+PRMANZ+PRLOTE
            $table->string('actividad_general', 3)->nullable()->after('codigo_catastral');   // EMACTG
            $table->string('actividad_especifica', 3)->nullable()->after('actividad_general'); // EMACTE
            $table->string('giro', 60)->nullable()->after('actividad_especifica');       // EMGIRO
            $table->text('observaciones')->nullable()->after('giro');                    // EMOBSER
        });

        // Datos del propietario (CONxxxxx)
        Schema::table('contribuyentes', function (Blueprint $table) {
            $table->string('tipo_comerciante', 3)->nullable()->after('colonia');         // COTIPC
            $table->string('matricula_comerciante', 20)->nullable()->after('tipo_comerciante'); // COMATR
        });

        // Tablas del registro: actividades económicas, tipos de comerciante y zonas (TABxxxxx)
        Schema::create('codigos_empresa', function (Blueprint $table) {
            $table->id();
            $table->char('area', 1);                                                     // U = urbano, R = rural
            $table->string('codigo', 3);                                                 // TACODI
            $table->string('descripcion', 60);                                           // TADESC
            $table->string('reducida', 20)->nullable();                                  // TADRED
            $table->timestamps();
            $table->unique(['area', 'codigo']);
        });

        // Base imponible por año e impuesto (SERxxxxx)
        Schema::create('bases_imponibles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inmueble_id')->constrained('inmuebles')->cascadeOnDelete();
            $table->foreignId('tributo_id')->constrained('tributos');
            $table->unsignedSmallInteger('anio');                                        // SEANO1
            $table->decimal('base', 15, 2)->default(0);                                  // SEUNID (base imponible / unidades)
            $table->decimal('base_total', 15, 2)->default(0);                            // SEBASE
            $table->decimal('deducciones', 15, 2)->default(0);                           // SEDEDU
            $table->timestamps();
            $table->unique(['inmueble_id', 'tributo_id', 'anio']);
        });

        // Traspasos: cambio de propietario (TRPxxxxx)
        Schema::create('traspasos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inmueble_id')->constrained('inmuebles')->cascadeOnDelete();
            $table->foreignId('anterior_id')->nullable()->constrained('contribuyentes')->nullOnDelete();
            $table->foreignId('nuevo_id')->nullable()->constrained('contribuyentes')->nullOnDelete();
            $table->string('anterior_codigo', 5)->nullable();                            // TRPROP
            $table->string('anterior_nombre', 60)->nullable();
            $table->string('anterior_direccion', 80)->nullable();
            $table->date('fecha')->nullable();                                           // TRFECH
            $table->unsignedSmallInteger('numero')->nullable();                          // TRNUME
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Traslados: cambio de dirección (TRLxxxxx)
        Schema::create('traslados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inmueble_id')->constrained('inmuebles')->cascadeOnDelete();
            $table->string('direccion_anterior', 80)->nullable();                       // TLDIRE
            $table->string('direccion_nueva', 80)->nullable();
            $table->date('fecha')->nullable();                                           // TLFECH
            $table->unsignedSmallInteger('numero')->nullable();                          // TLNUME
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Tabla de tarifas que usa un impuesto variable (CODIF.FTABLA → TARIFA.FCOD)
        Schema::table('tributos', function (Blueprint $table) {
            $table->string('tabla_variable', 2)->nullable()->after('forma_cobro');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traslados');
        Schema::dropIfExists('traspasos');
        Schema::dropIfExists('bases_imponibles');
        Schema::dropIfExists('codigos_empresa');
        Schema::table('tributos', fn (Blueprint $t) => $t->dropColumn('tabla_variable'));
        Schema::table('contribuyentes', fn (Blueprint $t) => $t->dropColumn(['tipo_comerciante', 'matricula_comerciante']));
        Schema::table('inmuebles', fn (Blueprint $t) => $t->dropColumn([
            'nit', 'matricula', 'lleva_contabilidad', 'registro_iva', 'telefono', 'zona_empresa', 'representante_legal', 'auditor',
            'telefono_auditor', 'propietario_inmueble', 'codigo_catastral', 'actividad_general', 'actividad_especifica', 'giro', 'observaciones',
        ]));
    }
};
