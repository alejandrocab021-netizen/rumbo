# Rumbo: arquitectura del SaaS

Sistema para centros de rehabilitación. Todo texto visible al usuario va en español de México (tema claro únicamente). Guía completa: `docs/arquitectura.md`; si algo aquí la contradice, manda el código.

## Aislamiento entre centros (multi-tenant)

- Una sola base PostgreSQL. Cada tabla de negocio tiene `organization_id` (FK a `organizations`).
- Todo modelo de negocio usa el trait `App\Models\Concerns\BelongsToOrganization` (scope `App\Support\Tenancy\OrganizationScope`): filtra por el centro activo y asigna `organization_id` al crear. Sin centro activo las consultas no devuelven nada. Nunca uses `withoutGlobalScopes()` en código de negocio.
- El middleware `tenant` (`App\Http\Middleware\ResolveOrganization`) fija el centro activo por subdominio `<slug>.RUMBO_BASE_DOMAIN`; sin subdominio (desarrollo) usa el primer centro del usuario. `tenant:public` para páginas públicas sin sesión.
- `current_organization()` devuelve el centro activo. En seeders, comandos y colas: `app(App\Support\Tenancy\CurrentOrganization::class)->runAs($org, fn () => ...)`.
- Reglas `exists`/`unique` contra tablas de negocio: agrega siempre `->where('organization_id', current_organization()->id)`.
- Toda prueba de un módulo debe comprobar que un centro no ve datos de otro.

## Roles y permisos

- Rol por centro en `organization_user.role` (`App\Enums\Role`). Permisos en `App\Enums\Permission`; el mapa rol → permisos está en `Role::permissions()`.
- Cada permiso es un Gate: en controladores `Gate::authorize(Permission::FinanceManage->value)` al inicio de cada acción; policies en `app/Policies` para reglas por registro.
- Frontend: `useCan('finance.manage')` de `@/lib/permissions` (lee `auth.permissions` compartido por `HandleInertiaRequests`). Ocultar un botón no sustituye al Gate del backend.
- Superadmin (`users.is_superadmin`) pasa todos los Gates.

## Bitácora, folios y datos sensibles

- `App\Support\Audit::log($action, $model, 'descripción')` escribe en `audit_logs` (solo inserción; un trigger de PostgreSQL impide UPDATE/DELETE). Registra consultas de expediente (`viewed`), exportaciones/impresiones (`exported`), firmas (`signed`) y cambios relevantes.
- Folios consecutivos por centro: `App\Support\Folio::next('receipt', $inicio)`; llaves `resident`, `receipt`, `arco`.
- Datos clínicos y sensibles: cast `encrypted` (columnas `text`). Archivos privados en el disco `local`, servidos por un controlador que revisa permisos.

## Finanzas y pagos

- No hay suscripciones ni cobros en línea. Finanzas registra movimientos (`FinancialMovement`), recibos simples de donativo en PDF (`Receipt`, DomPDF con vistas en `resources/views/pdf/`), presupuestos, patrimonio y cierres mensuales (`MonthlyClosure`).
- Un mes cerrado (`MonthlyClosure::isDateClosed($fecha)`) ya no admite cambios ni cancelaciones. Los recibos se cancelan con motivo; no se borran.

## Rutas y módulos

- `routes/web.php` carga solo cada `routes/modules/<modulo>.php` dentro del grupo `auth`, `verified`, `tenant`, `2fa`. Rutas públicas por centro en `routes/public/<modulo>.php`.
- URLs y nombres de ruta en español (`/residentes`, `/finanzas/recibos`). `module:<nombre>` responde 404 si el centro desactivó ese módulo (`residencia`, `finanzas`, `personal`, `comite`).
- Controladores en `app/Http/Controllers/<Modulo>/`; modelos en `app/Models/`.

## Estructura de `resources/js`

- `pages/<modulo>/*.tsx`: una página por respuesta Inertia (`Inertia::render('finanzas/recibos', ...)`). Cada página define `Pagina.layout = { breadcrumbs: [...] }`.
- `components/<modulo>/`: piezas propias de un módulo. `components/dashboard/<key>.tsx`: secciones del panel (export default, recibe `{ data }`), emparejadas con `app/Dashboard/<Nombre>Section.php`.
- `components/`: compartidos (`PageHeader`, `FormField`, `StatCard`, `EmptyState`, ...). `components/ui/`: shadcn/ui; úsalos antes de crear otro control.
- `lib/format.ts` (`formatMoney`, `formatDate`, `formatDateTime`), `lib/permissions.ts` (`useCan`), `hooks/`, `types/`, `layouts/`.
- `actions/`, `routes/` y `wayfinder/` los genera Wayfinder (ignorados en git; no editarlos).

## Validación, respuestas Inertia y estado

- Validación en el controlador con `$request->validate([...], [], ['campo' => 'nombre en español'])`; errores de negocio con `ValidationException::withMessages([...])` en español. Los FormRequest solo existen en `app/Http/Requests/Settings` (starter kit); úsalos si una regla se repite o crece mucho.
- Lecturas: `Inertia::render('<modulo>/<pagina>', [...])`, listas con `paginate()->withQueryString()->through(...)` para mandar solo los campos necesarios.
- Escrituras: redirect (`back()` o a una ruta) más `Inertia::flash('toast', ['type' => 'success', 'message' => '...'])`; el hook `use-flash-toast` lo muestra.
- Frontend: formularios con `useForm` de `@inertiajs/react`; acciones sueltas con `router.post/put/delete`. Estado de UI local con `useState`. No hay store global: los datos vienen como props y los compartidos (`auth`, `organization`) con `usePage().props`.
- Los módulos de negocio usan URLs literales (`post('/residentes')`); las pantallas del starter kit usan Wayfinder. Sigue el estilo del archivo que edites.

## Pruebas

- PHPUnit (no Pest) sobre PostgreSQL `rumbo_test`. `actingAsMember(Role::X)` crea centro + usuario y fija el centro activo; `useOrganization($org)` cambia de centro.
- Cada módulo prueba permisos por rol, aislamiento entre centros y sus reglas propias.
