# Cartera de Proyectos (Plugin WordPress)

Plugin profesional, ligero y blindado en seguridad para WordPress orientado a gestionar y exhibir portafolios de proyectos sociales, ambientales e institucionales.

## Características principales

- **Custom Post Type `cdp_proyecto`** con taxonomías editables **Líneas de Acción** (`cdp_linea_accion`, con 4 términos precargados al activar) y **Lugares / Territorios** (`cdp_lugar`).
- **Ficha Técnica Completa (Meta Boxes)** con pestañas: Estado (`En ejecución` / `Finalizado`), URL personalizable, comportamiento del botón (`Modal` o redirección externa), Ejecutor, Co-ejecutor, Con el apoyo de, Con el auspicio de, Temporalidad y selector visual de los **17 ODS oficiales de la ONU**.
- **Shortcode responsivo e interactivo**:
  ```text
  [cartera_proyectos columnas="3" mostrar_filtros="si" orden="DESC"]
  ```
- **Filtros AJAX en tiempo real** sin recargar la página (Línea de Acción, Lugar, Estado, búsqueda y paginación) + **Modal accesible de ficha técnica**.
- **Actualizaciones automáticas** integradas mediante `AbelDM/wp-plugins-updates`.
- **Seguridad reforzada**: `ABSPATH` guard en todos los archivos PHP, archivos `index.php` silenciosos, generación de `.htaccess` interno, verificación estricta de Nonces/capacidades y tope anti-DoS.

## Autor y Soporte

- **Autor:** Abel Daza
- **Contacto / WhatsApp:** [+51 994447715](https://wa.me/51994447715)
