@extends('layouts.app')

@section('title', 'Reporte Pedidos - Ventas')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Reporte Pedidos - Ventas</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium hover">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Reporte Pedidos - Ventas</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="reportePedidosVentas" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4 shadow-sm">
            <div class="card-body p-4">

                {{-- Encabezado y 2 botones exactos de meta (Consultar y Excel) --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-3 border-bottom">
                    <div>
                        <h5 class="mb-0 fw-semibold">Reporte Pedidos - Ventas</h5>
                        <small class="text-muted">Trazabilidad completa: Pedido &rarr; Orden de Venta (OV) &rarr; Orden de Salida (OS)</small>
                    </div>
                    <div class="sic-toolbar">
                        <button type="button" class="sic-btn sic-btn-excel" id="btnExcelPedidosVentas" disabled>
                            <i class="ri-file-excel-2-line"></i><span>Excel</span>
                        </button>
                        <button type="button" class="sic-btn sic-btn-primary" id="btnConsultarPedidosVentas">
                            <i class="ri-search-line"></i><span>Consultar</span>
                        </button>
                    </div>
                </div>

                {{-- 3 Filtros exactos en una fila uniforme --}}
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">
                <div class="row g-2 mb-3 align-items-end sic-filtros">
                    <div class="col-12 col-sm-6 col-md-4">
                        <x-form.select
                            id="cod_empr"
                            name="cod_empr"
                            label="Empresa"
                            :options="$combo_empresa"
                            :value="$sel_cod_empr"
                            icon="ri-building-2-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-4">
                        <x-form.input
                            id="startDate"
                            name="startDate"
                            label="Fecha Inicio"
                            type="date"
                            :value="$fecha_inicio"
                            icon="ri-calendar-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-4">
                        <x-form.input
                            id="endDate"
                            name="endDate"
                            label="Fecha Fin"
                            type="date"
                            :value="$fecha_fin"
                            icon="ri-calendar-check-line"
                            col="12"
                        />
                    </div>
                </div>

                {{-- Estado inicial exacto de meta --}}
                <div id="estadoInicialPedidosVentas" class="alert alert-light border text-center py-4 mb-0">
                    <i class="ri-calendar-2-line fs-1 text-primary d-block mb-2"></i>
                    <h6 class="fw-semibold mb-1">Seleccione los filtros de búsqueda</h6>
                    <p class="text-muted small mb-0">
                        Presione el botón <strong>"Consultar"</strong> para generar el reporte de Pedidos y Ventas.
                    </p>
                </div>

                {{-- Tabla Tabulator (3 grupos PEDIDO/OV/OS y 15 columnas exactas de meta) --}}
                <div id="contenedorTablaPedidosVentas" class="d-none">
                    <div id="tblPedidosVentas" class="sic-tabulator sic-tabulator-compact"></div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/reporte_pedidos_ventas.js?v=' . $version) }}"></script>
@endpush
