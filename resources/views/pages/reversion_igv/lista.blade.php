@extends('layouts.app')

@section('title', 'Reversión de IGV')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Reversión de IGV</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Reversión de IGV</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="reversionIgv" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">receipt</span>
                    <h6 class="sic-panel-title">Compras con IGV — Reversión</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarReversion">
                        <i class="bi bi-search"></i> Buscar Compras con IGV
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelReversion">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">

                <div class="row align-items-end">
                    <x-form.select label="Año (*)" name="anio" id="rev_anio"
                        :options="$combo_anio_pc" :value="$anio"
                        icon="ri-calendar-event-line" col="3" />

                    <x-form.select label="Periodo (*)" name="periodo_id" id="rev_periodo_id"
                        :options="$combo_periodo" value=""
                        icon="ri-calendar-2-line" col="4" />

                    <x-form.input label="Filtrar en la tabla" name="filtroReversionIgv"
                        icon="ri-search-line" value=""
                        placeholder="Buscar por documento, proveedor, glosa o estado…" col="5" />
                </div>

                <div id="tablaReversionIgv" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detalle de Asiento Contable --}}
<div class="modal fade sic-modal" id="modalDetalleAsientoRev" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon"><i class="bi bi-journal-text"></i></div>
                    <div class="sic-modal-meta">
                        <h5 class="modal-title" id="modalDetalleAsientoRevTitle">Detalle de Asiento Contable</h5>
                        <div class="sic-modal-pills">
                            <span class="sic-modal-pill sic-modal-pill-code" id="pillRevCodAsiento"></span>
                            <span class="sic-modal-pill sic-modal-pill-new" id="pillRevDoc"></span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="sic-summary-strip" id="resumenAsientoRev"></div>
                <div id="tablaDetalleAsientoRev" class="sic-tabulator"></div>
            </div>
            <div class="sic-modal-footer">
                <div class="sic-modal-footer-hint">
                    <i class="bi bi-info-circle"></i> Movimientos contables activos del asiento seleccionado
                </div>
                <div class="sic-modal-footer-actions">
                    <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/reversion_igv.js?v=' . $version) }}"></script>
@endpush
