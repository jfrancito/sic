@extends('layouts.app')

@section('title', 'Validación y Corrección de Asientos Reparables')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Validación de Asientos Reparables</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Validación Reparables</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="validacionReparablePage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">rule</span>
                    <h6 class="sic-panel-title">Validación y Corrección de Asientos Reparables</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarVR">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-danger" id="btnAnularLoteVR">
                        <i class="bi bi-trash3"></i> Anular Seleccionados
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelVR">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col"><div class="sic-kpi-grad sic-kpi-grad-blue js-kpi-vr" data-estado="TODOS" style="cursor:pointer;"><div class="sic-kpi-lbl">Total Analizados</div><div class="sic-kpi-val" id="kpiVrTotal">0</div><div class="sic-kpi-sub">Registros evaluados</div><i class="ri-receipt-line sic-kpi-icon"></i></div></div>
                    <div class="col"><div class="sic-kpi-grad sic-kpi-grad-green js-kpi-vr" data-estado="CORRECTO" style="cursor:pointer;"><div class="sic-kpi-lbl">Correctos</div><div class="sic-kpi-val" id="kpiVrOk">0</div><div class="sic-kpi-sub">Sin observaciones</div><i class="ri-checkbox-circle-line sic-kpi-icon"></i></div></div>
                    <div class="col"><div class="sic-kpi-grad sic-kpi-grad-red js-kpi-vr" data-estado="DUPLICIDAD_GASTO" style="cursor:pointer;"><div class="sic-kpi-lbl">Duplicidad Gasto</div><div class="sic-kpi-val" id="kpiVrDup">0</div><div class="sic-kpi-sub">Requieren revisión</div><i class="ri-error-warning-line sic-kpi-icon"></i></div></div>
                    <div class="col"><div class="sic-kpi-grad sic-kpi-grad-purple js-kpi-vr" data-estado="REVERSION_HUERFANA" style="cursor:pointer;"><div class="sic-kpi-lbl">Rev. Huérfanas</div><div class="sic-kpi-val" id="kpiVrRev">0</div><div class="sic-kpi-sub">Sin origen asociado</div><i class="ri-file-copy-2-line sic-kpi-icon"></i></div></div>
                    <div class="col"><div class="sic-kpi-grad sic-kpi-grad-orange js-kpi-vr" data-estado="ASIENTOS_DUPLICADOS" style="cursor:pointer;"><div class="sic-kpi-lbl">Asientos Duplicados</div><div class="sic-kpi-val" id="kpiVrAsDup">0</div><div class="sic-kpi-sub">Requieren depuración</div><i class="ri-scales-3-line sic-kpi-icon"></i></div></div>
                </div>

                <div class="sic-form-section mb-4">
                    <div class="row align-items-end">
                        <x-form.select label="Año (*)" name="anio" id="vr_anio"
                            :options="$combo_anio_pc" :value="$anio" icon="ri-calendar-line" col="3" />
                        <x-form.select label="Periodo" name="periodo_id" id="vr_periodo_id"
                            :options="$combo_periodo" value="" icon="ri-calendar-event-line" col="4" />
                        <x-form.select label="Diagnóstico" name="estado_filtro" id="vr_estado_filtro"
                            :options="$combo_estados" value="TODOS" icon="ri-filter-3-line" col="5" />
                    </div>
                </div>

                <div id="tablaValidacionReparable" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/validacion_reparable.js?v=' . $version) }}"></script>
@endpush
