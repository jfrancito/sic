@extends('layouts.app')

@section('title', 'Reporte Orden de Venta')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Reporte Orden Venta</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Reportes</span></li>
        <li><span>Orden Venta</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="reporteordenventa" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">receipt_long</span>
                    <h6 class="sic-panel-title">Reporte Orden Venta</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscarreporteov">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargararchivo">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formdescargar" action="{{ url('/descargar-archivo-reporte-ov') }}" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row align-items-end">
                        <x-form.input label="Fecha Inicio (*)" name="startDate" type="date"
                            icon="ri-calendar-event-line" :value="$fecha_inicio" col="3" required="required" />
                        <x-form.input label="Fecha Fin (*)" name="endDate" type="date"
                            icon="ri-calendar-check-line" :value="$fecha_fin" col="3" required="required" />
                        <x-form.input label="Filtrar en las tablas" name="filtroReporteOV"
                            icon="ri-search-line" value="" placeholder="Buscar por NRO_DIV, NRO_OV, titular, cliente, producto…" col="6" />
                    </div>
                </form>

                {{-- 3 Pestañas idénticas a proyecto/meta --}}
                <ul class="nav sic-tabs-pills flex-wrap" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabDivConSinCpe" type="button">
                            <i class="ri-file-list-2-line me-1"></i> DIV Con o Sin CPE
                            <span class="sic-tab-count" id="cntTabPa">0</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabDivConSinCpePago" type="button">
                            <i class="ri-money-dollar-circle-line me-1"></i> DIV Con o Sin CPE Pago
                            <span class="sic-tab-count" id="cntTabPb">0</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabOvContraOs" type="button">
                            <i class="ri-arrow-left-right-line me-1"></i> OV Contra OS
                            <span class="sic-tab-count" id="cntTabR">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabDivConSinCpe">
                        <div id="tablaDivConSinCpe" class="sic-tabulator"></div>
                    </div>
                    <div class="tab-pane fade" id="tabDivConSinCpePago">
                        <div id="tablaDivConSinCpePago" class="sic-tabulator"></div>
                    </div>
                    <div class="tab-pane fade" id="tabOvContraOs">
                        <div id="tablaOvContraOs" class="sic-tabulator"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal de detalle al hacer doble clic en cualquier fila --}}
<div class="modal fade sic-modal" id="modalDetalleOV" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon">
                        <i class="ri-file-search-line"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0" id="detOvTitulo">Detalle de Registro</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-code" id="detOvCodigo">—</span>
                            <span class="sic-modal-subtitle" id="detOvSubtitulo">Reporte Orden Venta</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="sic-form-section mb-0">
                    <div class="sic-form-section-head">
                        <h6 class="sic-form-section-title">
                            <span class="sic-section-icon"><i class="ri-list-check-2"></i></span>
                            Campos del Registro Seleccionado
                        </h6>
                    </div>
                    <div class="row" id="detOvContenido"></div>
                </div>
                <div class="sic-modal-footer mt-3">
                    <span class="sic-modal-footer-hint">
                        <i class="ri-eye-line text-primary"></i> Vista completa del registro.
                    </span>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/reporte_orden_ventas.js?v=' . $version) }}"></script>
@endpush
