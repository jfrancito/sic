@extends('layouts.app')

@section('title', 'Validar Bancos Cajas')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Validar Bancos Cajas</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Caja y Bancos</span></li>
        <li><span>Validar Bancos Cajas</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="validarBancosCajas" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">fact_check</span>
                    <h6 class="sic-panel-title">Validar Bancos Cajas</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscarvbc">
                        <i class="bi bi-search"></i> Generar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel exportarvbc">
                        <i class="bi bi-file-earmark-excel"></i> Excel
                    </button>
                    <button type="button" class="sic-btn sic-btn-soft exportardetalladovbc">
                        <i class="bi bi-list-columns-reverse"></i> Excel Detallado
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formValidarBancosCajas" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row g-2 sic-filtros">
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Año" name="anio" id="anio" :options="$combo_anio_pc"
                                :value="$anio" icon="ri-calendar-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Periodo Inicio" name="periodo_inicio_id" id="periodo_inicio_id"
                                :options="$combo_periodo" :value="$sel_periodo" icon="ri-calendar-event-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Periodo Fin" name="periodo_fin_id" id="periodo_fin_id"
                                :options="$combo_periodo" :value="$sel_periodo" icon="ri-calendar-check-line" col="12" required="required" />
                        </div>
                    </div>
                </form>

                <ul class="nav sic-tabs-pills mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tabBtnReporteVbc" data-bs-toggle="tab"
                            data-bs-target="#reporte" type="button" role="tab">
                            <i class="bi bi-diagram-3 me-1"></i> Validación de Saldos
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tabBtnAsientosVbc" data-bs-toggle="tab"
                            data-bs-target="#asientos" type="button" role="tab">
                            <i class="bi bi-journal-text me-1"></i> Detalle de Asientos
                            <span class="sic-tab-count" id="countAsientosVbc">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="reporte" role="tabpanel">
                        <div class="small text-muted mb-2">
                            <i class="bi bi-info-circle me-1"></i>Haga doble clic en una cuenta (nivel 4) para ver el cruce de asientos en la pestaña "Detalle de Asientos".
                        </div>
                        <div id="tablaValidarBancosCajas" class="sic-tabulator"></div>
                    </div>

                    <div class="tab-pane fade" id="asientos" role="tabpanel">
                        <div id="cabeceraAsientosVbc" class="d-none mb-3">
                            <div class="sic-vbc-asientos-bar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div class="fw-bold" id="vbcNombreEmpresa">LISTADO DE ASIENTOS</div>
                                <div class="d-flex flex-wrap gap-3 small">
                                    <span>TOTAL CONTABLE: <strong id="vbcTotalContable">0.00</strong></span>
                                    <span>TOTAL GESTIÓN: <strong id="vbcTotalGestion">0.00</strong></span>
                                    <span>DIF. ORIGEN: <strong id="vbcDifOrigen">0.00</strong></span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <button type="button" class="sic-btn sic-btn-primary btn-filter-asientos active" data-filter="all">
                                    <i class="bi bi-list-ul"></i> Ver Todos
                                </button>
                                <button type="button" class="sic-btn sic-btn-soft btn-filter-asientos" data-filter="diff">
                                    <i class="bi bi-exclamation-triangle"></i> Solo con Diferencia
                                </button>
                                <button type="button" class="sic-btn sic-btn-soft btn-filter-asientos" data-filter="missing">
                                    <i class="bi bi-link-45deg"></i> Pendientes de Match
                                </button>
                            </div>
                        </div>

                        <div id="tablaAsientosBancosCajas" class="sic-tabulator"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detalle de Asiento --}}
<div class="modal fade sic-modal" id="modalDetalleAsientoVbc" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content" id="modalDetalleAsientoVbcContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/validar_bancos_cajas.js?v=' . $version) }}"></script>
@endpush
