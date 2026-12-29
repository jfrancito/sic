@extends('layouts.app')

@section('title', 'Validación de Liquidaciones de Compra')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Validación de Liquidaciones de Compra</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Validación de Liquidaciones</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="validacion_liquidaciones" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-semibold">Validación de Liquidaciones de Compra y Generación de Asientos</h5>
                    <small class="text-muted fw-medium">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                </div>
                <div class="sic-toolbar">
                    <button type="button" id="btnLimpiarVL" class="sic-btn sic-btn-soft">
                        <i class="ri-delete-bin-line"></i>
                        <span>Limpiar</span>
                    </button>
                    <button type="button" id="btnExcelVL" class="sic-btn sic-btn-excel">
                        <i class="ri-file-excel-2-line"></i>
                        <span>Exportar Excel</span>
                    </button>
                    <button type="button" id="btnBuscarVL" class="sic-btn sic-btn-primary">
                        <i class="ri-search-line"></i>
                        <span>Validar Liquidaciones</span>
                    </button>
                </div>
            </div>

            <div class="card-body p-4">
                <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                {{-- 4 Filtros exactos en grilla uniforme de 4 columnas --}}
                <div class="row g-2 mb-3 sic-filtros">
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" type="date" id="fecha_inicio" name="fecha_inicio" label="Fecha Inicio" icon="ri-calendar-line" :value="$fecha_inicio" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" type="date" id="fecha_fin" name="fecha_fin" label="Fecha Fin" icon="ri-calendar-check-line" :value="$fecha_fin" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select col="12" id="tipo_liquidacion" name="tipo_liquidacion" label="Tipo de Liquidación" icon="ri-file-list-3-line" :options="$combo_tipo_liquidacion" :value="$sel_tipo_liquidacion" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select col="12" id="estado_validacion" name="estado_validacion" label="Estado de Validación" icon="ri-shield-check-line" :options="$combo_estado_validacion" :value="$sel_estado_validacion" />
                    </div>
                </div>

                {{-- 5 Tarjetas KPI con gradientes exactos de meta --}}
                <div id="kpiValidacionLiq" class="row g-3 mb-3 d-none"></div>

                {{-- Barra de herramientas masiva (exacta de meta) --}}
                <div id="barraMasivaVL" class="d-flex justify-content-end align-items-center flex-wrap gap-2 mb-3 d-none">
                    <button type="button" id="btnGenerarFaltantesMasivo" class="sic-btn sic-btn-save d-none">
                        <i class="ri-flashlight-line"></i>
                        <span id="txtGenerarFaltantesMasivo">Generar Asientos Faltantes (0)</span>
                    </button>
                    <button type="button" id="btnDepurarDuplicadosMasivo" class="sic-btn sic-btn-danger d-none">
                        <i class="ri-brush-line"></i>
                        <span id="txtDepurarDuplicadosMasivo">Depurar Duplicados (0)</span>
                    </button>
                    <button type="button" id="btnRegenerarTodoMasivo" class="sic-btn sic-btn-warning">
                        <i class="ri-refresh-line"></i>
                        <span>Regenerar Todo el Período</span>
                    </button>
                </div>

                {{-- Tabla Tabulator principal (13 columnas exactas de meta) --}}
                <div id="tablaValidacionLiquidaciones" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detalle de Asientos de la Liquidación --}}
<div class="modal fade sic-modal" id="modalDetalleAsientosLiq" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" id="modalDetalleAsientosLiqContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/validacion_liquidaciones.js?v=' . $version) }}"></script>
@endpush
