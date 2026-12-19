@extends('layouts.app')

@section('title', 'Configuración Centro Costo por Trabajador - ' . trim($periodo->TXT_NOMBRE))

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Configuración Centro Costo por Trabajador — {{ trim($periodo->TXT_NOMBRE) }} ({{ $periodo->COD_ANIO }})</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><a href="{{ url('/gestion-trabajador-centro-costo/' . $idopcion) }}">Trabajadores CC</a></li>
        <li><span>{{ trim($periodo->TXT_NOMBRE) }}</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="configuraciontrabajadorcc"
    data-idopcion="{{ $idopcion }}"
    data-idperiodo="{{ $idperiodo }}"
    data-periodo-nombre="{{ trim($periodo->TXT_NOMBRE) }}_{{ $periodo->COD_ANIO }}">
    <div class="col-12">
        {{-- Bloque de Modificación Masiva de Cargos --}}
        <div class="card border-0 shadow-sm mb-4 sic-tcc-bulk-card">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-2">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-primary">tune</span>
                        <h6 class="sic-panel-title">Modificación Masiva de Cargos</h6>
                    </div>
                    <p class="sic-tcc-bulk-note mb-0 mt-1">
                        Nota: Al modificar un trabajador, se actualizará la configuración de su <strong>Cargo</strong> para todos los trabajadores de la empresa que lo compartan.
                    </p>
                </div>
                <span class="sic-summary-chip sic-summary-chip-total">
                    <i class="bi bi-check2-square"></i>
                    <span>Seleccionados:</span>
                    <strong id="cntSeleccionadosMasivo">0</strong>
                </span>
            </div>
            <div class="card-body">
                <div class="row align-items-end">
                    <x-form.select label="Centro de Costo (Distribución)" name="bulk_distribucion" id="bulk_distribucion"
                        :options="$combo_distribucion" value="" icon="ri-pie-chart-2-line" col="4" />

                    <x-form.select label="Grupo Centro Costo" name="bulk_grupo" id="bulk_grupo"
                        :options="$combo_grupo" value="" icon="ri-folders-line" col="4" />

                    <div class="col-lg-4">
                        <div class="form-group mb-4">
                            <button type="button" id="btn_bulk_update" class="sic-btn sic-btn-save sic-btn-lg w-100">
                                <i class="bi bi-pencil-square"></i> Modificar Cargos Seleccionados
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabla principal del periodo --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-primary">engineering</span>
                        <h6 class="sic-panel-title">Personal de Planilla — {{ trim($periodo->TXT_NOMBRE) }} {{ $periodo->COD_ANIO }}</h6>
                    </div>
                    <div class="sic-legend">
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-activo"></span> Planilla</span>
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-tcc-dot-liquidado"></span> Liquidado</span>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft recargarconfigperiodo">
                        <i class="bi bi-arrow-clockwise"></i> Actualizar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargarconfigperiodo">
                        <i class="bi bi-file-earmark-excel"></i> Exportar a Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <div class="row align-items-end">
                    <x-form.select label="Filtrar por Cargo" name="filter_cargo" id="filter_cargo"
                        :options="$combo_filtro_cargo" value="" icon="ri-briefcase-4-line" col="3" />

                    <x-form.select label="Filtrar por Centro Costo" name="filter_cc" id="filter_cc"
                        :options="$combo_filtro_cc" value="" icon="ri-pie-chart-2-line" col="3" />

                    <x-form.select label="Filtrar por Grupo CC" name="filter_grupocc" id="filter_grupocc"
                        :options="$combo_filtro_grupo" value="" icon="ri-folders-line" col="3" />

                    <x-form.input label="Filtrar en la tabla" name="filtroConfigTexto"
                        icon="ri-search-line" value="" placeholder="DNI, trabajador, sede…" col="3" />
                </div>

                <div id="tablaConfigTrabajadorCC" class="sic-tabulator"
                    data-planilla="{{ json_encode($datosplanilla, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/trabajador_centro_costo.js?v=' . $version) }}"></script>
@endpush
