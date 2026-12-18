<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PlanContableController;
use App\Http\Controllers\ServicioContabilidadController;
use App\Http\Controllers\CategoriaServicioContabilidadController;
use App\Http\Controllers\ReporteCuadrillaJaladaMotosController;
use App\Http\Controllers\ReporteOrdenVentaController;
use App\Http\Controllers\AsientoModeloController;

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
});

Route::get('/cerrarsession', [UserController::class, 'actionLogout'])->name('logout');
