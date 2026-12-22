@extends('layouts.app')

@section('title', 'Catálogo Depreciación Activos Fijos')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Catálogo Depreciación Activos Fijos</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Activos Fijos</span></li>
        <li><span>Catálogo Activos Fijos</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="catalogoActivosFijos" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">menu_book</span>
                    <h6 class="sic-panel-title">Catálogo Depreciación por Mes</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft" id="btnCargarCatalogoAF">
                        <i class="bi bi-search"></i> Cargar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelCatalogoAF">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">

                <div class="row align-items-end">
                    <x-form.select label="Año" name="anio" id="anioCatalogoAF"
                        :options="$combo_anios" :value="$anio"
                        icon="ri-calendar-event-line" col="3" />

                    <x-form.input label="Filtrar en la tabla" name="filtroCatalogoAF"
                        icon="ri-search-line" value=""
                        placeholder="Buscar por código PLE o nombre de activo…" col="5" />
                </div>

                <div id="tablaCatalogoAF" class="sic-tabulator"
                    data-datos="{{ json_encode($catalogo, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/catalogo_activos.js?v=' . $version) }}"></script>
@endpush
