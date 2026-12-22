@extends('layouts.app')

@section('title', 'Almacén de Activos Fijos Transferidos')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Almacén de Activos Fijos Transferidos</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
            <span class="text-muted small">Listado de productos transferidos al módulo</span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Activos Fijos</span></li>
        <li><span>Activos Transferidos</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="almacenActivosFijos" data-idopcion="{{ $idopcion }}" data-modo="transferidos">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">move_to_inbox</span>
                    <h6 class="sic-panel-title">Lista de Productos del Almacén de Activos Fijos Transferidos</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelAlmacenAF">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">

                @if(Session::has('mensaje'))
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>{{ Session::get('mensaje') }}</span>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                    @php Session::forget('mensaje'); @endphp
                @endif

                <div class="row align-items-end">
                    <x-form.input label="Fecha Desde" name="af_fecha_inicio" id="af_fecha_inicio" type="date"
                        icon="ri-calendar-line" value="" col="3" />
                    <x-form.input label="Fecha Hasta" name="af_fecha_fin" id="af_fecha_fin" type="date"
                        icon="ri-calendar-check-line" value="" col="3" />
                    <x-form.input label="Buscar en cualquier columna" name="af_buscar" id="af_buscar"
                        icon="ri-search-line" value="" placeholder="Item PLE, producto, recibe, documento, proveedor…" col="6" />
                </div>

                <ul class="nav sic-tabs-pills mb-4" id="tabsAlmacenAF" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-btn-af-activos" data-bs-toggle="tab"
                            data-bs-target="#tab-af-activos" type="button" role="tab">
                            <i class="bi bi-box-seam"></i>
                            <span>Activos Fijos</span>
                            <span class="sic-tab-count">{{ count($productos) }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-btn-af-obras" data-bs-toggle="tab"
                            data-bs-target="#tab-af-obras" type="button" role="tab">
                            <i class="bi bi-buildings"></i>
                            <span>Obras</span>
                            <span class="sic-tab-count">{{ count($obras) }}</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-af-activos" role="tabpanel">
                        <div id="tablaTransferidosActivos" class="sic-tabulator"
                            data-datos="{{ json_encode($productos, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-af-obras" role="tabpanel">
                        <div id="tablaTransferidosObras" class="sic-tabulator"
                            data-datos="{{ json_encode($obras, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/almacen_activos.js?v=' . $version) }}"></script>
@endpush
