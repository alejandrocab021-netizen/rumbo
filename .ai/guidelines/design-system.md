# Rumbo — sistema de diseño

Guía visual para una aplicación administrativa SaaS de nivel empresarial. La dirección combina la claridad y ligereza de un SaaS moderno con la sobriedad, consistencia y densidad funcional de un producto enterprise.

**Stack:** React, Tailwind CSS v4 y shadcn/ui.  
**Tema:** claro como experiencia principal.  
**Principio rector:** interfaz limpia, jerarquía evidente y datos fáciles de leer. La apariencia debe sentirse como un producto SaaS comercial maduro, no como una plantilla administrativa genérica.

> Los tokens viven en `resources/css/app.css` (`@theme` y `:root`). Usa las clases de Tailwind derivadas de esos tokens y las variables semánticas del tema. No introduzcas valores hexadecimales aislados en componentes. No uses Bootstrap ni jQuery.

---

## 1. Dirección visual

### Personalidad

- Profesional, precisa y contemporánea.
- Minimalista sin resultar vacía: prioriza el contenido y conserva la densidad necesaria para tareas administrativas.
- Superficies claras, bordes discretos y sombras muy sutiles.
- Acentos de color reservados para acciones principales, navegación activa, indicadores y estados.
- Consistencia entre módulos: los patrones de formularios, tablas, filtros, tarjetas y encabezados deben comportarse igual en todo el sistema.

### Referencias de estilo

Combina:
1. **SaaS moderno:** navegación despejada, espacios generosos, títulos claros, controles compactos y composición modular.
2. **Enterprise premium:** tablas robustas, estados inequívocos, indicadores ejecutivos y una estructura que soporte grandes volúmenes de información.

Evita:
- Gradientes decorativos.
- Sombras fuertes o múltiples capas de tarjetas.
- Bordes oscuros y contornos en todos los elementos.
- Iconos dentro de círculos de colores por defecto.
- Tarjetas excesivamente redondeadas o con apariencia móvil.
- Colores saturados usados como decoración.
- Repetir títulos, subtítulos o metadatos sin aportar información.

---

## 2. Estructura global de la aplicación

### Sidebar (`AppSidebar`)

- Ancho expandido: `15rem` (240px); colapsado: `4.25rem` (68px).
- Fondo oscuro `bg-sidebar`, con contraste suficiente y sin textura.
- Marca del sistema en la parte superior, en una franja de aproximadamente 64px. Utiliza el logotipo o isotipo real; no recrees ni alteres marcas institucionales.
- Navegación agrupada por áreas funcionales. Los nombres de grupo deben ser breves, discretos y legibles.
- Enlaces con iconos lineales consistentes, alineados y de tamaño uniforme.
- Elemento activo: fondo `bg-sidebar-primary`, texto e icono blancos y un indicador visual sutil. No uses pastillas grandes ni contornos decorativos.
- Hover: cambio de superficie moderado y texto de alto contraste.
- Separación clara entre navegación y zona de cuenta.
- Zona inferior para usuario, rol y menú de cuenta; en modo colapsado, mostrar avatar y tooltip.
- El colapso debe conservar el estado de navegación y ofrecer tooltips accesibles.

### Barra superior (`AppSidebarHeader`)

- Altura: 64px.
- Fondo `bg-card`, borde inferior fino y posición `sticky` en la parte superior.
- Contiene, de izquierda a derecha:
  - Control para colapsar/expandir el sidebar.
  - Breadcrumbs con jerarquía corta.
  - Acciones globales realmente necesarias (por ejemplo, ayuda o notificaciones).
  - Menú de usuario si no está integrado en el sidebar.
- Evita llenar la barra con controles secundarios. Las acciones propias del módulo deben vivir en el encabezado de página.

### Área de contenido

- Fondo `bg-background`.
- Ancho completo disponible, con un máximo opcional de lectura para páginas de contenido simple.
- Padding de escritorio: `p-6`; tablet: `p-5`; móvil: `p-4`.
- Separación vertical estándar: `gap-6` entre bloques principales y `gap-4` dentro de secciones.
- El contenido debe adaptarse a pantallas pequeñas sin provocar scroll horizontal global.

### Encabezado de página (`PageHeader`)

- Primera sección de cada página.
- Título de 22–24px, peso 600 o `font-medium` según la jerarquía tipográfica.
- Breadcrumbs en la barra superior; no repetirlos dentro del encabezado.
- Descripción opcional, de una sola línea o dos como máximo.
- Acciones principales alineadas a la derecha en escritorio y debajo del título en móvil.
- Una sola acción primaria por contexto; las acciones secundarias usan variantes outline o ghost.
- Los filtros y controles de búsqueda pertenecen al área de contenido, no deben saturar el encabezado.

