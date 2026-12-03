# Rumbo — sistema de diseño

Estilo de la pantalla de acceso llevado a toda la app (2026-12-03): marco con degradado azul → morado, superficies blancas translúcidas con esquinas amplias, botones en píldora con degradado y paleta de acento de colores tipo Google para módulos y pasos.

**Stack:** React, Tailwind CSS v4 y shadcn/ui. **Tema:** solo claro. **Iconos:** Lucide.

> Los tokens viven en `resources/css/app.css` (`@theme` y `:root`). Usa las clases de Tailwind que salen de ellos; nunca hex sueltos en componentes. No uses Bootstrap ni jQuery. El color de marca ya no se configura por centro: se define aquí (`--primary`, indigo #4f46e5, y el degradado `from-g-purple to-g-blue`) y, para PDF y páginas públicas, en `config('rumbo.brand_color')`. Si cambias uno, cambia el otro.

---

## 1. Dirección visual

- Moderna y luminosa: el degradado `bg-linear-135 from-g-blue via-indigo-600 to-g-purple` enmarca la app y la pantalla de acceso; el contenido vive en superficies blancas translúcidas (`bg-white/90`, `backdrop-blur-xl`).
- El degradado solo va en el marco, en el botón primario y en el avatar del acceso; nunca detrás de texto largo.
- Formas redondeadas: controles de 12px, tarjetas de 24px, superficie de contenido y tarjeta de acceso de 28px, botones en píldora.
- Tipografía `Roboto Flex`; títulos de página en seminegritas `text-indigo-950`.

Evita:

- Texto de color pleno sobre el degradado: sobre él solo va texto blanco (≥4.5:1 en todo el rango).
- Tarjetas dentro de tarjetas y sombras fuertes fuera de la superficie principal.
- Usar el color como único indicador de estado.
- Emoji o ilustraciones decorativas.

---

## 2. Estructura de la aplicación

### Menú lateral (`AppSidebar`, `variant="inset"`)

- En escritorio es transparente sobre el degradado del marco (`[data-slot=sidebar-wrapper]` pone `--sidebar: transparent`); en el cajón móvil usa `--sidebar` sólido (#4338ca).
- Texto e iconos blancos; secundarios en `white/80`. Sin iconos de color sobre el degradado.
- Ancho 15rem; colapsado a iconos (4.25rem) con tooltips.
- Marca del centro arriba (logotipo o iniciales en cuadro blanco con tinta índigo), franja de 64px.
- Grupos "Operación" y "Administración".
- Enlaces de 40px en píldora. Activo: píldora blanca (`bg-sidebar-primary`) con texto `#1e1b4b` en seminegritas. Hover: `white/16`.

### Superficie de contenido (`SidebarInset`)

- `bg-white/90` con `backdrop-blur-xl`, margen de 8px, radio de 28px y sombra `shadow-2xl shadow-indigo-950/30` sobre el degradado.
- Barra superior (`AppSidebarHeader`): 64px, `bg-white/70` translúcida y fija arriba, con el botón de colapsar y las migas.
- Contenido con `p-4` en móvil y `p-6` desde tablet; `gap-6` entre bloques.

### Pantalla de acceso (`layouts/auth/auth-split-layout.tsx`)

- Degradado del marco con dos halos difusos, tarjeta centrada de 380px `bg-white/85` con `backdrop-blur-xl`, borde `white/60`, radio 28px y sombra `shadow-2xl`.
- Arriba, logotipo del centro en círculo blanco o avatar con degradado; título 28px `text-indigo-950`; campos de 48px con icono índigo a la izquierda; botón en píldora con degradado a todo el ancho.

### Encabezado de página (`PageHeader`)

- Título `text-heading` (30px) en seminegritas `text-indigo-950`, descripción en `text-muted-foreground`.
- Acciones a la derecha en escritorio y debajo en móvil. Una sola acción primaria.

---

## 3. Color

| Rol                   | Token / clase                                      | Valor                 | Uso                                                                                                   |
| --------------------- | -------------------------------------------------- | --------------------- | ----------------------------------------------------------------------------------------------------- |
| Fondo / superficie    | `bg-background`, `bg-card`, `bg-popover`           | `#ffffff`             | Contenido, tarjetas, menús, diálogos                                                                  |
| Superficie secundaria | `bg-muted`                                         | `#f0f4f9`             | Bloques de apoyo, encabezado de tabla                                                                 |
| Hover                 | `bg-accent`                                        | `#eef0fb`             | Filas de tabla, botones ghost                                                                         |
| Borde                 | `border-border`                                    | `#dde3ea`             | Separadores y tarjetas                                                                                |
| Borde de control      | `border-input`                                     | `#747775`             | Inputs, selects, checkboxes y botón outline (4.6:1)                                                   |
| Texto                 | `text-foreground`                                  | `#1f1f1f`             | Texto general (16:1)                                                                                  |
| Texto secundario      | `text-muted-foreground`                            | `#444746`             | Descripciones, etiquetas de campo (9.4:1)                                                             |
| Primario              | `bg-primary`, `ring`, `text-link`                  | `#4f46e5`             | Foco, enlaces, rellenos sólidos (6.3:1). El botón primario usa el degradado `from-g-purple to-g-blue` |
| Tonal                 | `bg-secondary` / `text-secondary-foreground`       | `#e0e7ff` / `#1e1b4b` | Botón tonal y selección                                                                               |
| Marco                 | degradado `from-g-blue via-indigo-600 to-g-purple` | —                     | Fondo de la app y del acceso; solo texto blanco encima                                                |
| Éxito                 | `text-success`                                     | `#146c2e`             | Confirmaciones                                                                                        |
| Aviso                 | `bg-warning`                                       | `#f9ab00`             | Solo fondos o barras, nunca texto                                                                     |
| Peligro               | `destructive`                                      | `#b3261e`             | Errores y acciones destructivas (6.6:1)                                                               |

### Paleta de acento (`g-*`)

Cada color tiene tres tonos: pleno (`bg-g-x`: barras, iconos, rellenos), contenedor (`bg-g-x-soft`) y tinta (`text-g-x-ink`: texto sobre el contenedor, ≥5:1).

| Color    | Pleno     | Contenedor | Tinta           |
| -------- | --------- | ---------- | --------------- |
| Azul     | `#1a73e8` | `#d3e3fd`  | `#0842a0`       |
| Rojo     | `#d93025` | `#fce8e6`  | `#b3261e`       |
| Amarillo | `#f9ab00` | `#feefc3`  | `#7a5900`       |
| Verde    | `#188038` | `#ceead6`  | `#0d652d`       |
| Morado   | `#8430ce` | `#e9def8`  | `#5b2c9f`       |
| Naranja  | `#e37400` | —          | — (solo iconos) |

- Úsala para identificar pasos de un asistente, estados e indicadores, no como decoración suelta.
- Para texto usa la tinta, no el color pleno.
- Estatus (`StatusBadge`): fondo `-50` y texto `-700/800` de las paletas de Tailwind, o contenedor + tinta de `g-*`.

---

## 4. Tipografía

- `font-sans`: Roboto Flex (400, 500, 600, 700, desde fonts.bunny.net). `font-mono`: JetBrains Mono para folios y montos tabulares.
- Título de página 30px / 400; título de sección 18px / 500; título de tarjeta 16px / 500; texto 14px; etiquetas y ayudas 12–13px.
- `font-semibold` para elementos activos y encabezados de tabla; `font-bold` solo en cifras de indicadores.

---

## 5. Superficies y forma

- Radios: `rounded-md` 12px (controles), `rounded-lg` 12px (bloques internos), `rounded-xl` 16px, `rounded-2xl` 24px (tarjetas), 28px en la superficie de contenido, la tarjeta de acceso y diálogos (`rounded-modal`), `rounded-full` (botones, avatares, puntos).
- Tarjetas (`components/ui/card`): `bg-card/85` translúcidas con `backdrop-blur-xl`, borde `white/70` más `ring-1 ring-border`, sombra `shadow-lg shadow-indigo-950/5`. `CardHeader` `px-5 py-4` con borde inferior; `CardTitle` 16px peso 500; `CardContent` `p-5`.
- Sombras suaves teñidas de índigo; `shadow-lg` en menús y diálogos.

---

## 6. Controles

### Botones (`components/ui/button`)

- Todos en píldora (`rounded-full`), 40px de alto (`h-10`, `px-6`).
- Relleno (`default`): acción principal, degradado `from-g-purple to-g-blue` con sombra índigo; hover `brightness-110`. Tonal (`secondary`): acción destacada secundaria. Delineado (`outline`): borde `#747775` y texto primario. Texto (`ghost` con `text-primary`): cancelar y acciones de bajo énfasis.
- Iconos Lucide de 16–18px cuando aportan (Anterior/Siguiente, Guardar con palomita, spinner al guardar).

### Campos

- Fondo blanco, borde `border-input`, radio 12px, `shadow-sm`, foco con anillo primario tenue, deshabilitado en `bg-muted`.
- Selects nativos con flecha propia (regla en `app.css`).
- Altura general `h-9`. En asistentes y formularios largos, campos delineados de Material: `FormField outlined` (la etiqueta se apoya en el borde y toma el color primario al enfocar o el de peligro con error) con controles de 56px (`h-14`, `text-base`), aplicados en el `<form>` con selectores `[&_[data-slot=input]]:h-14`.
- Opciones cortas y excluyentes (2–3 valores) como chips de radio: `label` con `input type="radio"` oculto (`sr-only`), contenedor de color al marcarse y palomita.
- Errores debajo del campo con icono; ayudas en `text-muted-foreground`.

---

## 7. Tablas

- Siempre `Table` de `@/components/ui/table`. Encabezado `bg-muted/70`, 13px seminegritas; filas de 48px; hover `bg-accent`; sin cebra.
- Montos y folios en `font-mono` o `tabular-nums`, alineados a la derecha.

---

## 8. Asistentes (patrón de Nuevo ingreso)

- Indicador de pasos: una barra de 6px por paso con su color propio (azul, rojo, amarillo, verde, morado). Completados y activo con la barra plena; pendientes en el contenedor. Debajo, número en círculo (palomita al completarse, anillo en el activo) y el nombre desde tablet.
- La tarjeta del paso lleva un encabezado teñido con el contenedor del color del paso, icono en un cuadro de 40px y "Paso N de M" o su descripción.
- Acciones al pie: Cancelar (texto) a la izquierda; Anterior (delineado) y Siguiente o Guardar (relleno) a la derecha.

---

## 9. Accesibilidad

- Texto ≥4.5:1 y bordes de control ≥3:1 (baja visión). Verifica cualquier color nuevo.
- Foco visible con `ring` en todos los controles; navegación completa por teclado.
- Respeta `prefers-reduced-motion` (`motion-reduce:transition-none` en animaciones).
- El estado se comunica con texto o icono además del color.
