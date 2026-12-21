@extends('layouts.app')

@section('title', 'Distribución 90')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Distribución 90 - Servicios Prorrateados vs Procesos</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Distribución 90</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="distribucion90" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_tree</span>
                    <div>
                        <h6 class="sic-panel-title mb-0">Distribución 90 - Servicios Prorrateados vs Procesos</h6>
                        <small class="text-muted">Resumen de Elementos del Costo (MP, MO, CIF) y Distribución de Servicios por Proceso</small>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary btn-buscar-d90">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel btn-exportar-d90">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel (.xlsx)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formDistribucion90" action="{{ url('/descargar-distribucion-90-excel') }}" novalidate>
                    @csrf
                    <input type="hidden" name="cod_centro" id="cod_centro" value="TOD">
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row align-items-end">
                        <x-form.input
                            label="Fecha Inicio (*)"
                            name="fechainicio"
                            type="date"
                            icon="ri-calendar-event-line"
                            :value="$fechainicio"
                            col="3"
                            required="required" />

                        <x-form.input
                            label="Fecha Fin (*)"
                            name="fechafin"
                            type="date"
                            icon="ri-calendar-check-line"
                            :value="$fechafin"
                            col="3"
                            required="required" />

                        <x-form.input
                            label="Filtrar servicio prorrateado"
                            name="filtro_d90"
                            type="text"
                            icon="ri-search-line"
                            value=""
                            placeholder="Buscar servicio en la tabla de Distribución CIF…"
                            col="6" />
                    </div>
                </form>

                <div id="d90AvisoVacio" class="sic-cp-empty d-none mb-3">
                    <i class="bi bi-exclamation-triangle"></i>
                    <span id="d90AvisoTexto">No se encontraron registros para el rango de fechas y centro seleccionados.</span>
                </div>

                {{-- Tabla 1: Resumen de Elementos del Costo por Proceso y Centro --}}
                <div class="sic-cp-card mb-4" id="d90CardElementos">
                    <div class="sic-cp-card-head justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-grid-3x3-gap-fill"></i>
                            <span>1. RESUMEN DE ELEMENTOS DEL COSTO POR PROCESO Y CENTRO</span>
                        </div>
                        <span class="sic-d90-pill-legend">MP: Materia Prima &nbsp;|&nbsp; MO: Mano de Obra &nbsp;|&nbsp; CIF: Servicios Asociados</span>
                    </div>
                    <div class="p-2">
                        <div id="tablaElementosCosto" class="sic-tabulator"></div>
                    </div>
                </div>

                {{-- Tabla 2: Distribución 90 - Servicios Prorrateados vs Procesos (Detalle CIF) --}}
                <div class="sic-cp-card" id="d90CardServicios">
                    <div class="sic-cp-card-head">
                        <i class="bi bi-list-columns-reverse"></i>
                        <span>2. DISTRIBUCIÓN 90 - SERVICIOS PRORRATEADOS VS PROCESOS (DETALLE CIF)</span>
                    </div>
                    <div class="p-2">
                        <div id="tablaDistribucionServicios" class="sic-tabulator"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/distribucion_90.js?v=' . $version) }}"></script>
@endpush
