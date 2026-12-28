# Cartera de Proyectos (Plugin para WordPress)

**Versión actual:** `1.11.0`  
**Requisitos:** WordPress `6.0+` · PHP `8.1+` · Licencia `GPL v2 o posterior`

**Cartera de Proyectos** es un plugin profesional, modular, ligero y blindado en seguridad para WordPress, diseñado para gestionar y exhibir portafolios de proyectos sociales, ambientales, comunitarios e institucionales mediante catálogo interactivo con filtros AJAX, Mapa del Perú, fichas técnicas en popup y un **Slider Minimalista nativo para WPBakery Page Builder**.

---

## Características principales

### 1. Modelo de Datos y Ficha Técnica
- **Custom Post Type `cdp_proyecto`** (`public => false`, sin secuestrar el slug `/proyectos/` del sitio).
- **Taxonomías editables:**
  - **Líneas de Acción (`cdp_linea_accion`):** precargadas al activar (`Educación`, `Infancia sin violencia`, `Movilización e incidencia`, `Naturaleza`) con colores diferenciados y configurables por línea.
  - **Lugar / Territorio (`cdp_lugar`):** estructura jerárquica por departamento, provincia, distrito o comunidad.
- **Estado automático por fecha de finalización:** si el año o fecha de finalización es menor a la fecha actual (ej. `2024`, `Marzo 2025`, `15/05/2025`), el proyecto se muestra y filtra automáticamente como **Finalizado** y sus tarjetas adquieren una diferenciación visual clara.
- **Meta Boxes organizados por pestañas:**
  - **Estado y Enlace:** selección de página interna existente (con botón **Importar datos desde esta página** en texto limpio sin shortcodes) o URL externa manual, y comportamiento del botón (`Modal` o redirección directa).
  - **Actores y Temporalidad:** Ejecutor(es) con plural automático, Co-ejecutor, Con el apoyo de, Con el auspicio de (con subida de **logos con enlace clickeable**), periodo flexible y **galería de fotos de referencia** con visor Lightbox.
  - **ODS Vinculadas:** selector visual de los **17 ODS oficiales de la ONU**, con carga manual de íconos propios (SVG, PNG, JPG, WEBP) y **popover informativo interactivo** al hacer clic en cada ODS.
  - **Puntos en Mapa:** biblioteca global sincronizada de lugares de intervención reutilizables entre proyectos, opción de **Alcance Nacional**, campo **Dirigido a** (público objetivo), nota opcional y **fotos opcionales por punto**.

### 2. Catálogo Interactivo y Mapa del Perú
- **Shortcode principal `[cartera_proyectos]`** configurable desde **Cartera de Proyectos → Ajustes** (columnas, cantidad por página, mostrar filtros, orden `ASC`/`DESC`).
- **Filtros AJAX en tiempo real** sin recargar la página: píldoras por Línea de Acción, desplegable de Lugar, filtro por Estado (respetando auto-finalizado) y búsqueda en vivo.
- **Vista alternativa "Ver proyectos en mapa"** (Leaflet + OpenStreetMap sin necesidad de API Key):
  - Listado lateral interactivo con contracción al volver a presionar el proyecto activo.
  - Lista compacta numerada de lugares de intervención para volar a cada punto del mapa.
  - Popups de marcador con **Dirigido a**, nota, miniaturas de fotos con Lightbox y enlace directo al proyecto.
- **Métricas minimalistas:** contador de vistas y botón de compartir con contador en tarjetas y popup.

### 3. Elemento nativo para WPBakery Page Builder: Slider Minimalista
- Se acopla automáticamente en **WPBakery Page Builder** bajo la categoría **Cartera de Proyectos → Slider de Proyectos (Minimalista)** (`vc_map` en `vc_before_init`).
- También disponible como shortcode independiente: **`[cartera_proyectos_slider]`**.
- **Sin dependencias externas** (CSS Scroll-Snap + JavaScript nativo ligero, sin jQuery ni Slick/Swiper).
- **Opciones configurables en WPBakery:**
  - **Contenido:** filtrar por Línea de Acción, Lugar, Estado, límite de proyectos (`1`–`24`) y orden (`DESC`/`ASC`).
  - **Diseño:** cantidad de tarjetas visibles en Escritorio (`1`–`4`) y Tablet (`1`–`3`), mostrar/ocultar lugar, periodo/estado, resumen breve, texto personalizado del enlace y acción al hacer clic (`Según cada proyecto`, `Abrir Popup Ficha Técnica` o `Ir directo al enlace`).
  - **Controles:** autoplay con pausa al pasar el cursor, velocidad en milisegundos, flechas de navegación, puntos indicadores, clase CSS extra y **Opciones de diseño (CSS)** estándar de WPBakery.

### 4. Ajustes Exclusivos del Popup de Proyectos
En **Cartera de Proyectos → Ajustes → Popup de Proyectos** se pueden personalizar de forma independiente:
- Proporción, altura fija y ajuste (`cover` / `contain`) de la portada del popup.
- Tamaño, grosor y color de títulos, subtítulos (por defecto grosor Normal `400`) y texto descriptivo.
- Altura de logos institucionales.
- Botón **VER MÁS** del popup: texto, tamaño, grosor de fuente, colores, ícono gráfico Lucide y **Target del enlace** (`_blank` nueva pestaña o `_self` misma pestaña).

---

## Shortcodes disponibles

