@extends('layouts.app')
@section('title', 'Reporte Pagos Ventas Referencias')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Reporte Pagos Ventas Referencias</li>
@endsection

@section('content')
    <div class="row" id="reporte_pagos_ventas_referencias" data-idopcion="{{ $idopcion }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Reporte Pagos Ventas Referencias</h4>
                            <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                        </div>
                        <div class="sic-toolbar d-flex flex-wrap gap-2">
                            <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarPagosRef">
                                <i class="ri-search-line"></i> Buscar
                            </button>
                            <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelPagosRef">
                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                            </button>
                        </div>
                    </div>

                    <form id="formFiltroPagosRef" method="POST" target="_blank"
                          action="{{ url('/descargar-pagos-ventas-referencias-excel') }}" novalidate>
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

                    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                        <div class="d-flex flex-column align-items-start gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="text-secondary small">Mostrar</span>
                                <select id="rpvrPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="100" selected>100</option>
                                    <option value="500">500</option>
                                    <option value="1000">1000</option>
                                </select>
                                <span class="text-secondary small">registros</span>
                            </div>
                            <div class="sic-export-group" role="group" aria-label="Exportar tabla">
                                <button type="button" class="sic-export-btn" id="btnRpvrCopy">Copy</button>
                                <button type="button" class="sic-export-btn" id="btnRpvrCsv">CSV</button>
                                <button type="button" class="sic-export-btn" id="btnRpvrExcel">Excel</button>
                                <button type="button" class="sic-export-btn" id="btnRpvrPdf">PDF</button>
                                <button type="button" class="sic-export-btn" id="btnRpvrPrint">Print</button>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <label for="filtroPagosRef" class="mb-0 text-secondary small">Buscar:</label>
                            <input type="search" id="filtroPagosRef" class="form-control sic-buscador"
                                   placeholder="Buscar en la tabla...">
                        </div>
                    </div>

                    <div id="tablaPagosRef" class="sic-tabulator" data-datos="[]"></div>
                    <div id="rpvrTableInfo" class="text-secondary small mt-2">Mostrando registros del 0 al 0 de un total de 0 registros</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script src="{{ asset('js/app/reporte_pagos_ventas_referencias.js?v=' . $version) }}"></script>
@endpush
