# Arquitectura de Rumbo (v1)

Laravel 13 + React 19 + Inertia 3 + TypeScript + Tailwind 4 + shadcn/ui, PostgreSQL.
Todo el texto visible está en español de México. Tema claro únicamente.

## Multi-centro (tenant)

- Una base de datos. Cada tabla de negocio tiene `organization_id` (FK a `organizations`).
- Todo modelo de negocio usa el trait `App\Models\Concerns\BelongsToOrganization`:
  filtra por el centro activo y asigna `organization_id` al crear. Sin centro activo, las consultas no devuelven nada.
- El centro activo lo fija el middleware `tenant` (`App\Http\Middleware\ResolveOrganization`):
  por subdominio `<slug>.RUMBO_BASE_DOMAIN`; sin subdominio (desarrollo) usa el primer centro del usuario.
- Helper: `current_organization()` devuelve el `Organization` activo.
- En seeders/comandos/colas: `app(CurrentOrganization::class)->runAs($org, fn () => ...)`.
- Validación `exists`/`unique` contra tablas de negocio: agrega siempre `->where('organization_id', current_organization()->id)`.

## Roles y permisos

- Rol por centro en `organization_user.role` (`App\Enums\Role`): admin, consejo, comite, terapeuta, medico, administrativo, voluntario.
- Permisos en `App\Enums\Permission`; el mapa rol → permisos está en `Role::permissions()`.
- Cada permiso es un Gate: `Gate::authorize('finance.manage')`, `$user->can('residents.view')`.
- `$user->role()` rol en el centro activo; `$user->hasRole(Role::Comite)`.
- Frontend: `usePage().props.auth.permissions` o `useCan('finance.manage')` (`@/lib/permissions`).
- Superadmin (`users.is_superadmin`) pasa todos los Gates.

## Piezas compartidas (backend)

- `App\Support\Audit::log($action, $model, 'descripción')` → bitácora `audit_logs` (solo inserción; PostgreSQL lo impide con un trigger).
  Registra al menos: consulta de expediente (`viewed`), exportación/impresión (`exported`), firma (`signed`), cambios relevantes.
- `App\Support\Folio::next('receipt', $inicio)` / `Folio::format('resident', 'R-', 3)` → folios consecutivos por centro con bloqueo.
  Llaves: `resident` (R-001), `receipt` (inicia en `organizations.receipt_start_folio`), `arco` (A-001).
- Datos clínicos y sensibles: cast `encrypted` (columnas tipo `text`).
- Archivos privados (firmas, comprobantes): disco `local` (storage/app/private), servidos por un controlador que revisa permisos.
- Mensajes al usuario: `Inertia::flash('toast', ['type' => 'success', 'message' => '...'])`.
- PDF: `Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.xxx', [...])`; vistas Blade en `resources/views/pdf/`.
- Middleware `module:finanzas` responde 404 si el centro desactivó el módulo (`residencia`, `finanzas`, `personal`, `comite`, `inventario`).
- Inventario: existencias solo cambian con `App\Support\Inventario\Stock::receive()` / `dispense()` (bloqueo del artículo, salidas por lote que caduca primero). Independiente del Patrimonio de Finanzas (`assets`). Folio de activos: `inventory_asset` (INV-001).

## Cómo se agrega un módulo

- Rutas: `routes/modules/<modulo>.php` (se cargan solas dentro del grupo auth + tenant + 2fa). Rutas públicas: `routes/public/<modulo>.php`.
- Controladores: `app/Http/Controllers/<Modulo>/`. Modelos en `app/Models/`.
- Páginas: `resources/js/pages/<modulo>/*.tsx`, con `Pagina.layout = { breadcrumbs: [...] }`.
- Panel de inicio: clase `app/Dashboard/<Nombre>Section.php` (implementa `DashboardSection`) + componente
  `resources/js/components/dashboard/<key>.tsx` (export default, recibe `{ data }`). Se descubren solos.
- Datos de ejemplo: `database/seeders/Modules/<Nombre>Seeder.php` (se ejecutan solos con el centro demo activo).
- Componentes listos: `PageHeader`, `FormField`, `StatCard`, `StatusBadge`, `EmptyState`,
  `ui/table`, `ui/textarea`, `ui/native-select`, `ui/card`, `ui/button`, `ui/input`, `ui/checkbox`, `ui/badge`, `ui/dialog`.
  Formatos: `formatMoney`, `formatDate`, `formatDateTime`, `initials` en `@/lib/format`.

## Pruebas

- PHPUnit sobre PostgreSQL (`rumbo_test`). `actingAsMember(Role::X)` crea centro + usuario y fija el centro activo;
  `useOrganization($org)` cambia de centro.
- Cada módulo prueba: permisos por rol, aislamiento entre centros (un centro no ve datos de otro) y sus reglas.
