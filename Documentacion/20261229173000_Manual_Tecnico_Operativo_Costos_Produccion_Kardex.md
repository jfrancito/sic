# Manual Técnico y Operativo — Módulo de Costo de Producción y Kardex (SIC)

- **Sistema:** SIC (Sistema Contable Integral — Laravel 13 + PHP 8.3 + SQL Server)
- **Fecha:** 2026-12-29
- **Propósito:** Documentar la arquitectura, el procedimiento oficial de cierre mensual, el mapa de base de datos/SPs, los comandos Artisan de descarga masiva a Dropbox (`10.1.0.201`) y el diagnóstico de incidencias frecuentes para reducir la dependencia de personas clave (levantamiento de observaciones Valtx — Secciones 3.6, 3.9 y Problema 7).

---

## 1. Arquitectura del Módulo

### 1.1 Opciones Web (9 módulos migrados a Laravel 13)

| Opción (`WEB.opciones.pagina`) | Controlador | Trait principal | Propósito |
|---|---|---|---|
| `gestion-procesar-kardex` | `ProcesarKardexController` | `app/Traits/ProcesarKardex/*` (11 traits) | Ejecución en segundo plano de Cáscara y Maquilas, cancelación segura, validación Cta 201111/PT y asignación CIF. |
| `gestion-ple-kardex-envases` | `CostoProduccionController` | `CostoProduccionTraits` | Hoja de Trabajo de Costo (`HOC`), Validación (`VAL`), Costo Detalle (`DET`), desglose por lote (`CU`) y Producción Lineal/Vertical. |
| `gestion-kardex-cascara` | `KardexCascaraController` | `KardexCascaraTraits` | Kardex de existencias por variedad/producto (Cáscara, PT, Envases, Bobinas, Materiales Auxiliares) y resúmenes `SOLES`/`KG`/`RESUMEN`. |
| `gestion-resumen-costo` | `ResumenCostoController` | `ResumenCostoTraits` | Ecuación Costo Venta (`EC`), Resumen Costo Producción (`RC`) y Comparación de Costos (`CC`). |
| `gestion-costo-produccion-vs-90` | `CostoProduccionVs90Controller` | `CostoProduccionVs90Traits` | Conciliación mensual y multimensual de Saldo Contable Clase 90 vs Costo Calculado vs Costo Prorrateado (`web.costo_produccion_detalle`). |
| `gestion-costo-servicio-vs-70` | `CostoServicioVs70Controller` | `CostoServicioVs70Traits` | Conciliación de Costo de Servicio vs Cuenta 70. |
| `gestion-saldo-kardex-procesos` | `SaldoKardexProcesosController` | `SaldoKardexProcesosTraits` | Consulta de saldos de Kardex por procesos a una fecha de corte. |
| `gestion-inventario-vs-20` | `InventarioVs20Controller` | `InventarioVs20Traits` | Conciliación de Inventario valorizado vs Cuenta 20/24/26 (con modales de compras, ventas, ingresos y salidas). |
| `gestion-distribucion-90` | `Distribucion90Controller` | `Distribucion90Traits` | Distribución de cuentas Clase 90 por proceso y centro. |

### 1.2 Servicios y Soporte Compartido (S.O.L.I.D.)
- `app/Services/ProcesarKardexProcessManager.php`: detecta, detiene por PID y confirma el término real del worker `kardex:procesar-fondo {id}` antes de restaurar saldos o limpiar tablas.
- `app/Services/DropboxReportesSyncService.php`: sincroniza los archivos `.xls` generados por los comandos Artisan hacia `\\10.1.0.201\costos-produccion\<subcarpeta>\<YYYYMMDD>` mediante copia atómica (`.tmp` → archivo final) con reemplazo seguro.
- `app/Support/ExcelSpreadsheetXmlWriter.php`: generador streaming (`XMLWriter`) de libros `.xls` multi-hoja sin dependencias externas ni `ext-zip`.
- `app/Traits/Console/DescargarReporteHelpersTrait.php`: catálogos y utilidades compartidas de los 5 comandos de descarga.

