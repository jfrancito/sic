@extends('layouts.app')

@section('title', 'Operaciones Caja Bancos sin Provisionar')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Operaciones Caja Bancos sin Provisionar</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium hover">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Caja Bancos sin Provisionar</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="cajaBancoSinProvisionar"
     data-idopcion="{{ $idopcion }}"
     data-empresa="{{ Session::get('empresa')->NOM_EMPR ?? '' }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4 shadow-sm">
            <div class="card-body p-4">

                {{-- Encabezado y 2 botones exactos de meta --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-3 border-bottom">
                    <div>
                        <h5 class="mb-0 fw-semibold d-flex align-items-center gap-2">
                            <i class="ri-error-warning-line text-info"></i>
                            <span>Operaciones Caja Bancos sin Provisionar</span>
                            <span id="filtroBuscandoIndicador" class="badge bg-info-subtle text-info fw-medium d-none" style="font-size: 11px;">
                                <i class="ri-loader-4-line me-1"></i>Filtrando automáticamente...
                            </span>
                        </h5>
                        <small class="text-muted">
                            Registros Directos contra la Cuenta 10 (Sin Provisión en Osiris) &bull; {{ Session::get('empresa')->NOM_EMPR ?? '' }}
                        </small>
                    </div>
                    <div class="sic-toolbar">
                        <button type="button" class="sic-btn sic-btn-excel" id="btnExportarExcelSinProv">
                            <i class="ri-file-excel-2-line"></i><span>Exportar Excel</span>
                        </button>
                        <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarSinProv">
                            <i class="ri-search-line"></i><span>Filtrar</span>
                        </button>
                    </div>
                </div>

                {{-- 7 Filtros exactos en 2 filas uniformes --}}
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">
                <div class="row g-2 mb-3 align-items-end sic-filtros">
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            id="tipo_asiento_id"
                            name="tipo_asiento_id"
                            label="Tipo Asiento"
                            :options="$combo_tipo_asiento"
                            :value="$sel_tipo_asiento"
                            icon="ri-book-2-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            id="anio"
                            name="anio"
                            label="Año"
                            :options="$combo_anio"
                            :value="$sel_anio"
                            icon="ri-calendar-event-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            id="periodo_id"
                            name="periodo_id"
                            label="Periodo Contable"
                            :options="$combo_periodo"
                            :value="$sel_periodo"
                            icon="ri-calendar-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            id="dia"
                            name="dia"
                            label="Día (0 = Todos)"
                            type="number"
                            placeholder="1 - 31"
                            min="0"
                            max="31"
                            icon="ri-calendar-2-line"
                            col="12"
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            id="naturaleza"
                            name="naturaleza"
                            label="Naturaleza Operación"
                            :options="$combo_naturaleza"
                            :value="$sel_naturaleza"
                            icon="ri-arrow-up-down-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            id="cuenta"
                            name="cuenta"
                            label="Cuenta Contable (Filtro)"
                            type="text"
                            placeholder="Ej: 63, 67, 10, 46..."
                            icon="ri-hashtag"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            id="codigo_asiento"
                            name="codigo_asiento"
                            label="Código Asiento (Opcional)"
                            type="text"
                            placeholder="Ej: ASCICB0000029377"
                            icon="ri-file-code-line"
                            col="12"
                        />
                    </div>
                </div>

                {{-- Tabla Tabulator (11 columnas exactas + filas expandibles) --}}
                <div id="tblSinProvisionar" class="sic-tabulator sic-tabulator-compact"></div>

                {{-- Tarjeta de Resumen / Totales Inferiores (exacta de meta) --}}
                <div class="sic-resumen-totales-card mt-3">
                    <div class="row g-3 text-center text-md-start align-items-center">
                        <div class="col-6 col-md-3">
                            <div class="sic-resumen-lbl">Total Asientos Directos</div>
                            <div class="sic-resumen-num" style="color: #0f172a;" id="lblTotalAsientos">0</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="sic-resumen-lbl">Total Debe S/</div>
                            <div class="sic-resumen-num" style="color: #0369a1;" id="lblTotalDebe">0.00</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="sic-resumen-lbl">Total Haber S/</div>
                            <div class="sic-resumen-num" style="color: #b91c1c;" id="lblTotalHaber">0.00</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="sic-resumen-lbl">Monto Total Operaciones S/</div>
                            <div class="sic-resumen-num fw-bold" style="color: #059669;" id="lblMontoTotal">0.00</div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/caja_banco_sin_provisionar.js?v=' . $version) }}"></script>
@endpush
