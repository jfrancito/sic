<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PlanContableController;
use App\Http\Controllers\ServicioContabilidadController;
use App\Http\Controllers\CategoriaServicioContabilidadController;
use App\Http\Controllers\ReporteCuadrillaJaladaMotosController;
use App\Http\Controllers\ReporteOrdenVentaController;
use App\Http\Controllers\RegistroDiarioController;
use App\Http\Controllers\AsociarBancoCajaController;
use App\Http\Controllers\ConfiguracionTipoCambioController;
use App\Http\Controllers\GestionAsientoController;
use App\Http\Controllers\ListadoComprasController;
use App\Http\Controllers\FormatoComprasController;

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

    // ── Registro Diario (migrado desde meta) ───────────────────
    Route::get('/gestion-registro-diario/{idopcion}',                [RegistroDiarioController::class, 'actionListarRegistroDiario'])->name('registro-diario.lista');
    Route::post('/ajax-combo-periodo-xanio-xempresa',                [RegistroDiarioController::class, 'actionAjaxComboPeriodoAnioEmpresa'])->name('registro-diario.combo-periodo');
    Route::post('/ajax-combo-periodo-xanio-xempresa-asiento',        [RegistroDiarioController::class, 'actionAjaxComboPeriodoAnioEmpresa'])->name('registro-diario.combo-periodo-asiento');
    Route::post('/ajax-registro-diario',                             [RegistroDiarioController::class, 'actionAjaxRegistroDiario'])->name('registro-diario.ajax-lista');
    Route::post('/modal-detalle-asiento',                            [RegistroDiarioController::class, 'actionAjaxModalDetalleAsiento'])->name('registro-diario.detalle-asiento');
    Route::post('/ajax-modal-detalle-asiento-rd',                    [RegistroDiarioController::class, 'actionAjaxModalDetalleAsiento'])->name('registro-diario.modal-detalle');
    Route::post('/buscar-empresa',                                   [RegistroDiarioController::class, 'actionAjaxBuscarEmpresa'])->name('registro-diario.buscar-empresa');
    Route::post('/obtener-periodo-tipo-cambio',                      [RegistroDiarioController::class, 'actionObtenerPeriodoTipoCambio'])->name('registro-diario.periodo-tc');
    Route::post('/gestion-asiento',                                  [RegistroDiarioController::class, 'actionAjaxGestionAsiento'])->name('registro-diario.gestion-asiento');
    Route::get('/asiento-contable-excel-xasiento/{cod_asiento}',     [RegistroDiarioController::class, 'actionAsientoContableExcelXAsiento'])->name('registro-diario.excel-asiento');

    // ── Asociar Banco y Caja (migrado desde meta) ──────────────
    Route::get('/gestion-asociar-banco-caja/{idopcion}',             [AsociarBancoCajaController::class, 'actionListarBancoCaja'])->name('asociar-banco-caja.lista');
    Route::post('/ajax-modal-asociar-banco-caja',                    [AsociarBancoCajaController::class, 'actionAjaxModalAsociarBancoCaja'])->name('asociar-banco-caja.modal');
    Route::post('/guardar-asociacion-banco-caja/{idopcion}',         [AsociarBancoCajaController::class, 'actionGuardarAsociacionCajaBanco'])->name('asociar-banco-caja.guardar');

    // ── Configuración Tipo de Cambio (migrado desde meta) ──────
    Route::get('/gestion-configuracion-tipo-cambio/{idopcion}',        [ConfiguracionTipoCambioController::class, 'actionListarTipoCambio'])->name('configuracion-tipo-cambio.lista');
    Route::post('/gestion-configuracion-tipo-cambio/{idopcion}/import', [ConfiguracionTipoCambioController::class, 'actionMigrarTCImport'])->name('configuracion-tipo-cambio.import');
    Route::get('/descargar-formato-tc-migracion',                      [ConfiguracionTipoCambioController::class, 'actionDescargarFormatoTCMigracion'])->name('configuracion-tipo-cambio.formato');
    Route::post('/ajax-tipo-cambio',                                   [ConfiguracionTipoCambioController::class, 'actionAjaxListarTipoCambio'])->name('configuracion-tipo-cambio.ajax-lista');
    Route::post('/ajax-guardar-configuracion-tipo-cambio',             [ConfiguracionTipoCambioController::class, 'actionAjaxGuardarTipoCambio'])->name('configuracion-tipo-cambio.guardar');

    // ── Gestión de Asientos Libres (migrado desde meta) ────────
    Route::get('/gestion-asiento/{idopcion}',                          [GestionAsientoController::class, 'actionGestionarAsiento'])->name('gestion-asiento.index');
    Route::post('/gestion-asiento/{idopcion}',                         [GestionAsientoController::class, 'actionGuardarAsientoLibre'])->name('gestion-asiento.guardar');
    Route::post('/ajax-input-tipo-cambio',                             [GestionAsientoController::class, 'actionAjaxInputTipoCambio'])->name('gestion-asiento.tipo-cambio');
    Route::post('/ajax-combo-tipo-documento-referencia-xtipodocumento', [GestionAsientoController::class, 'actionAjaxComboDocumentoReferencia'])->name('gestion-asiento.doc-ref');
    Route::post('/ajax-agregar-detalle-asiento',                       [GestionAsientoController::class, 'actionAjaxAgregarDetalleAsiento'])->name('gestion-asiento.agregar-detalle');

    // ── Listado de Compras (migrado desde meta) ────────────────
    Route::get('/gestion-listado-compras/{idopcion}',                  [ListadoComprasController::class, 'actionListarCompras'])->name('listado-compras.lista');
    Route::post('/ajax-listado-compras-terminado',                     [ListadoComprasController::class, 'actionAjaxListarComprasTerminado'])->name('listado-compras.terminado');
    Route::post('/ajax-listado-compras-transicion',                    [ListadoComprasController::class, 'actionAjaxListarComprasTransicion'])->name('listado-compras.transicion');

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

    // ── Registro Compras / Formato Compras (migrado desde meta) ─
    Route::get('/gestion-asiento-formato-compras/{idopcion}',        [FormatoComprasController::class, 'actionListarAsientoFormatoCompras'])->name('formato-compras.lista');
    Route::post('/ajax-asiento-formato-compras',                     [FormatoComprasController::class, 'actionAjaxListarAsientoFormatoCompras'])->name('formato-compras.ajax-lista');
    Route::post('/descargar-archivo-formato-compras',                [FormatoComprasController::class, 'actionAjaxListarAsientoFormatoComprasExcel'])->name('formato-compras.excel');
});

Route::get('/cerrarsession', [UserController::class, 'actionLogout'])->name('logout');
