# Migración de Opción: Reporte de Servicios en Planilla y Cuentas Contables (`reporte-servicios-planilla`)

**Fecha:** 2026-12-18 10:26:26  

## Prompt recibido
```text
reporte-servicios-planilla
esta opcion queremos migrar del proyecto @[c:\laragon\www\sic\proyecto\meta] a este proyecto utilizanod el skill @[c:\laragon\www\sic\.agents\skills\migrar-opcion-meta]
```

## Cambios realizados

1. **Modelo creado**
   - `app/Models/ServContServOsiris.php`: modelo Eloquent para `WEB.SERV_CONT_SERV_OSIRIS` (`$primaryKey = 'COD_SERV_CONT_SERV_OSIRIS'`, `$incrementing = false`, `$timestamps = false`, `$keyType = 'string'`).

2. **Trait exclusivo de la opción**
   - `app/Traits/ReporteServicioPlanillaTraits.php`: métodos con prefijo `rsp_` para combos de empresas (`STD.EMPRESA`), estados de configuración (`TODOS`, `CON_CUENTA`, `SIN_CUENTA`), ejecución del SP `WEB.RPT_SERVICIOS_PLANILLA_CUENTAS` con fechas en formato SQL Server seguro (`Ymd`), cálculo de indicadores resumen y obtención de cuentas contables activas por empresa y ejercicio desde `PlanContable` (`WEB.cuentacontables`).

3. **Controlador**
   - `app/Http/Controllers/ReporteServicioPlanillaController.php`:
     - `actionListarServiciosPlanilla`: pantalla principal con validación `user_url($idopcion, 'ver')`, filtros por defecto e indicadores iniciales.
     - `actionAjaxListarServiciosPlanilla`: respuesta JSON (`JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE`) para recargar Tabulator y contadores resumen.
     - `actionAjaxModalCambiarCuentaGasto`: modal AJAX para visualizar y asignar/cambiar la cuenta de gasto del servicio en `WEB.SERV_CONT_SERV_OSIRIS`.
     - `actionAjaxGuardarCuentaGasto`: validación de permisos, validación de parámetros, aislamiento multi-empresa (verificando que la cuenta contable pertenezca a la empresa y ejercicio del registro), transacción `DB::beginTransaction()` / `DB::commit()` / `DB::rollBack()`, auditoría desde sesión con fechas `Carbon::now()->format('Ymd H:i:s')` y creación de ID maestro con `gn_crear_id_maestra`.
     - `actionDescargarExcel`: respaldo servidor de exportación `.xls` con BOM UTF-8.

4. **Vistas Blade (Bootstrap 5 / Trezo)**
   - `resources/views/pages/reporte_servicios_planilla/lista.blade.php`: vista principal sin `<style>` ni `<script>` inline, controles `<x-form.select>` y `<x-form.input>` con íconos, tira de resumen (`Total Registros`, `Con Cuenta`, `Sin Cuenta`), contenedor Tabulator `.sic-tabulator` y modal Bootstrap 5 `.sic-modal`.
   - `resources/views/pages/reporte_servicios_planilla/partials/modal_cuenta_gasto.blade.php`: formulario del modal con diseño estándar `.sic-modal-header-wrap`, `.sic-form-section`, `<x-form.select>` con búsqueda Select2 y pie `.sic-modal-footer`.
   - `resources/views/pages/reporte_servicios_planilla/excel.blade.php`: plantilla HTML con BOM UTF-8 para respaldo de descarga servidor.

5. **JavaScript propio**
   - `public/js/app/reporte_servicios_planilla.js`: inicialización con `sicCrearTabla` respetando exactamente las 8 columnas y el orden de `proyecto/meta` (`#`, `EMPRESA`, `CÓDIGO PRODUCTO`, `SERVICIO`, `CATEGORÍA SERVICIO`, `NRO CUENTA GASTO`, `ESTADO`, `ACCIÓN`), apertura de modal por botón **Cambiar** o doble clic en fila, validación jQuery `sicValidarForm`, confirmación previa `sicConfirmar`, notificaciones `sicToast` y exportación `.xlsx` real con `sicDescargarExcel`.

6. **Estilos compartidos y versión**
   - `public/assets/css/sic-modulos.css`: estilos para chips de resumen, estados de cuenta de gasto y reglas de alto contraste para tema claro y oscuro (`[data-theme="dark"]`).
   - `routes/web.php`: registro de las 5 rutas equivalentes de `meta` dentro del middleware `authaw`.
   - `app/Providers/AppServiceProvider.php`: incremento de `$version` de `01.33` a `01.34` para refrescar CSS y JS en navegador.