---

## 3. Sistema de color

Utiliza tokens semánticos para que el sistema pueda adaptar su identidad al color configurado por organización. Los valores siguientes son referencias para el tema base; los componentes deben consumir tokens, no colores literales.

| Rol | Token / clase | Referencia | Uso |
|---|---|---:|---|
| Fondo de aplicación | `bg-background` | `#f7f8fa` | Fondo general |
| Superficie principal | `bg-card` | `#ffffff` | Tarjetas, paneles y barra superior |
| Superficie elevada | `bg-popover` | `#ffffff` | Menús, popovers y diálogos |
| Superficie secundaria | `bg-muted` | `#f1f3f5` | Bloques de apoyo y encabezados de tabla |
| Superficie interactiva | `bg-accent` | `#eef1f4` | Hover y selección secundaria |
| Borde | `border-border` | `#e3e7ec` | Separadores y contornos |
| Borde de control | `border-input` | `#838d99` | Inputs, selects y controles. Debe quedar ≥3:1 sobre `card` y `background` (WCAG 1.4.11, sección 11); `#cbd2da` solo llega a 1.5:1 |
| Texto principal | `text-foreground` | `#202833` | Contenido y títulos |
| Texto secundario | `text-muted-foreground` | `#596575` | Descripciones y metadatos |
| Primario | `bg-primary`, `text-primary-foreground`, `ring` | Variable por organización | Acciones primarias, foco y selección activa |
| Enlace | `text-link` | `#245fc7` | Enlaces dentro del contenido |
| Éxito | `text-success` | `#18794e` | Confirmaciones y estados positivos |
| Aviso | `bg-warning` | `#f5c451` | Fondos y señales de advertencia |
| Peligro | `destructive` | `#b42332` | Errores y acciones destructivas |
| Sidebar | `bg-sidebar` | `#202a36` | Navegación lateral |
| Texto sidebar | `text-sidebar-foreground` | `#d7dee7` | Navegación y marca |
| Texto sidebar secundario | `text-muted-foreground` dentro del sidebar | `#aeb9c6` | Grupos y metadatos |

### Color dinámico por organización

- `app-sidebar-layout.tsx` toma `organization.primary_color` y lo asigna a `--primary`, `--sidebar-primary` y `--ring`.
- Botones principales, elemento activo del sidebar, indicadores de foco y acentos de componentes deben derivar de esos tokens.
- No fijes `bg-blue-*`, `text-blue-*` ni otro color de marca en componentes que deban respetar la identidad de la organización.
- Comprueba que `primary` y `primary-foreground` mantengan contraste legible. Si el color configurado es demasiado claro, calcula un color de texto contrastante o utiliza una variante accesible.
- Los colores de estado (`success`, `warning`, `destructive`, `info`) son semánticos y no deben sustituirse por el color de marca.

### Estados

- Usa tonos suaves de fondo con texto suficientemente oscuro.
- Las etiquetas de estado deben comunicar el estado con texto; el color nunca será el único indicador.
- Mantén una paleta consistente en todos los módulos. No inventes un color distinto para cada sección.

---

## 4. Tipografía

- Fuente principal: `Source Sans 3`, pesos 400, 500, 600 y 700.
- Fuente monoespaciada: `JetBrains Mono`, para folios, identificadores técnicos y cantidades que requieran alineación tabular.
- Tamaños recomendados:
  - Título de página: 22–24px.
  - Título de sección: 17–18px.
  - Título de tarjeta: 15–16px.
  - Texto general: 14px.
  - Metadatos, ayudas y etiquetas: 12–13px.
- Usa `font-semibold` en encabezados de tabla, etiquetas y nombres de entidades.
- Reserva `font-bold` para cifras clave e indicadores de alto nivel.
- Evita usar demasiados pesos o tamaños en una misma vista.
- Mantén interlineado cómodo en textos explicativos y compacto en tablas densas.

---

## 5. Superficies, tarjetas y profundidad

### Tarjetas (`components/ui/card`)

- Fondo blanco, borde `border-border`, radio de 8px y sombra mínima (`shadow-sm`).
- No todas las secciones necesitan una tarjeta. Usa superficies solo cuando agrupen contenido o acciones relacionadas.
- `CardHeader`: `px-5 py-4`, borde inferior opcional.
- `CardTitle`: 15–16px, `font-semibold`.
- `CardDescription`: 13px, color secundario.
- `CardContent`: `p-5`; en tablas o contenido denso puede reducirse a `p-0`.
- `CardFooter`: borde superior opcional, fondo `bg-muted/50`, padding compacto.
- Evita anidar tarjetas dentro de tarjetas. Para separar contenido dentro de una tarjeta utiliza divisores, encabezados de sección o bloques de fondo tenue.

