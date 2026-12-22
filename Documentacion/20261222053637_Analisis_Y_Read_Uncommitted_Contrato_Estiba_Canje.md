# Análisis de rendimiento y `READ UNCOMMITTED` en Reporte Contratos Estibas Sin Canje (`gestion-de-contrato-estiba-canje`)

**Fecha y hora:** 2026-12-22 05:36:37  
**Opción:** `gestion-de-contrato-estiba-canje`

---

## Prompt del usuario

> cuando busco registros en la opcion con url (gestion-de-contrato-estiba-canje) se demora mucho analiza y revisa por que pasa eso.

---

## Diagnóstico

Al inspeccionar el código PHP/JS de SIC y la definición del procedimiento almacenado `WEB.REPORTE_CONTRATOS_ESTIBAS_SIN_CANJE` en SQL Server:

1. **Tiempos sin concurrencia en `10.1.1.180`:**
   - `2026-01-01` al `2026-12-22`: 504 filas en **0.68 s**.
   - `2020-01-01` al `2026-12-22`: 629 filas en **2.21 s**.
2. **Causas de lentitud/bloqueo dentro del SP `WEB.REPORTE_CONTRATOS_ESTIBAS_SIN_CANJE`:**
   - En el segundo bloque del `UNION ALL` (*ESTIBAS DE SALIDA*), las tablas transaccionales `CMP.DOCUMENTO_CTBLE DC`, `CMP.REFERENCIA_ASOC RFD` y `CMP.DOCUMENTO_CTBLE DC2` **no tienen `(NOLOCK)`**. Cuando hay transacciones activas en el ERP, el SP se queda esperando bloqueos compartidos (`LCK_M_S`).
   - El filtro `AND CONVERT(VARCHAR(10), DC.FEC_USUARIO_CREA_AUD, 105) BETWEEN @FEC_INICIO AND @FEC_FIN` aplica una función sobre la columna fecha, impidiendo el uso de índices y forzando un *full table scan* sobre `CMP.DOCUMENTO_CTBLE`.
   - Existen `LEFT JOIN` a tablas no utilizadas en el `SELECT` (`CMP.CONTRATO`, `CON.CUENTA_CONTABLE`, `CMP.CATEGORIA`, `CMP.REFERENCIA_ASOC`, `CMP.DOCUMENTO_CTBLE DC2`, `STD.TIPO_DOCUMENTO`).

---

## Cambios realizados en SIC (sin modificar la BD)

1. `app/Traits/ReporteContratoEstibaCanjeTraits.php`:
   - Se agregó `DB::connection('sqlsrv')->statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');` antes de ejecutar `WEB.REPORTE_CONTRATOS_ESTIBAS_SIN_CANJE` para evitar bloqueos sobre `CMP.DOCUMENTO_CTBLE` y `CMP.REFERENCIA_ASOC` cuando existen transacciones concurrentes.
2. `app/Http/Controllers/ReporteContratoEstibaCanjeController.php`:
   - Se agregó `ini_set('memory_limit', '-1');` en `actionAjaxListarReporte`.

---

## Verificaciones ejecutadas

- `php -l` en `ReporteContratoEstibaCanjeTraits.php` y `ReporteContratoEstibaCanjeController.php`: **0 errores**.
