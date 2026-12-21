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
});

Route::get('/cerrarsession', [UserController::class, 'actionLogout'])->name('logout');
