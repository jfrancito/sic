@extends('layouts.app')

@section('title', 'Registro Compras')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Registro Compras</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Registro Compras</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="formatocompras" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">shopping_bag</span>
                    <h6 class="sic-panel-title">Registro Compras</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscarcomprasformato">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargararchivo">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formdescargar" action="{{ url('/descargar-archivo-formato-compras') }}" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row g-2 sic-filtros align-items-end">
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.input label="Fecha Inicio (*)" name="startDate" type="date"
                                icon="ri-calendar-event-line" :value="$fecha_inicio" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.input label="Fecha Fin (*)" name="endDate" type="date"
                                icon="ri-calendar-check-line" :value="$fecha_fin" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-12 col-md-6">
                            <x-form.input label="Filtrar en la tabla" name="filtroFormatoCompras"
                                icon="ri-search-line" value=""
                                placeholder="Buscar por cuenta, CUO, serie, número, RUC o proveedor…" col="12" />
                        </div>
                    </div>
                </form>

                {{-- Pestaña activa idéntica a proyecto/meta --}}
                <ul class="nav sic-tabs-pills flex-wrap" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabComprasEmitidas" type="button">
                            <i class="ri-file-list-3-line me-1"></i> Emitidas
                            <span class="sic-tab-count" id="cntTabEmitidas">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabComprasEmitidas">
                        <div id="tablaFormatoCompras" class="sic-tabulator sic-tabulator-compact"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal de detalle al hacer doble clic en cualquier fila --}}
<div class="modal fade sic-modal" id="modalDetalleFormatoCompras" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon">
                        <i class="ri-file-search-line"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0" id="detFcTitulo">Detalle de Registro de Compra</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-code" id="detFcCodigo">—</span>
                            <span class="sic-modal-subtitle" id="detFcSubtitulo">Compras Emitidas</span>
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
                            Campos del Comprobante Seleccionado
                        </h6>
                    </div>
                    <div class="row" id="detFcContenido"></div>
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
<script src="{{ asset('js/app/formato_compras.js?v=' . $version) }}"></script>
@endpush
