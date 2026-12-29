@extends('layouts.app')

@section('title', 'Registro Ventas')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Registro Ventas</h5>
        <div class="mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ session('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Registro Ventas</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="formato_ventas" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-semibold">Registro Ventas</h5>
                    <small class="text-muted fw-medium">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                </div>
                <div class="sic-toolbar">
                    <button type="button" id="btnBuscarFormatoVentas" class="sic-btn sic-btn-soft">
                        <i class="ri-search-line"></i>
                        <span>Buscar</span>
                    </button>
                    <button type="button" id="btnDescargarFormatoVentas" class="sic-btn sic-btn-excel">
                        <i class="ri-file-excel-2-line"></i>
                        <span>Descargar Excel</span>
                    </button>
                </div>
            </div>

            <div class="card-body p-4">
                <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                <div class="row g-2 mb-3 sic-filtros">
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            type="date"
                            id="startDate"
                            name="startDate"
                            label="Fecha Inicio"
                            icon="ri-calendar-line"
                            :value="$fecha_inicio"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            type="date"
                            id="endDate"
                            name="endDate"
                            label="Fecha Fin"
                            icon="ri-calendar-check-line"
                            :value="$fecha_fin"
                        />
                    </div>
                </div>

                <ul class="nav sic-tabs-pills mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabVentasEmitidas" type="button" role="tab">
                            <i class="ri-file-list-3-line me-1"></i> Lista Ventas Emitidas
                            <span class="sic-tab-count" id="contadorVentasEmitidas">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabVentasEmitidas" role="tabpanel">
                        <div id="tablaFormatoVentas"
                             class="sic-tabulator"
                             data-datos="{{ json_encode($lista, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/formato_ventas.js?v=' . $version) }}"></script>
@endpush
