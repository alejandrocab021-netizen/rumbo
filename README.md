# Rumbo

Sistema de gestión SaaS para centros de rehabilitación de adicciones (multi-centro). Desarrollado por alxforge.
Ningún dato de un centro va fijo en el código: todo sale de la configuración de cada organización.

## Stack

Laravel 13 · React 19 + Inertia 3 + TypeScript · Tailwind 4 + shadcn/ui · PostgreSQL · dompdf. Detalle y costos en `docs/stack.md`; cómo está armado el código en `docs/arquitectura.md`.

## Módulos (v1)

1. **Residentes:** ingreso con consentimientos, expediente, plan de tratamiento, sesiones con notas clínicas cifradas, medicación, áreas y camas, egreso, ficha PDF.
2. **Finanzas:** movimientos, recibos simples con folio y PDF, presupuesto, cierre mensual con firma del Comité, patrimonio, exportar CSV.
3. **Personal y voluntariado:** altas, bajas con aprobación del Comité, eventos, convenios, cuentas de acceso y roles.
4. **Privacidad (LFPDPPP):** aviso de privacidad por versiones (público en `/aviso-de-privacidad`), solicitudes ARCO con plazo de 20 días hábiles, bitácora inmutable, formato de consentimiento.
5. **Configuración del centro:** identidad, logotipo, color, contacto, privacidad, folios, camas y módulos activos.

## Desarrollo local (Laragon, Windows)

Requisitos: PHP 8.3+ (pdo_pgsql, intl, zip, gd), Composer 2, Node 22, PostgreSQL 16+.

```
composer install
copy .env.example .env      (ajusta DB_USERNAME / DB_PASSWORD)
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build               (o "npm run dev" mientras programas)
```

Abre http://rumbo.test (Laragon crea el host). Cuentas de ejemplo, contraseña `password`:
admin@rumbo.test, consejo@, comite@, terapeuta@, terapeuta2@, medico@, administrativo@, voluntario@ y super@rumbo.test (superadmin).

Cada centro entra por su subdominio: `<slug>.RUMBO_BASE_DOMAIN` (en local, `demo.rumbo.test` si lo agregas al archivo hosts). Sin subdominio se usa el primer centro del usuario.

Nuevo centro: `php artisan rumbo:centro elshaddai "Nombre del centro" correo@admin.com`

Pruebas: crea la base `rumbo_test` y corre `php artisan test`.

## Carpetas

- `prototipo/` — pantallas del prototipo (.dc.html)
- `docs/` — stack, arquitectura y enlaces

## Pendientes conocidos

- Revisión legal del aviso de privacidad y del formato de consentimiento.
- Respaldos a Cloudflare R2, correo (Resend) y despliegue con GitHub Actions al VPS.
- Gobierno de la A.C. (asociados, asambleas) fuera de alcance por ahora.
