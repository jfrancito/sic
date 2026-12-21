@extends('layouts.app')

@section('title', 'Categoría Servicio Contabilidad')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Gestión Categoría Servicio Contabilidad</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Categoría Servicio Contabilidad</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="categoriaserviciocontabilidad" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-primary">category</span>
                        <h6 class="sic-panel-title">Categoría Servicio Contabilidad</h6>
                    </div>
                    <div class="sic-legend">
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-activo"></span> Activo</span>
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-inactivo"></span> Inactivo</span>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft buscarcategoriaservicio">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-primary agregarcategoriaservicio">
                        <i class="bi bi-plus-lg"></i> Agregar categoría
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargarcategoriaservicio">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <div class="row align-items-end">
                    <x-form.input label="Filtrar en la tabla" name="filtroCategoriaServicio" icon="ri-search-line"
                        value="" placeholder="Buscar por nombre de categoría o usuario…" col="5" />
                </div>

                <div id="tablaCategoriaServicioContabilidad" class="sic-tabulator"
                    data-categorias="{{ json_encode($listacategoria, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal (alta / modificación): contenido cargado por AJAX --}}
<div class="modal fade sic-modal" id="modalCategoriaServicioContabilidad" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content" id="modalCategoriaServicioContabilidadContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/categoria_servicio_contabilidad.js?v=' . $version) }}"></script>
@endpush
