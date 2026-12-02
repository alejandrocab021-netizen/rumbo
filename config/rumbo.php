<?php

return [
    // Dominio base. Cada centro entra por <slug>.<base_domain>.
    'base_domain' => env('RUMBO_BASE_DOMAIN', 'rumbo.test'),

    // Si es true, administración y personal clínico deben activar la verificación en dos pasos.
    'require_2fa' => (bool) env('RUMBO_REQUIRE_2FA', false),

    // Color de marca de documentos PDF y páginas públicas; en la app vive en resources/css/app.css (--primary).
    'brand_color' => '#0b57d0',

    // Módulos que un centro puede activar o desactivar en su configuración.
    'modules' => [
        'residencia' => 'Residencia',
        'finanzas' => 'Finanzas y patrimonio',
        'personal' => 'Personal y voluntariado',
        'comite' => 'Comité de Vigilancia',
    ],
];
