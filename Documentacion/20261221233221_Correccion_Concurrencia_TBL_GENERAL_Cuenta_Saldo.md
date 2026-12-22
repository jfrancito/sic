# Corrección de concurrencia (`##TBL_GENERAL`) y tiempo de espera en Situación Financiera Cuenta Saldo

**Fecha y hora:** 2026-12-21 23:32:21  
**Opción:** `gestion-situacion-financiera-cuenta-saldo`  
**Versión de assets (`$version`):** `01.46` → `01.47`

---

## Prompt del usuario

> analiza y revisa la opcion con url (gestion-situacion-financiera-cuenta-saldo) cuando le doy buscar se queda pensando (imagen adjunta) y no termina ya va varios minutos, observacion cuando ejecute esa pantalla en el meta me retorno el siguiente error Failed to load resource: the server responded with a status of 500 (Internal Server Error)
> general.js?v=10.16:66 SQLSTATE[42000]: [Microsoft][ODBC Driver 11 for SQL Server][SQL Server]Ya hay un objeto con el nombre '##TBL_GENERAL' en la base de datos.
> situacionfinancieracuentasaldo.js?v=1797913314:114 Precarga completada en background.
> despues de casi 6 minutos me salio este mensaje(2da imagen) estaba procesando el periodo de octube en ambos sitemas, sic y meta para validar datos

---

## Diagnóstico

1. **Colisión de tabla temporal global `##TBL_GENERAL` provocada por la precarga en segundo plano:**
   - Al cambiar `#periodo_inicio_id` o `#periodo_fin_id`, `situacion_financiera_cuenta_saldo.js` disparaba automáticamente `POST /ajax-preload-situacion-financiera-cuenta-saldo` en segundo plano.
   - Ese endpoint ejecutaba `WEB.REPORTE_DIV_SALDOS` y `RPS.REPORTE_CUENTAS_COBRAR_PAGAR_CONTABILIDAD` (procedimientos pesados que toman decenas de segundos cada uno y que además crean la tabla temporal **global** `##TBL_GENERAL` en SQL Server).
   - Al hacer clic en **Generar** mientras la precarga aún corría en el servidor, ambas peticiones ejecutaban el mismo SP en paralelo: en `meta` colisionaron directamente sobre `##TBL_GENERAL`; en `SIC`, además, `actionAjaxPreloadReporteAdmin` no tenía `set_time_limit(0)` ni guardaba `$cacheKeyFilters`, por lo que `actionAjaxBuscarSituacionFinancieraCuentaSaldo` siempre calculaba `$force = true`, descartaba el caché (`Cache::forget`) y volvía a ejecutar ambos SP pesados duplicando el tiempo hasta exceder el timeout del servidor (~5-6 min).

---

## Cambios realizados

1. `public/js/app/situacion_financiera_cuenta_saldo.js`
   - Se eliminó la precarga automática en background (`preloadDivSaldos()`) al cambiar `#periodo_inicio_id` / `#periodo_fin_id`, evitando lanzar ejecuciones simultáneas de los SP pesados antes de presionar **Generar**.
2. `app/Traits/SituacionFinancieraCuentaSaldoTraits.php`
   - Se protegió la ejecución de `RPS.REPORTE_CUENTAS_COBRAR_PAGAR_CONTABILIDAD` con un bloqueo atómico `Cache::lock('lock_rps_tbl_general_485', 300)` (`block(180, ...)`) para impedir colisiones simultáneas sobre `##TBL_GENERAL` incluso entre distintos usuarios o pestañas.
3. `app/Http/Controllers/SituacionFinancieraCuentaSaldoController.php`
   - En `actionAjaxBuscarSituacionFinancieraCuentaSaldo`, se cambió `$force` a `false` para reutilizar el caché (120 min) indexado por empresa y rango exacto de fechas, sin descartar resultados ya calculados.
   - En `actionAjaxPreloadReporteAdmin`, se añadió `set_time_limit(0)`, `ini_set('memory_limit', '2048M')` y persistencia de `$cacheKeyFilters`.
4. `app/Providers/AppServiceProvider.php`
   - Se incrementó `$version` de `'01.46'` a `'01.47'`.

---

## Verificaciones ejecutadas

- `php -l` en `SituacionFinancieraCuentaSaldoController.php`, `SituacionFinancieraCuentaSaldoTraits.php` y `AppServiceProvider.php`: **0 errores**.
- `node --check` en `public/js/app/situacion_financiera_cuenta_saldo.js`: **0 errores**.
