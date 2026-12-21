# Migración de Opción: Gestión de Asientos Laborales (`gestion-asiento-planilla`)

- **Fecha:** 2026-12-18 16:32:00
- **Opción migrada:** `gestion-asiento-planilla` (`1CIX00000120` — *Asiento Laborales*)
- **Versión de assets (`$version`):** `01.35` → `01.36`

## Prompt del usuario

> `gestion-asiento-planilla`  
> esta opcion queremos migrar del proyecto `c:\laragon\www\sic\proyecto\meta` a este proyecto utilizanod el skill `c:\laragon\www\sic\.agents\skills\migrar-opcion-meta`  
> termina el proceso anterior

---

## Resumen de cambios realizados

### 1. Modelos Eloquent creados (`app/Models/`)
- **Conexión principal (`sqlsrv`):**
  - `app/Models/Asiento.php` (`WEB.asientos`, PK `COD_ASIENTO`)
  - `app/Models/AsientoMovimiento.php` (`WEB.asientomovimientos`, PK `COD_ASIENTO_MOVIMIENTO`)
  - `app/Models/TipoCambio.php` (`CMP.TIPO_CAMBIO`, PK `FEC_CAMBIO`)
  - `app/Models/VerificacionPlanilla.php` (`VERIFICACION`)
- **Conexión secundaria Planillas (`sqlsrv_p` — `BDPLAINDUMOL`):**
  - `app/Models/PlaPlanillaH.php` (`plaplanillah`)
  - `app/Models/AjustePlame.php` (`ajusteplame`)
  - `app/Models/PlanillaGratificacion.php` (`planillagratificaciones`)
  - `app/Models/PlanillaGratificacionDetalle.php` (`planillagratificacionesdetalles`)
  - `app/Models/PlanillaCts.php` (`planillacts`)
  - `app/Models/PlanillaCtsDetalle.php` (`planillactsdetalles`)
  - `app/Models/PlanillaVacacion.php` (`planillavacaciones`)
  - `app/Models/RemuneracionPlanilla.php` (`remuneracions`)
  - `app/Models/PlanillaTrabajadorDetalle.php` (`planillatrabajadordetalle`)
  - `app/Models/TrabajadorCentroCosto.php` (`trabajador_centro_costo`)

### 2. Trait de negocio y cálculos contables (`app/Traits/AsientoPlanillaTraits.php`)
- Equivalencia de empresa Osiris/SIC ↔ Planillas (`COMERCIAL` / `INTERNACIONAL`).
- Listado de periodos contables (`CON.PERIODO`, `COD_ANIO >= 2025`) y combo de años.
- Cálculos completos portados de `PlanillasTraits`, `LiquidacionTraits`, `GratificacionTraits`, `CtsTraits` y `VacacionTraits` de `meta`:
  - **01. Verificación y generación de ajustes** (`VERIFICACION` — devengue, pagos y ajustes de Gratificación/CTS y LBS).
  - **02. Asiento de Planillas** (`PROV_HABERES_PLANILLA`).
  - **03. Asiento de Liquidación** (`PROV_HABERES_LIQUIDACION`).
  - **04. Asiento de Gratificación** (`PROV_HABERES_GRATIFICACION`).
  - **05. Asiento de CTS** (`PROV_HABERES_CTS`).
  - **06. Asiento de Vacaciones** (`PROV_HABERES_VACACIONES`).
  - Generación automática de destinos contables (cuentas de transferencia Debe/Haber) y resumen de cabecera.
- Persistencia mediante procedimientos almacenados `WEB.ASIENTOS_IUD_PREFIJO` y `WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO`, con extorno automático del asiento previo activo para el mismo periodo/glosa.
- Correcciones de seguridad y compatibilidad PHP 8.3 / SQL Server:
  - Fechas en formato ISO `Ymd` y `Ymd H:i:s` para consultas de `CMP.TIPO_CAMBIO` y auditoría.
  - Eliminación de `count($model)` sobre resultados `->first()`.
  - Timeouts finitos en cURL (`5s` conexión / `25s` total) y URL configurable vía `PLAINDUMOL_API_URL` (por defecto `http://10.1.0.205:8080/plaindumol/api`) con mensajes controlados si el servidor de planillas no responde.

