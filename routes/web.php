<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PlanContableController;
use App\Http\Controllers\ServicioContabilidadController;
use App\Http\Controllers\ReporteCuadrillaJaladaMotosController;
use App\Http\Controllers\ReporteOrdenVentaController;
use App\Http\Controllers\CostoProduccionController;
use App\Http\Controllers\KardexCascaraController;
use App\Http\Controllers\ResumenCostoController;
use App\Http\Controllers\CostoProduccionVs90Controller;
use App\Http\Controllers\CostoServicioVs70Controller;
use App\Http\Controllers\SaldoKardexProcesosController;
use App\Http\Controllers\InventarioVs20Controller;
use App\Http\Controllers\Distribucion90Controller;
use App\Http\Controllers\ProcesarKardexController;

// Rutas para usuarios (no autenticados)
Route::middleware(['guestaw'])->group(function () {
    Route::any('/', [UserController::class, 'actionLogin']);
    Route::any('/login', [UserController::class, 'actionLogin'])->name('login');
});

// Selección de empresa y centro (accesible tanto para pre-autenticación como para cambio de perfil)
Route::any('/select-company', [UserController::class, 'actionSelectCompany'])->name('select-company');

// Rutas protegidas (usuarios autenticados)
Route::middleware(['authaw'])->group(function () {
    Route::get('/bienvenido', function () {
        return view('pages.bienvenido');
    })->name('bienvenido');

    // ── Plan Contable (migrado desde meta) ─────────────────────
    Route::get('/gestion-plan-contable/{idopcion}',                  [PlanContableController::class, 'actionListarPlanContable'])->name('plan-contable.lista');
    Route::post('/ajax-plan-contable',                               [PlanContableController::class, 'actionAjaxListarPlanContable'])->name('plan-contable.ajax-lista');
    Route::post('/descargar-plan-contable',                          [PlanContableController::class, 'actionPlanContableExcel'])->name('plan-contable.excel');
    Route::post('/ajax-modal-configuracion-plan-contable',           [PlanContableController::class, 'actionAjaxConfiguracionPlanContable'])->name('plan-contable.modal');
    Route::post('/guardar-configuracion-cuenta-contable/{idopcion}', [PlanContableController::class, 'actionGuardarConfiguracionPlanContable'])->name('plan-contable.guardar');
    Route::post('/guardar-compras-cuenta-contable/{idopcion}',       [PlanContableController::class, 'actionGuardarComprasPlanContable'])->name('plan-contable.guardar-destinos');
    Route::post('/ajax-combo-cuentacontable-xnivel',                 [PlanContableController::class, 'actionAjaxComboCuentaContableNivel'])->name('plan-contable.combo-nivel');

    // ── Servicio Contabilidad (migrado desde meta) ─────────────
    Route::get('/gestion-servicio-contabilidad/{idopcion}',          [ServicioContabilidadController::class, 'actionListarServicioContabilidad'])->name('servicio-contabilidad.lista');
    Route::post('/ajax-listar-servicio-contabilidad',                [ServicioContabilidadController::class, 'actionAjaxListarServicioContabilidad'])->name('servicio-contabilidad.ajax-lista');
    Route::post('/ajax-listar-detalle-servicio-contabilidad',        [ServicioContabilidadController::class, 'actionAjaxListarDetalleServicioContabilidad'])->name('servicio-contabilidad.modal');
    Route::post('/ajax-guardar-servicio-contabilidad',               [ServicioContabilidadController::class, 'actionAjaxGuardarServicioContabilidad'])->name('servicio-contabilidad.guardar');

    // ── Reporte Cuadrilla Jalada Motos (migrado desde meta) ────
    Route::get('/gestion-de-le-cuadrilla-jalada-motos/{idopcion}',   [ReporteCuadrillaJaladaMotosController::class, 'actionListarReporte'])->name('cuadrilla-jalada-motos.lista');
    Route::post('/ajax-lista-reporte-cuadrilla-jalada-motos',        [ReporteCuadrillaJaladaMotosController::class, 'actionAjaxListarReporte'])->name('cuadrilla-jalada-motos.ajax-lista');
    Route::post('/descargar-archivo-reporte-cuadrilla-jalada-motos', [ReporteCuadrillaJaladaMotosController::class, 'actionAjaxListarReporteExcel'])->name('cuadrilla-jalada-motos.excel');

    // ── Reporte Orden de Venta (migrado desde meta) ────────────
    Route::get('/gestion-reporte-orden-ventas/{idopcion}',           [ReporteOrdenVentaController::class, 'actionListarOrdenVentas'])->name('reporte-orden-ventas.lista');
    Route::post('/ajax-reporte-ov',                                  [ReporteOrdenVentaController::class, 'actionAjaxListarOrdenVentas'])->name('reporte-orden-ventas.ajax-lista');
    Route::post('/descargar-archivo-reporte-ov',                     [ReporteOrdenVentaController::class, 'actionAjaxListarOrdenVentasExcel'])->name('reporte-orden-ventas.excel');

    // ── Costos de Producción / PLE Kardex Envases (migrado desde meta) ─
    Route::get('/gestion-ple-kardex-envases/{idopcion}',                                                 [CostoProduccionController::class, 'actionListarCostoProduccion'])->name('costo-produccion.lista');
    Route::post('/ajax-costo-produccion',                                                                [CostoProduccionController::class, 'actionAjaxCostoProduccion'])->name('costo-produccion.ajax');
    Route::post('/ajax-costo-produccion-lote',                                                           [CostoProduccionController::class, 'actionAjaxCostoProduccionLote'])->name('costo-produccion.lote');
    Route::post('/ajax-exportar-costo-produccion',                                                       [CostoProduccionController::class, 'actionAjaxExportarCostoProduccion'])->name('costo-produccion.exportar');
    Route::get('/descargar-kardex-cascara/{fec_ini}/{fec_fin}/{codEmp}/{codCentro}/{tipo}/{codProceso}', [CostoProduccionController::class, 'actionDescargarCostoProduccion'])->name('costo-produccion.descargar');

    // ── Kardex de Existencias / Cáscara (migrado desde meta) ───────────
    Route::get('/gestion-kardex-cascara/{idopcion}',                                                         [KardexCascaraController::class, 'actionListarKardexCascara'])->name('kardex-cascara.lista');
    Route::post('/ajax-kardex-cascara',                                                                      [KardexCascaraController::class, 'actionAjaxListarKardexCascara'])->name('kardex-cascara.ajax');
    Route::post('/ajax-exportar-kardex-cascara',                                                             [KardexCascaraController::class, 'actionAjaxExportarKardexCascara'])->name('kardex-cascara.exportar');
    Route::get('/descargar-kardex-existencias/{fec_ini}/{fec_fin}/{codEmp}/{codCentro}/{tipo}/{codProceso}', [KardexCascaraController::class, 'actionDescargarKardexCascara'])->name('kardex-cascara.descargar');

    // ── Resumen Costo / Ecuación Costo Venta / Comparación (migrado desde meta) ─
    Route::get('/gestion-resumen-costo/{idopcion}',                                         [ResumenCostoController::class, 'actionListarResumenCosto'])->name('resumen-costo.lista');
    Route::post('/ajax-resumen-costo',                                                      [ResumenCostoController::class, 'actionAjaxResumenCosto'])->name('resumen-costo.ajax');
    Route::get('/descargar-resumen-costo/{fec_ini}/{fec_fin}/{codCentro}/{tipo}',           [ResumenCostoController::class, 'actionDescargarResumenCosto'])->name('resumen-costo.descargar');

    // ── Costo Producción vs 90 (migrado desde meta) ────────────────────
    Route::get('/gestion-costo-produccion-vs-90/{idopcion}',        [CostoProduccionVs90Controller::class, 'actionListarCostoProduccionVs90'])->name('costo-produccion-vs-90.lista');
    Route::post('/ajax-buscar-costo-produccion-vs-90',              [CostoProduccionVs90Controller::class, 'actionAjaxBuscarCostoProduccionVs90'])->name('costo-produccion-vs-90.ajax');
    Route::post('/descargar-costo-produccion-vs-90-excel',          [CostoProduccionVs90Controller::class, 'actionDescargarCostoProduccionVs90Excel'])->name('costo-produccion-vs-90.excel');

    // ── Costo Servicio vs 70 (migrado desde meta) ──────────────────────
    Route::get('/gestion-costo-servicio-vs-70/{idopcion}',          [CostoServicioVs70Controller::class, 'actionListarCostoServicioVs70'])->name('costo-servicio-vs-70.lista');
    Route::post('/ajax-buscar-costo-servicio-vs-70',                [CostoServicioVs70Controller::class, 'actionAjaxBuscarCostoServicioVs70'])->name('costo-servicio-vs-70.ajax');
    Route::post('/descargar-costo-servicio-vs-70-excel',            [CostoServicioVs70Controller::class, 'actionDescargarCostoServicioVs70Excel'])->name('costo-servicio-vs-70.excel');

    // ── Saldos Kardex por Procesos (migrado desde meta) ────────────────
    Route::get('/gestion-saldo-kardex-procesos/{idopcion}',                  [SaldoKardexProcesosController::class, 'actionListarSaldoKardexProcesos'])->name('saldo-kardex-procesos.lista');
    Route::post('/ajax-buscar-saldo-kardex-procesos',                        [SaldoKardexProcesosController::class, 'actionAjaxBuscarSaldoKardexProcesos'])->name('saldo-kardex-procesos.ajax');
    Route::match(['get', 'post'], '/descargar-excel-saldo-kardex-procesos',  [SaldoKardexProcesosController::class, 'actionDescargarSaldoKardexProcesosExcel'])->name('saldo-kardex-procesos.excel');

    // ── Inventario vs 20 (migrado desde meta) ──────────────────────────
    Route::get('/gestion-inventario-vs-20/{idopcion}',                       [InventarioVs20Controller::class, 'actionGestionInventarioVs20'])->name('inventario-vs-20.lista');
    Route::post('/ajax-buscar-inventario-vs-20',                             [InventarioVs20Controller::class, 'actionAjaxBuscarInventarioVs20'])->name('inventario-vs-20.ajax');
    Route::match(['get', 'post'], '/descargar-inventario-vs-20-excel',       [InventarioVs20Controller::class, 'actionDescargarInventarioVs20Excel'])->name('inventario-vs-20.excel');
    Route::match(['get', 'post'], '/descargar-excel-inventario-vs-20',       [InventarioVs20Controller::class, 'actionDescargarInventarioVs20Excel'])->name('inventario-vs-20.excel-alias');
    Route::post('/ajax-ver-compras-cuenta-vs-20',                            [InventarioVs20Controller::class, 'actionAjaxVerComprasCuenta'])->name('inventario-vs-20.modal-compras');
    Route::post('/ajax-ver-ventas-cuenta-vs-20',                             [InventarioVs20Controller::class, 'actionAjaxVerVentasCuenta'])->name('inventario-vs-20.modal-ventas');
    Route::post('/ajax-ver-ingresos-internos-cuenta-vs-20',                  [InventarioVs20Controller::class, 'actionAjaxVerIngresosInternosCuenta'])->name('inventario-vs-20.modal-ingresos-internos');
    Route::post('/ajax-ver-salidas-internas-cuenta-vs-20',                   [InventarioVs20Controller::class, 'actionAjaxVerSalidasInternasCuenta'])->name('inventario-vs-20.modal-salidas-internas');
    Route::post('/ajax-ver-salidas-contables-cuenta-vs-20',                  [InventarioVs20Controller::class, 'actionAjaxVerSalidasContablesCuenta'])->name('inventario-vs-20.modal-salidas-contables');

    // ── Distribución 90 (migrado desde meta) ───────────────────────────
    Route::get('/gestion-distribucion-90/{idopcion}',                        [Distribucion90Controller::class, 'actionGestionDistribucion90'])->name('distribucion-90.lista');
    Route::post('/ajax-buscar-distribucion-90',                              [Distribucion90Controller::class, 'actionAjaxBuscarDistribucion90'])->name('distribucion-90.ajax');
    Route::match(['get', 'post'], '/descargar-distribucion-90-excel',        [Distribucion90Controller::class, 'actionDescargarDistribucion90Excel'])->name('distribucion-90.excel');

    // ── Procesar Kardex (migrado desde meta) ───────────────────────────
    Route::get('/gestion-procesar-kardex/{idopcion?}',                       [ProcesarKardexController::class, 'actionListarView'])->name('procesar-kardex.lista');
    Route::prefix('procesar-kardex')->group(function () {
        Route::get('/listado/{idopcion?}',                                   [ProcesarKardexController::class, 'actionListarView'])->name('procesarkardex.listado');
        Route::get('/historico',                                             [ProcesarKardexController::class, 'actionListarHistorico'])->name('procesarkardex.historico');
        Route::get('/proceso-activo',                                        [ProcesarKardexController::class, 'actionConsultarProcesoActivo'])->name('procesarkardex.activo');
        Route::post('/ejecutar',                                             [ProcesarKardexController::class, 'actionEjecutarProceso'])->name('procesarkardex.ejecutar');
        Route::get('/detalle/{id}',                                          [ProcesarKardexController::class, 'actionObtenerDetalle'])->name('procesarkardex.detalle');
        Route::delete('/eliminar/{id}',                                      [ProcesarKardexController::class, 'actionEliminarHistorico'])->name('procesarkardex.eliminar');
        Route::match(['get', 'post'], '/validar-compras-201111',             [ProcesarKardexController::class, 'actionAjaxValidarComprasCuenta201111'])->name('procesarkardex.validar201111');
        Route::match(['get', 'post'], '/validar-cuentas-pt',                 [ProcesarKardexController::class, 'actionAjaxValidarCuentasPT'])->name('procesarkardex.validar_pt');
        Route::match(['get', 'post'], '/cif-produccion/obtener-pendientes',  [ProcesarKardexController::class, 'actionAjaxObtenerPendientesCif'])->name('procesarkardex.cif_pendientes');
        Route::post('/cif-produccion/guardar-asignacion',                    [ProcesarKardexController::class, 'actionAjaxGuardarAsignacionCif'])->name('procesarkardex.cif_guardar');
        Route::post('/cancelar/{id}',                                        [ProcesarKardexController::class, 'actionCancelarProceso'])->name('procesarkardex.cancelar');
    });
});

Route::get('/cerrarsession', [UserController::class, 'actionLogout'])->name('logout');
