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

use App\Http\Controllers\TercerosTitularesController;
use App\Http\Controllers\NciNdiController;
use App\Http\Controllers\VerificacionCompraVentaController;
use App\Http\Controllers\ComprasSinCpeController;
use App\Http\Controllers\ReporteContratoEstibaCanjeController;
use App\Http\Controllers\ReporteCuentaSaldoController;
use App\Http\Controllers\GestionConciliarCuentasController;
use App\Http\Controllers\GestionConciliarBancasController;
use App\Http\Controllers\GestionConciliar6090Controller;
use App\Http\Controllers\CuadreDebeHaberController;
use App\Http\Controllers\CuadreModeloController;
use App\Http\Controllers\GestionConciliacionNavaController;
use App\Http\Controllers\SituacionFinancieraNavaController;
use App\Http\Controllers\SituacionFinancieraCuentaSaldoController;
use App\Http\Controllers\CuadreCajaBancoController;
use App\Http\Controllers\ValidarBancosCajasController;
use App\Http\Controllers\AsientoModeloController;

use App\Http\Controllers\ReporteServicioPlanillaController;
use App\Http\Controllers\TrabajadorCentroCostoController;
use App\Http\Controllers\AsientoPlanillaController;
use App\Http\Controllers\CostoProduccionController;
use App\Http\Controllers\KardexCascaraController;
use App\Http\Controllers\ResumenCostoController;
use App\Http\Controllers\CostoProduccionVs90Controller;
use App\Http\Controllers\CostoServicioVs70Controller;
use App\Http\Controllers\SaldoKardexProcesosController;
use App\Http\Controllers\InventarioVs20Controller;
use App\Http\Controllers\Distribucion90Controller;
use App\Http\Controllers\ProcesarKardexController;
use App\Http\Controllers\ServicioContabilidadOsirisController;
use App\Http\Controllers\ModeloRegistroController;
use App\Http\Controllers\CategoriaActivoFijoController;
use App\Http\Controllers\FlujoCajaItemController;
use App\Http\Controllers\AlmacenActivoFijoController;
use App\Http\Controllers\AlmacenActivoFijoTransferidoController;
use App\Http\Controllers\ActivoFijoController;
use App\Http\Controllers\DepreciacionActivoFijoController;
use App\Http\Controllers\ExportarFormatoIatrController;
use App\Http\Controllers\ReversionIgvController;
use App\Http\Controllers\MigracionComprasController;
use App\Http\Controllers\BalanceComprobacionController;
use App\Http\Controllers\SituacionFinancieraController;
use App\Http\Controllers\ResultadoFuncionController;
use App\Http\Controllers\ResultadoNaturalezaController;
use App\Http\Controllers\ReporteRHController;
use App\Http\Controllers\VentaAsientoController;
use App\Http\Controllers\ValidacionReparableController;
use App\Http\Controllers\ValidacionNeteoController;
use App\Http\Controllers\ValidacionDestinoController;
use App\Http\Controllers\LibrosContablesController;
use App\Http\Controllers\NeteoCajaBancosController;
use App\Http\Controllers\AuditoriaAsientosDescuadradosController;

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
    Route::post('/ajax-diagnosticar-lote-caja-banco',                   [ConciliacionCajaBancoController::class, 'actionAjaxDiagnosticarLoteCajaBanco'])->name('conciliacion-caja-banco.diagnosticar-lote');
    Route::post('/ajax-accion-masiva-caja-banco',                       [ConciliacionCajaBancoController::class, 'actionAjaxAccionMasivaCajaBanco'])->name('conciliacion-caja-banco.accion-masiva');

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

    // ── Terceros Titulares (migrado desde meta) ────────────────
    Route::get('/gestion-de-terceros-titulares/{idopcion}',          [TercerosTitularesController::class, 'actionListarTercerosTitulares'])->name('terceros-titulares.lista');
    Route::post('/ajax-reporte-terceros-titulares',                  [TercerosTitularesController::class, 'actionAjaxReporteTercerosTitulares'])->name('terceros-titulares.ajax-lista');
    Route::post('/descargar-excel-terceros-titulares',               [TercerosTitularesController::class, 'actionDescargarExcelTercerosTitulares'])->name('terceros-titulares.excel');

    // ── Documentos Venta NCI / NDI (migrado desde meta) ────────
    Route::get('/gestion-de-nci-ndi/{idopcion}',                     [NciNdiController::class, 'actionListarNciNdi'])->name('nci-ndi.lista');
    Route::post('/ajax-reporte-nci-ndi',                             [NciNdiController::class, 'actionAjaxReporteNciNdi'])->name('nci-ndi.ajax-lista');
    Route::post('/descargar-excel-nci-ndi',                          [NciNdiController::class, 'actionDescargarExcelNciNdi'])->name('nci-ndi.excel');

    // ── Verificación Compra Venta (migrado desde meta) ─────────
    Route::get('/gestion-de-verificacion-compra-venta/{idopcion}',   [VerificacionCompraVentaController::class, 'actionListarVerificacion'])->name('verificacion-compra-venta.lista');
    Route::post('/ajax-reporte-verificacion-compra-venta',           [VerificacionCompraVentaController::class, 'actionAjaxReporteVerificacion'])->name('verificacion-compra-venta.ajax-lista');
    Route::post('/descargar-excel-verificacion-compra-venta',        [VerificacionCompraVentaController::class, 'actionDescargarExcelVerificacion'])->name('verificacion-compra-venta.excel');

    // ── Compras Sin CPE (migrado desde meta) ───────────────────
    Route::get('/gestion-de-compras-sin-cpe/{idopcion}',             [ComprasSinCpeController::class, 'actionListarComprasSinCpe'])->name('compras-sin-cpe.lista');
    Route::post('/ajax-reporte-compras-sin-cpe',                     [ComprasSinCpeController::class, 'actionAjaxReporteComprasSinCpe'])->name('compras-sin-cpe.ajax-lista');
    Route::post('/descargar-excel-compras-sin-cpe',                  [ComprasSinCpeController::class, 'actionDescargarExcelComprasSinCpe'])->name('compras-sin-cpe.excel');

    // ── Contratos Estibas Sin Canje (migrado desde meta) ───────
    Route::get('/gestion-de-contrato-estiba-canje/{idopcion}',       [ReporteContratoEstibaCanjeController::class, 'actionListarReporte'])->name('contrato-estiba-canje.lista');
    Route::post('/ajax-lista-reporte-contrato-estiba-canje',         [ReporteContratoEstibaCanjeController::class, 'actionAjaxListarReporte'])->name('contrato-estiba-canje.ajax-lista');
    Route::post('/descargar-archivo-reporte-contrato-estiba-canje',  [ReporteContratoEstibaCanjeController::class, 'actionAjaxListarReporteExcel'])->name('contrato-estiba-canje.excel');

    // ── Cuentas por Cobrar / Pagar - Saldos (migrado desde meta) ─
    Route::get('/gestion-saldos-cobrar-pagar/{idopcion}',            [ReporteCuentaSaldoController::class, 'actionReporteCuentaSaldo'])->name('saldos-cobrar-pagar.lista');
    Route::post('/obtener_tipo_cambio',                              [ReporteCuentaSaldoController::class, 'actionObtenerTipoCambio'])->name('saldos-cobrar-pagar.tipo-cambio');
    Route::post('/obtener-reporte-cuentas-saldo',                    [ReporteCuentaSaldoController::class, 'actionAjaxListarReporteCuentasSaldo'])->name('saldos-cobrar-pagar.ajax-lista');
    Route::post('/obtener-reporte-cuentas-saldo-excel',              [ReporteCuentaSaldoController::class, 'actionAjaxListarReporteCuentasSaldoExcel'])->name('saldos-cobrar-pagar.excel');

    // ── Gestión de Conciliar Cuentas (migrado desde meta) ──────
    Route::get('/gestion-de-conciliar-cuentas/{idopcion}',           [GestionConciliarCuentasController::class, 'actionGestionGvy'])->name('conciliar-cuentas.lista');
    Route::post('/gestion-de-conciliar-cuentas/{idopcion}/import',   [GestionConciliarCuentasController::class, 'actionImportExcel'])->name('conciliar-cuentas.import');

    // ── Gestión de Conciliar Bancas (migrado desde meta) ───────
    Route::get('/gestion-de-conciliar-bancas/{idopcion}',            [GestionConciliarBancasController::class, 'actionGestionBancas'])->name('conciliar-bancas.lista');

    // ── Gestión de Conciliación 60-90 (migrado desde meta) ─────
    Route::get('/gestion-de-conciliar-6090/{idopcion}',              [GestionConciliar6090Controller::class, 'actionGestion6090'])->name('conciliar-6090.lista');
    Route::get('/descargar-excel-detalle-6090/{cta6}/{cta9?}',       [GestionConciliar6090Controller::class, 'actionDescargarDetalle6090'])->name('conciliar-6090.detalle-excel');

    // ── Cuadre Debe Haber (migrado desde meta) ─────────────────
    Route::get('/gestion-de-cuadre-debe-haber/{idopcion}',           [CuadreDebeHaberController::class, 'actionListarCuadreDebeHaber'])->name('cuadre-debe-haber.lista');
    Route::post('/ajax-lista-cuadre-debe-haber',                     [CuadreDebeHaberController::class, 'actionAjaxListaCuadreDebeHaber'])->name('cuadre-debe-haber.ajax-lista');
    Route::post('/ajax-detalle-movimientos-cuadre-dh',               [CuadreDebeHaberController::class, 'actionAjaxDetalleMovimientosDH'])->name('cuadre-debe-haber.detalle');

    // ── Cuadre Modelo (migrado desde meta) ─────────────────────
    Route::get('/gestion-cuadre-modelo/{idopcion}',                  [CuadreModeloController::class, 'actionListarCuadreModelo'])->name('cuadre-modelo.lista');
    Route::post('/ajax-combo-asiento-modelo',                        [CuadreModeloController::class, 'actionAjaxComboAsientoModelo'])->name('cuadre-modelo.combo-modelo');
    Route::post('/ajax-lista-cuadre-modelo',                         [CuadreModeloController::class, 'actionAjaxListaCuadreModelo'])->name('cuadre-modelo.ajax-lista');
    Route::post('/ajax-validar-cuadre-modelo',                       [CuadreModeloController::class, 'actionAjaxValidarCuadreModelo'])->name('cuadre-modelo.validar');
    Route::match(['get', 'post'], '/exportar-excel-cuadre-modelo',   [CuadreModeloController::class, 'actionExportarCuadreModeloExcel'])->name('cuadre-modelo.excel');

    // ── Conciliación Nava - PLE (migrado desde meta) ───────────
    Route::get('/gestion-de-le-nava/{idopcion}',                     [GestionConciliacionNavaController::class, 'actionGestionOgg'])->name('conciliacion-nava.listar');
    Route::get('/gestion-conciliacion-nava/{idopcion}',              [GestionConciliacionNavaController::class, 'actionGestionOgg'])->name('conciliacion-nava.alias');
    Route::post('/ajax-buscar-lista-ple-nava',                       [GestionConciliacionNavaController::class, 'actionAjaxBuscarListaPle'])->name('conciliacion-nava.buscar-ple');
    Route::post('/ajax-buscar-lista-ple-data-nava',                  [GestionConciliacionNavaController::class, 'actionAjaxBuscarListaPleData'])->name('conciliacion-nava.buscar-ple-data');
    Route::post('/ajax-importar-excel-conciliacion-nava',            [GestionConciliacionNavaController::class, 'actionAjaxImportarExcel'])->name('conciliacion-nava.importar');
    Route::post('/ajax-verificar-carga-existente-nava',              [GestionConciliacionNavaController::class, 'actionAjaxVerificarCargaExistente'])->name('conciliacion-nava.verificar');
    Route::post('/descargar-archivo-ple-nava',                       [GestionConciliacionNavaController::class, 'actionDescargarArchivoPle'])->name('conciliacion-nava.descargar');

    // ── Estado de Situación Financiera Nava (migrado desde meta) ─
    Route::get('/reporte-sf-nava/{idopcion}',                        [SituacionFinancieraNavaController::class, 'actionGestionSituacionFinanciera'])->name('sf-nava.listar');
    Route::post('/ajax-buscar-situacion-financiera-nava',            [SituacionFinancieraNavaController::class, 'actionAjaxBuscarSituacionFinanciera'])->name('sf-nava.buscar');
    Route::post('/descargar-situacion-financiera-nava-excel',        [SituacionFinancieraNavaController::class, 'actionSituacionFinancieraExcel'])->name('sf-nava.excel');

    // ── Situación Financiera Cuenta Saldo (migrado desde meta) ─
    Route::get('/gestion-situacion-financiera-cuenta-saldo/{idopcion}', [SituacionFinancieraCuentaSaldoController::class, 'actionSituacionFinancieraCuentaSaldo'])->name('sf-cuenta-saldo.listar');
    Route::post('/ajax-buscar-situacion-financiera-cuenta-saldo',       [SituacionFinancieraCuentaSaldoController::class, 'actionAjaxBuscarSituacionFinancieraCuentaSaldo'])->name('sf-cuenta-saldo.buscar');
    Route::post('/ajax-preload-situacion-financiera-cuenta-saldo',      [SituacionFinancieraCuentaSaldoController::class, 'actionAjaxPreloadReporteAdmin'])->name('sf-cuenta-saldo.preload');
    Route::post('/descargar-situacion-financiera-cuenta-saldo-excel',   [SituacionFinancieraCuentaSaldoController::class, 'actionDescargarSituacionFinancieraCuentaSaldoExcel'])->name('sf-cuenta-saldo.excel');
    Route::post('/descargar-detalle-comparativo-empresa-excel',         [SituacionFinancieraCuentaSaldoController::class, 'actionDescargarDetalleComparativoEmpresaExcel'])->name('sf-cuenta-saldo.excel-detalle');

    // ── Cuadre Caja Banco (migrado desde meta) ─────────────────
    Route::get('/gestion-de-cuadre-caje-banco/{idopcion}',           [CuadreCajaBancoController::class, 'actionListarCuadreCajaBanco'])->name('cuadre-caja-banco.listar');
    Route::post('/ajax-combo-caja-banco-periodo',                    [CuadreCajaBancoController::class, 'actionAjaxComboCajaBancoPeriodo'])->name('cuadre-caja-banco.combo');
    Route::post('/ajax-lista-cuadre-caja-banco',                     [CuadreCajaBancoController::class, 'actionAjaxListaCuadreCajaBanco'])->name('cuadre-caja-banco.buscar');
    Route::post('/ajax-generar-asiento-cuadre-cajabanco',            [CuadreCajaBancoController::class, 'actionAjaxGenerarAsientoCuadreCajaBanco'])->name('cuadre-caja-banco.generar');
    Route::post('/ajax-generar-asientos-pendientes-lote',            [CuadreCajaBancoController::class, 'actionAjaxGenerarAsientosPendientesLote'])->name('cuadre-caja-banco.lote');
    Route::post('/ajax-modal-detalle-asiento-cuadre',                [CuadreCajaBancoController::class, 'actionAjaxModalDetalleAsiento'])->name('cuadre-caja-banco.detalle-modal');
    Route::post('/ajax-guardar-cambio-cuenta-cuadre',                [CuadreCajaBancoController::class, 'actionAjaxGuardarCambioCuenta'])->name('cuadre-caja-banco.guardar-cuenta');
    Route::get('/detalle-asiento-cuadre/{id}',                       [CuadreCajaBancoController::class, 'actionDetalleAsientoCuadre'])->name('cuadre-caja-banco.detalle-page');

    // ── Validar Bancos Cajas (migrado desde meta) ──────────────
    Route::get('/gestion-validar-bancos-cajas/{idopcion}',           [ValidarBancosCajasController::class, 'actionValidarBancosCajas'])->name('validar-bancos-cajas.listar');
    Route::post('/ajax-buscar-validar-bancos-cajas',                 [ValidarBancosCajasController::class, 'actionAjaxBuscarValidarBancosCajas'])->name('validar-bancos-cajas.buscar');
    Route::post('/ajax-lista-asientos-bancos-cajas',                 [ValidarBancosCajasController::class, 'actionAjaxListaAsientosBancosCajas'])->name('validar-bancos-cajas.lista-asientos');
    Route::post('/ajax-modal-lista-asientos-bancos-cajas',           [ValidarBancosCajasController::class, 'actionAjaxModalListaAsientosBancosCajas'])->name('validar-bancos-cajas.modal-lista');
    Route::post('/ajax-modal-detalle-asiento-bancos-cajas',          [ValidarBancosCajasController::class, 'actionAjaxModalDetalleAsientoBancosCajas'])->name('validar-bancos-cajas.modal-detalle');
    Route::get('/lista-asientos-bancos-cajas',                       [ValidarBancosCajasController::class, 'actionListaAsientosBancosCajas'])->name('validar-bancos-cajas.pagina-asientos');
    Route::post('/excel-validar-bancos-cajas/{idopcion}',            [ValidarBancosCajasController::class, 'actionExcelValidarBancosCajas'])->name('validar-bancos-cajas.excel');
    Route::post('/excel-detallado-bancos-cajas/{idopcion}',          [ValidarBancosCajasController::class, 'actionExcelDetalladoBancosCajas'])->name('validar-bancos-cajas.excel-detallado');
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
        Route::post('/cif-produccion/eliminar',                              [ProcesarKardexController::class, 'actionAjaxEliminarCif'])->name('procesarkardex.cif_eliminar');
        Route::post('/cancelar/{id}',                                        [ProcesarKardexController::class, 'actionCancelarProceso'])->name('procesarkardex.cancelar');
    });

    // ── Servicio Contabilidad - Osiris / Configuración Cuentas (migrado desde meta) ─
    Route::get('/gestion-servicio-contabilidad-osiris/{idopcion}',                 [ServicioContabilidadOsirisController::class, 'actionListarServicioContabilidadOsiris'])->name('servicio-contabilidad-osiris.lista');
    Route::post('/ajax-listar-servicio-contabilidad-osiris',                       [ServicioContabilidadOsirisController::class, 'actionAjaxListarServicioContabilidadOsiris'])->name('servicio-contabilidad-osiris.ajax-lista');
    Route::post('/ajax-listar-servicio-contabilidad-osiris-compras',               [ServicioContabilidadOsirisController::class, 'actionAjaxListarServicioContabilidadOsirisCompras'])->name('servicio-contabilidad-osiris.compras-sin');
    Route::post('/ajax-listar-servicio-contabilidad-osiris-compras-config',        [ServicioContabilidadOsirisController::class, 'actionAjaxListarServicioContabilidadOsirisComprasConfigurado'])->name('servicio-contabilidad-osiris.compras-con');
    Route::post('/ajax-listar-servicio-contabilidad-osiris-ventas',                [ServicioContabilidadOsirisController::class, 'actionAjaxListarServicioContabilidadOsirisVentas'])->name('servicio-contabilidad-osiris.ventas-sin');
    Route::post('/ajax-listar-servicio-contabilidad-osiris-ventas-config',         [ServicioContabilidadOsirisController::class, 'actionAjaxListarServicioContabilidadOsirisVentasConfigurado'])->name('servicio-contabilidad-osiris.ventas-con');
    Route::post('/ajax-listar-servicio-categoria',                                 [ServicioContabilidadOsirisController::class, 'actionAjaxListarServicioCombo'])->name('servicio-contabilidad-osiris.combo-servicio');
    Route::post('/ajax-listar-servicio-categoria-modal',                           [ServicioContabilidadOsirisController::class, 'actionAjaxListarServicioComboModal'])->name('servicio-contabilidad-osiris.combo-servicio-modal');
    Route::post('/ajax-familia-subfamilia-contabilidad',                           [ServicioContabilidadOsirisController::class, 'actionAjaxListarFamiliaSubFamilia'])->name('servicio-contabilidad-osiris.combo-familia-modal');
    Route::post('/ajax-subfamilia-xfamilia-contabilidad',                          [ServicioContabilidadOsirisController::class, 'actionAjaxListarSubFamiliaxFamilia'])->name('servicio-contabilidad-osiris.combo-subfamilia-modal');
    Route::post('/ajax-familia-subfamilia-contabilidad-listar',                    [ServicioContabilidadOsirisController::class, 'actionAjaxListarFamiliaSubFamiliaListar'])->name('servicio-contabilidad-osiris.combo-familia-listar');
    Route::post('/ajax-subfamilia-xfamilia-contabilidad-listar',                   [ServicioContabilidadOsirisController::class, 'actionAjaxListarSubFamiliaxFamiliaListar'])->name('servicio-contabilidad-osiris.combo-subfamilia-listar');
    Route::post('/ajax-listar-detalle-servicio-contabilidad-osiris',               [ServicioContabilidadOsirisController::class, 'actionAjaxListarDetalleServicioContabilidadOsiris'])->name('servicio-contabilidad-osiris.modal');
    Route::post('/ajax-listar-detalle-documentos-asociados',                       [ServicioContabilidadOsirisController::class, 'actionAjaxListarDocumentosAsociados'])->name('servicio-contabilidad-osiris.modal-documentos');
    Route::post('/ajax-guardar-servicio-contabilidad-osiris',                      [ServicioContabilidadOsirisController::class, 'actionAjaxGuardarServicioContabilidadOsiris'])->name('servicio-contabilidad-osiris.guardar');

    // ── Modelo Registro (migrado desde meta) ───────────────────
    Route::get('/modelo-registro/{idopcion}',                                  [ModeloRegistroController::class, 'actionListarModeloRegistro'])->name('modelo-registro.lista');
    Route::post('/ajax-listar-modelo-registro',                                [ModeloRegistroController::class, 'actionAjaxListarModeloRegistro'])->name('modelo-registro.ajax-lista');
    Route::match(['get', 'post'], '/agregar-modelo-registro/{idopcion}',       [ModeloRegistroController::class, 'actionAgregarModeloRegistro'])->name('modelo-registro.agregar');
    Route::match(['get', 'post'], '/modificar-modelo-registro/{idopcion}/{idmodeloregistro}', [ModeloRegistroController::class, 'actionModificarModeloRegistro'])->name('modelo-registro.modificar');
    Route::post('/ajax-combo-flujo-xoperacion',                                [ModeloRegistroController::class, 'actionAjaxFiltroFlujo'])->name('modelo-registro.combo-flujo-op');
    Route::post('/ajax-combo-flujo-xtipoop',                                   [ModeloRegistroController::class, 'actionAjaxFiltroFlujo'])->name('modelo-registro.combo-flujo');
    Route::post('/ajax-combo-item-xflujo',                                     [ModeloRegistroController::class, 'actionAjaxFiltroItem'])->name('modelo-registro.combo-item');
    Route::post('/ajax-estado-modelo-registro',                                [ModeloRegistroController::class, 'actionAjaxEstadoModeloRegistro'])->name('modelo-registro.estado');
    Route::post('/guardar-estado-modelo-registro',                             [ModeloRegistroController::class, 'actionGuardarEstadoModeloRegistro'])->name('modelo-registro.guardar-estado');
    Route::post('/eliminar-modelo-registro',                                   [ModeloRegistroController::class, 'actionEliminarModeloRegistro'])->name('modelo-registro.eliminar');
    Route::post('/ajax-detalle-cuentas-asiento-modelo',                        [ModeloRegistroController::class, 'actionAjaxDetalleCuentasAsientoModelo'])->name('modelo-registro.detalle-cuentas');
    Route::get('/descargar-excel-modelo-registro/{idopcion}',                  [ModeloRegistroController::class, 'actionDescargarExcelModeloRegistro'])->name('modelo-registro.excel');
    Route::match(['get', 'post'], '/ajax-combos-planilla-provision',           [ModeloRegistroController::class, 'actionAjaxCombosPlanillaProvision'])->name('modelo-registro.pp-combos');
    Route::match(['get', 'post'], '/ajax-items-por-flujo-planilla',            [ModeloRegistroController::class, 'actionAjaxItemsPorFlujoPlanilla'])->name('modelo-registro.pp-items');
    Route::match(['get', 'post'], '/ajax-listar-documentos-flujo',             [ModeloRegistroController::class, 'actionAjaxListarDocumentosFlujo'])->name('modelo-registro.pp-listar');
    Route::post('/ajax-guardar-documento-flujo',                               [ModeloRegistroController::class, 'actionAjaxGuardarDocumentoFlujo'])->name('modelo-registro.pp-guardar');
    Route::post('/ajax-editar-documento-flujo',                                [ModeloRegistroController::class, 'actionAjaxEditarDocumentoFlujo'])->name('modelo-registro.pp-editar');
    Route::post('/ajax-eliminar-documento-flujo',                              [ModeloRegistroController::class, 'actionAjaxEliminarDocumentoFlujo'])->name('modelo-registro.pp-eliminar');

    // ── Porcentaje de Depreciación Activo Fijo (migrado desde meta) ──
    Route::get('/porcentaje-depreciacion/{idopcion}',                          [CategoriaActivoFijoController::class, 'actionListarPorcentajeDepreciacion'])->name('porcentaje-depreciacion.lista');
    Route::post('/ajax-listar-porcentaje-depreciacion',                        [CategoriaActivoFijoController::class, 'actionAjaxListarPorcentajeDepreciacion'])->name('porcentaje-depreciacion.ajax-lista');
    Route::post('/ajax-guardar-porcentaje-depreciacion',                       [CategoriaActivoFijoController::class, 'actionAjaxGuardarPorcentajeDepreciacion'])->name('porcentaje-depreciacion.guardar');
    Route::get('/descargar-excel-porcentaje-depreciacion/{idopcion}',          [CategoriaActivoFijoController::class, 'actionDescargarExcelPorcentajeDepreciacion'])->name('porcentaje-depreciacion.excel');

    // ── Registro de Flujo Caja e Ítem Movimiento (migrado desde meta) ──
    Route::get('/registro-flujo-item/{idopcion?}',                             [FlujoCajaItemController::class, 'actionRegistroFlujoItem'])->name('registro-flujo-item.lista');
    Route::match(['get', 'post'], '/ajax-listar-flujo-caja',                   [FlujoCajaItemController::class, 'actionAjaxListarFlujoCaja'])->name('registro-flujo-item.fc-listar');
    Route::match(['get', 'post'], '/ajax-detalle-flujo-caja',                  [FlujoCajaItemController::class, 'actionAjaxDetalleFlujoCaja'])->name('registro-flujo-item.fc-detalle');
    Route::match(['get', 'post'], '/ajax-validar-item-en-flujo',               [FlujoCajaItemController::class, 'actionAjaxValidarItemEnFlujo'])->name('registro-flujo-item.fc-validar-item');
    Route::post('/ajax-guardar-flujo-caja',                                    [FlujoCajaItemController::class, 'actionAjaxGuardarFlujoCaja'])->name('registro-flujo-item.fc-guardar');
    Route::post('/ajax-eliminar-flujo-caja',                                   [FlujoCajaItemController::class, 'actionAjaxEliminarFlujoCaja'])->name('registro-flujo-item.fc-eliminar');
    Route::match(['get', 'post'], '/ajax-listar-item-movimiento',              [FlujoCajaItemController::class, 'actionAjaxListarItemMovimiento'])->name('registro-flujo-item.im-listar');
    Route::match(['get', 'post'], '/ajax-detalle-item-movimiento',             [FlujoCajaItemController::class, 'actionAjaxDetalleItemMovimiento'])->name('registro-flujo-item.im-detalle');
    Route::match(['get', 'post'], '/ajax-listar-cuentas-contables-item',       [FlujoCajaItemController::class, 'actionAjaxListarCuentasContables'])->name('registro-flujo-item.im-cuentas');
    Route::post('/ajax-guardar-item-movimiento',                               [FlujoCajaItemController::class, 'actionAjaxGuardarItemMovimiento'])->name('registro-flujo-item.im-guardar');
    Route::post('/ajax-eliminar-item-movimiento',                              [FlujoCajaItemController::class, 'actionAjaxEliminarItemMovimiento'])->name('registro-flujo-item.im-eliminar');

    // ── Activos Fijos: Almacén, Transferidos, Mis Transferencias, Asignados ──
    Route::get('/gestion-almacen-activos/{idopcion}',                          [AlmacenActivoFijoController::class, 'actionListarActivosFijos'])->name('almacen-activos.lista');
    Route::post('/ajax-consultar-recibe-obra-activo',                          [AlmacenActivoFijoController::class, 'actionAjaxConsultaRecibeObra'])->name('almacen-activos.recibe-obra');
    Route::get('/gestion-almacen-activos-transferidos/{idopcion}',             [AlmacenActivoFijoTransferidoController::class, 'actionListarActivosFijosTransferidos'])->name('almacen-activos-transferidos.lista');
    Route::get('/mis-transferencias-activos/{idopcion}',                       [AlmacenActivoFijoTransferidoController::class, 'actionListarMisTransferencias'])->name('mis-transferencias-activos.lista');
    Route::get('/activos-asignados/{idopcion}',                                [AlmacenActivoFijoTransferidoController::class, 'actionListarActivosAsignados'])->name('activos-asignados.lista');

    // ── Activos Fijos: Catálogo, Registro, Modificación, Obras, Compuestos ──
    Route::match(['get', 'post'], '/catalogo-activos-fijos/{idopcion}',        [ActivoFijoController::class, 'catalogoActivosFijos'])->name('catalogo-activos-fijos.lista');
    Route::post('/ajaxbuscarcatalogo',                                         [ActivoFijoController::class, 'AjaxCatalogoActivosFijos'])->name('catalogo-activos-fijos.ajax');
    Route::match(['get', 'post'], '/registrar-activo-fijo/{idopcion}/{idproducto}/{iddocumento}/{cantidad}', [ActivoFijoController::class, 'registrarActivoFijo'])->name('activo-fijo.registrar');
    Route::match(['get', 'post'], '/registrar-activo-compuesto/{idopcion}/{iddocumento}', [ActivoFijoController::class, 'registrarActivoCompuesto'])->name('activo-fijo.registrar-compuesto');
    Route::match(['get', 'post'], '/modificar-activo-fijo/{idopcion}/{idactivofijo}', [ActivoFijoController::class, 'modificarActivoFijo'])->name('activo-fijo.modificar');
    Route::match(['get', 'post'], '/registrar-obra-activo-fijo/{idopcion}',    [ActivoFijoController::class, 'registrarObraActivoFijo'])->name('activo-fijo.registrar-obra');
    Route::match(['get', 'post'], '/modificar-obra/{idopcion}/{idactivofijo}', [ActivoFijoController::class, 'modificarObra'])->name('activo-fijo.modificar-obra');
    Route::post('/iniciar-depreciacion-obra/{idopcion}',                       [ActivoFijoController::class, 'iniciarDepreciacionObra'])->name('activo-fijo.iniciar-deprec-obra');

    // ── Activos Fijos: Depreciación y Reportes Contables / PLE ──
    Route::match(['get', 'post'], '/depreciacion-activo-fijo/{idopcion}',      [DepreciacionActivoFijoController::class, 'DepreciarActivosFijos'])->name('depreciacion-activo-fijo.index');
    Route::get('/reporte-activos-fijos/{idopcion}',                            [ExportarFormatoIatrController::class, 'reporteFormatoIATR'])->name('reporte-activos-fijos.index');
    Route::get('/reporte-formato-contable/{idopcion}',                         [ExportarFormatoIatrController::class, 'reporteFormatoIATR'])->name('reporte-formato-contable.index');
    Route::post('/ajax-preview-reporte-activos-fijos',                         [ExportarFormatoIatrController::class, 'actionAjaxPreviewReporte'])->name('reporte-activos-fijos.preview');
    Route::post('/exportar-formato-iatr',                                      [ExportarFormatoIatrController::class, 'exportarFormatoIATR'])->name('reporte-activos-fijos.exportar');

    // ── Gestión Reversión IGV (migrado desde ComprasController de meta) ──
    Route::get('/gestion-reversion-igv/{idopcion}',                            [ReversionIgvController::class, 'actionListarReversionIgv'])->name('reversion-igv.lista');
    Route::post('/ajax-combo-periodo-reversion-igv',                           [ReversionIgvController::class, 'actionAjaxComboPeriodos'])->name('reversion-igv.combo-periodo');
    Route::post('/ajax-reversion-diario',                                      [ReversionIgvController::class, 'actionAjaxReversionDiario'])->name('reversion-igv.ajax-lista');
    Route::post('/ajax-modal-detalle-asiento-fijo-reversion',                  [ReversionIgvController::class, 'actionAjaxModalDetalleAsientoFijoReversion'])->name('reversion-igv.detalle-asiento');
    Route::post('/ajax-generar-reversion-igv',                                 [ReversionIgvController::class, 'actionAjaxGenerarReversion'])->name('reversion-igv.generar');
    Route::post('/ajax-quitar-reversion-igv',                                  [ReversionIgvController::class, 'actionAjaxQuitarReversion'])->name('reversion-igv.quitar');

    // ── Migración de Compras (migrado desde ComprasController de meta) ──
    Route::get('/migracion-compras/{idopcion}',                                [MigracionComprasController::class, 'actionListarComprasRecalcular'])->name('migracion-compras.lista');
    Route::post('/ajax-combo-periodo-migracion-compras',                       [MigracionComprasController::class, 'actionAjaxComboPeriodo'])->name('migracion-compras.combo-periodo');
    Route::post('/ajax-listado-compras-migracion',                             [MigracionComprasController::class, 'actionAjaxListarComprasMigracion'])->name('migracion-compras.ajax-lista');
    Route::post('/migracion-compras/{idopcion}/import',                        [MigracionComprasController::class, 'actionMigrarComprasImport'])->name('migracion-compras.import');
    Route::get('/descargar-formato-compras-migracion',                         [MigracionComprasController::class, 'actionDescargarFormatoComprasMigracion'])->name('migracion-compras.formato-mod');
    Route::get('/descargar-formato-compras-migracion-asientos',                [MigracionComprasController::class, 'actionDescargarFormatoComprasMigracionMasivo'])->name('migracion-compras.formato-crea');

    // ── Balance de Comprobación y Estados Financieros (migrado desde ReporteController de meta) ──
    Route::post('/ajax-combo-periodo-reporte-contable',                        [BalanceComprobacionController::class, 'actionAjaxComboPeriodo'])->name('reporte-contable.combo-periodo');

    Route::get('/gestion-balance-comprobacion/{idopcion}',                     [BalanceComprobacionController::class, 'actionGestionBalanceComprobacion'])->name('balance-comprobacion.lista');
    Route::post('/ajax-buscar-balance-comprobacion',                           [BalanceComprobacionController::class, 'actionAjaxBuscarBalanceComprobacion'])->name('balance-comprobacion.buscar');
    Route::post('/ajax-generar-balance-comprobacion',                          [BalanceComprobacionController::class, 'actionAjaxGenerarBalanceComprobacion'])->name('balance-comprobacion.generar');
    Route::post('/ajax-exportar-balance-custom-excel',                         [BalanceComprobacionController::class, 'actionAjaxExportarBalanceCustomExcel'])->name('balance-comprobacion.custom-excel');

    Route::get('/gestion-situacion-financiera/{idopcion}',                     [SituacionFinancieraController::class, 'actionGestionSituacionFinanciera'])->name('situacion-financiera.lista');
    Route::post('/ajax-buscar-situacion-financiera',                           [SituacionFinancieraController::class, 'actionAjaxBuscarSituacionFinanciera'])->name('situacion-financiera.buscar');
    Route::post('/ajax-generar-situacion-financiera',                          [SituacionFinancieraController::class, 'actionAjaxGenerarSituacionFinanciera'])->name('situacion-financiera.generar');
    Route::post('/ajax-exportar-situacion-financiera-excel',                   [SituacionFinancieraController::class, 'actionAjaxExportarSituacionFinancieraExcel'])->name('situacion-financiera.excel');

    Route::get('/gestion-resultado-funcion/{idopcion}',                        [ResultadoFuncionController::class, 'actionGestionResultadoFuncion'])->name('resultado-funcion.lista');
    Route::post('/ajax-buscar-resultado-funcion',                              [ResultadoFuncionController::class, 'actionAjaxBuscarResultadoFuncion'])->name('resultado-funcion.buscar');
    Route::post('/ajax-generar-estado-resultados',                             [ResultadoFuncionController::class, 'actionAjaxGenerarEstadoResultados'])->name('estado-resultados.generar');
    Route::post('/ajax-exportar-resultado-funcion-excel',                      [ResultadoFuncionController::class, 'actionAjaxExportarResultadoFuncionExcel'])->name('resultado-funcion.excel');

    Route::get('/gestion-resultado-naturaleza/{idopcion}',                     [ResultadoNaturalezaController::class, 'actionGestionResultadoNaturaleza'])->name('resultado-naturaleza.lista');
    Route::post('/ajax-buscar-resultado-naturaleza',                           [ResultadoNaturalezaController::class, 'actionAjaxBuscarResultadoNaturaleza'])->name('resultado-naturaleza.buscar');
    Route::post('/ajax-exportar-resultado-naturaleza-excel',                   [ResultadoNaturalezaController::class, 'actionAjaxExportarResultadoNaturalezaExcel'])->name('resultado-naturaleza.excel');

    // ── Reporte RH Revertidos SUNAT ──
    Route::match(['get', 'post'], '/reporte-rh/{idopcion}',                    [ReporteRHController::class, 'actionReporteRH'])->name('reporte-rh.index');

    // ── Auditoría y Gestión de Asientos de Ventas (gestion-historial-migrar-ventas) ──
    Route::get('/gestion-historial-migrar-ventas/{idopcion?}',                 [VentaAsientoController::class, 'actionListarAsientosVentas'])->name('historial-migrar-ventas.lista');
    Route::get('/gestion-asientos-ventas/{idopcion?}',                         [VentaAsientoController::class, 'actionListarAsientosVentas'])->name('asientos-ventas.lista');
    Route::post('/ajax-listar-asientos-ventas',                                [VentaAsientoController::class, 'actionAjaxListarAsientosVentas'])->name('asientos-ventas.ajax-lista');
    Route::post('/ajax-modal-detalle-asiento-venta',                           [VentaAsientoController::class, 'actionAjaxModalDetalleAsientoVenta'])->name('asientos-ventas.detalle');
    Route::post('/ajax-modal-configurar-cuenta-producto-venta',                [VentaAsientoController::class, 'actionAjaxModalConfigurarCuentaProductoVenta'])->name('asientos-ventas.config');
    Route::post('/ajax-guardar-cuenta-producto-venta',                         [VentaAsientoController::class, 'actionAjaxGuardarCuentaProductoVenta'])->name('asientos-ventas.guardar-cta');
    Route::post('/ajax-generar-asiento-venta',                                 [VentaAsientoController::class, 'actionAjaxGenerarAsientoVenta'])->name('asientos-ventas.generar');
    Route::post('/ajax-generar-asientos-ventas-masivo',                        [VentaAsientoController::class, 'actionAjaxGenerarAsientosVentasMasivo'])->name('asientos-ventas.generar-masivo');

    // ── Validación y Corrección de Asientos Reparables ──
    Route::get('/gestion-validacion-reparables/{idopcion?}',                   [ValidacionReparableController::class, 'actionListarValidacionReparables'])->name('validacion-reparables.lista');
    Route::post('/ajax-lista-validacion-reparables',                           [ValidacionReparableController::class, 'actionAjaxListaValidacionReparables'])->name('validacion-reparables.buscar');
    Route::post('/ajax-anular-asiento-reparable',                              [ValidacionReparableController::class, 'actionAjaxAnularAsientoReparable'])->name('validacion-reparables.anular');
    Route::post('/ajax-anular-asientos-reparables-lote',                       [ValidacionReparableController::class, 'actionAjaxAnularAsientosReparablesLote'])->name('validacion-reparables.anular-lote');

    // ── Validación y Neteo de Cuentas (IGV e ITF) ──
    Route::get('/gestion-validacion-neteo/{idopcion?}',                        [ValidacionNeteoController::class, 'actionListarValidacionNeteo'])->name('validacion-neteo.lista');
    Route::post('/ajax-combo-periodo-neteo',                                   [ValidacionNeteoController::class, 'actionAjaxComboMes'])->name('validacion-neteo.combo-mes');
    Route::post('/ajax-buscar-validacion-neteo',                               [ValidacionNeteoController::class, 'actionAjaxBuscarValidacionNeteo'])->name('validacion-neteo.buscar');
    Route::post('/ajax-revertir-igv-individual',                               [ValidacionNeteoController::class, 'actionAjaxRevertirIgvIndividual'])->name('validacion-neteo.rev-igv');
    Route::post('/ajax-revertir-igv-lote',                                     [ValidacionNeteoController::class, 'actionAjaxRevertirIgvLote'])->name('validacion-neteo.rev-igv-lote');
    Route::post('/ajax-generar-itf-individual',                                [ValidacionNeteoController::class, 'actionAjaxGenerarItfIndividual'])->name('validacion-neteo.gen-itf');
    Route::post('/ajax-generar-itf-lote',                                      [ValidacionNeteoController::class, 'actionAjaxGenerarItfLote'])->name('validacion-neteo.gen-itf-lote');
    Route::post('/ajax-anular-reversion-duplicada',                            [ValidacionNeteoController::class, 'actionAjaxAnularReversionDuplicada'])->name('validacion-neteo.anular-dup');

    // ── Validación y Generación de Destinos Contables ──
    Route::get('/gestion-validacion-destinos/{idopcion?}',                     [ValidacionDestinoController::class, 'actionListarValidacionDestinos'])->name('validacion-destinos.lista');
    Route::post('/ajax-buscar-validacion-destinos',                            [ValidacionDestinoController::class, 'actionAjaxBuscarValidacionDestinos'])->name('validacion-destinos.buscar');
    Route::post('/ajax-ver-detalle-asiento-destino',                           [ValidacionDestinoController::class, 'actionAjaxVerDetalleMovimientos'])->name('validacion-destinos.detalle');
    Route::post('/ajax-generar-destino-individual',                            [ValidacionDestinoController::class, 'actionAjaxGenerarDestinoIndividual'])->name('validacion-destinos.generar');
    Route::post('/ajax-generar-destinos-lote',                                 [ValidacionDestinoController::class, 'actionAjaxGenerarDestinosLote'])->name('validacion-destinos.generar-lote');

    // ── Libros Contables ──
    Route::get('/libros-contables/{idopcion?}',                                [LibrosContablesController::class, 'actionListarLibrosContables'])->name('libros-contables.lista');
    Route::post('/ajax-libros-contables-asientos',                             [LibrosContablesController::class, 'actionAjaxBuscarAsientos'])->name('libros-contables.buscar');
    Route::post('/ajax-libros-contables-detalle',                              [LibrosContablesController::class, 'actionAjaxDetalleAsiento'])->name('libros-contables.detalle');
    Route::match(['get', 'post'], '/descargar-libros-contables-excel',                            [LibrosContablesController::class, 'actionDescargarExcel'])->name('libros-contables.excel');
    Route::match(['get', 'post'], '/descargar-libros-contables-detalle-excel/{asiento_id?}',      [LibrosContablesController::class, 'actionDescargarDetalleExcel'])->name('libros-contables.detalle-excel');

    // ── Neteo de Caja y Bancos ──
    Route::get('/neteo-caja-bancos/{idopcion?}',                               [NeteoCajaBancosController::class, 'actionListarNeteoCajaBancos'])->name('neteo-caja-bancos.lista');
    Route::post('/ajax-neteo-caja-bancos-registros',                           [NeteoCajaBancosController::class, 'actionAjaxBuscarNeteo'])->name('neteo-caja-bancos.buscar');

    // ── Auditoría de Asientos Descuadrados ──
    Route::get('/auditoria-asientos-descuadrados/{idopcion}',                  [AuditoriaAsientosDescuadradosController::class, 'actionListar'])->name('auditoria-descuadrados.lista');
    Route::post('/ajax-auditoria-asientos-descuadrados-buscar',                [AuditoriaAsientosDescuadradosController::class, 'actionAjaxBuscar'])->name('auditoria-descuadrados.buscar');
    Route::post('/ajax-auditoria-asientos-descuadrados-detalle',               [AuditoriaAsientosDescuadradosController::class, 'actionAjaxDetalle'])->name('auditoria-descuadrados.detalle');
    Route::post('/ajax-auditoria-asientos-descuadrados-agregar',               [AuditoriaAsientosDescuadradosController::class, 'actionAjaxAgregarLinea'])->name('auditoria-descuadrados.agregar');
    Route::post('/ajax-auditoria-asientos-descuadrados-anular',                [AuditoriaAsientosDescuadradosController::class, 'actionAjaxAnularAsiento'])->name('auditoria-descuadrados.anular');
    Route::post('/ajax-auditoria-asientos-descuadrados-compras-sin-asiento',   [AuditoriaAsientosDescuadradosController::class, 'actionAjaxComprasSinAsiento'])->name('auditoria-descuadrados.compras-sin-asiento');
    Route::post('/ajax-auditoria-asientos-descuadrados-reactivar',             [AuditoriaAsientosDescuadradosController::class, 'actionAjaxReactivarAsiento'])->name('auditoria-descuadrados.reactivar');
    Route::post('/ajax-auditoria-asientos-descuadrados-tc-diferente',          [AuditoriaAsientosDescuadradosController::class, 'actionAjaxTcDiferente'])->name('auditoria-descuadrados.tc-diferente');
    Route::post('/ajax-auditoria-asientos-descuadrados-recalcular-tc',         [AuditoriaAsientosDescuadradosController::class, 'actionAjaxRecalcularTc'])->name('auditoria-descuadrados.recalcular-tc');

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
    // ── Keep-Alive de sesión y renovación de CSRF ──────────────
    Route::get('/keep-alive', [UserController::class, 'actionKeepAlive'])->name('session.keep-alive');
});

Route::post('/cerrarsession', [UserController::class, 'actionLogout'])->name('logout');
