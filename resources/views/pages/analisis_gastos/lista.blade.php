@extends('layouts.app')
@section('title', 'Análisis de Gastos Mensual')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Análisis de Gastos Mensual</li>
@endsection

@section('content')
    <div class="row" id="analisis_gastos" data-idopcion="{{ $idopcion }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Análisis de Gastos Mensual</h4>
                            <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                        </div>
                        <div class="sic-toolbar d-flex flex-wrap gap-2">
                            <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarAnalisisGastos">
                                <i class="ri-search-line"></i> Buscar
                            </button>
                            <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelAg">
                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                            </button>
                        </div>
                    </div>

                    <form id="formFiltroAnalisisGastos" method="POST" target="_blank"
                          action="{{ url('/descargar-archivo-analisis-gastos') }}" novalidate>
                        @csrf
                        <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                        <div class="row g-3">
                            <x-form.select
                                col="2"
                                name="anio"
                                id="anio"
                                label="Año"
                                icon="ri-calendar-line"
                                :options="$combo_anio_pc"
                                :value="''"
                                required="required"
                            />
                            <x-form.select
                                col="5"
                                name="periodo_inicio_id"
                                id="periodo_inicio_id"
                                label="Periodo Inicio"
                                icon="ri-calendar-event-line"
                                :options="$combo_periodo"
                                :value="$sel_periodo"
                                required="required"
                            />
                            <x-form.select
                                col="5"
                                name="periodo_fin_id"
                                id="periodo_fin_id"
                                label="Periodo Fin"
                                icon="ri-calendar-check-line"
                                :options="$combo_periodo"
                                :value="$sel_periodo"
                                required="required"
                            />
                        </div>

                        <div class="row g-3 mb-2">
                            <x-form.select
                                col="2"
                                name="nivel"
                                id="nivel"
                                label="Nivel"
                                icon="ri-node-tree"
                                :options="$combo_nivel_pc"
                                :value="''"
                            />
                            <x-form.select
                                col="5"
                                name="cuenta_contable_id"
                                id="cuenta_contable_id"
                                label="Cuenta Contable Inicio"
                                icon="ri-book-open-line"
                                :options="$combo_cuenta"
                                :value="''"
                                required="required"
                            />
                            <x-form.select
                                col="5"
                                name="cuenta_contable_fin_id"
                                id="cuenta_contable_fin_id"
                                label="Cuenta Contable Fin"
                                icon="ri-book-2-line"
                                :options="$combo_cuenta"
                                :value="''"
                                required="required"
                            />
                        </div>
                    </form>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-secondary small">Mostrar</span>
                            <select id="agPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100" selected>100</option>
                                <option value="500">500</option>
                                <option value="1000">1000</option>
                            </select>
                            <span class="text-secondary small">registros</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <label for="filtroAnalisisGastos" class="mb-0 text-secondary small">Buscar:</label>
                            <input type="search" id="filtroAnalisisGastos" class="form-control sic-buscador"
                                   placeholder="Buscar en la tabla...">
                        </div>
                    </div>

                    <div id="tablaAnalisisGastos" class="sic-tabulator ag-tabla-totales" data-datos="[]"></div>
                    <div id="agTableInfo" class="text-secondary small mt-2">Mostrando registros del 0 al 0 de un total de 0 registros</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/analisis_gastos.js?v=' . $version) }}"></script>
@endpush
