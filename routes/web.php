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
use App\Http\Controllers\FormatoVentasController;
use App\Http\Controllers\ReporteComparativaNavaSicController;
use App\Http\Controllers\ConciliacionCajaBancoController;
use App\Http\Controllers\ValidacionLiquidacionController;
use App\Http\Controllers\ValidacionRetencionController;
use App\Http\Controllers\ValidacionBalanceEEFFController;
use App\Http\Controllers\ValidacionComisionController;
use App\Http\Controllers\ReportePedidosVentasController;
use App\Http\Controllers\CajaBancoSinProvisionarController;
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

    // ── Formato Asientos Ventas (migrado desde meta) ───────────
    Route::get('/gestion-asiento-formato-ventas/{idopcion}',           [FormatoVentasController::class, 'actionListarAsientoFormatoVentas'])->name('formato-ventas.lista');
    Route::post('/ajax-asiento-formato-ventas',                        [FormatoVentasController::class, 'actionAjaxListarAsientoFormatoVentas'])->name('formato-ventas.ajax-lista');

    // ── Reporte Comparativa Nava SIC Saldos (migrado desde meta) ──
    Route::get('/reporte-comparativa-nava-sic/{idopcion}',             [ReporteComparativaNavaSicController::class, 'actionGestionReporte'])->name('comparativa-nava-sic.lista');
    Route::post('/ajax-buscar-comparativa-nava-sic',                   [ReporteComparativaNavaSicController::class, 'actionAjaxBuscarReporte'])->name('comparativa-nava-sic.ajax-buscar');

    // ── Conciliación Operaciones Caja Banco (migrado desde meta) ──
    Route::get('/gestion-conciliacion-operacion-caja-banco/{idopcion}', [ConciliacionCajaBancoController::class, 'actionGestionConciliacionOperacionCajaBanco'])->name('conciliacion-caja-banco.lista');
    Route::post('/ajax-buscar-conciliacion-operacion-caja-banco',       [ConciliacionCajaBancoController::class, 'actionAjaxBuscarConciliacionOperacionCajaBanco'])->name('conciliacion-caja-banco.buscar');
    Route::post('/ajax-combo-caja-banco-xreferencia',                   [ConciliacionCajaBancoController::class, 'actionAjaxComboCajaBancoXReferencia'])->name('conciliacion-caja-banco.combo-cb');
    Route::post('/ajax-detalle-operacion-caja-banco',                   [ConciliacionCajaBancoController::class, 'actionAjaxDetalleOperacionCajaBanco'])->name('conciliacion-caja-banco.detalle');
    Route::post('/ajax-invertir-debe-haber-asiento',                    [ConciliacionCajaBancoController::class, 'actionAjaxInvertirDebeHaberAsiento'])->name('conciliacion-caja-banco.invertir');
    Route::post('/ajax-sincronizar-cuenta-asiento-operativo',           [ConciliacionCajaBancoController::class, 'actionAjaxSincronizarCuentaAsientoOperativo'])->name('conciliacion-caja-banco.sincronizar');
    Route::post('/ajax-cambiar-cuenta-movimiento-asiento',              [ConciliacionCajaBancoController::class, 'actionAjaxCambiarCuentaMovimientoAsiento'])->name('conciliacion-caja-banco.cambiar-cuenta');
    Route::post('/ajax-recalcular-asiento-dolares-operacion',           [ConciliacionCajaBancoController::class, 'actionAjaxRecalcularAsientoDolaresOperacion'])->name('conciliacion-caja-banco.recalcular-usd');

    // ── Validación de Liquidaciones de Compra (migrado desde meta) ──
    Route::get('/gestion-validacion-liquidaciones/{idopcion?}',         [ValidacionLiquidacionController::class, 'actionListarValidacionLiquidaciones'])->name('validacion-liquidaciones.lista');
    Route::post('/ajax-buscar-validacion-liquidaciones',                [ValidacionLiquidacionController::class, 'actionAjaxBuscarValidacionLiquidaciones'])->name('validacion-liquidaciones.buscar');
    Route::post('/ajax-ver-detalle-asientos-liquidacion',               [ValidacionLiquidacionController::class, 'actionAjaxVerDetalleAsientosLiquidacion'])->name('validacion-liquidaciones.detalle');
    Route::post('/ajax-generar-asiento-liquidacion-individual',         [ValidacionLiquidacionController::class, 'actionAjaxGenerarAsientoIndividual'])->name('validacion-liquidaciones.generar-ind');
    Route::post('/ajax-regenerar-asiento-liquidacion-individual',       [ValidacionLiquidacionController::class, 'actionAjaxRegenerarAsientoIndividual'])->name('validacion-liquidaciones.regenerar-ind');
    Route::post('/ajax-solucionar-duplicados-liquidacion',              [ValidacionLiquidacionController::class, 'actionAjaxSolucionarDuplicadosIndividual'])->name('validacion-liquidaciones.depurar-ind');
    Route::post('/ajax-depurar-duplicados-liquidaciones-masivo',        [ValidacionLiquidacionController::class, 'actionAjaxDepurarDuplicadosMasivo'])->name('validacion-liquidaciones.depurar-masivo');
    Route::post('/ajax-generar-asientos-liquidaciones-masivo-val',      [ValidacionLiquidacionController::class, 'actionAjaxGenerarAsientosMasivo'])->name('validacion-liquidaciones.generar-masivo');
    Route::post('/ajax-regenerar-asientos-liquidaciones-masivo-val',    [ValidacionLiquidacionController::class, 'actionAjaxRegenerarAsientosMasivo'])->name('validacion-liquidaciones.regenerar-masivo');

    // ── Validación de Comprobantes de Retención (migrado desde meta) ──
    Route::get('/gestion-validacion-retenciones/{idopcion?}',           [ValidacionRetencionController::class, 'actionListarValidacionRetenciones'])->name('validacion-retenciones.lista');
    Route::post('/ajax-buscar-validacion-retenciones',                  [ValidacionRetencionController::class, 'actionAjaxBuscarValidacionRetenciones'])->name('validacion-retenciones.buscar');
    Route::post('/ajax-ver-detalle-asientos-retencion',                 [ValidacionRetencionController::class, 'actionAjaxVerDetalleAsientosRetencion'])->name('validacion-retenciones.detalle');
    Route::post('/ajax-generar-asiento-retencion-individual',           [ValidacionRetencionController::class, 'actionAjaxGenerarAsientoIndividual'])->name('validacion-retenciones.generar-ind');
    Route::post('/ajax-regenerar-asiento-retencion-individual',         [ValidacionRetencionController::class, 'actionAjaxRegenerarAsientoIndividual'])->name('validacion-retenciones.regenerar-ind');
    Route::post('/ajax-solucionar-duplicados-retencion',                [ValidacionRetencionController::class, 'actionAjaxSolucionarDuplicadosIndividual'])->name('validacion-retenciones.depurar-ind');
    Route::post('/ajax-depurar-duplicados-retenciones-masivo',          [ValidacionRetencionController::class, 'actionAjaxDepurarDuplicadosMasivo'])->name('validacion-retenciones.depurar-masivo');
    Route::post('/ajax-generar-asientos-retenciones-masivo-val',        [ValidacionRetencionController::class, 'actionAjaxGenerarAsientosMasivo'])->name('validacion-retenciones.generar-masivo');
    Route::post('/ajax-regenerar-asientos-retenciones-masivo-val',      [ValidacionRetencionController::class, 'actionAjaxRegenerarAsientosMasivo'])->name('validacion-retenciones.regenerar-masivo');

    // ── Auditoría y Validación de Balance vs EEFF (migrado desde meta) ──
    Route::get('/gestion-validacion-balance-eeff/{idopcion?}',          [ValidacionBalanceEEFFController::class, 'actionListarValidacionBalanceEEFF'])->name('validacion-balance-eeff.lista');
    Route::post('/ajax-buscar-validacion-balance-eeff',                 [ValidacionBalanceEEFFController::class, 'actionAjaxBuscarValidacionBalanceEEFF'])->name('validacion-balance-eeff.buscar');
    Route::post('/ajax-ver-detalle-asiento-val',                        [ValidacionBalanceEEFFController::class, 'actionAjaxVerDetalleAsiento'])->name('validacion-balance-eeff.detalle-asiento');

    // ── Validación de Comisiones Bancarias (migrado desde meta) ──
    Route::get('/gestion-validacion-comisiones/{idopcion?}',            [ValidacionComisionController::class, 'actionListarValidacionComisiones'])->name('validacion-comisiones.lista');
    Route::post('/ajax-buscar-validacion-comisiones',                   [ValidacionComisionController::class, 'actionAjaxBuscarValidacionComisiones'])->name('validacion-comisiones.buscar');
    Route::post('/ajax-ver-detalle-asientos-comision',                  [ValidacionComisionController::class, 'actionAjaxVerDetalleAsientosComision'])->name('validacion-comisiones.detalle');
    Route::post('/ajax-generar-asiento-comision-individual',            [ValidacionComisionController::class, 'actionAjaxGenerarAsientoComisionIndividual'])->name('validacion-comisiones.generar-ind');
    Route::post('/ajax-modal-resolver-scotiabank',                      [ValidacionComisionController::class, 'actionAjaxModalResolverScotiabank'])->name('validacion-comisiones.modal-scotia');
    Route::post('/ajax-generar-asiento-scotiabank-desglosado',          [ValidacionComisionController::class, 'actionAjaxGenerarAsientoScotiabankDesglosado'])->name('validacion-comisiones.generar-scotia');
    Route::post('/ajax-generar-asientos-comisiones-masivo',             [ValidacionComisionController::class, 'actionAjaxGenerarAsientosComisionesMasivo'])->name('validacion-comisiones.generar-masivo');

    // ── Reporte Pedidos - Ventas (migrado desde meta) ──────────
    Route::get('/reporte-de-pedidos-ventas/{idopcion?}',                [ReportePedidosVentasController::class, 'actionReportePedidosVentas'])->name('reporte-pedidos-ventas.lista');
    Route::post('/ajax-buscar-pedidos-ventas',                          [ReportePedidosVentasController::class, 'actionAjaxBuscarPedidosVentas'])->name('reporte-pedidos-ventas.buscar');

    // ── Operaciones Caja Bancos sin Provisionar (migrado desde meta) ──
    Route::get('/caja-banco-sin-provisionar/{idopcion?}',               [CajaBancoSinProvisionarController::class, 'actionListarSinProvisionar'])->name('caja-banco-sin-provisionar.lista');
    Route::post('/ajax-caja-bancos-sin-provisionar-registros',          [CajaBancoSinProvisionarController::class, 'actionAjaxBuscarSinProvisionar'])->name('caja-banco-sin-provisionar.buscar');
    Route::post('/ajax-combo-periodo-sin-provisionar',                  [CajaBancoSinProvisionarController::class, 'actionAjaxComboPeriodoSinProvisionar'])->name('caja-banco-sin-provisionar.combo-periodo');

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
