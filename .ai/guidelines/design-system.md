# Rumbo: sistema de diseño

Estilo de panel administrativo tipo AdminLTE 4 (Bootstrap 5.3), recreado con Tailwind v4 y shadcn/ui: sidebar oscuro, barra superior blanca, contenido gris claro y tarjetas blancas con encabezado. Solo tema claro. Los tokens viven en `resources/css/app.css` (`@theme` y `:root`); usa siempre las clases de Tailwind que salen de ellos, nunca hex sueltos en componentes. No uses Bootstrap ni jQuery.

## Estructura de la pantalla

- **Sidebar** (`AppSidebar`, `variant="sidebar"`, colapsable a iconos): fondo `#343a40`, 16rem. Arriba la marca del centro (logo o iniciales sobre su color) en una franja de 56px con borde inferior; abajo el usuario con borde superior.
  - Enlaces en `#c2c7d0`; hover `#494e53` con texto blanco; activo con el color del centro (`bg-sidebar-primary`) y texto blanco, como AdminLTE clásico.
  - Etiqueta de grupo ("Menú") en `text-sidebar-foreground`. Dentro del sidebar `text-muted-foreground` vale `#adb5bd` (regla en `app.css`).
- **Barra superior** (`AppSidebarHeader`): blanca (`bg-card`), 56px, `border-b`, fija arriba (`sticky`). Lleva el botón de colapsar y las migas.
- **Contenido**: fondo `#f4f6f9`. Cada página abre con `PageHeader` (título 22px peso 500 y acciones a la derecha) y sigue con tarjetas.

## Color

| Rol | Token / clase | Valor | Uso |
|---|---|---|---|
| Fondo | `bg-background` | `#f4f6f9` | Área de contenido |
| Tarjeta | `bg-card`, `bg-popover` | `#ffffff` | Tarjetas, barra superior, menús, modales |
| Zona secundaria | `bg-muted` | `#f8f9fa` | Pie de tarjeta, bloques de apoyo |
| Superficie | `bg-secondary`, `bg-accent` | `#e9ecef` | Botón secundario, hover |
| Borde | `border-border` | `#dee2e6` | Separadores y contorno de tarjetas (decorativo) |
| Borde de control | `border-input` | `#868e96` | Inputs, selects, checkboxes: 3.3:1 sobre tarjeta, 3.1:1 sobre fondo |
| Texto | `text-foreground` | `#212529` | Texto general (14.3:1) |
| Texto secundario | `text-muted-foreground` | `#595c5f` | Descripciones y metadatos (6.2:1); no uses `#6c757d`, no llega a 4.5:1 |
| Primario | `bg-primary`, `ring` | `#0d6efd` | Botón principal, foco. Lo reemplaza el color del centro |
| Enlace | `text-link` | `#0a58ca` | Enlaces (6:1) |
| Éxito | `text-success` | `#198754` | Confirmaciones |
| Aviso | `bg-warning` | `#ffc107` | Solo fondos o barras; nunca como texto |
| Peligro | `destructive` | `#bb2d3b` | Errores y acciones destructivas (5.9:1); `#dc3545` queda en 4.5 |
| Sidebar | `bg-sidebar` | `#343a40` | Menú lateral |

- **Color por centro**: `app-sidebar-layout.tsx` copia `organization.primary_color` (Configuración) a `--primary`, `--sidebar-primary` y `--ring`. Botones principales, enlace activo del menú, foco y el filete de `StatCard` toman ese color. No fijes `bg-blue-*` donde corresponda el color del centro.
- Las paletas de Tailwind (`emerald`, `amber`, `red`, `sky`...) son las originales; úsalas solo en pastillas de estatus (`StatusBadge`) y avisos, con el tono 700/800 sobre el 50.

### Tablas

- Usa siempre `Table`, `TableBody`, `TableRow`... de `@/components/ui/table`; nunca `<table>` suelto. La cebra y el hover salen solos del CSS global (`[data-slot='table-body']`); no agregues `bg-*` ni `hover:bg-*` a las filas.
- Encabezado en `text-sm font-semibold text-foreground`, como `th` de Bootstrap.
- Filas pares `#f2f4f7`. Hover: fondo amarillo `#fff3cd` (warning-subtle de Bootstrap) más una barra `#d39e00` de 3px a la izquierda como enfoque de lectura.
- Sobre `#fff3cd` el texto sigue AA: tinta 15:1, secundario 6:1, peligro 5.3:1; `amber-700` se oscurece a `#92400e` en hover. Si agregas otro color de texto en una celda, comprueba ≥4.5:1 sobre `#fff3cd`.

## Tarjetas (`components/ui/card`)

- Como `.card` de AdminLTE: blanca, borde `#dee2e6`, radio 6px, sombra `shadow-sm` (`0 0 1px` + `0 1px 3px`).
- `CardHeader`: `px-4 py-3` con `border-b`; `CardTitle` 17.6px peso 400. `CardContent`: `p-4`. `CardFooter`: `border-t bg-muted px-4 py-2`.
- Sin `CardHeader`, el contenido va directo con `p-4`. Para una tarjeta sin relleno usa `className="py-0"` o `p-0` en `CardContent`.
- `StatCard` es la variante *card-outline*: filete superior de 3px en el color del centro y valor en negritas.

## Forma y profundidad

- Radio 6px en botones, inputs, tarjetas y pastillas (`rounded-md`/`rounded-lg`/`rounded-xl` valen 6px; `rounded-sm` 4px). Modales: `rounded-modal` (8px).
- `rounded-full` solo para avatares y puntos de estado.
- Sin gradientes. Sombras: `shadow-sm` en tarjetas, `shadow-lg` en menús y modales.

## Tipografía

- `font-sans`: Source Sans 3 (400, 500, 600, 700, desde fonts.bunny.net). `font-mono` (JetBrains Mono) para folios y montos tabulares.
- Encabezados en peso 500 (`font-medium`): `text-heading-lg` 28px, `text-heading` 22px (título de página), `text-heading-sm` 18px (sección).
- `font-semibold` para encabezados de tabla, etiquetas y nombres; `font-bold` solo en cifras de indicadores.

## Espaciado y densidad

- Base 4px. Controles `h-9`; `gap-2`/`gap-3` entre controles; `p-4` en tarjetas; `gap-4`/`gap-6` entre tarjetas; `p-6` en modales.
- Formularios sobre tarjeta blanca o fondo `#f4f6f9`, nunca sobre `bg-secondary`.
- Usa los componentes de `components/ui` y los compartidos (`PageHeader`, `StatCard`, `EmptyState`, `StatusBadge`) antes de crear estilos nuevos.
