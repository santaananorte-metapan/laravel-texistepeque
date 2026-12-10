<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tasa de interés moratorio (anual), que cambia cada miércoles: cada registro rige desde su fecha hasta el día antes del siguiente.
 * El recibo guarda la tasa con la que se calcularon sus intereses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasas_interes', function (Blueprint $t) {
            $t->id();
            $t->date('vigente_desde')->unique();
            $t->decimal('tasa', 6, 2);                    // % anual
            $t->string('observacion')->nullable();
            $t->timestamps();
        });

        Schema::table('recibos', function (Blueprint $t) {
            $t->decimal('tasa_interes', 6, 2)->nullable()->after('multa');
        });
    }

    public function down(): void
    {
        Schema::table('recibos', function (Blueprint $t) {
            $t->dropColumn('tasa_interes');
        });
        Schema::dropIfExists('tasas_interes');
    }
};
