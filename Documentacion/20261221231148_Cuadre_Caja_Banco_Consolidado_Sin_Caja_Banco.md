# Cuadre Caja Banco: Mostrar Tablero Consolidado sin seleccionar Caja/Banco

**Fecha y hora:** 2026-12-21 23:11:48  
**Opción:** `gestion-de-cuadre-caje-banco`  
**Versión de assets (`$version`):** `01.45` → `01.46`

---

## Prompt del usuario

> en la opcion con url (gestion-de-cuadre-caje-banco) del proyecto meta se muestra una tabla con un consolidado de datos aun que no se haya seleccionado un valor para caja o banco añade este funcionalidad en el proyecto sic

---

## Cambios realizados

Se replicó el comportamiento de `proyecto/meta` en la opción **Cuadre Caja Banco** (`gestion-de-cuadre-caje-banco`) para permitir consultar y mostrar el tablero de **Conciliación y Cuadre de Saldos**, los **4 KPIs**, los **filtros rápidos** y la tabla Tabulator incluso cuando no se ha seleccionado ninguna Caja / Banco (basta con seleccionar un **Periodo** y presionar **Buscar**):

1. `resources/views/pages/cuadre_caja_banco/lista.blade.php`
   - Se eliminó el atributo `required="required"` del `<x-form.select name="caja_banco_id">` para permitir la búsqueda sin Caja / Banco seleccionada.
2. `app/Http/Controllers/CuadreCajaBancoController.php`
   - En `actionAjaxListaCuadreCajaBanco`, se cambió la validación de `caja_banco_id` de `required|string` a `nullable|string` y se normalizó el valor vacío (`''`).
3. `app/Traits/CuadreCajaBancoTraits.php`
   - En `ccb_obtener_cuadre`, cuando `$cajaBancoId === ''`, se retorna el resumen del periodo (`periodo_nombre`, `periodo_rango`, `fecha_saldo_ini`, `cuenta_banco => ''`, saldos en `0.00`, KPIs en `0`, `es_cuadrado => true`) y `operaciones => []`, idéntico al comportamiento de `proyecto/meta`.
4. `public/js/app/cuadre_caja_banco.js`
   - Se normalizó `lastCajaBancoId = $('#caja_banco_id').val() || ''` y se actualizó el placeholder inicial de Tabulator.
5. `app/Providers/AppServiceProvider.php`
   - Se incrementó `$version` de `'01.45'` a `'01.46'`.

---

## Verificaciones ejecutadas

- `php -l` en `CuadreCajaBancoController.php`, `CuadreCajaBancoTraits.php` y `AppServiceProvider.php`: **0 errores**.
- `node --check` en `public/js/app/cuadre_caja_banco.js`: **0 errores**.
- `php artisan view:cache` y `php artisan view:clear`: **OK**.
