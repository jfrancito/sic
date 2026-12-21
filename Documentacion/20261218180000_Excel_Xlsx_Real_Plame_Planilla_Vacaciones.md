# Exportación `.xlsx` Real con ExcelJS en Descargas de PLAME, Planilla y Vacaciones

- **Fecha:** 2026-12-18 18:00:00
- **Opción:** `gestion-asiento-planilla`
- **Versión de assets (`$version`):** `01.39` → `01.40`

## Prompt del usuario

> VERIFICA QUE ESOS 3 REPORTES SE GENEREN CORRECTAMENTE SIN ERRORS, YA QUE HE INTENTADO DESCARGAR EL PLAME Y ME SALIO EL ERROR DE LA 2DA IMAGEN (EL FORMATO Y LA EXTENSION DEL ARCHIVO NO COINCIDEN)

---

## Diagnóstico
- Las 3 descargas del menú de acciones de `gestion-asiento-planilla` (**Descargar Plame**, **Descargar Planilla** y **Descargar Vacaciones**) devolvían contenido HTML/SpreadsheetML XML con extensión `.xls`, lo que provocaba la alerta de Microsoft Excel *"El formato y la extensión del archivo no coinciden"*.
- Adicionalmente, el endpoint externo de Vacaciones puede demorar ~23 segundos en calcular 6 meses de promedios, por lo que `CURLOPT_TIMEOUT` se amplió de `25s` a `90s` (manteniendo `CURLOPT_CONNECTTIMEOUT => 5`).

## Cambios realizados
1. **`app/Traits/AsientoPlanillaTraits.php`**:
   - Se incrementó `CURLOPT_TIMEOUT` a `90` segundos en `ap_buscar_planilla_curl()`.
   - Se implementaron `ap_armar_payload_plame()`, `ap_armar_payload_planilla()` y `ap_armar_payload_vacaciones()` para estructurar encabezados, filas y totales en formato JSON limpio respetando las mismas columnas exactas de `meta`.
2. **`app/Http/Controllers/AsientoPlanillaController.php`**:
   - Se actualizaron `actionDescargarDeclaracionPlame`, `actionDescargarPlanilla` y `actionDescargarVacaciones` para responder JSON estructurado (y errores controlados `422`/`500` en JSON) cuando la solicitud es AJAX/JSON.
3. **`public/js/app/asiento_planilla.js`**:
   - Se añadieron las clases `.descargarPlameXlsx`, `.descargarPlanillaXlsx` y `.descargarVacacionesXlsx` al menú de acciones.
   - Se implementó la generación real de archivos **`.xlsx` con ExcelJS** y estilos corporativos SIC (encabezados `#1D3A6D` con borde dorado `#F59E0B`, merges de secciones, filas congeladas, auto-filtros, zebra suave `#F8FAFC` y formato numérico `#,##0.00`):
     - **PLAME**: 2 hojas nativas (`Resumen Plame` con 64 columnas + `Consolidado Plame` con cuadros de Pensiones y Tributos).
     - **Planilla Mensual**: hoja completa (83 columnas dinámicas con ingresos, aportes, descuentos y totales).
     - **Vacaciones**: hoja completa (51 columnas con los 6 bloques de conceptos de los últimos 6 meses y totales).
4. **`app/Providers/AppServiceProvider.php`**:
   - `$version` incrementada de `'01.39'` a `'01.40'`.
