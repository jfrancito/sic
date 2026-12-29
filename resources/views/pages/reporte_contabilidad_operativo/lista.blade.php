@extends('layouts.app')
@section('title', 'Reportes Validaciones Contabilidad Operativo')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Reportes Validaciones Contabilidad Operativo</li>
@endsection

@section('content')
    <div class="row" id="reporte_contabilidad_operativo" data-idopcion="{{ $idopcion }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Reportes Validaciones Contabilidad Operativo</h4>
                            <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                        </div>
                        <div class="sic-toolbar d-flex flex-wrap gap-2">
                            <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarOperativo">
                                <i class="ri-search-line"></i> Buscar
                            </button>
                            <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelOperativo">
                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                            </button>
                        </div>
                    </div>

                    <form id="formFiltroOperativo" method="POST" target="_blank"
                          action="{{ url('/descargar-archivo-reportes-contabilidad-operativo') }}" novalidate>
                        @csrf
                        <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                        <div class="row g-3 mb-2">
                            <x-form.select
                                col="3"
                                name="anio"
                                id="anio"
                                label="Año"
                                icon="ri-calendar-line"
                                :options="$combo_anio_pc"
                                :value="''"
                                required="required"
                            />
                            <x-form.select
                                col="3"
                                name="periodo_inicio_id"
                                id="periodo_inicio_id"
                                label="Periodo Inicio"
                                icon="ri-calendar-event-line"
                                :options="$combo_periodo"
                                :value="$sel_periodo"
                                required="required"
                            />
                            <x-form.select
                                col="3"
                                name="periodo_fin_id"
                                id="periodo_fin_id"
                                label="Periodo Fin"
                                icon="ri-calendar-check-line"
                                :options="$combo_periodo"
                                :value="$sel_periodo"
                                required="required"
                            />
                            <x-form.select
                                col="3"
                                name="reporte_id"
                                id="reporte_id"
                                label="Tipo Reporte"
                                icon="ri-file-chart-line"
                                :options="$combo_reporte"
                                :value="$sel_reporte"
                                required="required"
                            />
                        </div>
                    </form>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-secondary small">Mostrar</span>
                            <select id="rcoPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100" selected>100</option>
                                <option value="500">500</option>
                                <option value="1000">1000</option>
                            </select>
                            <span class="text-secondary small">registros</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <label for="filtroOperativo" class="mb-0 text-secondary small">Buscar:</label>
                            <input type="search" id="filtroOperativo" class="form-control sic-buscador"
                                   placeholder="Buscar en la tabla...">
                        </div>
                    </div>

                    <div id="tablaOperativo" class="sic-tabulator" data-datos="[]"></div>
                    <div id="rcoTableInfo" class="text-secondary small mt-2">Mostrando registros del 0 al 0 de un total de 0 registros</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/reporte_contabilidad_operativo.js?v=' . $version) }}"></script>
@endpush
