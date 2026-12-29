@extends('layouts.app')

@section('title', 'Reporte Comparativa Nava SIC Saldos')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Reporte Comparativa Nava SIC Saldos</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Comparativa Nava SIC</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="reporte_comparativa_nava_sic" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-semibold">Reporte Comparativa Nava SIC Saldos</h5>
                    <small class="text-muted fw-medium">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                </div>
                <div class="sic-toolbar">
                    <button type="button" id="btnBuscarComparativa" class="sic-btn sic-btn-soft">
                        <i class="ri-search-line"></i>
                        <span>Buscar</span>
                    </button>
                    <button type="button" id="btnDescargarComparativa" class="sic-btn sic-btn-excel">
                        <i class="ri-file-excel-2-line"></i>
                        <span>Descargar Excel</span>
                    </button>
                </div>
            </div>

            <div class="card-body p-4">
                <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                <div class="row g-2 mb-3 sic-filtros">
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            type="date"
                            id="fecha_fin"
                            name="fecha_fin"
                            label="Fecha Corte"
                            icon="ri-calendar-line"
                            :value="$fecha_fin"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            type="number"
                            id="tc_venta"
                            name="tc_venta"
                            label="TC Venta"
                            icon="ri-exchange-dollar-line"
                            :value="$tc_venta"
                            placeholder="0.0000"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            type="number"
                            id="tc_compra"
                            name="tc_compra"
                            label="TC Compra"
                            icon="ri-money-dollar-circle-line"
                            :value="$tc_compra"
                            placeholder="0.0000"
                        />
                    </div>
                </div>

                <ul class="nav sic-tabs-pills mb-3" id="tabsComparativaNavaSic" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-comparativa-btn" data-bs-toggle="tab" data-bs-target="#tab_comparativa" type="button" role="tab">
                            <i class="ri-scales-3-line me-1"></i> Comparativa Nava vs SIC
                            <span class="sic-tab-count" id="contadorTabla1">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-detalle-btn" data-bs-toggle="tab" data-bs-target="#tab_detalle" type="button" role="tab">
                            <i class="ri-file-list-3-line me-1"></i> Detalle de Saldos
                            <span class="sic-tab-count" id="contadorTabla2">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab_comparativa" role="tabpanel">
                        <div id="tablaComparativaNavaSic" class="sic-tabulator"></div>
                    </div>
                    <div class="tab-pane fade" id="tab_detalle" role="tabpanel">
                        <div id="tablaDetalleSaldos" class="sic-tabulator"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/reporte_comparativa_nava_sic.js?v=' . $version) }}"></script>
@endpush
