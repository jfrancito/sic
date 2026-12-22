@extends('layouts.app')

@section('title', 'Reportes de Formato Contable y PLE — Activos Fijos')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Reportes de Formato Contable y PLE</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Activos Fijos</span></li>
        <li><span>Reporte Activos Fijos</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="reporteActivosFijos" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">assessment</span>
                    <h6 class="sic-panel-title">Reportes de Activos Fijos y Depreciación</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft" id="btnPreviewReporteAF">
                        <i class="bi bi-search"></i> Vista Previa
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelTabReporteAF">
                        <i class="bi bi-file-earmark-excel"></i> Exportar (.xlsx)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" action="{{ url('/exportar-formato-iatr') }}" id="formExportarIATR" novalidate>
                    @csrf
                    <div class="sic-form-section mb-4">
                        <div class="row align-items-end">
                            <x-form.select label="Año (*)" name="anio" id="rep_af_anio"
                                :options="$combo_anios" :value="$anio"
                                icon="ri-calendar-event-line" col="2" required="required" />

                            <x-form.select label="Formato (*)" name="formato" id="rep_af_formato"
                                :options="[
                                    'control_depreciacion' => 'Control de Activos y Depreciación (Multihoja)',
                                    'pleuno'               => 'Formato PLE 7.1',
                                    'pletres'              => 'Formato PLE 7.3',
                                    'plecuatro'            => 'Formato PLE 7.4',
                                ]" value="control_depreciacion"
                                icon="ri-file-list-3-line" col="5" required="required" />

                            <x-form.select label="Tipo de Descarga (*)" name="extension" id="rep_af_extension"
                                :options="['excel' => 'Excel (.xls)', 'txt' => 'Archivo Plano PLE (.txt)']" value="excel"
                                icon="ri-download-cloud-2-line" col="3" required="required" />

                            <div class="col-lg-2">
                                <div class="form-group mb-4">
                                    <button type="submit" class="sic-btn sic-btn-save w-100" id="btnDescargarFormatoAF">
                                        <i class="bi bi-download"></i> Descargar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <div id="tablaReporteAF" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/reporte_activos_fijos.js?v=' . $version) }}"></script>
@endpush
