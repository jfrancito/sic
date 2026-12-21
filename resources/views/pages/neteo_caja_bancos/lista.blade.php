@extends('layouts.app')

@section('title', 'Neteo de Caja y Bancos')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Neteo de Caja y Bancos vs Provisiones</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Neteo Caja y Bancos</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="neteoCajaBancosPage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_balance_wallet</span>
                    <h6 class="sic-panel-title">Neteo de Caja y Bancos vs Provisiones</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarNCB">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelNCB">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="sic-form-section mb-4">
                    <div class="row align-items-end">
                        <x-form.select label="Año" name="anio" id="ncb_anio"
                            :options="$combo_anio_pc" :value="$anio" icon="ri-calendar-line" col="2" />
                        <x-form.select label="Periodo" name="periodo_id" id="ncb_periodo_id"
                            :options="$combo_periodo" value="" icon="ri-calendar-event-line" col="3" />
                        <x-form.select label="Caja / Banco" name="tipo_asiento_id" id="ncb_tipo_asiento"
                            :options="$combo_tipo_asiento" value="" icon="ri-bank-line" col="3" />
                        <x-form.select label="Estado Neteo" name="filtro_estado_neteo" id="ncb_estado_neteo"
                            :options="$combo_estado_neteo" value="" icon="ri-filter-3-line" col="4" />
                    </div>
                    <div class="row align-items-end">
                        <x-form.input label="N° Comprobante" name="numero_comprobante" id="ncb_comprobante" value="" placeholder="F001-000123" icon="ri-hashtag" col="4" />
                        <x-form.input label="Cuenta Contable" name="cuenta" id="ncb_cuenta" value="" placeholder="Ej: 4212" icon="ri-bar-chart-line" col="4" />
                        <x-form.input label="Cód. Asiento" name="codigo_asiento" id="ncb_asiento" value="" placeholder="AST..." icon="ri-key-line" col="4" />
                    </div>
                </div>

                <div id="tablaNeteoCajaBancos" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Trazabilidad de Pagos --}}
<div class="modal fade sic-modal" id="modalPagosNCB" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header sic-modal-header-wrap">
                <div class="d-flex align-items-center gap-3">
                    <div class="sic-modal-icon"><i class="bi bi-cash-stack"></i></div>
                    <div class="sic-modal-meta"><h6 class="modal-title mb-0" id="tituloModalPagosNCB">Historial de Pagos del Comprobante</h6></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="bodyModalPagosNCB"></div>
            <div class="modal-footer sic-modal-footer">
                <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script src="{{ asset('js/app/neteo_caja_bancos.js?v=' . $version) }}"></script>
@endpush
