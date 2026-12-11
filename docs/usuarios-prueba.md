# Usuarios de prueba (desarrollo local)

Cuentas que crea `database/seeders/DatabaseSeeder.php`. **Solo para desarrollo local**: nunca ejecutes estos seeders en producción.

## Cómo crearlos

```bash
php artisan migrate:fresh --seed
```

El seeder es idempotente (`firstOrCreate`), así que `php artisan db:seed` también funciona sobre una base existente.

## Acceso

| Qué                        | URL                                                                    |
| -------------------------- | ---------------------------------------------------------------------- |
| Entrada general            | http://rumbo.test (sin subdominio se usa el primer centro del usuario) |
| Centro demo por subdominio | http://demo.rumbo.test                                                 |

- Dominio base: `RUMBO_BASE_DOMAIN=rumbo.test` (en `.env`). Cada centro entra por `<slug>.rumbo.test`.
- Para usar `demo.rumbo.test` agrega al archivo hosts de Windows (`C:\Windows\System32\drivers\etc\hosts`, como administrador):
    ```
    127.0.0.1  demo.rumbo.test
    ```
- La verificación en dos pasos está desactivada en local (`RUMBO_REQUIRE_2FA=false`). Si la activas, se pedirá a todos los roles excepto Voluntario, y también al superadmin.

## Centro demo

| Campo             | Valor                                             |
| ----------------- | ------------------------------------------------- |
| Nombre            | Centro de Rehabilitación Demo, A.C. (Centro Demo) |
| Slug / subdominio | `demo` → demo.rumbo.test                          |
| Ciudad            | Playa del Carmen, Quintana Roo                    |
| Camas             | 24                                                |
| Módulos           | residencia, finanzas, personal, comité            |

## Cuentas

Contraseña de **todas** las cuentas: `password`. Todas tienen el correo verificado.

| Correo                      | Nombre               | Rol en el centro demo       | Qué puede hacer                                                                                                                                                                                                  |
| --------------------------- | -------------------- | --------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `admin@rumbo.test`          | Administración       | Administración              | Todo (todos los permisos)                                                                                                                                                                                        |
| `consejo@rumbo.test`        | Consejo Directivo    | Consejo Directivo           | Ver residentes; ver y gestionar finanzas, personal y privacidad                                                                                                                                                  |
| `comite@rumbo.test`         | Comité de Vigilancia | Comité de Vigilancia        | Ver residentes, finanzas, personal y privacidad; revisar finanzas y aprobar bajas de personal                                                                                                                    |
| `terapeuta@rumbo.test`      | Mariana Torres       | Terapeuta                   | Ver residentes; ver y escribir expediente clínico                                                                                                                                                                |
| `terapeuta2@rumbo.test`     | Jorge Ramos          | Terapeuta                   | Igual que el anterior (sirve para probar expedientes asignados a otra persona)                                                                                                                                   |
| `medico@rumbo.test`         | Luis Herrera         | Médico                      | Ver residentes; consultas y valoraciones médicas, historia médica y prescripción de sus pacientes asignados; registrar las tomas del día de todos los residentes. No edita datos personales, ingresos ni egresos |
| `administrativo@rumbo.test` | Ana Gómez            | Administrativo              | Ver y dar de alta residentes; ver y gestionar finanzas; ver personal                                                                                                                                             |
| `recepcion@rumbo.test`      | Rosa Medina          | Recepción                   | Solo captura nuevos ingresos (datos, familiares, requisitos con foto, fotografías y programación de valoración médica y toxicológico); no ve expedientes                                                         |
| `voluntario@rumbo.test`     | Pedro Sánchez        | Voluntario                  | Acceso mínimo (sin permisos de módulo)                                                                                                                                                                           |
| `super@rumbo.test`          | alxforge             | Superadmin de la plataforma | Entra a cualquier centro sin ser miembro                                                                                                                                                                         |

Los permisos de cada rol están en `app/Enums/Role.php`; si cambian allí, actualiza esta tabla.

## Datos de ejemplo relacionados

Los seeders de `database/seeders/Modules/` se ejecutan con el centro demo activo y enlazan algunas cuentas:

- **Personal**: Mariana Torres, Jorge Ramos, Luis Herrera y Ana Gómez aparecen como colaboradores con su cuenta; Pedro Sánchez como voluntario con cuenta. Ricardo Soto tiene una baja pendiente de aprobar por el Comité (prueba con `comite@rumbo.test`).
- **Finanzas**: los movimientos y recibos se registran a nombre de `administrativo@rumbo.test`. El mes anterior queda cerrado sin firma del Comité.
- **Residentes y Privacidad**: residentes, aviso 2026-1, solicitudes ARCO y consentimientos de ejemplo.
- **Médico**: Luis Herrera es el médico responsable de todos los residentes de ejemplo. Cada uno tiene historia médica y valoración de ingreso con signos vitales; los que siguen en tratamiento tienen además una consulta de seguimiento. Algunos tienen alergias registradas (se muestran como alerta).

## Botones de demostración en el login

Con `RUMBO_DEMO_LOGIN=true` en `.env`, el login muestra un botón por cada cuenta de `config('rumbo.demo_accounts')` que entra directo con ella. Nunca aparecen con `APP_ENV=production`, aunque la variable esté activa.
