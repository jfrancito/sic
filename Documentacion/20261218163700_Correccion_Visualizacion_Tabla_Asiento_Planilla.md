# Corrección de Visualización de Tabla en Asientos Laborales (`gestion-asiento-planilla`)

- **Fecha:** 2026-12-18 16:37:00
- **Versión de assets (`$version`):** `01.36` → `01.37`

## Prompt del usuario

> en la opcion con url () no se visualiza ningun dato le doy actualizar y me indica la cantidad de registros pero no se visualizan, revisa y corrige ese problema, analiza si fallo algo de la migracion del paso anterior

---

## Diagnóstico
- Al cargar `/gestion-asiento-planilla/{idopcion}` o pulsar **Actualizar**, el servidor devolvía correctamente los 24 registros de `CON.PERIODO` (el toast mostraba *"Periodos actualizados (24 registros)"*), pero el cuerpo de la tabla Tabulator quedaba en blanco.
- **Causa raíz:** En `public/js/app/asiento_planilla.js`, el `formatter` de la columna `Opcion` invocaba `ruta(...)` para construir los enlaces de descarga y configuración, pero la función helper `ruta(path)` no estaba definida ni globalmente en `general.js` ni localmente dentro del archivo JS. Esto producía `ReferenceError: ruta is not defined` al renderizar la primera fila y Tabulator abortaba el pintado de todas las filas.

## Cambios realizados
1. **`public/js/app/asiento_planilla.js`**:
   - Se agregó el helper local `function ruta(path) { return (window.baseUrl || '').replace(/\/$/, '') + path; }` dentro del IIFE.
   - Se ajustó el ancho de la columna `Item` (`75` → `85`) para que el encabezado no se trunque y se agregó `widthGrow: 2` en `Nombre` para mejor distribución horizontal.
2. **`app/Providers/AppServiceProvider.php`**:
   - Se incrementó `$version` de `'01.36'` a `'01.37'` para forzar la recarga del archivo JS en el navegador.
3. **Verificación cruzada**:
   - Se verificaron todos los archivos en `public/js/app/*.js` confirmando que ningún otro módulo tenía llamadas a `ruta(` sin definir.