### Tarjetas de indicadores (`StatCard`)

- Deben mostrar etiqueta, valor principal y contexto comparativo o periodo cuando exista.
- Valor destacado de 26–30px, `font-semibold` o `font-bold`.
- Indicador de tendencia solo cuando exista una comparación válida; incluye texto y no dependas exclusivamente de flechas o color.
- El acento superior puede usar `bg-primary`, con grosor discreto de 2–3px.
- Iconos opcionales, pequeños y monocromáticos. No uses iconos decorativos grandes.
- En móvil, organiza las tarjetas en una columna o cuadrícula de dos columnas según el espacio disponible.

### Profundidad

- `shadow-sm` para tarjetas.
- `shadow-lg` solo para menús, popovers y diálogos.
- Sin gradientes.
- Radios estándar: 8px para tarjetas y diálogos; 6px para controles; `rounded-full` solo para avatares y puntos de estado.
- No uses sombras para simular jerarquía cuando un encabezado, un divisor o el espaciado resuelven mejor el problema.

---

## 6. Tablas y datos

Las tablas son un elemento central del sistema y deben sentirse como herramientas de trabajo profesionales.

- Usa siempre `Table`, `TableHeader`, `TableBody`, `TableRow`, `TableHead` y `TableCell` de `@/components/ui/table`; nunca uses `<table>` suelto.
- Encabezado con fondo `bg-muted/70`, texto `text-foreground`, tamaño 12–13px y `font-semibold`.
- Filas con altura base de 48–52px; puede reducirse en vistas de alta densidad si la legibilidad se conserva.
- Celdas con padding horizontal de 3–4 y alineación consistente.
- Usa números tabulares o `font-mono` para folios, importes e identificadores.
- Alinea cantidades a la derecha; alinea fechas de forma consistente.
- Evita colorear filas completas por estado. Utiliza `StatusBadge` en la columna correspondiente.
- Hover: superficie tenue `bg-accent`; no uses amarillo como hover predeterminado.
- Selección de fila: indicador claro, accesible y persistente.
- Acciones por fila agrupadas en un menú contextual o un conjunto compacto de iconos con tooltip.
- No muestres columnas redundantes. Prioriza los campos necesarios para identificar y decidir.
- Para tablas extensas, incorpora búsqueda, filtros, ordenamiento y paginación con estados visibles.
- En móvil, utiliza una vista adaptable: scroll horizontal contenido cuando sea imprescindible o tarjetas resumidas cuando la comparación tabular deje de ser útil.
- Los estados vacíos deben explicar qué falta y ofrecer una acción útil cuando corresponda.

### Densidad y legibilidad

- No reduzcas el tamaño de fuente para resolver falta de espacio.
- Antes de ocultar información, revisa el ancho de columnas, etiquetas, espaciado y acciones secundarias.
- Mantén visibles los identificadores y estados que sean críticos para la operación.

---

## 7. Formularios y controles

- Los formularios deben estar sobre `bg-card` o `bg-background`, nunca sobre `bg-secondary`.
- Altura estándar de controles: `h-9` (36px); controles grandes solo cuando la tarea lo justifique.
- Radio de 6px.
- Labels visibles, `font-medium`, 13–14px.
- Texto de ayuda debajo del control, con color secundario y 12–13px.
- Errores debajo del campo, con texto claro y asociación accesible.
- Los campos obligatorios deben indicarse de forma consistente.
- Agrupa campos por secciones con títulos breves y separación suficiente.
- Usa dos columnas en escritorio solo cuando la relación entre campos sea clara; una columna en móvil.
- Botón primario para guardar o confirmar; secundario para cancelar; destructivo solo para acciones irreversibles.
- No dependas del placeholder como sustituto de una etiqueta.
- Conserva el valor ingresado y muestra errores junto al campo correspondiente.

---

## 8. Botones, enlaces e iconografía

### Botones

- Primario: fondo `bg-primary`, texto `text-primary-foreground`; reservado para la acción principal.
- Secundario: `outline` o `secondary`, para acciones de apoyo.
- Ghost: navegación contextual y acciones de bajo énfasis.
- Destructivo: variante `destructive`, con confirmación cuando la acción sea irreversible.
- Altura habitual: 36px; padding horizontal moderado.
- Etiquetas con verbos concretos: “Crear registro”, “Guardar cambios”, “Exportar”.
- Evita botones de texto ambiguo como “Aceptar” cuando pueda expresarse la acción real.