### 1.3 Empresas y Centros
- **Empresas:**
  - `IACHEM0000010394` — Induamerica Internacional S.A.C.
  - `IACHEM0000007086` — Induamerica Comercial S.A.C.
- **Centros:**
  - `CEN0000000000001` — Chiclayo
  - `CEN0000000000004` — Rioja
  - `CEN0000000000006` — Bellavista
  - `CEN0000000000002` — Lima

---

## 2. Procedimiento Oficial de Cierre Mensual de Costos

> **Recomendación operativa (Problema 8 Valtx):** ejecutar los reprocesos pesados y las descargas masivas fuera del horario pico de operación de OSIRIS para evitar contención en SQL Server.

### Paso 1: Pre-requisitos contables antes de costear el mes
1. Verificar que **Contabilidad** haya cerrado compras, notas de crédito, planillas y depreciación de activos fijos del mes.
2. Actualizar `dbo.Cif_Produccion` del período ejecutando en SQL Server (limpiando primero el período a recargar si existió una carga previa):
   ```sql
   EXEC WEB.cargarcifproduccion 'YYYY-MM-01', 'IACHEM0000010394';
   EXEC WEB.cargarcifproduccion 'YYYY-MM-01', 'IACHEM0000007086';
   ```
3. Verificar que `dbo.sueldo_proceso` tenga cargada la planilla del período (`PERIODO_COR = 'YYYYMM'`) con `PLANILLA_KX` asignado a procesos que efectivamente tuvieron órdenes de producción en cada sede.
4. Verificar en `WEB.depreciacionesactivosfijos` / `WEB.activosfijos` que los activos de `centro_costo = 'Producción'` estén depreciados para el mes.

### Paso 2: Procesamiento de Kardex (`gestion-procesar-kardex`)
1. Ingresar a **`/gestion-procesar-kardex/{idopcion}`**.
2. Seleccionar empresa, año, mes, centro (`TOD` para cierre completo) y tipo de proceso:
   - `COMPLETO`: prepara respaldo histórico de saldos iniciales → procesa **Arroz Cáscara** → cierra y concilia Cta 241111 → ejecuta **Maquilas Pasada 1** (costeo base) → **Maquilas Pasada 2** (servicios facturados) → sincroniza cierre → genera asientos contables automáticos → actualiza respaldo histórico del mes siguiente.
   - `CASCARA` o `MAQUILAS`: permite reprocesar únicamente una fase preservando intactos los saldos y registros de la otra fase.
3. Monitorear el progreso en pantalla (o revisar `storage/logs/kardex_cmd_{id}.log`).
4. **Si se requiere cancelar un proceso en ejecución:** usar el botón **Cancelar** de la pantalla. El controlador verifica permisos, pertenencia de empresa, **confirma que el PID del worker terminó** antes de tocar tablas y restaura/limpia **únicamente el `tipo_proceso`** del histórico cancelado.

### Paso 3: Validación y Conciliación Contable
1. **`gestion-costo-produccion-vs-90`**: validar el mes individual y el acumulado anual (`01-01-YYYY` al fin de mes) para Internacional y Comercial. Tanto `Diferencia (Saldo - Calculado)` como `Dif Calc–Prorr` deben cerrar en `0.00` (tolerancia de redondeo ±`0.01`).
2. **`gestion-costo-servicio-vs-70`**: validar cuadre de servicios facturados vs Clase 70.
3. **`gestion-inventario-vs-20`**: validar cuadre de inventario valorizado de Kardex vs Cuentas 20/24/26.
4. **`gestion-resumen-costo` (modo `EC`)**: validar Ecuación de Costo de Venta (todas las filas de validación en verde).

