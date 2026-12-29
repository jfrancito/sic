@extends('layouts.app')

@section('title', 'Auditoría y Gestión de Asientos de Ventas')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Auditoría y Gestión de Asientos de Ventas</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Ventas</span></li>
        <li><span>Auditoría Asientos</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="ventaAsientoPage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">fact_check</span>
                    <h6 class="sic-panel-title">Auditoría y Gestión de Asientos de Ventas</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarVA">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-save" id="btnGenerarMasivoVA">
                        <i class="bi bi-lightning-charge"></i> Generar Seleccionados
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelVA">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="sic-kpi-grad sic-kpi-grad-blue js-kpi-va" data-estado="" style="cursor:pointer;">
                            <div class="sic-kpi-lbl">Total Ventas</div>
                            <div class="sic-kpi-val" id="kpiVaTotal">0</div>
                            <div class="sic-kpi-sub">Todos los comprobantes</div>
                            <i class="ri-receipt-line sic-kpi-icon"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="sic-kpi-grad sic-kpi-grad-green js-kpi-va" data-estado="CUADRADO" style="cursor:pointer;">
                            <div class="sic-kpi-lbl">Cuadrados</div>
                            <div class="sic-kpi-val" id="kpiVaCuadrados">0</div>
                            <div class="sic-kpi-sub">Asiento conforme</div>
                            <i class="ri-checkbox-circle-line sic-kpi-icon"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="sic-kpi-grad sic-kpi-grad-red js-kpi-va" data-estado="DESCUADRADO" style="cursor:pointer;">
                            <div class="sic-kpi-lbl">Descuadrados</div>
                            <div class="sic-kpi-val" id="kpiVaDescuadrados">0</div>
                            <div class="sic-kpi-sub">Diferencia de monto</div>
                            <i class="ri-scales-3-line sic-kpi-icon"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="sic-kpi-grad sic-kpi-grad-orange js-kpi-va" data-estado="FALTANTE" style="cursor:pointer;">
                            <div class="sic-kpi-lbl">Faltantes (Sin Asiento)</div>
                            <div class="sic-kpi-val" id="kpiVaFaltantes">0</div>
                            <div class="sic-kpi-sub">Pendientes de generar</div>
                            <i class="ri-error-warning-line sic-kpi-icon"></i>
                        </div>
                    </div>
                </div>

                <div class="sic-form-section mb-4">
                    <div class="row align-items-end">
                        <x-form.select label="Empresa" name="empresa_id" id="va_empresa_id"
                            :options="$combo_empresa" :value="$sel_empresa" icon="ri-building-line" col="4" />
                        <x-form.select label="Año" name="anio" id="va_anio"
                            :options="$combo_anio_pc" :value="$anio" icon="ri-calendar-line" col="2" />
                        <x-form.select label="Periodo" name="periodo_id" id="va_periodo_id"
                            :options="$combo_periodo" value="" icon="ri-calendar-event-line" col="3" />
                        <x-form.select label="Tipo Doc." name="tipo_doc" id="va_tipo_doc"
                            :options="$combo_tipo_doc" value="" icon="ri-file-list-line" col="3" />
                    </div>
                    <div class="row align-items-end">
                        <x-form.input label="Fecha Inicio" name="fec_inicio" id="va_fec_inicio" type="date"
                            :value="$fec_inicio" icon="ri-calendar-line" col="3" />
                        <x-form.input label="Fecha Fin" name="fec_fin" id="va_fec_fin" type="date"
                            :value="$fec_fin" icon="ri-calendar-check-line" col="3" />
                        <x-form.select label="Estado Asiento" name="estado_asiento" id="va_estado_asiento"
                            :options="$combo_estado_asiento" value="" icon="ri-shield-check-line" col="6" />
                    </div>
                </div>

                <div id="tablaVentaAsiento" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detalle Asiento --}}
<div class="modal fade sic-modal" id="modalDetalleVA" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header sic-modal-header-wrap">
                <div class="d-flex align-items-center gap-3">
                    <div class="sic-modal-icon"><i class="bi bi-journal-text"></i></div>
                    <div class="sic-modal-meta">
                        <h6 class="modal-title mb-0" id="tituloModalDetalleVA">Detalle de Asiento Contable</h6>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="bodyModalDetalleVA"></div>
            <div class="modal-footer sic-modal-footer">
                <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Configurar Cuenta Producto --}}
<div class="modal fade sic-modal" id="modalConfigCuentaVA" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header sic-modal-header-wrap">
                <div class="d-flex align-items-center gap-3">
                    <div class="sic-modal-icon"><i class="bi bi-sliders"></i></div>
                    <div class="sic-modal-meta">
                        <h6 class="modal-title mb-0">Configurar Cuentas Contables de Venta</h6>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="bodyModalConfigVA"></div>
            <div class="modal-footer sic-modal-footer">
                <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/venta_asiento.js?v=' . $version) }}"></script>
@endpush
