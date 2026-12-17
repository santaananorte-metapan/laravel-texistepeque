<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Solvencias y constancias emitidas (bitácora). Reemplaza la plantilla de Excel y su bitácora REPSOLVENCIAS
 * (UATR-004-BITA) y la tabla SOLVEN del sistema anterior. Numeración por tipo y año: 1125-S-26, 3347-CS-26.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solvencias', function (Blueprint $t) {
            $t->id();
            $t->char('sistema', 1);                                       // I / E: módulo desde el que se emitió
            $t->string('tipo', 12);                                       // solvencia | constancia
            $t->unsignedSmallInteger('anio');
            $t->unsignedInteger('numero');
            $t->foreignId('contribuyente_id')->nullable()->constrained('contribuyentes')->nullOnDelete();
            $t->string('codigo', 5)->nullable();                          // Cta. Cte. al emitir
            $t->string('nombre', 100);
            $t->string('dui', 20)->nullable();
            $t->string('direccion', 150)->nullable();
            $t->string('obligacion', 12)->nullable();                     // tasas | impuestos | ambos (solvencia)
            $t->string('motivo', 12)->nullable();                         // no_inscrito | rural (constancia)
            $t->string('matricula', 30)->nullable();                      // matrícula CNR del inmueble (constancia rural)
            $t->date('fecha');                                            // emisión
            $t->date('fecha_ultimo_pago')->nullable();
            $t->date('fecha_expiracion')->nullable();
            $t->string('solicitante', 100)->nullable();
            $t->string('solicitante_dui', 20)->nullable();
            $t->string('observacion')->nullable();
            $t->string('estado', 10)->default('emitida');                // emitida | anulada
            $t->string('motivo_anulacion')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['tipo', 'anio', 'numero']);
            $t->index(['contribuyente_id', 'fecha']);
            $t->index('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solvencias');
    }
};