### Catálogo completo
```text
[cartera_proyectos]
```
*(Las columnas, filtros, orden y cantidad por página se controlan globalmente desde **Ajustes**, aunque también aceptan sobreescritura puntual: `[cartera_proyectos columnas="2" mostrar_filtros="si" orden="DESC" linea="" lugar="" estado=""]`.)*

### Slider Minimalista (WPBakery o Shortcode)
```text
[cartera_proyectos_slider slides_desktop="3" slides_tablet="2" limite="8" autoplay="si" velocidad="4500" mostrar_flechas="si" mostrar_puntos="si" accion_clic="auto"]
```

| Parámetro | Valores / Ejemplo | Por defecto |
| :--- | :--- | :--- |
| `linea` | Slug de Línea de Acción (ej. `educacion`) | Todas |
| `lugar` | Slug de Lugar / Territorio (ej. `loreto`) | Todos |
| `estado` | `en_ejecucion` \| `finalizado` \| vacío | Todos |
| `limite` | `1` a `24` | `8` |
| `orden` | `DESC` \| `ASC` | `DESC` |
| `slides_desktop` | `1` \| `2` \| `3` \| `4` | `3` |
| `slides_tablet` | `1` \| `2` \| `3` | `2` |
| `mostrar_lugar` | `si` \| `no` | `si` |
| `mostrar_periodo` | `si` \| `no` | `si` |
| `mostrar_extracto` | `si` \| `no` | `no` |
| `texto_boton` | Texto del enlace de acción | `Ver proyecto` |
| `accion_clic` | `auto` \| `modal` \| `url` | `auto` |
| `autoplay` | `si` \| `no` | `si` |
| `velocidad` | Milisegundos (mínimo `2000`) | `4500` |
| `mostrar_flechas` | `si` \| `no` | `si` |
| `mostrar_puntos` | `si` \| `no` | `si` |

---

## Arquitectura de Archivos

```text
cartera-proyectos/
├── cartera-proyectos.php         # Arranque Singleton, constantes, ajustes por defecto y hooks
├── index.php                     # Protección silenciosa de directorio
├── uninstall.php                 # Limpieza opcional al desinstalar
├── README.md                     # Documentación del plugin
├── includes/
│   ├── index.php
│   ├── class-cdp-security.php    # Sanitización, validación, fecha auto-finalizado y .htaccess
│   ├── class-cdp-post-types.php  # Registro de CPT cdp_proyecto, taxonomías y columnas admin
│   ├── class-cdp-metaboxes.php   # Ficha técnica con pestañas, ODS, logos, galería y puntos mapa
│   ├── class-cdp-admin-pages.php # Panel de Ajustes (5 pestañas) y página "Acerca del Plugin"
│   ├── class-cdp-shortcode.php   # Catálogo [cartera_proyectos], filtros y modal accesible
│   ├── class-cdp-wpbakery.php    # Elemento WPBakery Page Builder y [cartera_proyectos_slider]
│   ├── class-cdp-ajax.php        # Endpoints AJAX seguros (filtros, modal, mapa, vistas, compartir)
│   └── class-cdp-updater.php     # Actualizaciones automáticas desde GitHub
└── assets/
    ├── index.php
    ├── css/
    │   ├── cdp-frontend.css      # Estilos de catálogo, tarjetas, mapa, modal, ODS y slider
    │   └── cdp-admin.css         # Estilos del editor de ficha técnica y ajustes
    ├── js/
    │   ├── cdp-frontend.js       # Filtros AJAX, Mapa Leaflet, modal, lightbox, ODS y slider
    │   └── cdp-admin.js          # Interactividad admin, media uploader, mapa y ODS
    └── images/
        └── plugin-icon.svg       # Ícono oficial del plugin
```

---

## Seguridad y Actualizaciones Automáticas

- **Bloqueo de acceso directo:** `if ( ! defined( 'ABSPATH' ) ) { exit; }` en todos los archivos PHP.
- **Protección de directorios:** archivos `index.php` silenciosos en cada carpeta y generación automática de `.htaccess` interno en activación.
- **Control estricto:** verificación de Nonces (`wp_verify_nonce` / `check_ajax_referer`), capacidades (`current_user_can`), sanitización/escape completo y tope anti-DoS (`CDP_MAX_POSTS_PER_PAGE`).
- **Actualizaciones automáticas:** conectado mediante `Update URI` a [`AbelDM/wp-plugins-updates`](https://github.com/AbelDM/wp-plugins-updates), mostrando las nuevas versiones directamente en **Escritorio → Actualizaciones** y **Plugins**.

---

## Instalación

1. Descarga el archivo `cartera-proyectos-1.11.0.zip` desde este repositorio o desde el repositorio de actualizaciones.
2. En WordPress, ve a **Plugins → Añadir nuevo → Subir plugin**, selecciona el `.zip` y haz clic en **Instalar ahora**.
3. Activa **Cartera de Proyectos**.
4. Configura colores, columnas y opciones del popup en **Cartera de Proyectos → Ajustes**.
5. Inserta `[cartera_proyectos]` en tu página principal de proyectos o agrega el elemento **Slider de Proyectos (Minimalista)** desde **WPBakery Page Builder**.

---

## Autor y Soporte

- **Autor:** Abel Daza
- **Contacto / WhatsApp:** [+51 994447715](https://wa.me/51994447715)
- **Repositorio del plugin:** https://github.com/AbelDM/cartera_proyectos
- **Repositorio de actualizaciones:** https://github.com/AbelDM/wp-plugins-updates
