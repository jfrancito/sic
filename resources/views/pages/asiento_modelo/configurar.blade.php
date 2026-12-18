@extends('layouts.app')

@section('title', 'Configurar Asiento Modelo')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Configurar Asiento Modelo</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><a href="{{ url('/gestion-asiento-modelo/' . $idopcion) }}">Asiento Modelo</a></li>
        <li><span>Configurar</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="configurarasientomodelo"
    data-idopcion="{{ $idopcion }}"
    data-asiento-id="{{ trim($asientomodelo->id) }}"
    data-asiento-hash="{{ $hash_asiento }}"
    data-asiento-nombre="{{ trim($asientomodelo->nombre) }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">tune</span>
                    <h6 class="sic-panel-title">Configurar Asiento Modelo</h6>
                </div>

                <div class="sic-toolbar">
                    <a href="{{ url('/gestion-asiento-modelo/' . $idopcion) }}" class="sic-btn sic-btn-soft">
                        <i class="bi bi-arrow-left"></i> Volver al listado
                    </a>
                    <button type="button" class="sic-btn sic-btn-primary agregacuentacontable"
                        data-asiento-contable="{{ trim($asientomodelo->id) }}">
                        <i class="bi bi-plus-lg"></i> Agregar cuenta contable
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargardetalleasiento">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <div class="sic-summary-strip">
                    <span class="sic-summary-chip">
                        <i class="ri-file-list-3-line text-primary"></i>
                        Nombre: <strong>{{ trim($asientomodelo->nombre) }}</strong>
                    </span>
                    <span class="sic-summary-chip">
                        <i class="ri-coins-line text-primary"></i>
                        Moneda: <strong>{{ trim($asientomodelo->moneda->NOM_CATEGORIA ?? '') }}</strong>
                    </span>
                    <span class="sic-summary-chip">
                        <i class="ri-exchange-funds-line text-primary"></i>
                        Tipo de asiento: <strong>{{ trim($asientomodelo->tipoasiento->NOM_CATEGORIA ?? '') }}</strong>
                    </span>
                    <span class="sic-summary-chip">
                        <i class="ri-calendar-event-line text-primary"></i>
                        Año: <strong>{{ $asientomodelo->anio }}</strong>
                    </span>
                </div>

                <div class="row align-items-end">
                    <x-form.input label="Filtrar en el detalle" name="filtroAsientoDetalle" icon="ri-search-line"
                        value="" placeholder="Buscar por cuenta contable o nombre…" col="5" />
                </div>

                <div id="tablaAsientoModeloDetalle" class="sic-tabulator"
                    data-detalles="{{ json_encode($listaasientomodelodetalle, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal (agregar / modificar cuenta contable del detalle) --}}
<div class="modal fade sic-modal" id="modalAsientoModeloDetalle" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content" id="modalAsientoModeloDetalleContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/asiento_modelo.js?v=' . $version) }}"></script>
@endpush
