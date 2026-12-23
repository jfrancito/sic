@extends('layouts.app')
@section('title', 'Libros Electrónicos - PLE')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Libros Electrónicos - PLE</li>
@endsection

@section('content')
    <div class="row" id="archivo_ple" data-idopcion="{{ $idopcion }}" data-ruc="{{ $ruc_empresa ?? '' }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Libros Electrónicos - PLE</h4>
                            <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                        </div>
                        <div class="sic-toolbar d-flex flex-wrap gap-2">
                            <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarPle">
                                <i class="ri-search-line"></i> Buscar PLE
                            </button>
                            <button type="button" class="sic-btn sic-btn-soft" id="btnDescargarTxt">
                                <i class="ri-file-text-line"></i> Descargar TXT
                            </button>
                            <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcel">
                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                            </button>
                        </div>
                    </div>

                    <form id="formFiltroPle" method="POST" target="_blank" action="{{ url('/descargar-archivo-ple') }}" novalidate>
                        @csrf
                        <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">
                        <input type="hidden" id="documento" name="documento" value="TODOS">
                        <input type="hidden" id="data_archivo" name="data_archivo" value="ple">

                        <div class="row g-3 mb-4">
                            <x-form.select
                                col="3"
                                name="anio"
                                id="anio"
                                label="Año"
                                icon="ri-calendar-line"
                                :options="$combo_anio_pc"
                                :value="''"
                                required
                            />
                            <x-form.select
                                col="3"
                                name="periodo_inicio_id"
                                id="periodo_inicio_id"
                                label="Periodo Inicio"
                                icon="ri-calendar-event-line"
                                :options="$combo_periodo"
                                :value="$sel_periodo"
                                required
                            />
                            <x-form.select
                                col="3"
                                name="periodo_fin_id"
                                id="periodo_fin_id"
                                label="Periodo Fin"
                                icon="ri-calendar-check-line"
                                :options="$combo_periodo"
                                :value="$sel_periodo"
                                required
                            />
                            <x-form.select
                                col="3"
                                name="tipo_asiento_id"
                                id="tipo_asiento_id"
                                label="Libro Contable"
                                icon="ri-book-2-line"
                                :options="$combo_tipo_asiento"
                                :value="$sel_tipo_asiento"
                                required
                            />
                        </div>
                    </form>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-secondary small">Mostrar</span>
                            <select id="plePageSize" class="form-select form-select-sm w-auto">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100" selected>100</option>
                                <option value="500">500</option>
                                <option value="1000">1000</option>
                            </select>
                            <span class="text-secondary small">registros</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <label for="filtroArchivoPle" class="mb-0 text-secondary small">Buscar:</label>
                            <input type="search" id="filtroArchivoPle" class="form-control sic-buscador"
                                placeholder="Buscar en la tabla...">
                        </div>
                    </div>

                    <div id="tablaArchivoPle" class="sic-tabulator" data-datos="[]"></div>
                    <div id="pleTableInfo" class="text-secondary small mt-2">Mostrando registros del 0 al 0 de un total de 0 registros</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/archivo_ple.js?v=' . $version) }}"></script>
@endpush
