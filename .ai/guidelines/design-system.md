# Rumbo: sistema de diseño

Estética cálida tipo pergamino, sobria y densa. Solo tema claro. Los tokens viven en `resources/css/app.css` (`@theme` y `:root`); usa siempre las clases de Tailwind que salen de ellos, nunca hex sueltos en componentes.

## Color

| Rol | Token / clase | Valor | Uso |
|---|---|---|---|
| Canvas | `bg-background` | `#f7f7f4` | Fondo del contenido |
| Tarjeta | `bg-card`, `bg-muted` | `#f2f1ed` | Tarjetas, zonas secundarias |
| Fila alterna | `bg-row-stripe` | `#ecebe6` | Filas pares del cuerpo de tablas |
| Hover de fila | `bg-row-hover` | `#f2e4cc` | Fila de tabla bajo el cursor (ámbar claro) |
| Superficie elevada | `bg-surface-elevated`, `bg-secondary`, `bg-accent` | `#e6e5e0` | Botón secundario, hover, marco del menú |
| Borde | `border-border` | `#cdcdc9` | Separadores y contorno de tarjetas (decorativo) |
| Borde de control | `border-input` | `#85847e` | Inputs, selects, checkboxes: ≥3:1 sobre canvas y tarjeta |
| Tinta | `text-foreground`, `bg-primary` | `#26251e` | Texto y botón primario (texto `#f7f7f4`) |
| Texto secundario | `text-muted-foreground` | `#6b6a65` | Descripciones, metadatos (5:1) |
| Enlace | `text-link` | `#c24000` | Enlaces y texto de acento (4.9:1) |
| Naranja de marca | `text-orange` | `#f54e00` | Solo texto ≥18px o iconos; nunca fondos |
| Verde | `text-success`, `bg-sidebar-primary`, `ring` | `#34785c` | Acciones confirmadas, selección, foco |
| Ámbar | `bg-warning` / `text-warning-text` | `#c08532` / `#8f5f1c` | Avisos; el ámbar claro no sirve como texto |
| Carmesí | `destructive` | `#cf2d56` | Errores y acciones destructivas |

- Nunca `#000` ni `#fff` puros. `white`, `black`, `red`, `emerald`, `green`, `amber` y `neutral-200` están reasignados en `@theme` a la paleta cálida para no romper código viejo; en código nuevo usa los tokens semánticos.
- El naranja nunca rellena fondos ni botones.
- Inputs sobre `bg-surface-elevated` pierden contraste (2.7:1): los formularios van sobre canvas o tarjeta.
- El menú lateral (`variant="inset"`) usa `#e6e5e0` con borde `#b9b8b2`; el contenido queda en un panel canvas para que ambos se distingan.

### Tablas

- Usa siempre `Table`, `TableBody`, `TableRow`... de `@/components/ui/table`; nunca `<table>` suelto. La cebra y el hover salen solos del CSS global (`[data-slot='table-body']` en `app.css`), no agregues `bg-*` ni `hover:bg-*` a las filas.
- Filas pares: `#ecebe6`. Hover: fondo `#f2e4cc` más una barra ámbar `#c08532` de 3px a la izquierda, como enfoque de lectura. El encabezado no cambia.
- En hover el texto sigue AA: tinta 12.3:1; `text-muted-foreground` pasa a `#5f5e59` (5.2:1), `destructive` a `#b0244a` (5.2:1) y `amber-700` a `#7a5118`. Si agregas otro color de texto dentro de una celda, comprueba ≥4.5:1 sobre `#f2e4cc` o agrégalo a esa regla.

## Forma y profundidad

- Radio 4px en botones, inputs, badges y tarjetas (`rounded-md`, `rounded-lg` y `rounded-xl` valen 4px). Modales: `rounded-modal` (8px).
- `rounded-full` solo para avatares y puntos de estado; nada de pills.
- Sin gradientes. Sombras cálidas suaves (`shadow-sm` en tarjetas, `shadow-lg` en modales y menús).

## Tipografía

- UI: `font-sans` (Inter). Metadatos, folios, montos tabulares: `font-mono` (JetBrains Mono). `font-serif` (EB Garamond) es opcional, solo para subtítulos editoriales, nunca en formularios ni tablas.
- Encabezados en peso 400 (`font-normal`) con la escala `text-heading-sm` (22px), `text-heading` (26px) y `text-heading-lg` (36px), que ya incluyen interlineado y tracking (-0.005em → -0.012em → -0.02em). Título de página: `text-heading`; sección: `text-heading-sm`.
- Selección de texto en `#8bc4f8`, el único tono frío; no lo uses en otra parte.
- Peso 500 (`font-medium`) para etiquetas y botones; evita `font-bold`.

## Espaciado y densidad

- Base de 4px; densidad compacta: `gap-2`/`gap-3` entre controles, `p-4` en tarjetas, `p-6` en modales, `h-9` en controles.
- Usa los componentes de `components/ui` y los compartidos (`PageHeader`, `StatCard`, `EmptyState`) antes de crear estilos nuevos.