### Paso 4: Descarga Masiva y Sincronización a Dropbox (`10.1.0.201`)
Ejecutar los 5 comandos Artisan (ejemplo acumulado Ene–Nov):
```powershell
php artisan kardex:descargar-reporte-costo --desde=01-01-2026 --hasta=30-11-2026
php artisan kardex:descargar-reporte-costo-detalle --desde=01-01-2026 --hasta=30-11-2026
php artisan kardex:descargar-reporte-validacion --desde=01-01-2026 --hasta=30-11-2026
php artisan kardex:descargar-reporte-ecuacion-costo --desde=01-01-2026 --hasta=30-11-2026
php artisan kardex:descargar-reporte-kardex --desde=01-01-2026 --hasta=30-11-2026
```

Al concluir cada comando, `DropboxReportesSyncService` copia y reemplaza automáticamente todos los `.xls` generados en `\\10.1.0.201\costos-produccion\<subcarpeta>\<YYYYMMDD>\`:
- `reportes_costo_produccion\YYYYMMDD`
- `reportes_costo_detalle\YYYYMMDD`
- `reportes_validacion_costo\YYYYMMDD`
- `reportes_ecuacion_costo_venta\YYYYMMDD`
- `reportes_kardex\YYYYMMDD`

**Variables `.env` requeridas en el equipo que ejecuta los comandos:**
```env
REPORTES_DROPBOX_ENABLED=true
REPORTES_DROPBOX_BASE_PATH='\\10.1.0.201\costos-produccion'
REPORTES_DROPBOX_SHARE_ROOT='\\10.1.0.201\costos-produccion'
REPORTES_DROPBOX_USER=
REPORTES_DROPBOX_PASSWORD=
```
*(Opciones CLI adicionales en los 5 comandos: `--dropbox-dir=<ruta>` para pruebas y `--no-sync` para omitir la sincronización en una corrida puntual).*

---

## 3. Mapa de Base de Datos y Procedimientos Almacenados

### Tablas críticas
- `ALM.REGISTRO_KARDEX` — Movimientos valorizados de Kardex (Cáscara, PT, Envases, Bobinas, Cascarilla).
- `ALM.SALDO_INICIAL_KARDEX` y `ALM.SALDO_INICIAL_KARDEX_HISTORICO` — Saldos iniciales y respaldos históricos por mes.
- `WEB.kardex_saldo` y `WEB.KardexSaldoHistorico` — Saldos consolidados web y sus respaldos mensuales.
- `WEB.costo_materia_prima` y `WEB.costo_produccion_detalle` — Costo de producción prorrateado (`tipo = 'CP'`, `tipo_det` = `MPR/BOB/ENV/AUX/MNO/ENE/DEP/...`).
- `WEB.historico_proceso_kardex` — Bitácora de ejecuciones en segundo plano, etapa, avance y errores.
- `dbo.Cif_Produccion`, `dbo.sueldo_proceso`, `dbo.tb_ConsumoMatAux`, `dbo.tb_DatosKardex` — Insumos operativos de costos.
- `WEB.depreciacionesactivosfijos` y `WEB.activosfijos` — Depreciación mensual por activo y centro de costo.

### Versionado de Procedimientos Almacenados
Los **47 procedimientos almacenados** invocados por el módulo de Costos y Kardex están respaldados y versionados en Git en:
- `database/sql/costos_kardex/README.md` (índice completo) y `database/sql/costos_kardex/*.sql`.

---

## 4. Guía Rápida de Diagnóstico de Incidencias Comunes

| Síntoma en `Costo Producción vs 90` | Causa habitual | Acción correctiva |
|---|---|---|
| Diferencia en `902211` / `902222` u otra cuenta CIF | Asientos modificados o Notas de Crédito registradas/reclasificadas **después** de la última carga de `dbo.Cif_Produccion`. | Recargar `dbo.Cif_Produccion` vía `WEB.cargarcifproduccion` para el mes y (si se requiere actualizar prorrateo) reprocesar Maquilas del mes. |
| `Dif = 0.00` pero `Dif Calc–Prorr > 0` en `902111` | En `dbo.sueldo_proceso` existe planilla asignada a una sede/proceso (`PLANILLA_KX`) que tuvo **0 órdenes** en `prd.PRODUCCION` ese mes. | Revisar con Contabilidad/Costos y reasignar `PLANILLA_KX` a un proceso activo de esa sede (ej. `PILADO`), luego reprocesar Maquilas de esa sede. |
| Diferencia en `902111` (`Saldo > Calculado`) | Facturas de compras (ej. seguros MAPFRE) contabilizadas directamente en cuenta de planilla `902111` en lugar de una cuenta CIF. | Reclasificar contablemente la factura o incorporarla según criterio contable. |
| Diferencia en `901125` (`Saldo > 0`, `Calc = 0`) | Compra directa contabilizada en `901125` sin movimiento de `OPERACION LIKE '%CONSUMO%'` en `ALM.REGISTRO_KARDEX` (`BOBINAS`). | Regularizar el consumo en Kardex o reclasificar el asiento a cuenta de inventario (Clase 25/26). |
| Pequeñas diferencias cruzadas entre `902233/902234/902237` que suman `0.00` neto | Activos en `WEB.activosfijos` cuyo texto `tipo_activo` (ej. `Equipos Diversos - Otros`) no coincide con su `cuenta_debe` (`684113` / `684121`). | Corregir el `tipo_activo` de esos activos en el maestro de Activos Fijos para alinear clasificación operativa y contable. |
| Proceso `EN_PROCESO` fallido por datos incompletos | Orden con solo salida (`S`) sin ingreso (`E`), costo negativo o precio de MP en `0`. | El motor lanza `RuntimeException` controlada (sin `dd()`), marca `FALLIDO` y guarda el detalle exacto (orden, empresa, centro, producto) en `motivo_error` y `storage/logs/laravel.log`. |

---

## 5. Pruebas Automatizadas y Verificación Previa a Cambios

Antes de subir cualquier modificación al módulo de Costos y Kardex, ejecutar:
```powershell
php artisan test tests/Unit/CostosKardex tests/Feature/CostosKardex
```
La suite verifica automáticamente:
- Generación XML multi-hoja válida (`ExcelSpreadsheetXmlWriterTest`).
- Sincronización y reemplazo atómico en Dropbox (`DropboxReportesSyncServiceTest`).
- Parametrización SQL, separación `CASCARA`/`MAQUILAS` y `ProcesarKardexProcessManager` (`ProcesarKardexSecurityTest`).
- Gate de auditoría Valtx (`CostosKardexAuditComplianceTest`): 0 `dd()`/`dump()`/`print_r()` activos, 0 `catch` vacíos, 0 rutas `Route::any` en costos/kardex y registro completo de comandos Artisan.

---

## 6. Hoja de Ruta Pendiente (Fase 3 y Coordinación Externa)

1. **Modularización progresiva (Fase 3):** dividir en servicios especializados `LlenarMateriaPrimaKardex` (2,164 L), `LlenarMateriaPrimaKardexCompactado` (1,241 L), `SincronizarCierreMesKardex` (1,131 L), `LlenarMateriaPrimaKardexCascaraProceso` (618 L), `cp_obtener_hoja_trabajo_costo` (588 L) y consolidar las 4 funciones de conciliación repetidas de `ValidacionCuentasPTTrait.php`.
2. **Código observado en desuso (pendiente confirmación de negocio):** `CostoProduccionRecalculoCostoServTraits::RecalcularCostoProduccion_Servicios_Anterior` (361 líneas) permanece intacto por política de cero regresión; evaluar su retiro formal con el responsable de Costos.
3. **Retiro controlado de `(NOLOCK)` (coordinación con DBA):** evaluar la activación de `READ_COMMITTED_SNAPSHOT ON` en SQL Server antes de retirar las 330 apariciones de `(NOLOCK)` en Costos/Kardex para eliminar lecturas sucias sin bloquear OSIRIS.
4. **Entorno de QA dedicado:** toda prueba de recálculo debe ejecutarse contra una base de datos de pruebas restaurada, nunca contra la BD productiva de OSIRIS.
