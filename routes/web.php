<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AnalisisCuentaController;
use App\Http\Controllers\AnalisisGastosController;
use App\Http\Controllers\ArchivoPleController;
use App\Http\Controllers\CompensacionCuentaController;
use App\Http\Controllers\DocumentosRetencionController;
use App\Http\Controllers\MovimientoCuentaController;
use App\Http\Controllers\PlanContableController;
use App\Http\Controllers\ReporteCajaBancosController;
use App\Http\Controllers\ReporteCajaContabilidadController;
use App\Http\Controllers\ReporteContabilidadOperativoController;
use App\Http\Controllers\ReporteDivSaldosController;
use App\Http\Controllers\ReporteFinanciamientoController;
use App\Http\Controllers\ReporteIntegridadLiquidacionController;
use App\Http\Controllers\ReporteIntegridadVentasController;
use App\Http\Controllers\ReportePagosVentasReferenciasController;
use App\Http\Controllers\ServicioContabilidadController;
use App\Http\Controllers\ReporteCuadrillaJaladaMotosController;
use App\Http\Controllers\ReporteOrdenVentaController;

// Rutas para usuarios (no autenticados)
Route::middleware(['guestaw'])->group(function () {
    Route::any('/', [UserController::class, 'actionLogin']);
    Route::any('/login', [UserController::class, 'actionLogin'])->name('login');
    // ── Libros Electrónicos PLE (migrado desde meta) ───────────
    Route::get('/gestion-libros-electronico-ple/{idopcion}',         [ArchivoPleController::class, 'actionGestionLibrosElectronicoPle'])->name('archivo-ple.lista');
    Route::post('/ajax-combo-periodo-xanio',                         [ArchivoPleController::class, 'actionAjaxComboPeriodoXAnio'])->name('archivo-ple.combo-periodo');
    Route::post('/ajax-periodos-rango-ple',                          [ArchivoPleController::class, 'actionAjaxPeriodosRangoPle'])->name('archivo-ple.periodos-rango');
    Route::post('/ajax-buscar-lista-ple',                            [ArchivoPleController::class, 'actionAjaxBuscarListaPle'])->name('archivo-ple.ajax-lista');
    Route::post('/descargar-archivo-ple',                            [ArchivoPleController::class, 'actionDescargarArchivoPle'])->name('archivo-ple.txt');

    // ── Movimientos Cuenta (migrado desde meta) ────────────────
    Route::get('/gestion-movimiento-cuentas/{idopcion}',             [MovimientoCuentaController::class, 'actionListarMovimientoCuenta'])->name('movimiento-cuenta.lista');
    Route::post('/ajax-movimiento-cuenta',                           [MovimientoCuentaController::class, 'actionAjaxListarMovimientoCuenta'])->name('movimiento-cuenta.ajax-lista');
    Route::post('/descargar-archivo-movimiento-cuenta',              [MovimientoCuentaController::class, 'actionAjaxListarMovimientoCuentaExcel'])->name('movimiento-cuenta.excel');

    // ── Análisis por Referencia y Documento (migrado desde meta) ──
    Route::get('/gestion-analisis-cuentas/{idopcion}',               [AnalisisCuentaController::class, 'actionListarAnalisisCuenta'])->name('analisis-cuenta.lista');
    Route::post('/buscar-empresa',                                   [AnalisisCuentaController::class, 'actionBuscarEmpresa'])->name('analisis-cuenta.buscar-empresa');
    Route::post('/ajax-combo-cuentacontable-xnivel-analisis-cuenta', [AnalisisCuentaController::class, 'actionAjaxComboCuentaContableNivelAnalisisCuenta'])->name('analisis-cuenta.combo-nivel');
    Route::post('/ajax-analisis-cuenta',                             [AnalisisCuentaController::class, 'actionAjaxListarAnalisisCuentaTabla'])->name('analisis-cuenta.ajax-lista');
    Route::post('/descargar-archivo-analisis-cuenta',                [AnalisisCuentaController::class, 'actionAjaxListarAnalisisCuenta'])->name('analisis-cuenta.excel');

    // ── Reporte Integridad Ventas (migrado desde meta) ─────────
    Route::get('/gestion-reporte-integridad-ventas/{idopcion}',      [ReporteIntegridadVentasController::class, 'actionListarReporteIntegridadVenta'])->name('integridad-ventas.lista');
    Route::post('/ajax-lista-reporte-integridad-ventas',             [ReporteIntegridadVentasController::class, 'actionAjaxListarReporteIntegridadVenta'])->name('integridad-ventas.ajax-lista');
    Route::post('/descargar-archivo-reporte-integridad-ventas',      [ReporteIntegridadVentasController::class, 'actionAjaxListarReporteIntegridadVentaExcel'])->name('integridad-ventas.excel');

    // ── Reporte Integridad Liquidación (migrado desde meta) ────
    Route::get('/gestion-reporte-integridad-liquidacion/{idopcion}', [ReporteIntegridadLiquidacionController::class, 'actionListarReporteIntegridadLiquidacion'])->name('integridad-liquidacion.lista');
    Route::post('/ajax-lista-reporte-integridad-liquidacion',        [ReporteIntegridadLiquidacionController::class, 'actionAjaxListarReporteIntegridadLiquidacion'])->name('integridad-liquidacion.ajax-lista');
    Route::post('/descargar-archivo-reporte-integridad-liquidacion', [ReporteIntegridadLiquidacionController::class, 'actionAjaxListarReporteIntegridadLiquidacionExcel'])->name('integridad-liquidacion.excel');
    Route::post('/ajax-generar-asientos-masivo-liquidacion',         [ReporteIntegridadLiquidacionController::class, 'actionAjaxGenerarAsientosLiquidacionMasivo'])->name('integridad-liquidacion.masivo');

    // ── Documentos Retención (migrado desde meta) ──────────────
    Route::get('/gestion-documentos-retencion/{idopcion}',           [DocumentosRetencionController::class, 'actionListarDocumentosRetencion'])->name('documentos-retencion.lista');
    Route::post('/ajax-listar-documentos-retencion',                 [DocumentosRetencionController::class, 'actionListarDocumentosRetencionAjax'])->name('documentos-retencion.ajax-lista');
    Route::post('/descargar-archivo-pagos-retencion',                [DocumentosRetencionController::class, 'actionListarDocumentosRetencionExcel'])->name('documentos-retencion.excel');

    // ── Reporte Caja Contabilidad (migrado desde meta) ─────────
    Route::get('/reporte-caja-contabilidad/{idopcion}',              [ReporteCajaContabilidadController::class, 'actionListarReporteCajaContabilidad'])->name('caja-contabilidad.lista');
    Route::post('/cargar-caja-centro',                               [ReporteCajaContabilidadController::class, 'actionListarCajaCentro'])->name('caja-contabilidad.combo-caja');
    Route::post('/ajax-reporte-caja-contabilidad',                   [ReporteCajaContabilidadController::class, 'actionListarReporteCajaContabilidadAjax'])->name('caja-contabilidad.ajax-lista');
    Route::post('/descargar-archivo-reporte-caja-contabilidad',      [ReporteCajaContabilidadController::class, 'actionListarReporteCajaContabilidadExcel'])->name('caja-contabilidad.excel');

    // ── Reporte DIV Saldos (migrado desde meta) ────────────────
    Route::get('/gestion-reporte-div-saldos/{idopcion}',             [ReporteDivSaldosController::class, 'actionListarDivSaldos'])->name('div-saldos.lista');
    Route::post('/ajax-reporte-div-saldos',                          [ReporteDivSaldosController::class, 'actionAjaxListarDivSaldos'])->name('div-saldos.ajax-lista');
    Route::post('/descargar-archivo-reporte-div-saldos',             [ReporteDivSaldosController::class, 'actionAjaxListarDivSaldosExcel'])->name('div-saldos.excel');

    // ── Reporte Caja / Bancos (migrado desde meta) ─────────────
    Route::get('/reporte-caja-bancos/{idopcion}',                    [ReporteCajaBancosController::class, 'actionListarReporteCajaBancos'])->name('caja-bancos.lista');
    Route::post('/cargar-caja-banco-centro',                         [ReporteCajaBancosController::class, 'actionListarCajaBancosCentro'])->name('caja-bancos.combo');
    Route::post('/ajax-reporte-caja-bancos',                         [ReporteCajaBancosController::class, 'actionListarReporteCajaBancosAjax'])->name('caja-bancos.ajax-lista');
    Route::post('/descargar-archivo-reporte-caja-bancos',            [ReporteCajaBancosController::class, 'actionListarReporteCajaBancosExcel'])->name('caja-bancos.excel');
    Route::post('/ajax-modal-detalle-asiento-caja-bancos',           [ReporteCajaBancosController::class, 'actionAjaxDetalleAsiento'])->name('caja-bancos.detalle-asiento');
    Route::post('/ajax-periodo-tipo-cambio-caja-bancos',             [ReporteCajaBancosController::class, 'actionAjaxPeriodoTipoCambio'])->name('caja-bancos.periodo-tc');
    Route::post('/ajax-guardar-asiento-caja-bancos',                 [ReporteCajaBancosController::class, 'actionAjaxGuardarAsiento'])->name('caja-bancos.guardar-asiento');

    // ── Reportes Contabilidad Operativo (migrado desde meta) ───
    Route::get('/reportes-contabilidad-operativo/{idopcion}',        [ReporteContabilidadOperativoController::class, 'actionGestionReportesContabilidadOperativo'])->name('contabilidad-operativo.lista');
    Route::post('/ajax-buscar-reportes-contabilidad-operativo',      [ReporteContabilidadOperativoController::class, 'actionAjaxBuscarReportesContabilidadOperativo'])->name('contabilidad-operativo.ajax-lista');
    Route::post('/descargar-archivo-reportes-contabilidad-operativo',[ReporteContabilidadOperativoController::class, 'actionDescargarReportesContabilidadOperativo'])->name('contabilidad-operativo.excel');

    // ── Análisis de Gastos Mensual (migrado desde meta) ────────
    Route::get('/gestion-analisis-gastos/{idopcion}',                [AnalisisGastosController::class, 'actionGestionAnalisisGastos'])->name('analisis-gastos.lista');
    Route::post('/ajax-combo-cuentacontable-xnivel-gastos',          [AnalisisGastosController::class, 'actionAjaxComboCuentaContableNivelGastos'])->name('analisis-gastos.combo-nivel');
    Route::post('/ajax-analisis-gastos',                             [AnalisisGastosController::class, 'actionAjaxListarAnalisisGastosTabla'])->name('analisis-gastos.ajax-lista');
    Route::post('/descargar-archivo-analisis-gastos',                [AnalisisGastosController::class, 'actionAjaxListarAnalisisGastos'])->name('analisis-gastos.excel');

    // ── Reporte Financiamiento (migrado desde meta) ────────────
    Route::get('/gestion-de-financiamiento/{idopcion}',              [ReporteFinanciamientoController::class, 'actionListarReporteFinanciamiento'])->name('financiamiento.lista');
    Route::post('/ajax-lista-reporte-financiamiento',                [ReporteFinanciamientoController::class, 'actionAjaxListarReporteFinanciamiento'])->name('financiamiento.ajax-lista');
    Route::post('/ajax-modal-asociar-fecha-pago',                    [ReporteFinanciamientoController::class, 'actionAjaxListarReporteFinanciamientoFechaPago'])->name('financiamiento.modal');
    Route::post('/guardar-asociacion-pago-fecha/{idopcion}',         [ReporteFinanciamientoController::class, 'actionGuardarAsociacionFechaPago'])->name('financiamiento.guardar');
    Route::post('/descargar-archivo-reporte-financiamiento',         [ReporteFinanciamientoController::class, 'actionAjaxListarReporteFinanciamientoExcel'])->name('financiamiento.excel');

    // ── Compensaciones de Cuentas (migrado desde meta) ─────────
    Route::get('/gestion-compensaciones-cuentas/{idopcion}',         [CompensacionCuentaController::class, 'actionListarCompensaciones'])->name('compensaciones.lista');
    Route::post('/ajax-gestion-compensaciones-cuentas',              [CompensacionCuentaController::class, 'actionAjaxListarCompensaciones'])->name('compensaciones.ajax-op');
    Route::post('/excel-gestion-compensaciones-cuentas',             [CompensacionCuentaController::class, 'actionExcelCompensaciones'])->name('compensaciones.excel-op');
    Route::post('/ajax-buscar-compensaciones-contables',             [CompensacionCuentaController::class, 'actionAjaxBuscarCompensacionesContables'])->name('compensaciones.ajax-cont');
    Route::post('/ajax-ver-detalle-compensacion',                    [CompensacionCuentaController::class, 'actionAjaxVerDetalleCompensacion'])->name('compensaciones.detalle');
    Route::post('/ajax-generar-asiento-compensacion-individual',     [CompensacionCuentaController::class, 'actionAjaxGenerarAsientoCompensacionIndividual'])->name('compensaciones.gen-ind');
    Route::post('/ajax-generar-asientos-compensacion-lote',          [CompensacionCuentaController::class, 'actionAjaxGenerarAsientosCompensacionLote'])->name('compensaciones.gen-lote');
    Route::post('/excel-compensaciones-contables',                   [CompensacionCuentaController::class, 'actionExcelCompensacionesContables'])->name('compensaciones.excel-cont');

    // ── Reporte Pagos Ventas Referencias (migrado desde meta) ──
    Route::get('/reporte-pagos-ventas-referencias/{idopcion}',       [ReportePagosVentasReferenciasController::class, 'actionReportePagosVentasReferencias'])->name('pagos-ventas-ref.lista');
    Route::post('/ajax-buscar-pagos-ventas-referencias',             [ReportePagosVentasReferenciasController::class, 'actionAjaxBuscarPagosVentasReferencias'])->name('pagos-ventas-ref.ajax-lista');
    Route::post('/descargar-pagos-ventas-referencias-excel',         [ReportePagosVentasReferenciasController::class, 'actionDescargarPagosVentasReferenciasExcel'])->name('pagos-ventas-ref.excel');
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
    // ── Libros Electrónicos PLE (migrado desde meta) ───────────
    Route::get('/gestion-libros-electronico-ple/{idopcion}',         [ArchivoPleController::class, 'actionGestionLibrosElectronicoPle'])->name('archivo-ple.lista');
    Route::post('/ajax-combo-periodo-xanio',                         [ArchivoPleController::class, 'actionAjaxComboPeriodoXAnio'])->name('archivo-ple.combo-periodo');
    Route::post('/ajax-periodos-rango-ple',                          [ArchivoPleController::class, 'actionAjaxPeriodosRangoPle'])->name('archivo-ple.periodos-rango');
    Route::post('/ajax-buscar-lista-ple',                            [ArchivoPleController::class, 'actionAjaxBuscarListaPle'])->name('archivo-ple.ajax-lista');
    Route::post('/descargar-archivo-ple',                            [ArchivoPleController::class, 'actionDescargarArchivoPle'])->name('archivo-ple.txt');

    // ── Movimientos Cuenta (migrado desde meta) ────────────────
    Route::get('/gestion-movimiento-cuentas/{idopcion}',             [MovimientoCuentaController::class, 'actionListarMovimientoCuenta'])->name('movimiento-cuenta.lista');
    Route::post('/ajax-movimiento-cuenta',                           [MovimientoCuentaController::class, 'actionAjaxListarMovimientoCuenta'])->name('movimiento-cuenta.ajax-lista');
    Route::post('/descargar-archivo-movimiento-cuenta',              [MovimientoCuentaController::class, 'actionAjaxListarMovimientoCuentaExcel'])->name('movimiento-cuenta.excel');

    // ── Análisis por Referencia y Documento (migrado desde meta) ──
    Route::get('/gestion-analisis-cuentas/{idopcion}',               [AnalisisCuentaController::class, 'actionListarAnalisisCuenta'])->name('analisis-cuenta.lista');
    Route::post('/buscar-empresa',                                   [AnalisisCuentaController::class, 'actionBuscarEmpresa'])->name('analisis-cuenta.buscar-empresa');
    Route::post('/ajax-combo-cuentacontable-xnivel-analisis-cuenta', [AnalisisCuentaController::class, 'actionAjaxComboCuentaContableNivelAnalisisCuenta'])->name('analisis-cuenta.combo-nivel');
    Route::post('/ajax-analisis-cuenta',                             [AnalisisCuentaController::class, 'actionAjaxListarAnalisisCuentaTabla'])->name('analisis-cuenta.ajax-lista');
    Route::post('/descargar-archivo-analisis-cuenta',                [AnalisisCuentaController::class, 'actionAjaxListarAnalisisCuenta'])->name('analisis-cuenta.excel');

    // ── Reporte Integridad Ventas (migrado desde meta) ─────────
    Route::get('/gestion-reporte-integridad-ventas/{idopcion}',      [ReporteIntegridadVentasController::class, 'actionListarReporteIntegridadVenta'])->name('integridad-ventas.lista');
    Route::post('/ajax-lista-reporte-integridad-ventas',             [ReporteIntegridadVentasController::class, 'actionAjaxListarReporteIntegridadVenta'])->name('integridad-ventas.ajax-lista');
    Route::post('/descargar-archivo-reporte-integridad-ventas',      [ReporteIntegridadVentasController::class, 'actionAjaxListarReporteIntegridadVentaExcel'])->name('integridad-ventas.excel');

    // ── Reporte Integridad Liquidación (migrado desde meta) ────
    Route::get('/gestion-reporte-integridad-liquidacion/{idopcion}', [ReporteIntegridadLiquidacionController::class, 'actionListarReporteIntegridadLiquidacion'])->name('integridad-liquidacion.lista');
    Route::post('/ajax-lista-reporte-integridad-liquidacion',        [ReporteIntegridadLiquidacionController::class, 'actionAjaxListarReporteIntegridadLiquidacion'])->name('integridad-liquidacion.ajax-lista');
    Route::post('/descargar-archivo-reporte-integridad-liquidacion', [ReporteIntegridadLiquidacionController::class, 'actionAjaxListarReporteIntegridadLiquidacionExcel'])->name('integridad-liquidacion.excel');
    Route::post('/ajax-generar-asientos-masivo-liquidacion',         [ReporteIntegridadLiquidacionController::class, 'actionAjaxGenerarAsientosLiquidacionMasivo'])->name('integridad-liquidacion.masivo');

    // ── Documentos Retención (migrado desde meta) ──────────────
    Route::get('/gestion-documentos-retencion/{idopcion}',           [DocumentosRetencionController::class, 'actionListarDocumentosRetencion'])->name('documentos-retencion.lista');
    Route::post('/ajax-listar-documentos-retencion',                 [DocumentosRetencionController::class, 'actionListarDocumentosRetencionAjax'])->name('documentos-retencion.ajax-lista');
    Route::post('/descargar-archivo-pagos-retencion',                [DocumentosRetencionController::class, 'actionListarDocumentosRetencionExcel'])->name('documentos-retencion.excel');

    // ── Reporte Caja Contabilidad (migrado desde meta) ─────────
    Route::get('/reporte-caja-contabilidad/{idopcion}',              [ReporteCajaContabilidadController::class, 'actionListarReporteCajaContabilidad'])->name('caja-contabilidad.lista');
    Route::post('/cargar-caja-centro',                               [ReporteCajaContabilidadController::class, 'actionListarCajaCentro'])->name('caja-contabilidad.combo-caja');
    Route::post('/ajax-reporte-caja-contabilidad',                   [ReporteCajaContabilidadController::class, 'actionListarReporteCajaContabilidadAjax'])->name('caja-contabilidad.ajax-lista');
    Route::post('/descargar-archivo-reporte-caja-contabilidad',      [ReporteCajaContabilidadController::class, 'actionListarReporteCajaContabilidadExcel'])->name('caja-contabilidad.excel');

    // ── Reporte DIV Saldos (migrado desde meta) ────────────────
    Route::get('/gestion-reporte-div-saldos/{idopcion}',             [ReporteDivSaldosController::class, 'actionListarDivSaldos'])->name('div-saldos.lista');
    Route::post('/ajax-reporte-div-saldos',                          [ReporteDivSaldosController::class, 'actionAjaxListarDivSaldos'])->name('div-saldos.ajax-lista');
    Route::post('/descargar-archivo-reporte-div-saldos',             [ReporteDivSaldosController::class, 'actionAjaxListarDivSaldosExcel'])->name('div-saldos.excel');

    // ── Reporte Caja / Bancos (migrado desde meta) ─────────────
    Route::get('/reporte-caja-bancos/{idopcion}',                    [ReporteCajaBancosController::class, 'actionListarReporteCajaBancos'])->name('caja-bancos.lista');
    Route::post('/cargar-caja-banco-centro',                         [ReporteCajaBancosController::class, 'actionListarCajaBancosCentro'])->name('caja-bancos.combo');
    Route::post('/ajax-reporte-caja-bancos',                         [ReporteCajaBancosController::class, 'actionListarReporteCajaBancosAjax'])->name('caja-bancos.ajax-lista');
    Route::post('/descargar-archivo-reporte-caja-bancos',            [ReporteCajaBancosController::class, 'actionListarReporteCajaBancosExcel'])->name('caja-bancos.excel');
    Route::post('/ajax-modal-detalle-asiento-caja-bancos',           [ReporteCajaBancosController::class, 'actionAjaxDetalleAsiento'])->name('caja-bancos.detalle-asiento');
    Route::post('/ajax-periodo-tipo-cambio-caja-bancos',             [ReporteCajaBancosController::class, 'actionAjaxPeriodoTipoCambio'])->name('caja-bancos.periodo-tc');
    Route::post('/ajax-guardar-asiento-caja-bancos',                 [ReporteCajaBancosController::class, 'actionAjaxGuardarAsiento'])->name('caja-bancos.guardar-asiento');

    // ── Reportes Contabilidad Operativo (migrado desde meta) ───
    Route::get('/reportes-contabilidad-operativo/{idopcion}',        [ReporteContabilidadOperativoController::class, 'actionGestionReportesContabilidadOperativo'])->name('contabilidad-operativo.lista');
    Route::post('/ajax-buscar-reportes-contabilidad-operativo',      [ReporteContabilidadOperativoController::class, 'actionAjaxBuscarReportesContabilidadOperativo'])->name('contabilidad-operativo.ajax-lista');
    Route::post('/descargar-archivo-reportes-contabilidad-operativo',[ReporteContabilidadOperativoController::class, 'actionDescargarReportesContabilidadOperativo'])->name('contabilidad-operativo.excel');

    // ── Análisis de Gastos Mensual (migrado desde meta) ────────
    Route::get('/gestion-analisis-gastos/{idopcion}',                [AnalisisGastosController::class, 'actionGestionAnalisisGastos'])->name('analisis-gastos.lista');
    Route::post('/ajax-combo-cuentacontable-xnivel-gastos',          [AnalisisGastosController::class, 'actionAjaxComboCuentaContableNivelGastos'])->name('analisis-gastos.combo-nivel');
    Route::post('/ajax-analisis-gastos',                             [AnalisisGastosController::class, 'actionAjaxListarAnalisisGastosTabla'])->name('analisis-gastos.ajax-lista');
    Route::post('/descargar-archivo-analisis-gastos',                [AnalisisGastosController::class, 'actionAjaxListarAnalisisGastos'])->name('analisis-gastos.excel');

    // ── Reporte Financiamiento (migrado desde meta) ────────────
    Route::get('/gestion-de-financiamiento/{idopcion}',              [ReporteFinanciamientoController::class, 'actionListarReporteFinanciamiento'])->name('financiamiento.lista');
    Route::post('/ajax-lista-reporte-financiamiento',                [ReporteFinanciamientoController::class, 'actionAjaxListarReporteFinanciamiento'])->name('financiamiento.ajax-lista');
    Route::post('/ajax-modal-asociar-fecha-pago',                    [ReporteFinanciamientoController::class, 'actionAjaxListarReporteFinanciamientoFechaPago'])->name('financiamiento.modal');
    Route::post('/guardar-asociacion-pago-fecha/{idopcion}',         [ReporteFinanciamientoController::class, 'actionGuardarAsociacionFechaPago'])->name('financiamiento.guardar');
    Route::post('/descargar-archivo-reporte-financiamiento',         [ReporteFinanciamientoController::class, 'actionAjaxListarReporteFinanciamientoExcel'])->name('financiamiento.excel');

    // ── Compensaciones de Cuentas (migrado desde meta) ─────────
    Route::get('/gestion-compensaciones-cuentas/{idopcion}',         [CompensacionCuentaController::class, 'actionListarCompensaciones'])->name('compensaciones.lista');
    Route::post('/ajax-gestion-compensaciones-cuentas',              [CompensacionCuentaController::class, 'actionAjaxListarCompensaciones'])->name('compensaciones.ajax-op');
    Route::post('/excel-gestion-compensaciones-cuentas',             [CompensacionCuentaController::class, 'actionExcelCompensaciones'])->name('compensaciones.excel-op');
    Route::post('/ajax-buscar-compensaciones-contables',             [CompensacionCuentaController::class, 'actionAjaxBuscarCompensacionesContables'])->name('compensaciones.ajax-cont');
    Route::post('/ajax-ver-detalle-compensacion',                    [CompensacionCuentaController::class, 'actionAjaxVerDetalleCompensacion'])->name('compensaciones.detalle');
    Route::post('/ajax-generar-asiento-compensacion-individual',     [CompensacionCuentaController::class, 'actionAjaxGenerarAsientoCompensacionIndividual'])->name('compensaciones.gen-ind');
    Route::post('/ajax-generar-asientos-compensacion-lote',          [CompensacionCuentaController::class, 'actionAjaxGenerarAsientosCompensacionLote'])->name('compensaciones.gen-lote');
    Route::post('/excel-compensaciones-contables',                   [CompensacionCuentaController::class, 'actionExcelCompensacionesContables'])->name('compensaciones.excel-cont');

    // ── Reporte Pagos Ventas Referencias (migrado desde meta) ──
    Route::get('/reporte-pagos-ventas-referencias/{idopcion}',       [ReportePagosVentasReferenciasController::class, 'actionReportePagosVentasReferencias'])->name('pagos-ventas-ref.lista');
    Route::post('/ajax-buscar-pagos-ventas-referencias',             [ReportePagosVentasReferenciasController::class, 'actionAjaxBuscarPagosVentasReferencias'])->name('pagos-ventas-ref.ajax-lista');
    Route::post('/descargar-pagos-ventas-referencias-excel',         [ReportePagosVentasReferenciasController::class, 'actionDescargarPagosVentasReferenciasExcel'])->name('pagos-ventas-ref.excel');
});

Route::get('/cerrarsession', [UserController::class, 'actionLogout'])->name('logout');
