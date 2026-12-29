@extends('layouts.app')

@section('title', 'Libros Contables')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Libros Contables</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Libros Contables</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="librosContablesPage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">menu_book</span>
                    <h6 class="sic-panel-title">Consulta de Libros Contables y Asientos</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarLC">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelLC">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Asientos
                    </button>
                    <button type="button" class="sic-btn sic-btn-soft" id="btnExcelDetalleLC">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Exportar Detalle
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="sic-form-section mb-4">
                    <div class="row align-items-end">
                        <x-form.select label="Año" name="anio" id="lc_anio"
                            :options="$combo_anio_pc" :value="$anio" icon="ri-calendar-line" col="2" />
                        <x-form.select label="Periodo" name="periodo_id" id="lc_periodo_id"
                            :options="$combo_periodo" value="" icon="ri-calendar-event-line" col="3" />
                        <x-form.select label="Libro / Tipo Asiento" name="tipo_asiento_id" id="lc_tipo_asiento"
                            :options="$combo_tipo_asiento" value="" icon="ri-book-2-line" col="3" />
                        <x-form.select label="Tipo Comprobante" name="tipo_documento" id="lc_tipo_documento"
                            :options="$combo_tipo_documento" value="" icon="ri-file-list-line" col="4" />
                    </div>
                    <div class="row align-items-end">
                        <x-form.input label="Día" name="dia" id="lc_dia" type="number" value="" placeholder="1-31" icon="ri-calendar-2-line" col="2" />
                        <x-form.input label="N° Comprobante" name="numero_comprobante" id="lc_numero_comprobante" value="" placeholder="Ej: F001-000123" icon="ri-hashtag" col="3" />
                        <x-form.input label="Cód. Doc / Ref." name="codigo_documento" id="lc_codigo_documento" value="" placeholder="TXT_REFERENCIA" icon="ri-link" col="3" />
                        <x-form.input label="Cuenta Contable" name="cuenta" id="lc_cuenta" value="" placeholder="Ej: 4212" icon="ri-bar-chart-line" col="2" />
                        <x-form.input label="Cód. Asiento" name="codigo_asiento" id="lc_codigo_asiento" value="" placeholder="AST..." icon="ri-key-line" col="2" />
                    </div>
                </div>

                <h6 class="fw-bold text-primary mb-2"><i class="bi bi-table me-1"></i>Asientos Contables (clic en una fila para ver sus movimientos)</h6>
                <div id="tablaLibrosAsientos" class="sic-tabulator mb-4"></div>

                <h6 class="fw-bold text-primary mb-2" id="tituloDetalleLC"><i class="bi bi-list-columns-reverse me-1"></i>Detalle de Movimientos del Asiento Seleccionado</h6>
                <div id="tablaLibrosDetalle" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script src="{{ asset('js/app/libros_contables.js?v=' . $version) }}"></script>
@endpush