### Iconos

- Utiliza una sola familia visual, preferentemente Lucide.
- Tamaño estándar: 16–18px en controles y 18–20px en navegación.
- Iconos decorativos no deben competir con el texto.
- Todo icono interactivo sin texto necesita `aria-label` y tooltip.
- No mezcles iconos outline y filled sin una razón semántica.

---

## 9. Estados, feedback y componentes compartidos

Usa los componentes compartidos antes de crear variantes nuevas:

- `PageHeader`: título, descripción y acciones de página.
- `StatCard`: indicadores.
- `EmptyState`: ausencia de datos, con explicación y acción opcional.
- `StatusBadge`: estados operativos.
- Componentes shadcn/ui para diálogos, menús, formularios, tabs, tooltips y notificaciones.

### `StatusBadge`

- Pastillas compactas, de preferencia con fondo suave y texto de tono 700/800.
- Ejemplos semánticos: éxito, pendiente, en proceso, cancelado, error.
- Texto corto y consistente en todo el producto.
- No uses el color primario de la organización para estados del proceso.

### Feedback

- Confirmaciones: toast breve y específico.
- Validaciones: junto al campo o al contexto afectado.
- Errores de operación: explicar qué ocurrió y qué puede hacer la persona.
- Cargas: skeletons con dimensiones similares al contenido final; evita pantallas en blanco.
- Acciones destructivas: diálogo de confirmación que identifique el elemento y la consecuencia.

---

## 10. Diseño adaptable

### Escritorio (≥ 1280px)

- Sidebar expandido por defecto.
- Contenido con padding de 24px.
- Indicadores en una fila cuando el espacio lo permita.
- Tablas con columnas completas y filtros en una barra compacta.

### Tablet (768–1279px)

- Sidebar colapsable; puede iniciar colapsado.
- Reducir columnas de indicadores y reorganizar filtros.
- Mantener acciones principales visibles.

### Móvil (< 768px)

- Sidebar como drawer.
- Contenido con padding de 16px.
- Encabezado apilado; acciones debajo del título.
- Formularios en una columna.
- Tarjetas de indicadores en una o dos columnas según el ancho.
- Tablas con adaptación específica; no comprimir hasta volver ilegible el contenido.

---

## 11. Accesibilidad y consistencia

- Contraste mínimo WCAG AA: 4.5:1 para texto normal y 3:1 para texto grande y componentes gráficos relevantes.
- Foco visible en todos los controles interactivos, usando `ring` derivado de `--ring`.
- Navegación completa por teclado y orden de tabulación lógico.
- No comunicar estados únicamente con color.
- Etiquetas y mensajes de error asociados programáticamente a sus controles.
- Áreas de interacción cómodas, especialmente para iconos.
- Respeta `prefers-reduced-motion`; las transiciones deben ser breves y funcionales.
- Mantén consistencia en espaciado, radios, alturas, nombres de estados y comportamiento entre módulos.

---

## 12. Espaciado y reglas de implementación

- Escala base de 4px.
- `gap-2`/`gap-3` entre controles.
- `p-4` o `p-5` en superficies.
- `gap-4`/`gap-6` entre secciones.
- `h-9` para controles estándar.
- Usa tokens y utilidades de Tailwind v4 definidos por el proyecto.
- Reutiliza componentes de `components/ui` y componentes compartidos antes de crear estilos específicos.
- Mantén la lógica de negocio separada de la presentación.
- No introduzcas dependencias visuales nuevas si shadcn/ui y Tailwind ya resuelven el patrón.
- Evita CSS específico por pantalla cuando el patrón pueda convertirse en un componente reutilizable.
- No alteres el color, proporciones ni integridad de logotipos institucionales.

---

## 13. Criterio de aceptación visual

Antes de considerar terminada una pantalla, verifica:

1. La acción principal se identifica en menos de tres segundos.
2. El título y el contexto de la página son evidentes.
3. La jerarquía visual permite escanear la información sin leer cada elemento.
4. Los datos críticos tienen contraste y alineación adecuados.
5. Las tablas y formularios mantienen consistencia con el resto del sistema.
6. El color de la organización se aplica mediante tokens, no mediante clases hardcodeadas.
7. No hay tarjetas anidadas, sombras excesivas ni elementos decorativos sin función.
8. La pantalla funciona en escritorio, tablet y móvil.
9. Los estados de carga, vacío, error y éxito están diseñados.
10. Los controles son accesibles por teclado y mantienen contraste WCAG AA.

**Resultado esperado:** una aplicación administrativa SaaS moderna, sobria y escalable, con apariencia enterprise premium, sin perder claridad operativa ni consistencia institucional.
