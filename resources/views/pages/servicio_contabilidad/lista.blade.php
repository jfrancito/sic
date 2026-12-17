@extends('layouts.app')

@section('title', 'Servicio Contabilidad')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Gestión Servicio Contabilidad</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Servicio Contabilidad</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="serviciocontabilidad" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-primary">design_services</span>
                        <h6 class="sic-panel-title">Servicios de Contabilidad</h6>
                    </div>
                    <div class="sic-legend">
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-activo"></span> Activo</span>
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-inactivo"></span> Desactivado</span>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft buscarservicio">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-primary agregarservicio">
                        <i class="bi bi-plus-lg"></i> Agregar servicio
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargarservicio">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <div class="row align-items-end">
                    <x-form.select label="Categoría de Servicio" name="categoria" id="categoria"
                        :options="$combo_categoria" :value="$categoria_id" icon="ri-folder-2-line" col="5" />
                    <x-form.input label="Filtrar en la tabla" name="filtroServicioContabilidad" icon="ri-search-line"
                        value="" placeholder="Buscar por servicio, categoría o usuario…" col="5" />
                </div>

                <div id="tablaServicioContabilidad" class="sic-tabulator"
                    data-servicios="{{ json_encode($listaservicio, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal (alta / modificación): contenido cargado por AJAX --}}
<div class="modal fade sic-modal" id="modalServicioContabilidad" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content" id="modalServicioContabilidadContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/servicio_contabilidad.js?v=' . $version) }}"></script>
@endpush
