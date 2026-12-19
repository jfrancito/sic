# Corrección de Validación de Centros de Costo en Asientos de Gratificación, CTS, Vacaciones y Verificación

- **Fecha:** 2026-12-18 17:50:00
- **Opción:** `gestion-asiento-planilla`

## Prompt del usuario

> EN EL PASO 4 CREAR ASIENTO GRATIFICACION(04) ME SALE ESE ERROR, PERO AL DIRIGIRME AL ENLACE DE CONFIGURAR CENTRO DE COSTOS Y BUSCAR LOS CARGOS NO ESTAN SIN CENTRO DE COSTOS REVISA ESO Y CORRIGE POR FAVOR

---

## Diagnóstico
- Al ejecutar **Crear Asiento Gratificación (04)** para el periodo `2026-10` (Induamerica Internacional), el modal mostraba 5 cargos sin centro de costo (`ENFERMERA OCUPACIONAL`, `AUXILIAR DE ALMACEN`, `JEFE DE MANTENIMIENTO`, `PLANNER DE MANTENIMIENTO`, `SUPERVISOR DE TRADE MARKETING`).
- Sin embargo, al consultar la tabla `cargos` en `BDPLAINDUMOL` (`sqlsrv_p`), los 5 cargos (`PRMAECEN000000001483`, `1479`, `1488`, `1481`, `1491`) **sí tenían** `distribucion` y `grupo_centro_costo` asignados.
- **Causa raíz:** El endpoint externo `http://172.16.1.153:82/plaindumol/api/...` devolvía `distribucion = NULL` y `grupo_centro_costo = NULL` para esos 5 cargos (datos desfasados respecto a `BDPLAINDUMOL`, donde se guardan las modificaciones de *Configuración Centro Costo por Trabajador*).

## Cambios realizados
1. **`app/Traits/AsientoPlanillaTraits.php`**:
   - Se agregaron `ap_mapa_cargos_bd(string $empresaPlanilla)` y `ap_enriquecer_vacaciones_centros_costo(array $valoresPlanillaVa, string $empresaPlanilla)` para consultar `distribucion` y `grupo_centro_costo` vigentes directamente desde `sqlsrv_p.cargos` (por `cargo_id` y respaldo por descripción de cargo).
   - Se actualizó `ap_array_calculo(array $valoresPlanilla, string $empresaPlanilla)` para priorizar los valores vigentes de `BDPLAINDUMOL` sobre los nulos del API.
2. **`app/Http/Controllers/AsientoPlanillaController.php`**:
   - Se pasó `$empresaPlanilla` a `ap_array_calculo()` en **Verificación (01)**, **Gratificación (04)** y **CTS (05)**, y se aplicó `ap_enriquecer_vacaciones_centros_costo()` en **Vacaciones (06)**.

## Verificación
- `php -l` sin errores en los archivos modificados.
- Prueba en vivo para `2026-10` (Induamerica Internacional): **0 cargos sin centro de costo**, **19 líneas**, **Debe MN 101,637.38 = Haber MN 101,637.38**.
