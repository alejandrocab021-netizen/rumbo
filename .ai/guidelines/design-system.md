# Rumbo — sistema de diseño

Estilo colorido tipo Google (Material 3) para una aplicación administrativa: superficies blancas y amplias, menú claro, acentos de color con propósito y controles generosos. Sustituye al estilo sobrio anterior (2026-12-02).

**Stack:** React, Tailwind CSS v4 y shadcn/ui. **Tema:** solo claro. **Iconos:** Lucide.

> Los tokens viven en `resources/css/app.css` (`@theme` y `:root`). Usa las clases de Tailwind que salen de ellos; nunca hex sueltos en componentes. No uses Bootstrap ni jQuery. El color de marca ya no se configura por centro: se define aquí (`--primary`) y, para PDF y páginas públicas, en `config('rumbo.brand_color')`. Si cambias uno, cambia el otro.

---

## 1. Dirección visual

- Clara, amable y colorida, sin perder orden: el color identifica módulos y pasos, no decora.
- Superficies tonales en lugar de sombras: el fondo azul grisáceo rodea una superficie blanca de esquinas amplias.
- Formas redondeadas: botones en píldora, tarjetas de 16px, superficie de 24px.
- Tipografía `Roboto Flex` con títulos de peso 400 grandes y texto de 14px.

Evita:
- Gradientes, sombras fuertes y tarjetas dentro de tarjetas.
- Colores plenos como texto sobre fondos de color: usa la tinta (`-ink`) sobre el contenedor (`-soft`).
- Usar el color como único indicador de estado.
- Emoji o ilustraciones decorativas.

---

## 2. Estructura de la aplicación

### Menú lateral (`AppSidebar`, `variant="inset"`)

- Fondo `bg-sidebar` (#f0f4f9), el mismo tono que rodea la superficie de contenido. Sin bordes.
- Ancho 15rem; colapsado a iconos (4.25rem) con tooltips.
- Marca del centro arriba (logotipo o iniciales sobre `bg-primary`), franja de 64px.
- Grupos "Operación" y "Administración" con etiqueta breve.
- Cada módulo tiene su icono de color (`iconClass` en el item): Inicio `text-g-blue`, Residentes `text-g-red`, Finanzas `text-g-green`, Personal `text-g-orange`, Privacidad `text-g-purple`, Cuentas `text-g-blue`, Configuración `text-muted-foreground`.
- Enlaces de 40px en píldora (`rounded-full`). Activo: `bg-sidebar-primary` (#d3e3fd) con texto `text-sidebar-primary-foreground` (#041e49) en seminegritas. Hover: `bg-sidebar-accent`.
- Usuario y menú de cuenta abajo.

### Superficie de contenido (`SidebarInset`)

- Blanca (`bg-background`), con margen de 8px y radio de 24px (`rounded-2xl`) sobre el tono del menú; sin sombra.
- Barra superior (`AppSidebarHeader`): 64px, `bg-card/95`, fija arriba, con el botón de colapsar y las migas.
- Contenido con `p-4` en móvil y `p-6` desde tablet; `gap-6` entre bloques.

### Encabezado de página (`PageHeader`)

- Título `text-heading` (30px) peso 400, descripción en `text-muted-foreground`.
- Acciones a la derecha en escritorio y debajo en móvil. Una sola acción primaria.

---

## 3. Color

| Rol | Token / clase | Valor | Uso |
|---|---|---|---|
| Fondo / superficie | `bg-background`, `bg-card`, `bg-popover` | `#ffffff` | Contenido, tarjetas, menús, diálogos |
| Tono de marco | `bg-muted`, `bg-sidebar` | `#f0f4f9` | Menú lateral, bloques de apoyo, encabezado de tabla |
| Hover | `bg-accent` | `#e9eef6` | Filas de tabla, botones ghost |
| Borde | `border-border` | `#dde3ea` | Separadores y tarjetas |
| Borde de control | `border-input` | `#747775` | Inputs, selects, checkboxes y botón outline (4.6:1) |
| Texto | `text-foreground` | `#1f1f1f` | Texto general (16:1) |
| Texto secundario | `text-muted-foreground` | `#444746` | Descripciones, etiquetas de campo (9.4:1) |
| Primario | `bg-primary`, `ring`, `text-link` | `#0b57d0` | Botón principal, foco, enlaces (6.6:1) |
| Tonal | `bg-secondary` / `text-secondary-foreground` | `#d3e3fd` / `#041e49` | Botón tonal y selección |
| Éxito | `text-success` | `#146c2e` | Confirmaciones |
| Aviso | `bg-warning` | `#f9ab00` | Solo fondos o barras, nunca texto |
| Peligro | `destructive` | `#b3261e` | Errores y acciones destructivas (6.6:1) |

### Paleta de acento (`g-*`)

Cada color tiene tres tonos: pleno (`bg-g-x`: barras, iconos, rellenos), contenedor (`bg-g-x-soft`) y tinta (`text-g-x-ink`: texto sobre el contenedor, ≥5:1).

| Color | Pleno | Contenedor | Tinta |
|---|---|---|---|
| Azul | `#1a73e8` | `#d3e3fd` | `#0842a0` |
| Rojo | `#d93025` | `#fce8e6` | `#b3261e` |
| Amarillo | `#f9ab00` | `#feefc3` | `#7a5900` |
| Verde | `#188038` | `#ceead6` | `#0d652d` |
| Morado | `#8430ce` | `#e9def8` | `#5b2c9f` |
| Naranja | `#e37400` | — | — (solo iconos) |

- Úsala para identificar módulos (iconos del menú) y pasos de un asistente, no como decoración suelta.
- Para texto usa la tinta, no el color pleno.
- Estatus (`StatusBadge`): fondo `-50` y texto `-700/800` de las paletas de Tailwind, o contenedor + tinta de `g-*`.

---

## 4. Tipografía

- `font-sans`: Roboto Flex (400, 500, 600, 700, desde fonts.bunny.net). `font-mono`: JetBrains Mono para folios y montos tabulares.
- Título de página 30px / 400; título de sección 18px / 500; título de tarjeta 16px / 500; texto 14px; etiquetas y ayudas 12–13px.
- `font-semibold` para elementos activos y encabezados de tabla; `font-bold` solo en cifras de indicadores.

---

## 5. Superficies y forma

- Radios: `rounded-md` 8px (controles), `rounded-lg` 12px (bloques internos, consentimientos), `rounded-xl` 16px (tarjetas), `rounded-2xl` 24px (superficie de contenido), `rounded-modal` 28px (diálogos), `rounded-full` (botones, avatares, puntos).
- Tarjetas (`components/ui/card`): blancas, `border`, sin sombra. `CardHeader` `px-5 py-4` con borde inferior; `CardTitle` 16px peso 500; `CardContent` `p-5`.
- Sombras casi planas: `shadow-sm` solo en hover de botones rellenos; `shadow-lg` en menús y diálogos.

---

## 6. Controles

### Botones (`components/ui/button`)

- Todos en píldora (`rounded-full`), 40px de alto (`h-10`, `px-6`).
- Relleno (`default`): acción principal. Tonal (`secondary`): acción destacada secundaria. Delineado (`outline`): borde `#747775` y texto primario. Texto (`ghost` con `text-primary`): cancelar y acciones de bajo énfasis.
- Iconos Lucide de 16–18px cuando aportan (Anterior/Siguiente, Guardar con palomita, spinner al guardar).

### Campos

- Fondo blanco, borde `border-input`, radio 8px, foco con anillo primario tenue, deshabilitado en `bg-muted`.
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