### 3. Controlador (`app/Http/Controllers/AsientoPlanillaController.php`)
- Validación de permisos en cada acción con `$this->user_url($idopcion, 'ver' | 'anadir')`.
- Aislamiento multi-empresa (anti-IDOR) en consultas de `CON.PERIODO` y `WEB.cuentacontables`.
- Guardado AJAX (`actionGuardarPlanillaCuentaContable`) bajo transacción `DB::beginTransaction()` / `commit()` / `rollBack()`, retornando JSON `{success, message, cod_asiento}`.
- Descargas Excel sin depender de `maatwebsite/excel`:
  - `/decargar-veificacion-ajuste/{anio}` (`.xls` HTML UTF-8 BOM)
  - `/descargar-declaracion-plame/{idopcion}/{periodo_id}` (`.xls` SpreadsheetML XML multi-hoja nativo: `Resumen Plame` + `Consolidado Plame`)
  - `/descargar-planilla/{idopcion}/{periodo_id}` (`.xls` HTML UTF-8 BOM)
  - `/descargar-vacaciones/{idopcion}/{periodo_id}/{empresa_id}` (`.xls` HTML UTF-8 BOM)

### 4. Vistas Blade (`resources/views/pages/asiento_planilla/`)
- `lista.blade.php`: Pantalla principal con filtro de Año (`<x-form.select>`), filtro rápido (`<x-form.input>`), tabla Tabulator con las 8 columnas exactas de `meta` y contenedores de modales `.sic-modal`.
- `partials/modal_asiento.blade.php`: Modal premium unificado para las 5 vistas previas de asientos (Cabecera + Detalle en Tabulator, alerta de cargos sin centro de costo con acceso directo a Configuración Centro Costo, exportación a `.xlsx` real del detalle y formulario AJAX de guardado).
- `partials/modal_verificacion.blade.php`: Modal premium de Generación de Ajustes con botón de descarga Excel.
- `excel/verificacion.blade.php`, `excel/plame_xml.blade.php`, `excel/planilla.blade.php`, `excel/vacaciones.blade.php`.

### 5. JavaScript, CSS, Rutas y Versión
- `public/js/app/asiento_planilla.js`: Inicialización Tabulator (`sicCrearTabla`) con las 8 columnas exactas (`Item`, `Periodo`, `Nombre`, `Año`, `Mes`, `Fecha Inicio`, `Fecha Fin`, `Opcion`), menú desplegable Bootstrap 5 con `strategy: "fixed"` para las 10 acciones por periodo, tablas Tabulator dentro del modal de asiento, exportación `.xlsx` con `sicDescargarExcel`, confirmación con `sicConfirmar` y guardado AJAX con `sicAjaxPost` + `sicToast`.
- `public/assets/css/sic-modulos.css`: Estilos agregados para el menú de acciones en Tabulator y filas de destino contable en temas claro y oscuro (`[data-theme="dark"]`).
- `routes/web.php`: Registradas las 13 rutas de `gestion-asiento-planilla` dentro del grupo `middleware(['authaw'])`.
- `app/Providers/AppServiceProvider.php`: Incrementada la variable global `$version` de `'01.35'` a `'01.36'`.

---

## Verificaciones realizadas
- `php -l` en los 18 archivos PHP nuevos y modificados: **0 errores**.
- `php artisan route:list --name=asiento-planilla`: **13 rutas registradas correctamente**.
- `php artisan view:cache` y `php artisan view:clear`: **compilación exitosa**.
- Prueba funcional en vivo (solo lectura) contra `sqlsrv` y `sqlsrv_p` con empresa Comercial (`IACHEM0000007086`) y periodo consolidado `2026-10`:
  - `PLANILLA`: 192 trabajadores → 41 líneas de asiento, **Debe MN 485,048.17 = Haber MN 485,048.17**.
  - `LIQUIDACION`: 3 liquidados → 13 líneas de asiento, **Debe MN 11,020.63 = Haber MN 11,020.63**.
  - `PLAME XML`: válido y parseable con 2 hojas (`Resumen Plame` y `Consolidado Plame`).
