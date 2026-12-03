# Stack tecnológico de Rumbo

Acordado el 30 nov 2026. Desarrollador único (alxforge), presupuesto de infraestructura mínimo, dominio propio ya disponible.

## Aplicación

| Capa          | Elección                                                                 | Por qué                                                       |
| ------------- | ------------------------------------------------------------------------ | ------------------------------------------------------------- |
| Backend       | PHP 8.4 + Laravel (versión estable vigente)                              | Ya se usa Laragon; trae auth, colas, archivos y pruebas.      |
| Frontend      | React + TypeScript + Inertia.js, starter kit oficial de React de Laravel | Un solo proyecto, sin API aparte.                             |
| UI            | Tailwind CSS + shadcn/ui, tema claro                                     | Coincide con el prototipo.                                    |
| Base de datos | PostgreSQL                                                               | Restricciones estrictas, JSONB, opción de row-level security. |
| Colas         | Driver `database` (sin Redis)                                            | Cero costo extra.                                             |

## Multi-centro (multi-tenant)

- Una sola base de datos; cada tabla de negocio lleva `organization_id`.
- Trait `BelongsToOrganization` con filtro global y asignación automática.
- Un subdominio por centro sobre el dominio propio (ej. `elshaddai.<dominio>`), con certificado wildcard.
- Pruebas automáticas que verifican que un centro nunca ve datos de otro.
- Nada de El Shaddai fijo en el código: todo sale de la configuración de la organización.

## Seguridad y privacidad (LFPDPPP)

- **Acceso:** Laravel Fortify, 2FA TOTP + códigos de recuperación, obligatoria para admins y personal clínico. Límite de intentos y cierre de sesión por inactividad.
- **Roles:** `spatie/laravel-permission` con teams = organización; policies para que las notas clínicas solo las vea el personal asignado.
- **Bitácora:** `spatie/laravel-activitylog` para cambios + tabla propia de solo inserción para consultas de expedientes y exportaciones.
- **Cifrado:** casts `encrypted` en notas clínicas, diagnósticos, medicación y sustancia. Nombre y folio sin cifrar para búsqueda. HTTPS obligatorio. Rotación de clave con `APP_PREVIOUS_KEYS`.

## Documentos y archivos

- **Archivos:** Cloudflare R2 (privado, compatible con S3; 10 GB gratis), servidos con URLs temporales firmadas.
- **PDF:** `barryvdh/laravel-dompdf` (recibos, ficha, cierre mensual, consentimiento). No requiere Chrome en el servidor.
- **Folios:** secuencia por centro con bloqueo `SELECT ... FOR UPDATE`; recibos se cancelan, nunca se borran.
- **Firma del cierre mensual:** el Comité confirma con su 2FA; se guarda quién, cuándo y hash SHA-256 del PDF.

## Infraestructura (presupuesto mínimo)

| Pieza          | Elección                                                                                                 | Costo aprox.                |
| -------------- | -------------------------------------------------------------------------------------------------------- | --------------------------- |
| Servidor       | 1 VPS Hetzner Cloud (2 vCPU, 4 GB RAM) con Nginx, PHP-FPM y PostgreSQL en el mismo equipo                | ~5–8 USD/mes                |
| Despliegue     | GitHub Actions por SSH (script propio o Deployer), sin Laravel Forge                                     | 0                           |
| Respaldos      | `spatie/laravel-backup` diario y cifrado a R2; 30 diarios + 12 mensuales; prueba de restauración mensual | 0 (dentro del gratis de R2) |
| Correo         | Resend (plan gratis) o Amazon SES                                                                        | 0–1 USD/mes                 |
| Errores        | Sentry plan gratis                                                                                       | 0                           |
| Disponibilidad | UptimeRobot plan gratis                                                                                  | 0                           |
| Dominio        | Ya disponible; DNS en Cloudflare (gratis)                                                                | 0                           |

Total estimado: **~5–10 USD al mes**. Laravel Forge (~12 USD/mes adicionales) queda como opción si más adelante se prefiere no mantener el servidor a mano. Los precios son aproximados y conviene confirmarlos al contratar.

## Calidad

- Pest (pruebas de funcionalidad, aislamiento entre centros y permisos).
- Larastan, Laravel Pint, ESLint + Prettier, TypeScript estricto.
- GitHub Actions corre todo en cada PR.

## Entornos

- **Local:** Laragon en Windows (agregar PostgreSQL).
- **Producción:** el VPS. Un entorno de pruebas puede vivir en el mismo VPS con otro subdominio.
