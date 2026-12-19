<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PlanContableController;
use App\Http\Controllers\ServicioContabilidadController;
use App\Http\Controllers\CategoriaServicioContabilidadController;
use App\Http\Controllers\ReporteCuadrillaJaladaMotosController;
use App\Http\Controllers\ReporteOrdenVentaController;
use App\Http\Controllers\AsientoModeloController;
use App\Http\Controllers\ReporteServicioPlanillaController;
use App\Http\Controllers\TrabajadorCentroCostoController;
use App\Http\Controllers\AsientoPlanillaController;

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

    // ── Categoría Servicio Contabilidad (migrado desde meta) ───
    Route::get('/gestion-categoria-servicio-contabilidad/{idopcion}',          [CategoriaServicioContabilidadController::class, 'actionListarCategoriaServicioContabilidad'])->name('categoria-servicio-contabilidad.lista');
    Route::post('/ajax-listar-categoria-servicio-contabilidad',                [CategoriaServicioContabilidadController::class, 'actionAjaxListarCategoriaServicioContabilidad'])->name('categoria-servicio-contabilidad.ajax-lista');
    Route::post('/ajax-listar-detalle-categoria-servicio-contabilidad',        [CategoriaServicioContabilidadController::class, 'actionAjaxListarDetalleCategoriaServicioContabilidad'])->name('categoria-servicio-contabilidad.modal');
    Route::post('/ajax-guardar-categoria-servicio-contabilidad',               [CategoriaServicioContabilidadController::class, 'actionAjaxGuardarCategoriaServicioContabilidad'])->name('categoria-servicio-contabilidad.guardar');

    // ── Asiento Modelo (migrado desde meta) ────────────────────
    Route::get('/gestion-asiento-modelo/{idopcion}',                           [AsientoModeloController::class, 'actionListarAsientoModelo'])->name('asiento-modelo.lista');
    Route::post('/ajax-asiento-modelo',                                        [AsientoModeloController::class, 'actionAjaxListarAsientoModelo'])->name('asiento-modelo.ajax-lista');
    Route::post('/ajax-modal-asiento-modelo',                                  [AsientoModeloController::class, 'actionAjaxModalAsientoModelo'])->name('asiento-modelo.modal');
    Route::match(['get', 'post'], '/agregar-asiento-modelo/{idopcion}',        [AsientoModeloController::class, 'actionAgregarAsientoModelo'])->name('asiento-modelo.agregar');
    Route::match(['get', 'post'], '/modificar-asiento-modelo/{idopcion}/{idasientomodelo}', [AsientoModeloController::class, 'actionModificarAsientoModelo'])->name('asiento-modelo.modificar');
    Route::match(['get', 'post'], '/configurar-asiento-modelo/{idopcion}/{idasientomodelo}', [AsientoModeloController::class, 'actionConfigurarAsientoModelo'])->name('asiento-modelo.configurar');
    Route::post('/ajax-modal-configuracion-asiento-modelo-detalle',            [AsientoModeloController::class, 'actionAjaxModalConfiguracionAsientoModelo'])->name('asiento-modelo.modal-detalle');
    Route::post('/ajax-modal-modificar-configuracion-asiento-modelo-detalle',  [AsientoModeloController::class, 'actionAjaxModalModificarConfiguracionAsientoModelo'])->name('asiento-modelo.modal-detalle-modificar');
    Route::post('/ajax-combo-cuenta-asiento-modelo',                           [AsientoModeloController::class, 'actionAjaxComboCuentaNivel'])->name('asiento-modelo.combo-cuenta');

    // ── Reporte de Servicios en Planilla y Cuentas Contables (migrado desde meta) ──
    Route::get('/reporte-servicios-planilla/{idopcion?}',                      [ReporteServicioPlanillaController::class, 'actionListarServiciosPlanilla'])->name('reporte-servicios-planilla.lista');
    Route::post('/ajax-reporte-servicios-planilla',                            [ReporteServicioPlanillaController::class, 'actionAjaxListarServiciosPlanilla'])->name('reporte-servicios-planilla.ajax-lista');
    Route::post('/descargar-reporte-servicios-planilla',                       [ReporteServicioPlanillaController::class, 'actionDescargarExcel'])->name('reporte-servicios-planilla.excel');
    Route::post('/ajax-modal-cambiar-cuenta-gasto',                            [ReporteServicioPlanillaController::class, 'actionAjaxModalCambiarCuentaGasto'])->name('reporte-servicios-planilla.modal-cuenta');
    Route::post('/ajax-guardar-cuenta-gasto',                                  [ReporteServicioPlanillaController::class, 'actionAjaxGuardarCuentaGasto'])->name('reporte-servicios-planilla.guardar-cuenta');

    // ── Trabajador Centro de Costo / Distribución de Costo y Gasto (migrado desde meta) ──
    Route::get('/gestion-trabajador-centro-costo/{idopcion}',                  [TrabajadorCentroCostoController::class, 'actionListarTrabajador'])->name('trabajador-centro-costo.lista');
    Route::post('/ajax-trabajador-centro-costo',                               [TrabajadorCentroCostoController::class, 'actionAjaxListarTrabajador'])->name('trabajador-centro-costo.ajax-lista');
    Route::get('/gestion-configuracion-centro-costo-trabajador/{idopcion}/{idperiodo}', [TrabajadorCentroCostoController::class, 'actionConfiguracionCentroCostoTrabajador'])->name('trabajador-centro-costo.configurar-periodo');
    Route::post('/ajax-configuracion-centro-costo-trabajador',                 [TrabajadorCentroCostoController::class, 'actionAjaxListarConfiguracionPeriodo'])->name('trabajador-centro-costo.ajax-periodo');
    Route::post('/ajax-modificar-cargos-masivo',                               [TrabajadorCentroCostoController::class, 'actionModificarCargosMasivo'])->name('trabajador-centro-costo.modificar-cargos');

    // ── Asientos Laborales / Planillas (migrado desde meta) ────
    Route::get('/gestion-asiento-planilla/{idopcion}',                         [AsientoPlanillaController::class, 'actionListarAsientoPlanilla'])->name('asiento-planilla.lista');
    Route::post('/ajax-asiento-planilla',                                      [AsientoPlanillaController::class, 'actionAjaxListarPeriodosPlanilla'])->name('asiento-planilla.ajax-lista');
    Route::post('/ajax-modal-verificacion-planilla-crear',                     [AsientoPlanillaController::class, 'actionAjaxModalListarCrearVerificacionPlanilla'])->name('asiento-planilla.modal-verificacion');
    Route::get('/decargar-veificacion-ajuste/{anio}',                          [AsientoPlanillaController::class, 'actionAjaxModalExcelVerificacionPlanilla'])->name('asiento-planilla.excel-verificacion');
    Route::post('/ajax-modal-asiento-planilla-crear',                          [AsientoPlanillaController::class, 'actionAjaxModalListarCrearPlanilla'])->name('asiento-planilla.modal-planilla');
    Route::post('/ajax-modal-asiento-liquidacion-crear',                       [AsientoPlanillaController::class, 'actionAjaxModalListarCrearLiquidacion'])->name('asiento-planilla.modal-liquidacion');
    Route::post('/ajax-modal-asiento-gratificacion-crear',                     [AsientoPlanillaController::class, 'actionAjaxModalListarCrearGratificacion'])->name('asiento-planilla.modal-gratificacion');
    Route::post('/ajax-modal-asiento-cts-crear',                               [AsientoPlanillaController::class, 'actionAjaxModalListarCts'])->name('asiento-planilla.modal-cts');
    Route::post('/ajax-modal-asiento-vacaciones-crear',                        [AsientoPlanillaController::class, 'actionAjaxModalListarVacaciones'])->name('asiento-planilla.modal-vacaciones');
    Route::post('/planilla-guardar-data/{idopcion}',                           [AsientoPlanillaController::class, 'actionGuardarPlanillaCuentaContable'])->name('asiento-planilla.guardar');
    Route::get('/descargar-declaracion-plame/{idopcion}/{periodo_id}',         [AsientoPlanillaController::class, 'actionDescargarDeclaracionPlame'])->name('asiento-planilla.excel-plame');
    Route::get('/descargar-planilla/{idopcion}/{periodo_id}',                  [AsientoPlanillaController::class, 'actionDescargarPlanilla'])->name('asiento-planilla.excel-planilla');
    Route::get('/descargar-vacaciones/{idopcion}/{periodo_id}/{empresa_id}',   [AsientoPlanillaController::class, 'actionDescargarVacaciones'])->name('asiento-planilla.excel-vacaciones');
});

Route::get('/cerrarsession', [UserController::class, 'actionLogout'])->name('logout');
