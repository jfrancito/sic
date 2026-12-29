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
});

Route::get('/cerrarsession', [UserController::class, 'actionLogout'])->name('logout');
