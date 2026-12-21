@extends('layouts.app')
@section('title', 'Reporte DIV Saldos')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Reporte DIV Saldos</li>
@endsection

@section('content')
    <div class="row" id="reporte_div_saldos" data-idopcion="{{ $idopcion }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Reporte DIV Saldos</h4>
                            <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                        </div>
                        <div class="sic-toolbar d-flex flex-wrap gap-2">
                            <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarDivSaldos">
                                <i class="ri-search-line"></i> Buscar
                            </button>
                            <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelDivSaldos">
                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                            </button>
                        </div>
                    </div>

                    <form id="formFiltroDivSaldos" method="POST" target="_blank"
                          action="{{ url('/descargar-archivo-reporte-div-saldos') }}" novalidate>
                        @csrf
                        <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                        <div class="row g-3 align-items-center mb-2">
                            <x-form.input
                                col="4"
                                type="date"
                                name="endDate"
                                label="Fecha Corte"
                                icon="ri-calendar-check-line"
                                :value="$fecha_fin"
                                required="required"
                            />
                            <div class="col-lg-4">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary d-block mb-2">Tipo Reporte</label>
                                    <div class="d-flex gap-4 pt-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="opcion" id="opcionCobrado" value="B">
                                            <label class="form-check-label text-secondary" for="opcionCobrado">Cobrado</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="opcion" id="opcionXCobrar" value="A" checked>
                                            <label class="form-check-label text-secondary" for="opcionXCobrar">X Cobrar</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-secondary small">Mostrar</span>
                            <select id="rdsPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100" selected>100</option>
                                <option value="500">500</option>
                                <option value="1000">1000</option>
                            </select>
                            <span class="text-secondary small">registros</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <label for="filtroDivSaldos" class="mb-0 text-secondary small">Buscar:</label>
                            <input type="search" id="filtroDivSaldos" class="form-control sic-buscador"
                                   placeholder="Buscar en la tabla...">
                        </div>
                    </div>

                    <div id="tablaDivSaldos" class="sic-tabulator" data-datos="[]"></div>
                    <div id="rdsTableInfo" class="text-secondary small mt-2">Mostrando registros del 0 al 0 de un total de 0 registros</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/reporte_div_saldos.js?v=' . $version) }}"></script>
@endpush
