@extends('layouts.app')

@section('title', 'Asiento Modelo')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Gestión Asiento Modelo</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Asiento Modelo</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="asientomodelo"
    data-idopcion="{{ $idopcion }}"
    data-abrir-nuevo="{{ $abrir_nuevo }}"
    data-editar-hash="{{ $editar_hash }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-primary">receipt_long</span>
                        <h6 class="sic-panel-title">Asiento Modelo</h6>
                    </div>
                    <div class="sic-legend">
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-activo"></span> Activo</span>
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-inactivo"></span> Inactivo</span>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft buscarasientomodelo">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-primary agregarasientomodelo">
                        <i class="bi bi-plus-lg"></i> Crear Asiento Modelo
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargarasientomodelo">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <div class="row align-items-end">
                    <x-form.select label="Año" name="anio" id="anio"
                        :options="$combo_anio_pc" :value="$anio"
                        icon="ri-calendar-event-line" col="3" />

                    <x-form.select label="Tipo Operación" name="tipo_asiento_id" id="tipo_asiento_id"
                        :options="$combo_tipo_asiento" :value="$sel_tipo_asiento"
                        icon="ri-exchange-funds-line" col="5" />

                    <x-form.input label="Filtrar en la tabla" name="filtroAsientoModelo" icon="ri-search-line"
                        value="" placeholder="Buscar por descripción, moneda o tipo…" col="4" />
                </div>

                <div id="tablaAsientoModelo" class="sic-tabulator"
                    data-asientos="{{ json_encode($listamodeloasiento, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal (crear / modificar cabecera de Asiento Modelo): contenido cargado por AJAX --}}
<div class="modal fade sic-modal" id="modalAsientoModelo" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content" id="modalAsientoModeloContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/asiento_modelo.js?v=' . $version) }}"></script>
@endpush
