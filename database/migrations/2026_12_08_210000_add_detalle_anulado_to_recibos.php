<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Al anular un recibo se guardan sus cargos (con interés y multa) para poder revertir la anulación. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recibos', function (Blueprint $t) {
            $t->json('detalle_anulado')->nullable()->after('observacion');
        });
    }

    public function down(): void
    {
        Schema::table('recibos', function (Blueprint $t) {
            $t->dropColumn('detalle_anulado');
        });
    }
};
