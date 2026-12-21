# Blindaje de Descarga `.xlsx` en PLAME, Planilla y Vacaciones

- **Fecha:** 2026-12-18 18:06:00
- **Versión de assets (`$version`):** `01.40` → `01.41`

## Prompt del usuario

> PERSISTE EL ERROR DE CREACION DEL EXCEL DE LOS 3 REPORTES DESCARGAR PLAME, DESCARGAR PLANILLA, DESCARGAR VACACIONES, RECUERDA UTILIZAR EL SKILL DE MIGRACION `.agents/skills/migrar-opcion-meta/SKILL.md`

---

## Diagnóstico
- En la captura del usuario el archivo descargado seguía siendo `Resumen Plame - 004 (2026-12-18) (3).xls` (el respaldo directo del navegador por navegación al `href` en lugar del `.xlsx` de ExcelJS).
- Causa: los enlaces del menú desplegable conservaban `href` directo hacia la ruta del servidor (en lugar de `href="#"` + `data-url="..."`), por lo que si la pestaña no recargó con `Ctrl+F5` o el navegador seguía el `href`, se descargaba el `.xls` HTML/XML.

## Cambios realizados
1. **`public/js/app/asiento_planilla.js`**:
   - Se cambiaron los 3 ítems del menú (`Descargar Plame`, `Descargar Planilla`, `Descargar Vacaciones`) a `href="#" data-url="..."` para impedir cualquier navegación directa al fallback `.xls`.
   - Se agregaron cabeceras explícitas `X-Requested-With: XMLHttpRequest` y `Accept: application/json` en las 3 peticiones `$.ajax` para garantizar la respuesta JSON y la generación `.xlsx` real con ExcelJS.
2. **`app/Providers/AppServiceProvider.php`**:
   - Se incrementó `$version` de `'01.40'` a `'01.41'` y se ejecutó `php artisan view:clear`.
