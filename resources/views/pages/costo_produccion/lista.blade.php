@extends('layouts.app')

@section('title', $titulo)

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">{{ $titulo }}</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
            <span class="badge bg-secondary bg-opacity-10 text-secondary fw-semibold px-2 py-1">
                <i class="ri-price-tag-3-line me-1"></i>Modo: {{ $esCostoProduccion }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>{{ $titulo }}</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="costoproduccion" data-idopcion="{{ $idopcion }}" data-modo="{{ $esCostoProduccion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">precision_manufacturing</span>
                    <h6 class="sic-panel-title">{{ $titulo }}</h6>
                </div>

                @if ($esCostoProduccion === 'CP')
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary btn-buscar-cp">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel btn-exportar-cp" data-tipo="HOC">
                        <i class="bi bi-file-earmark-excel"></i> Reporte Costo
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel btn-exportar-cp" data-tipo="VAL">
                        <i class="bi bi-file-earmark-excel"></i> Validación
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel btn-exportar-cp" data-tipo="DET">
                        <i class="bi bi-file-earmark-excel"></i> Costo Detalle
                    </button>
                </div>
                @endif
            </div>

            <div class="card-body">
                <form id="formCostoProduccion" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">
                    <input type="hidden" name="cod_empr" id="cod_empr" value="{{ $combo_emp_sel }}">

                    <div class="row align-items-end">
                        <x-form.input
                            label="Fecha Inicio (*)"
                            name="fechainicio"
                            type="date"
                            icon="ri-calendar-event-line"
                            :value="$fecha_inicio"
                            col="3"
                            required="required" />

                        <x-form.input
                            label="Fecha Fin (*)"
                            name="fechafin"
                            type="date"
                            icon="ri-calendar-check-line"
                            :value="$fecha_fin"
                            col="3"
                            required="required" />

                        <x-form.select
                            :label="$nombre_proceso . ' (*)'"
                            name="cod_proceso"
                            id="cod_proceso"
                            icon="ri-settings-3-line"
                            :options="$combo_proceso"
                            :value="$combo_pro_sel"
                            col="3"
                            required="required" />

                        <x-form.select
                            label="Centro (*)"
                            name="cod_centro"
                            id="cod_centro"
                            icon="ri-map-pin-2-line"
                            :options="$combo_centro"
                            :value="$combo_cen_sel"
                            col="3"
                            required="required" />
                    </div>
                </form>

                @if ($esCostoProduccion === 'CP')
                    {{-- 3 Pestañas premium idénticas a proyecto/meta --}}
                    <ul class="nav sic-tabs-pills flex-wrap" id="tabsCostoProduccion" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabCostoProduccion" type="button" role="tab">
                                <i class="ri-stack-line me-1"></i> Costo de Producción
                                <span class="sic-tab-count" id="cntTabHoc">0</span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabValidacionKardex" type="button" role="tab">
                                <i class="ri-checkbox-circle-line me-1"></i> Validación de Kardex
                                <span class="sic-tab-count" id="cntTabVal">0</span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCostoDetalle" type="button" role="tab">
                                <i class="ri-list-check-2 me-1"></i> Costo Detalle
                                <span class="sic-tab-count" id="cntTabDet">0</span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="contenidoCostoProduccion">
                        {{-- TAB 1: COSTO DE PRODUCCIÓN --}}
                        <div class="tab-pane fade show active" id="tabCostoProduccion" role="tabpanel">
                            <div id="tablaCostoProduccion" class="sic-tabulator"></div>
                        </div>

                        {{-- TAB 2: VALIDACIÓN DE KARDEX --}}
                        <div class="tab-pane fade" id="tabValidacionKardex" role="tabpanel">
                            <div class="row mb-3">
                                <x-form.input
                                    label="Filtrar producto en todas las tablas de validación"
                                    name="filtrar_producto_val"
                                    type="text"
                                    icon="ri-search-line"
                                    value=""
                                    placeholder="Escribe el nombre del producto para filtrar simultáneamente…"
                                    col="6" />
                            </div>

                            <div id="contenedorValidacionVacio" class="sic-cp-empty">
                                <i class="ri-search-eye-line"></i>
                                <span>Presione <strong>Buscar</strong> para cargar el resumen de cálculo y validación en Kardex.</span>
                            </div>

                            <div id="contenedorValidacionTablas" class="d-none">
                                <div class="sic-cp-card mb-4">
                                    <div class="sic-cp-card-head">
                                        <i class="ri-play-circle-line"></i> Inventario Inicial
                                    </div>
                                    <div id="tablaValInvInicial" class="sic-tabulator"></div>
                                </div>

                                <div class="sic-cp-card mb-4">
                                    <div class="sic-cp-card-head">
                                        <i class="ri-tools-line"></i> 1.- Producción
                                    </div>
                                    <div id="tablaValProduccion" class="sic-tabulator"></div>
                                </div>

                                <div class="sic-cp-card mb-4">
                                    <div class="sic-cp-card-head">
                                        <i class="ri-arrow-left-right-line"></i> Ingreso Transferencia Local
                                    </div>
                                    <div id="tablaValIngresoTransf" class="sic-tabulator"></div>
                                </div>

                                <div class="sic-cp-card mb-4">
                                    <div class="sic-cp-card-head">
                                        <i class="ri-add-box-line"></i> Otros Ingresos (Ajustes, etc)
                                    </div>
                                    <div id="tablaValOtrosIngresos" class="sic-tabulator"></div>
                                </div>

                                <div class="sic-cp-card mb-4">
                                    <div class="sic-cp-card-head">
                                        <i class="ri-line-chart-line"></i> 2.- Productos Vendidos
                                    </div>
                                    <div id="tablaValVendidos" class="sic-tabulator"></div>
                                </div>

                                {{-- Salidas por proceso dinámicas --}}
                                <div id="contenedorSalidasMaquila"></div>

                                <div class="sic-cp-card mb-4">
                                    <div class="sic-cp-card-head">
                                        <i class="ri-stop-circle-line"></i> 4.- Inventario Final
                                    </div>
                                    <div id="tablaValInvFinal" class="sic-tabulator"></div>
                                </div>

                                {{-- Bloque verde de Validaciones (Kardex vs Ecuación If - Io + Sal + CV) --}}
                                <div class="sic-cp-card sic-cp-card-val mb-3">
                                    <div class="sic-cp-card-head sic-cp-card-head-val">
                                        <i class="ri-checkbox-circle-fill"></i> Validaciones
                                    </div>

                                    <div class="sic-cp-subhead-val">1.- Costo de Producción según Kardex (S/.)</div>
                                    <div id="tablaValKardex" class="sic-tabulator"></div>

                                    <div class="sic-cp-subhead-val mt-3">2.- Según información extraída: If - Io + Sal + CV (S/.)</div>
                                    <div id="tablaValCalculo" class="sic-tabulator"></div>
                                </div>
                            </div>
                        </div>

                        {{-- TAB 3: COSTO DETALLE --}}
                        <div class="tab-pane fade" id="tabCostoDetalle" role="tabpanel">
                            <div class="row align-items-end mb-3">
                                <x-form.input
                                    label="Filtrar por Nro. de Orden de Producción (OP)"
                                    name="filtrar_producto_det"
                                    type="text"
                                    icon="ri-filter-3-line"
                                    value=""
                                    placeholder="Escriba el Nro. de OP para aislar columnas y filas con monto…"
                                    col="6" />
                                <div class="col-lg-6 mb-4">
                                    <div class="sic-cp-hint-op">
                                        <i class="ri-information-line"></i>
                                        <span>Haga clic en el encabezado de cualquier <strong>Nro. OP</strong> para abrir el desglose matemático del <strong>Costo Unitario (CU)</strong>.</span>
                                    </div>
                                </div>
                            </div>
                            <div id="tablaCostoDetalle" class="sic-tabulator"></div>
                        </div>
                    </div>
                @elseif ($esCostoProduccion === 'CU')
                    <div class="sic-cp-card mb-4">
                        <div class="sic-cp-card-head">
                            <i class="ri-calculator-line"></i> Determinación Costo Unitario
                        </div>
                        <div class="p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <span class="text-secondary fw-semibold">Descarga de Hoja de Determinación de Costo Unitario (CXU)</span>
                            <button type="button" class="sic-btn sic-btn-excel btn-descargar-respaldo" data-tipo="CXU">
                                <i class="bi bi-file-earmark-excel"></i> Descargar Reporte
                            </button>
                        </div>
                    </div>
                @else
                    <div class="sic-cp-card mb-4">
                        <div class="sic-cp-card-head">
                            <i class="ri-file-excel-2-line"></i> Reporte Kardex
                        </div>
                        <div class="p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <span class="text-secondary fw-semibold">Descarga de Reporte Kardex según Tipo seleccionado</span>
                            <button type="button" class="sic-btn sic-btn-excel btn-descargar-respaldo" data-tipo="PRT">
                                <i class="bi bi-file-earmark-excel"></i> Descargar Reporte
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Sección adicional de Reportes Producción Lineal / Vertical (paridad 100% con meta) --}}
                <div class="sic-cp-extra-reports mt-4">
                    <div class="sic-cp-extra-title">
                        <i class="ri-file-chart-line"></i> Reportes Adicionales de Producción
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="sic-btn sic-btn-soft btn-exportar-cp" data-tipo="LIN">
                            <i class="bi bi-file-earmark-excel text-success"></i> Reporte Producción Lineal
                        </button>
                        <button type="button" class="sic-btn sic-btn-soft btn-exportar-cp" data-tipo="LIH">
                            <i class="bi bi-file-earmark-excel text-success"></i> Reporte Producción Lineal Histórico
                        </button>
                        <button type="button" class="sic-btn sic-btn-soft btn-exportar-cp" data-tipo="VER">
                            <i class="bi bi-file-earmark-excel text-success"></i> Reporte Producción Vertical
                        </button>
                        <button type="button" class="sic-btn sic-btn-soft btn-exportar-cp" data-tipo="VEH">
                            <i class="bi bi-file-earmark-excel text-success"></i> Reporte Producción Vertical Histórico
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Premium SIC: Desglose del Cálculo Matemático del Costo Unitario (CU) por Lote --}}
<div class="modal fade sic-modal" id="modalDetalleLote" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon">
                        <i class="ri-calculator-line"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0">Desglose del Cálculo Matemático del Costo Unitario (CU)</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-code" id="lotePillOp">OP: —</span>
                            <span class="sic-modal-pill sic-modal-pill-edit" id="lotePillCodigo">Lote: —</span>
                            <span class="sic-modal-subtitle" id="lotePillFecha">Fecha Emisión: —</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div id="loteErrorBox" class="alert alert-danger d-none mb-3"></div>

                <div id="loteContenido" class="d-none">
                    {{-- Paso 1 --}}
                    <div class="sic-form-section">
                        <div class="sic-form-section-head">
                            <h6 class="sic-form-section-title">
                                <span class="sic-section-icon"><i class="ri-number-1"></i></span>
                                Paso 1 — Costo de Producción de la Orden (Insumos y Gastos Prorrateados)
                            </h6>
                        </div>
                        <div id="tablaLotePaso1" class="sic-tabulator"></div>
                    </div>

                    {{-- Paso 2 --}}
                    <div class="sic-form-section">
                        <div class="sic-form-section-head">
                            <h6 class="sic-form-section-title">
                                <span class="sic-section-icon"><i class="ri-number-2"></i></span>
                                Paso 2 — Valoración de Productos Producidos a Precio de Mercado / Referencial
                            </h6>
                        </div>
                        <div id="tablaLotePaso2" class="sic-tabulator"></div>
                        <div class="sic-cp-factor-box mt-3" id="loteFactorBox">
                            <i class="ri-information-line"></i>
                            <span><strong>Factor de Prorrateo (A / B) =</strong> <code id="loteFactorFormula">—</code></span>
                        </div>
                    </div>

                    {{-- Paso 3 --}}
                    <div class="sic-form-section mb-0">
                        <div class="sic-form-section-head">
                            <h6 class="sic-form-section-title">
                                <span class="sic-section-icon"><i class="ri-number-3"></i></span>
                                Paso 3 — Prorrateo del Costo y Determinación de Costo Unitario (CU) Final por Producto
                            </h6>
                        </div>
                        <div id="tablaLotePaso3" class="sic-tabulator"></div>
                    </div>
                </div>
            </div>

            <div class="modal-footer sic-modal-footer">
                <div class="sic-modal-footer-hint">
                    <i class="ri-shield-check-line"></i> Cálculo extraído de WEB.COSTO_PRODUCCION_DETALLE
                </div>
                <div class="sic-modal-footer-actions">
                    <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/costo_produccion.js?v=' . $version) }}"></script>
@endpush
