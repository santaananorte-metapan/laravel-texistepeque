<?php

/* Datos de la institución y origen de los datos del sistema anterior (FoxPro). */

return [
    // Carpeta ALCALDIA con FACTURAR\ y FACTUEMP\ (para php artisan texis:importar)
    'datos' => env('TEXIS_DATOS', 'C:\Users\Tatan\SISTEMAS\TEXISTEPEQUE\TEXISDATOS\ALCALDIA'),

    'institucion' => 'ALCALDÍA MUNICIPAL DE SANTA ANA NORTE',
    'distrito' => 'DISTRITO DE TEXISTEPEQUE',
    'departamento' => 'SANTA ANA',
    'jefe_cuentas' => env('FIRMA_CUENTAS', 'Jefe(a) de Cuentas Corrientes'),
    'tesorero' => env('FIRMA_TESORERO', 'Tesorero(a) Municipal'),

    // Solvencias y constancias: días de vigencia desde el último pago según la obligación tributaria,
    // y número con el que empieza cada serie en el año (si aún no hay ninguna emitida en el sistema ese año).
    'solvencia' => [
        'dias' => ['tasas' => 30, 'ambos' => 60, 'impuestos' => 90],
        // true: se imprime en hoja membretada (sin el encabezado del sistema y con margen superior para el membrete)
        'membrete' => (bool) env('SOLVENCIA_MEMBRETE', false),
        'inicial' => [
            'solvencia' => (int) env('SOLVENCIA_INICIAL', 1),
            'constancia' => (int) env('CONSTANCIA_INICIAL', 1),
        ],
    ],

    // Avisos de cobro en impresora matricial (17 caracteres y 8 líneas por pulgada, como FoxPro).
    // Los márgenes (mm) sirven para calibrar el formulario preimpreso en la impresora.
    'aviso' => [
        'formato' => env('AVISO_FORMATO', 'preimpreso'),            // preimpreso | simple
        'preimpreso' => ['ancho' => (float) env('AVISO_ANCHO', 11), 'alto' => 6.5],   // pulgadas (52 líneas)
        'simple' => ['ancho' => 8.5, 'alto' => 5.5],                                 // pulgadas (44 líneas)
        'margen_superior' => (float) env('AVISO_MARGEN_SUPERIOR', 0),
        'margen_izquierdo' => (float) env('AVISO_MARGEN_IZQUIERDO', 0),
    ],
];
