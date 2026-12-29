@extends('layouts.app')

@section('title', 'Validación de Comisiones Bancarias y Generación de Asientos')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Validación de Comisiones Bancarias y Generación de Asientos</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium hover">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Validación Comisiones Bancarias</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="validacionComisiones" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4 shadow-sm">
            <div class="card-body p-4">

                {{-- Encabezado y 3 botones exactos de meta --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-3 border-bottom">
                    <div>
                        <h5 class="mb-0 fw-semibold">Validación y Diagnóstico de Comisiones Bancarias y Generación de Asientos</h5>
                        <small class="text-muted">
                            Empresa: {{ Session::get('empresa')->NOM_EMPR ?? '' }}
                            @if(!empty(Session::get('empresa')->NRO_DOCUMENTO))
                                | RUC: {{ Session::get('empresa')->NRO_DOCUMENTO }}
                            @endif
                        </small>
                    </div>
                    <div class="sic-toolbar">
                        <button type="button" class="sic-btn sic-btn-soft" id="btnLimpiarComisiones">
                            <i class="ri-eraser-line"></i><span>Limpiar</span>
                        </button>
                        <button type="button" class="sic-btn sic-btn-excel" id="btnExcelComisiones" disabled>
                            <i class="ri-file-excel-2-line"></i><span>Exportar Excel</span>
                        </button>
                        <button type="button" class="sic-btn sic-btn-primary" id="btnValidarComisiones">
                            <i class="ri-search-line"></i><span>Validar Comisiones</span>
                        </button>
                    </div>
                </div>

                {{-- 4 Filtros exactos en una fila uniforme --}}
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">
                <div class="row g-2 mb-3 align-items-end sic-filtros">
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            id="fecha_inicio"
                            name="fecha_inicio"
                            label="Fecha Inicio"
                            type="date"
                            :value="$fecha_inicio"
                            icon="ri-calendar-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            id="fecha_fin"
                            name="fecha_fin"
                            label="Fecha Fin"
                            type="date"
                            :value="$fecha_fin"
                            icon="ri-calendar-check-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            id="ruc_banco"
                            name="ruc_banco"
                            label="Banco / Proveedor"
                            :options="$combo_bancos"
                            :value="$sel_ruc_banco"
                            icon="ri-bank-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            id="estado_validacion"
                            name="estado_validacion"
                            label="Estado de Validación"
                            :options="$combo_estado_validacion"
                            :value="$sel_estado_validacion"
                            icon="ri-filter-3-line"
                            col="12"
                        />
                    </div>
                </div>

                {{-- Estado inicial --}}
                <div id="estadoInicialComisiones" class="alert alert-light border text-center py-4 mb-0">
                    <i class="ri-bank-card-line fs-1 text-primary d-block mb-2"></i>
                    <h6 class="fw-semibold mb-1">Seleccione el rango de fechas y filtros deseados</h6>
                    <p class="text-muted small mb-0">
                        Presione <strong>Validar Comisiones</strong> para analizar los comprobantes de comisiones bancarias,
                        detectar documentos Scotiabank mixtos y generar asientos pendientes.
                    </p>
                </div>

                {{-- Contenedor de Resultados --}}
                <div id="contenedorResultadosComisiones" class="d-none">

                    {{-- 6 Tarjetas KPI con gradiente (exactas de meta) --}}
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                            <div class="sic-kpi-grad sic-kpi-grad-blue">
                                <i class="ri-receipt-line sic-kpi-icon"></i>
                                <div class="sic-kpi-lbl">Total Comisiones</div>
                                <div class="sic-kpi-val" id="kpiComTotal">0</div>
                                <div class="sic-kpi-sub">Monto: S/ <span id="kpiComTotalMonto">0.00</span></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                            <div class="sic-kpi-grad sic-kpi-grad-green">
                                <i class="ri-checkbox-circle-line sic-kpi-icon"></i>
                                <div class="sic-kpi-lbl">Con Asiento OK</div>
                                <div class="sic-kpi-val" id="kpiComOk">0</div>
                                <div class="sic-kpi-sub">S/ <span id="kpiComOkMonto">0.00</span></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                            <div class="sic-kpi-grad sic-kpi-grad-red">
                                <i class="ri-error-warning-line sic-kpi-icon"></i>
                                <div class="sic-kpi-lbl">Sin Asiento Regular</div>
                                <div class="sic-kpi-val" id="kpiComSinAst">0</div>
                                <div class="sic-kpi-sub">S/ <span id="kpiComSinAstMonto">0.00</span></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                            <div class="sic-kpi-grad sic-kpi-grad-sky">
                                <i class="ri-bank-line sic-kpi-icon"></i>
                                <div class="sic-kpi-lbl">Scotiabank Pura</div>
                                <div class="sic-kpi-val" id="kpiComScotiaPura">0</div>
                                <div class="sic-kpi-sub">S/ <span id="kpiComScotiaPuraMonto">0.00</span></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                            <div class="sic-kpi-grad sic-kpi-grad-purple">
                                <i class="ri-calculator-line sic-kpi-icon"></i>
                                <div class="sic-kpi-lbl">Scotiabank Mixto</div>
                                <div class="sic-kpi-val" id="kpiComScotiaMixto">0</div>
                                <div class="sic-kpi-sub">S/ <span id="kpiComScotiaMixtoMonto">0.00</span></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                            <div class="sic-kpi-grad sic-kpi-grad-orange">
                                <i class="ri-scales-3-line sic-kpi-icon"></i>
                                <div class="sic-kpi-lbl">Descuadres / Dupl.</div>
                                <div class="sic-kpi-val" id="kpiComDescDupl">0</div>
                                <div class="sic-kpi-sub">Dupl: <span id="kpiComDupl">0</span> | Desc: <span id="kpiComDesc">0</span></div>
                            </div>
                        </div>
                    </div>

                    {{-- Barra de lote --}}
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 bg-light border rounded-3 px-3 py-2 mb-3">
                        <div class="fw-semibold text-dark small">
                            <i class="ri-file-list-3-line text-primary me-1"></i>
                            Comprobantes de Comisión Analizados:
                            <span class="badge bg-primary ms-1" id="cntComisionesAnalizadas">0</span> registro(s)
                        </div>
                        <div id="wrapBtnMasivoComisiones" class="d-none">
                            <button type="button" class="sic-btn sic-btn-excel" id="btnGenerarComisionesMasivo">
                                <i class="ri-flashlight-line"></i>
                                <span>Generar Asientos Masivo (<span id="cntPendientesMasivo">0</span>)</span>
                            </button>
                        </div>
                    </div>

                    {{-- Tabla Tabulator (10 columnas exactas de meta) --}}
                    <div id="tblValidacionComisiones" class="sic-tabulator sic-tabulator-compact"></div>

                </div>{{-- /contenedorResultadosComisiones --}}

            </div>
        </div>
    </div>
</div>

{{-- Modal 1: Detalle Contable del Asiento --}}
<div class="modal fade sic-modal" id="modalDetalleAsientosComision" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="sic-modal-icon d-flex align-items-center justify-content-center">
                        <i class="ri-file-list-3-line"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0 text-white fw-semibold">Detalle Contable de Comisión Bancaria</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-code" id="modalComDetalleDoc">—</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="modalDetalleAsientosComisionBody"></div>
        </div>
    </div>
</div>

{{-- Modal 2: Resolver Scotiabank Mixto --}}
<div class="modal fade sic-modal" id="modalResolverScotiabank" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="sic-modal-icon d-flex align-items-center justify-content-center">
                        <i class="ri-calculator-line"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0 text-white fw-semibold">Resolver Scotiabank Mixto (Desglose)</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-edit">Desglose Interés / Comisión / ITF</span>
                            <span class="sic-modal-pill sic-modal-pill-code" id="modalScotiaDoc">—</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="modalResolverScotiabankBody"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/validacion_comisiones.js?v=' . $version) }}"></script>
@endpush
