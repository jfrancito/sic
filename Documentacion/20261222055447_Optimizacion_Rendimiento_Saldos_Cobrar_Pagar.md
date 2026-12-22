# Optimización de rendimiento sin modificar SP en Saldos Cobrar / Pagar (`gestion-saldos-cobrar-pagar`)

**Fecha y hora:** 2026-12-22 05:54:47  
**Opción:** `gestion-saldos-cobrar-pagar`  
**Versión de assets (`$version`):** `01.48` → `01.49`

---

## Prompt del usuario

> la opcion con url (gestion-saldos-cobrar-pagar/) tambien demora mucho me parece podrias revisar y ver que opciones de mejora podrias implementar sin mover procedimientos almacenados

---

## Mejoras implementadas (sin modificar ningún procedimiento almacenado)

Esta opción ejecuta el SP pesado `RPS.REPORTE_CUENTAS_COBRAR_PAGAR_CONTABILIDAD` (el mismo que usa la tabla temporal global `##TBL_GENERAL`). Se aplicaron 5 optimizaciones en Laravel/PHP y JavaScript:

1. **Bloqueo atómico (`Cache::lock`) + `READ UNCOMMITTED` + limpieza de `##TBL_GENERAL`** (`app/Traits/ReporteCuentaSaldoTraits.php`):
   - Se añadió `SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED` para evitar esperas por locks de escritura en tablas contables/comerciales.
   - Se protegió la ejecución del SP con `Cache::lock('lock_rps_tbl_general_485', 300)` (compartido con `SituacionFinancieraCuentaSaldoTraits`) y limpieza preventiva/posterior de `tempdb..##TBL_GENERAL`, evitando colisiones simultáneas entre pestañas o usuarios.
2. **Caché inteligente de 30 minutos + reutilización de consulta general** (`app/Traits/ReporteCuentaSaldoTraits.php`, `app/Http/Controllers/ReporteCuentaSaldoController.php`):
   - Los resultados se cachean por empresa + fecha + TC venta/compra + centro + tipo cuenta durante 30 minutos (con soporte de parámetro opcional `forzar=1` para refrescar).
   - Si ya se consultó "Todos" (`tipo_cuenta = ''`) y luego el usuario filtra solo `Cobrar ('C')` o `Pagar ('P')` con la misma fecha/centro/TC, se filtra instantáneamente desde caché sin volver a ejecutar el SP en SQL Server.
   - Se agregó `ini_set('memory_limit', '2048M')` en `actionAjaxListarReporteCuentasSaldo`.
3. **Eliminación de `Carbon::parse()` dentro del bucle por fila** (`app/Traits/ReporteCuentaSaldoTraits.php`):
   - Se reemplazó `Carbon::parse($fecDocRaw)` por corte directo `substr($fecDocRaw, 0, 10)` (o `strtotime` como fallback), reduciendo significativamente el consumo de CPU/memoria al procesar miles de filas.
4. **Carga diferida (*lazy*) de las 4 tablas Tabulator por pestaña** (`public/js/app/saldos_cobrar_pagar.js`):
   - Al recibir el JSON, solo se renderiza la tabla de la pestaña visible (`setData`); las otras 3 pestañas se marcan como pendientes y se renderizan recién al hacer clic en ellas (`shown.bs.tab`), evitando congelar el navegador al procesar 4 tablas grandes a la vez.
   - Se reinicia `yaConsultado = false` al modificar cualquier filtro para garantizar que "Descargar Excel" siempre corresponda a los filtros actuales.
5. **Versionado de assets** (`app/Providers/AppServiceProvider.php`):
   - Se incrementó `$version` de `'01.48'` a `'01.49'`.

---

## Verificaciones ejecutadas

- `php -l` en `ReporteCuentaSaldoTraits.php`, `ReporteCuentaSaldoController.php` y `AppServiceProvider.php`: **0 errores**.
- `node --check` en `public/js/app/saldos_cobrar_pagar.js`: **0 errores**.
