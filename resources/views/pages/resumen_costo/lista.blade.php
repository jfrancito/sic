@extends('layouts.app')

@section('title', $titulo)

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">{{ $titulo }}</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
            <span class="badge bg-secondary bg-opacity-10 text-secondary fw-semibold px-2 py-1">
                <i class="ri-price-tag-3-line me-1"></i>Tipo: {{ $tipo }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>{{ $titulo }}</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="resumencosto" data-idopcion="{{ $idopcion }}" data-tipo="{{ $tipo }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">calculate</span>
                    <h6 class="sic-panel-title">{{ $titulo }}</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary btn-mostrar-rc">
                        <i class="bi bi-search"></i> Mostrar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel btn-descargar-rc">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Costos (.xlsx)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form id="formResumenCosto" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">
                    <input type="hidden" name="tipo" id="tipo_reporte" value="{{ $tipo }}">

                    <div class="row align-items-end">
                        <x-form.input
                            label="Fecha Inicio (*)"
                            name="fechainicio"
                            type="date"
                            icon="ri-calendar-event-line"
                            :value="$fecha_inicio"
                            col="4"
                            required="required" />

                        <x-form.input
                            label="Fecha Fin (*)"
                            name="fechafin"
                            type="date"
                            icon="ri-calendar-check-line"
                            :value="$fecha_fin"
                            col="4"
                            required="required" />

                        <x-form.select
                            label="Centro (*)"
                            name="cod_centro"
                            id="cod_centro"
                            icon="ri-map-pin-2-line"
                            :options="$combo_centro"
                            :value="$combo_cen_sel"
                            col="4"
                            required="required" />
                    </div>
                </form>

                @if ($tipo === 'EC')
                    {{-- 4 Pestañas premium para Ecuación Costo de Venta (100% paridad con ecuacionCostoVenta.blade.php) --}}
                    <ul class="nav sic-tabs-pills flex-wrap" id="tabsEcuacionCosto" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabEcEcuacion" type="button" role="tab">
                                <i class="ri-scales-3-line me-1"></i> Ecuación de Costo
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabEcResumenArroz" type="button" role="tab">
                                <i class="ri-file-list-3-line me-1"></i> Resumen Costo Arroz
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabEcCostoVenta" type="button" role="tab">
                                <i class="ri-money-dollar-circle-line me-1"></i> Costo de Venta
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabEcProcesos" type="button" role="tab">
                                <i class="ri-stack-line me-1"></i> Detalle por Proceso
                                <span class="sic-tab-count" id="cntEcProcesos">0</span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tabEcEcuacion" role="tabpanel">
                            <div id="tablaEcEcuacion" class="sic-tabulator"></div>
                        </div>

                        <div class="tab-pane fade" id="tabEcResumenArroz" role="tabpanel">
                            <div id="tablaEcResumenArroz" class="sic-tabulator"></div>
                        </div>

                        <div class="tab-pane fade" id="tabEcCostoVenta" role="tabpanel">
                            <div id="tablaEcCostoVenta" class="sic-tabulator"></div>
                        </div>

                        <div class="tab-pane fade" id="tabEcProcesos" role="tabpanel">
                            <div class="row mb-3">
                                <x-form.input
                                    label="Filtrar proceso"
                                    name="filtro_proceso_ec"
                                    type="text"
                                    icon="ri-search-line"
                                    value=""
                                    placeholder="Escriba el nombre del proceso (ej. PILADO, EMBOLSADO, COMPACTADO…)"
                                    col="6" />
                            </div>
                            <div id="contenedorEcProcesosVacio" class="sic-cp-empty">
                                <i class="ri-search-eye-line"></i>
                                <span>Presione <strong>Mostrar</strong> para cargar las ecuaciones de costo de los 14 procesos.</span>
                            </div>
                            <div id="contenedorEcProcesos"></div>
                        </div>
                    </div>
                @elseif ($tipo === 'RC')
                    <div id="tablaResumenCosto" class="sic-tabulator"></div>
                @else
                    <div class="row mb-3">
                        <x-form.input
                            label="Filtrar comparación de costos"
                            name="filtro_comparacion_cc"
                            type="text"
                            icon="ri-search-line"
                            value=""
                            placeholder="Buscar por periodo, sede, proceso o producto…"
                            col="6" />
                    </div>
                    <div id="tablaComparacionCostos" class="sic-tabulator"></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/resumen_costo.js?v=' . $version) }}"></script>
@endpush
