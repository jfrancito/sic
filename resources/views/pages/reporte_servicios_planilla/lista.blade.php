@extends('layouts.app')

@section('title', 'Servicios en Planilla y Cuentas Contables')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Servicios en Planilla y Cuentas Contables</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Planillas / RRHH</span></li>
        <li><span>Servicios en Planilla</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="reporteserviciosplanilla" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-primary">account_balance_wallet</span>
                        <h6 class="sic-panel-title">Servicios en Planilla y Cuentas Contables</h6>
                    </div>
                    <div class="sic-legend">
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-activo"></span> Configurado</span>
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-inactivo"></span> Sin Cuenta</span>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscarserviciosplanilla">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargararchivo">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formdescargar" action="{{ url('/descargar-reporte-servicios-planilla') }}" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row align-items-end">
                        <x-form.select label="Empresa" name="cod_empr" id="cod_empr"
                            :options="$combo_empresa" :value="$cod_empr" icon="ri-building-4-line" col="3" />

                        <x-form.input label="Fecha Inicio (*)" name="fecha_inicio" type="date"
                            icon="ri-calendar-event-line" :value="$fecha_inicio" col="2" required="required" />

                        <x-form.input label="Fecha Fin (*)" name="fecha_fin" type="date"
                            icon="ri-calendar-check-line" :value="$fecha_fin" col="2" required="required" />

                        <x-form.select label="Estado de Cuenta" name="estado_cuenta" id="estado_cuenta"
                            :options="$combo_estado_cuenta" :value="$estado_cuenta" icon="ri-filter-3-line" col="3" />

                        <x-form.input label="Filtrar en la tabla" name="filtroServiciosPlanilla"
                            icon="ri-search-line" value="" placeholder="Servicio, código, cuenta…" col="2" />
                    </div>
                </form>

                <div class="sic-summary-strip" id="resumenServiciosPlanilla">
                    <span class="sic-summary-chip sic-summary-chip-total">
                        <i class="bi bi-list-ul"></i>
                        <span>Total Registros:</span>
                        <strong id="cntTotalRegistros">{{ $resumen['total'] ?? 0 }}</strong>
                    </span>
                    <span class="sic-summary-chip sic-summary-chip-ok">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Con Cuenta:</span>
                        <strong id="cntConCuenta">{{ $resumen['con_cuenta'] ?? 0 }}</strong>
                    </span>
                    <span class="sic-summary-chip {{ ($resumen['sin_cuenta'] ?? 0) > 0 ? 'sic-summary-chip-warn' : '' }}" id="chipSinCuenta">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span id="lblSinCuenta">{{ ($resumen['sin_cuenta'] ?? 0) > 0 ? 'Sin Cuenta (Pendientes):' : 'Sin Cuenta:' }}</span>
                        <strong id="cntSinCuenta">{{ $resumen['sin_cuenta'] ?? 0 }}</strong>
                    </span>
                </div>

                <div id="tablaServiciosPlanilla" class="sic-tabulator"
                    data-servicios="{{ json_encode($listaservicios, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal para asignar / cambiar cuenta de gasto en WEB.SERV_CONT_SERV_OSIRIS --}}
<div class="modal fade sic-modal" id="modalCambiarCuentaGasto" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content" id="modalCambiarCuentaGastoContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/reporte_servicios_planilla.js?v=' . $version) }}"></script>
@endpush
