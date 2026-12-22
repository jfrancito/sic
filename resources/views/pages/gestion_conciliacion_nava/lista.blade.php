@extends('layouts.app')

@section('title', 'Conciliación Nava - PLE')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Conciliación Nava - PLE</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Conciliación Nava - PLE</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="gestionConciliacionNava" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">compare_arrows</span>
                    <h6 class="sic-panel-title">Conciliación Nava - PLE</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-excel descargararchivo" id="btnConciliarTop"
                        data-archivo="excel" disabled>
                        <i class="bi bi-file-earmark-excel"></i> Conciliar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="alert alert-warning d-flex align-items-center gap-2 mb-3 sic-nava-info" role="alert">
                    <i class="bi bi-info-circle-fill fs-5"></i>
                    <div>
                        <strong>Instrucciones:</strong> Seleccione los filtros para verificar si ya existe una carga. Si el botón <strong>"Conciliar Excel"</strong> se activa, puede proceder directamente.
                    </div>
                </div>

                <form method="POST" id="formConciliacionNava" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">
                    <input type="hidden" name="data_archivo" id="data_archivo" value="excel">
                    <input type="hidden" name="documento" id="documento_hidden" value="TODOS">

                    <div class="row g-2 sic-filtros">
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Año de Ejercicio" name="anio" id="anio" :options="$combo_anio_pc"
                                :value="$anio" icon="ri-calendar-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Período Contable" name="periodo_id" id="periodo_id" :options="$combo_periodo"
                                :value="$sel_periodo" icon="ri-time-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Libro Contable" name="tipo_asiento_id" id="tipo_asiento_id" :options="$combo_tipo_asiento"
                                :value="$sel_tipo_asiento" icon="ri-book-open-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <div class="form-group mb-4">
                                <label class="label text-secondary" for="excel_nava">Archivo Excel Conciliación</label>
                                <div class="d-flex gap-2">
                                    <input type="file" name="excel_nava" id="excel_nava" class="form-control h-55"
                                        accept=".xlsx,.csv">
                                    <button type="button" class="sic-btn sic-btn-primary btn-importar-excel flex-shrink-0">
                                        <i class="bi bi-upload"></i> Subir Excel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <div id="divVerificarCarga" class="mb-3"></div>

                <div id="resumenConciliacionNava" class="d-none mb-3">
                    <div class="row g-2">
                        <div class="col-6 col-md-3">
                            <div class="sic-cc-kpi-card sic-cc-kpi-success">
                                <div class="sic-cc-kpi-label">Conciliados</div>
                                <div class="sic-cc-kpi-val" id="kpiConciliados">0</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="sic-cc-kpi-card sic-cc-kpi-warning">
                                <div class="sic-cc-kpi-label">Diferencias</div>
                                <div class="sic-cc-kpi-val" id="kpiDiferencias">0</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="sic-cc-kpi-card sic-cc-kpi-danger">
                                <div class="sic-cc-kpi-label">Solo en Nava</div>
                                <div class="sic-cc-kpi-val" id="kpiSoloNava">0</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="sic-cc-kpi-card sic-cc-kpi-info">
                                <div class="sic-cc-kpi-label">Solo en SIC</div>
                                <div class="sic-cc-kpi-val" id="kpiSoloSic">0</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="tablaConciliacionNava" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/gestion_conciliacion_nava.js?v=' . $version) }}"></script>
@endpush
