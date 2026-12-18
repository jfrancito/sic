# Migración de Opción: Distribución de Costo y Gasto / Trabajador Centro de Costo (`gestion-trabajador-centro-costo`)

**Fecha:** 2026-12-18 10:52:05  

## Prompt recibido
```text
gestion-trabajador-centro-costo
esta opcion queremos migrar del proyecto @[c:\laragon\www\sic\proyecto\meta] a este proyecto utilizanod el skill @[c:\laragon\www\sic\.agents\skills\migrar-opcion-meta]
```

## Cambios realizados

1. **Conexión secundaria a base de datos de Planillas**
   - `config/database.php`: agregada la conexión `sqlsrv_p` (`BDPLAINDUMOL` en `10.1.0.205`, parametrizable vía `.env` con `DB_HOST_PLA`, `DB_DATABASE_PLA`, `DB_USERNAME_PLA`, `DB_PASSWORD_PLA` y `trust_server_certificate => true`) requerida por los modelos y procedimientos de Planillas/RRHH.

2. **Modelos creados**
   - `app/Models/Trabajador.php`: tabla `trabajadores` en conexión `sqlsrv_p`.
   - `app/Models/CargoPlanilla.php`: tabla `cargos` en conexión `sqlsrv_p`.
   - `app/Models/PeriodoPlanilla.php`: tabla `periodos` en conexión `sqlsrv_p`.
   - `app/Models/ConPeriodo.php`: tabla `CON.PERIODO` en conexión `sqlsrv`.

3. **Trait exclusivo de la opción**
   - `app/Traits/TrabajadorCentroCostoTraits.php`: métodos con prefijo `tcc_`:
     - `tcc_planilla_cod_empresa`: mapeo entre `COD_EMPR` de Osiris/SIC y `codempresa` de `BDPLAINDUMOL` (incluye resolución automática por `empresas.empresa_osiris_id`).
     - `tcc_listar_trabajadores`: consulta completa de trabajadores con joins a `cargos`, `locales`, `gerencias`, `areas`, `centrocostos`, `situaciones`, `grupocentrocostos` y subconsulta `centrocostosconta`.
     - `tcc_listar_configuracion_periodo`: ejecución de `EXEC sp_plame_planilla_meta_personal` para configuración de centro de costo por trabajador en un periodo contable.
     - Helpers de combos de filtrado y edición masiva de cargos.

4. **Controlador**
   - `app/Http/Controllers/TrabajadorCentroCostoController.php`:
     - `actionListarTrabajador` + `actionAjaxListarTrabajador`: vista principal `/gestion-trabajador-centro-costo/{idopcion}` y recarga AJAX JSON.
     - `actionConfiguracionCentroCostoTrabajador` + `actionAjaxListarConfiguracionPeriodo`: pantalla `/gestion-configuracion-centro-costo-trabajador/{idopcion}/{idperiodo}` y recarga AJAX sin recargar la página completa.
     - `actionModificarCargosMasivo`: actualización masiva de `distribucion` y `grupo_centro_costo` en `cargos` con validación de permisos `user_url($idopcion, 'modificar')`, aislamiento multi-empresa (`codempresa`), auditoría (`ctrl_user_up`, `ctrl_date_up` en formato `Ymd H:i:s`) y transacción en `sqlsrv_p`.

5. **Vistas Blade, JavaScript y Estilos (Claro / Oscuro)**
   - `resources/views/pages/trabajador_centro_costo/lista.blade.php`: listado principal con controles `<x-form.select>` y `<x-form.input>` con íconos, tira de resumen (`Total Trabajadores`, `Activos / Otros`, `Baja`), Tabulator `.sic-tabulator` y modal de detalle al hacer doble clic.
   - `resources/views/pages/trabajador_centro_costo/configuracion_periodo.blade.php`: panel de Modificación Masiva de Cargos con contador en vivo de seleccionados, filtros por Cargo/Centro Costo/Grupo CC y Tabulator con selección múltiple por checkbox.
   - `public/js/app/trabajador_centro_costo.js`: inicialización con `sicCrearTabla` respetando exactamente las 12 columnas de `alistatrabajadores.blade.php` y las 9 columnas de `listatrabajadorcc.blade.php`, exportación `.xlsx` real con `sicDescargarExcel`, confirmación `sicConfirmar` y notificaciones `sicToast`.
   - `public/assets/css/sic-modulos.css`: estilos para filas de baja, filas de personal liquidado y checkboxes adaptados a tema claro y oscuro (`[data-theme="dark"]`).
   - `routes/web.php` y `app/Providers/AppServiceProvider.php`: registro de las rutas equivalentes de `meta` y subida de `$version` a `01.35`.
