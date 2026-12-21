@extends('layouts.app')
@section('title', 'Reporte Integridad Venta')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Reporte Integridad Venta</li>
@endsection

@section('content')
    <div class="row" id="reporte_integridad_ventas" data-idopcion="{{ $idopcion }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Reporte Integridad Venta</h4>
                            <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                        </div>
                        <div class="sic-toolbar d-flex flex-wrap gap-2">
                            <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarIntegridadVentas">
                                <i class="ri-search-line"></i> Buscar
                            </button>
                            <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelIv">
                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                            </button>
                        </div>
                    </div>

                    <form id="formFiltroIntegridadVentas" method="POST" target="_blank"
                          action="{{ url('/descargar-archivo-reporte-integridad-ventas') }}" novalidate>
                        @csrf
                        <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                        <div class="row g-3 mb-2">
                            <x-form.input
                                col="2"
                                type="date"
                                name="startDate"
                                label="Fecha Inicio"
                                icon="ri-calendar-line"
                                :value="$fecha_inicio"
                                required="required"
                            />
                            <x-form.input
                                col="2"
                                type="date"
                                name="endDate"
                                label="Fecha Fin"
                                icon="ri-calendar-check-line"
                                :value="$fecha_fin"
                                required="required"
                            />
                        </div>
                    </form>

                    <div class="sic-asiento-filters d-flex flex-wrap align-items-center gap-2 mb-3 pb-3 border-bottom" role="group" aria-label="Filtro de asientos">
                        <button type="button" class="sic-asiento-pill active" data-asiento="todos">
                            <span class="sic-asiento-dot sic-dot-todos"></span>
                            <span>Todos</span>
                            <span class="sic-asiento-count" id="ivCountTodos">0</span>
                        </button>
                        <button type="button" class="sic-asiento-pill" data-asiento="con">
                            <span class="sic-asiento-dot sic-dot-con"></span>
                            <span>Con Asientos</span>
                            <span class="sic-asiento-count" id="ivCountConAsiento">0</span>
                        </button>
                        <button type="button" class="sic-asiento-pill" data-asiento="sin">
                            <span class="sic-asiento-dot sic-dot-sin"></span>
                            <span>Sin Asientos</span>
                            <span class="sic-asiento-count" id="ivCountSinAsiento">0</span>
                        </button>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-secondary small">Mostrar</span>
                            <select id="ivPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100" selected>100</option>
                                <option value="500">500</option>
                                <option value="1000">1000</option>
                            </select>
                            <span class="text-secondary small">registros</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <label for="filtroIntegridadVentas" class="mb-0 text-secondary small">Buscar:</label>
                            <input type="search" id="filtroIntegridadVentas" class="form-control sic-buscador"
                                   placeholder="Buscar en la tabla...">
                        </div>
                    </div>

                    <div id="tablaIntegridadVentas" class="sic-tabulator" data-datos="[]"></div>
                    <div id="ivTableInfo" class="text-secondary small mt-2">Mostrando registros del 0 al 0 de un total de 0 registros</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/reporte_integridad_ventas.js?v=' . $version) }}"></script>
@endpush
