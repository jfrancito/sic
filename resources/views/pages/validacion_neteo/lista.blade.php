@extends('layouts.app')

@section('title', 'Validación y Neteo de Cuentas (IGV e ITF)')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Validación y Neteo de Cuentas (IGV 401161 e ITF 401811)</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Validación Neteo</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="validacionNeteoPage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">sync_alt</span>
                    <h6 class="sic-panel-title">Validación y Neteo de Reversiones IGV e ITF</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarVN">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-save" id="btnLoteIgvVN">
                        <i class="bi bi-arrow-counterclockwise"></i> Revertir IGV Lote
                    </button>
                    <button type="button" class="sic-btn sic-btn-soft" id="btnLoteItfVN" style="display:none;">
                        <i class="bi bi-bank"></i> Generar ITF Lote
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelVN">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="sic-form-section mb-4">
                    <div class="row align-items-end">
                        <x-form.select label="Año (*)" name="anio" id="vn_anio"
                            :options="$combo_anio_pc" :value="$anio" icon="ri-calendar-line" col="2" />
                        <x-form.select label="Mes" name="mes" id="vn_mes"
                            :options="$combo_mes" value="0" icon="ri-calendar-event-line" col="3" />
                        <x-form.select label="Impuesto" name="tipo_impuesto" id="vn_tipo_impuesto"
                            :options="$combo_impuesto" value="TODO" icon="ri-bank-card-line" col="3" />
                        <x-form.select label="Estado Neteo" name="filtro_estado" id="vn_filtro_estado"
                            :options="$combo_estados" value="INCONSISTENCIAS" icon="ri-filter-3-line" col="4" />
                    </div>
                </div>

                <div id="resumenVnContainer" class="row g-3 mb-4"></div>

                <ul class="nav sic-tabs-pills mb-3" id="tabsValidacionNeteo" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-vn-igv" type="button" role="tab">
                            Reversión IGV (401161) <span class="sic-tab-count" id="cntVnIgv">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-vn-itf" type="button" role="tab">
                            Regularización ITF (401811) <span class="sic-tab-count" id="cntVnItf">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-vn-igv" role="tabpanel">
                        <div id="tablaVnIgv" class="sic-tabulator"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-vn-itf" role="tabpanel">
                        <div id="tablaVnItf" class="sic-tabulator"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/validacion_neteo.js?v=' . $version) }}"></script>
@endpush
