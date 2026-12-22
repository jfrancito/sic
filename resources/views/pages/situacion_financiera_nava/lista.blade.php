@extends('layouts.app')

@section('title', 'Estado de Situación Financiera Nava')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Estado de Situación Financiera Nava</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Reportes</span></li>
        <li><span>Situación Financiera Nava</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="situacionFinancieraNava" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_balance</span>
                    <h6 class="sic-panel-title">Estado de Situación Financiera Nava</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscarsf">
                        <i class="bi bi-search"></i> Generar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargararchivo">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formSfNava" enctype="multipart/form-data" novalidate>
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
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Reporte" name="reporte" id="reporte" :options="$combo_reporte"
                                value="DETALLADO" icon="ri-file-list-3-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <div class="form-group mb-4">
                                <label class="label text-secondary" for="file_excel">Importar Excel</label>
                                <input type="file" name="file_excel" id="file_excel" class="form-control h-55"
                                    accept=".xlsx,.csv" required>
                            </div>
                        </div>
                    </div>
                </form>

                <ul class="nav sic-tabs-pills mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tabBtnReporteSf" data-bs-toggle="tab"
                            data-bs-target="#reporte_tab" type="button" role="tab">
                            <i class="bi bi-table me-1"></i> Reporte
                            <span class="sic-tab-count" id="countReporteSf">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tabBtnExcelSf" data-bs-toggle="tab"
                            data-bs-target="#excel_tab" type="button" role="tab">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Datos Excel
                            <span class="sic-tab-count" id="countExcelSf">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="reporte_tab" role="tabpanel">
                        <div id="tablaSfNava" class="sic-tabulator"></div>
                    </div>
                    <div class="tab-pane fade" id="excel_tab" role="tabpanel">
                        <div id="tablaDatosExcelNava" class="sic-tabulator"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/situacion_financiera_nava.js?v=' . $version) }}"></script>
@endpush
