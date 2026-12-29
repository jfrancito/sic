@extends('layouts.app')

@section('title', 'Estado de Operaciones Compras')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Estado de Operaciones Compras</h5>
        <div class="mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ session('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Listado de Compras</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="listado_compras" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-semibold">Estado de Operaciones Compras</h5>
                    <small class="text-muted fw-medium">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                </div>
                <div class="sic-toolbar">
                    <button type="button" id="btnBuscarCompras" class="sic-btn sic-btn-soft">
                        <i class="ri-search-line"></i>
                        <span>Buscar Compras</span>
                    </button>
                </div>
            </div>

            <div class="card-body p-4">
                <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">
                <input type="hidden" id="operacion" name="operacion" value="modificar">

                <div class="row g-2 mb-3 sic-filtros">
                    <div class="col-12 col-sm-6 col-md-4">
                        <x-form.select
                            col="12"
                            id="anio"
                            name="anio"
                            label="Año"
                            icon="ri-calendar-line"
                            :options="$combo_anio_pc"
                            :value="$anio_defecto"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-4">
                        <x-form.select
                            col="12"
                            id="periodo_id"
                            name="periodo_id"
                            label="Periodo"
                            icon="ri-calendar-event-line"
                            :options="$combo_periodo"
                            :value="$periodo_defecto"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-4">
                        <x-form.input
                            col="12"
                            id="serie"
                            name="serie"
                            label="Número Documento"
                            icon="ri-hashtag"
                            placeholder="F000-00000000"
                        />
                    </div>
                </div>

                <div id="tablaListadoCompras"
                     class="sic-tabulator"
                     data-datos="{{ json_encode($lista, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}">
                </div>
            </div>
        </div>

        @include('pages.registro_diario.partials.panel_asiento')
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/listado_compras.js?v=' . $version) }}"></script>
@endpush
