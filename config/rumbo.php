<?php

return [
    // Dominio base. Cada centro entra por <slug>.<base_domain>.
    'base_domain' => env('RUMBO_BASE_DOMAIN', 'rumbo.test'),

    // Si es true, administración y personal clínico deben activar la verificación en dos pasos.
    'require_2fa' => (bool) env('RUMBO_REQUIRE_2FA', false),

    // Color de marca de documentos PDF y páginas públicas; en la app vive en resources/css/app.css (--primary).
    'brand_color' => '#4f46e5',

    // Botones de acceso rápido en el login para demostraciones. Nunca se muestran en producción.
    'demo_login' => (bool) env('RUMBO_DEMO_LOGIN', false),

    // Cuentas que crea DatabaseSeeder (contraseña: password), en el orden de los botones.
    'demo_accounts' => [
        ['label' => 'Administración', 'email' => 'admin@rumbo.test'],
        ['label' => 'Consejo Directivo', 'email' => 'consejo@rumbo.test'],
        ['label' => 'Comité de Vigilancia', 'email' => 'comite@rumbo.test'],
        ['label' => 'Terapeuta', 'email' => 'terapeuta@rumbo.test'],
        ['label' => 'Médico', 'email' => 'medico@rumbo.test'],
        ['label' => 'Administrativo', 'email' => 'administrativo@rumbo.test'],
        ['label' => 'Recepción', 'email' => 'recepcion@rumbo.test'],
        ['label' => 'Voluntario', 'email' => 'voluntario@rumbo.test'],
        ['label' => 'Superadmin', 'email' => 'super@rumbo.test'],
    ],

    // Módulos que un centro puede activar o desactivar en su configuración.
    'modules' => [
        'residencia' => 'Residencia',
        'finanzas' => 'Finanzas y patrimonio',
        'personal' => 'Personal y voluntariado',
        'comite' => 'Comité de Vigilancia',
        'inventario' => 'Inventario',
    ],
];
