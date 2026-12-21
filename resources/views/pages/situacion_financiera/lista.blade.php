@extends('layouts.app')

@section('title', 'Estado de Situación Financiera')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Estado de Situación Financiera</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Reportes Contables</span></li>
        <li><span>Situación Financiera</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="situacionFinancieraPage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_balance</span>
                    <h6 class="sic-panel-title">Estado de Situación Financiera</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-danger" id="btnGenerarSF">
                        <i class="bi bi-arrow-repeat"></i> Generar Situación Financiera
                    </button>
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarSF">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelSF">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">

                <div class="sic-form-section mb-4">
                    <div class="row align-items-end">
                        <x-form.select label="Año (*)" name="anio" id="sf_anio"
                            :options="$combo_anio_pc" :value="$anio"
                            icon="ri-calendar-line" col="3" />

                        <x-form.select label="Periodo Inicio (*)" name="periodo_inicio_id" id="sf_periodo_inicio"
                            :options="$combo_periodo" value=""
                            icon="ri-calendar-event-line" col="3" />

                        <x-form.select label="Periodo Fin (*)" name="periodo_fin_id" id="sf_periodo_fin"
                            :options="$combo_periodo" value=""
                            icon="ri-calendar-check-line" col="3" />

                        <x-form.select label="Reporte" name="reporte" id="sf_reporte"
                            :options="$combo_reporte" value="DETALLADO"
                            icon="ri-file-list-3-line" col="3" />
                    </div>
                </div>

                <div id="tablaSituacionFinanciera" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/situacion_financiera.js?v=' . $version) }}"></script>
@endpush
