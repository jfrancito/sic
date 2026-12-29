@extends('layouts.app')

@section('title', 'Validación y Generación de Asientos con Cuentas de Destino')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Validación de Destinos Contables</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Validación Destinos</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="validacionDestinoPage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">alt_route</span>
                    <h6 class="sic-panel-title">Validación y Generación de Destinos de Asientos Contables</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarVD">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-save" id="btnGenerarLoteVD">
                        <i class="bi bi-gear-wide-connected"></i> Generar Destinos Lote
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelVD">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col"><div class="sic-kpi-grad sic-kpi-grad-blue js-kpi-vd" data-estado="TODOS" style="cursor:pointer;"><div class="sic-kpi-lbl">Asientos con Destino</div><div class="sic-kpi-val" id="kpiVdTotal">0</div><div class="sic-kpi-sub">Total analizados</div><i class="ri-receipt-line sic-kpi-icon"></i></div></div>
                    <div class="col"><div class="sic-kpi-grad sic-kpi-grad-green js-kpi-vd" data-estado="CORRECTO" style="cursor:pointer;"><div class="sic-kpi-lbl">Destinos Correctos</div><div class="sic-kpi-val" id="kpiVdOk">0</div><div class="sic-kpi-sub">Asientos conformes</div><i class="ri-checkbox-circle-line sic-kpi-icon"></i></div></div>
                    <div class="col"><div class="sic-kpi-grad sic-kpi-grad-red js-kpi-vd" data-estado="SIN_DESTINO" style="cursor:pointer;"><div class="sic-kpi-lbl">Sin Destino</div><div class="sic-kpi-val" id="kpiVdSin">0</div><div class="sic-kpi-sub">Pendientes de destino</div><i class="ri-error-warning-line sic-kpi-icon"></i></div></div>
                    <div class="col"><div class="sic-kpi-grad sic-kpi-grad-purple js-kpi-vd" data-estado="DESCUADRADO_DESTINO" style="cursor:pointer;"><div class="sic-kpi-lbl">Descuadre Destino</div><div class="sic-kpi-val" id="kpiVdDesc">0</div><div class="sic-kpi-sub">Requieren revisión</div><i class="ri-scales-3-line sic-kpi-icon"></i></div></div>
                    <div class="col"><div class="sic-kpi-grad sic-kpi-grad-orange js-kpi-vd" data-estado="DIFERENCIA_MONTO" style="cursor:pointer;"><div class="sic-kpi-lbl">Diferencia Monto</div><div class="sic-kpi-val" id="kpiVdDif">0</div><div class="sic-kpi-sub">Diferencia detectada</div><i class="ri-alert-line sic-kpi-icon"></i></div></div>
                </div>

                <div class="sic-form-section mb-4">
                    <div class="row align-items-end">
                        <x-form.select label="Año (*)" name="anio" id="vd_anio"
                            :options="$combo_anio_pc" :value="$anio" icon="ri-calendar-line" col="2" />
                        <x-form.select label="Mes" name="mes" id="vd_mes"
                            :options="$combo_mes" value="0" icon="ri-calendar-event-line" col="3" />
                        <x-form.select label="Tipo Asiento" name="tipo_asiento" id="vd_tipo_asiento"
                            :options="$combo_tipo_asiento" value="" icon="ri-file-list-3-line" col="3" />
                        <x-form.select label="Estado Destino" name="filtro_estado" id="vd_filtro_estado"
                            :options="$combo_estados" value="INCONSISTENCIAS" icon="ri-filter-3-line" col="4" />
                    </div>
                </div>

                <div id="tablaValidacionDestino" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detalle Origen vs Destino --}}
<div class="modal fade sic-modal" id="modalDetalleVD" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header sic-modal-header-wrap">
                <div class="d-flex align-items-center gap-3">
                    <div class="sic-modal-icon"><i class="bi bi-diagram-3"></i></div>
                    <div class="sic-modal-meta"><h6 class="modal-title mb-0">Desglose de Movimientos (Origen vs Destino)</h6></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="bodyModalDetalleVD"></div>
            <div class="modal-footer sic-modal-footer">
                <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/validacion_destino.js?v=' . $version) }}"></script>
@endpush
