@extends('layouts.app')

@section('title', 'Registro Diario')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Asientos Contables</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Registro Diario</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="registro_diario" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-semibold">Asientos Contables</h5>
                    <small class="text-muted fw-medium">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                </div>
                <div class="sic-toolbar">
                    <button type="button" id="btnBuscarRegistroDiario" class="sic-btn sic-btn-soft">
                        <i class="ri-search-line"></i>
                        <span>Buscar</span>
                    </button>
                    <button type="button" id="btnDescargarExcel" class="sic-btn sic-btn-excel">
                        <i class="ri-file-excel-2-line"></i>
                        <span>Descargar Excel</span>
                    </button>
                </div>
            </div>

            <div class="card-body p-4">
                <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">
                <input type="hidden" id="operacion" name="operacion" value="modificar">

                <div class="row g-2 mb-2 sic-filtros">
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            col="12"
                            id="anio"
                            name="anio"
                            label="Año"
                            icon="ri-calendar-line"
                            :options="$combo_anio_pc"
                            :value="$anio_defecto"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            col="12"
                            id="periodo_id"
                            name="periodo_id"
                            label="Periodo"
                            icon="ri-calendar-event-line"
                            :options="$combo_periodo"
                            :value="$periodo_defecto"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            id="dia"
                            name="dia"
                            label="Día"
                            icon="ri-calendar-2-line"
                            placeholder="1 - 31"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            col="12"
                            id="tipo_asiento_id"
                            name="tipo_asiento_id"
                            label="Libro"
                            icon="ri-book-2-line"
                            :options="$combo_tipo_asiento_filtro"
                            value="TODO"
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            id="tipo_documento"
                            name="tipo_documento"
                            label="Tipo Documento"
                            icon="ri-file-list-3-line"
                            placeholder="Ej: FA, BV"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            id="serie_numero"
                            name="serie_numero"
                            label="Número Documento"
                            icon="ri-hashtag"
                            placeholder="F001-00000001234"
                        />
                        <small id="lbl_comprobante_error" class="text-danger fw-medium d-none">
                            Formato inválido (XXXX-XXXXXXXXXXX)
                        </small>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            id="codigo_asiento"
                            name="codigo_asiento"
                            label="Código Asiento"
                            icon="ri-key-2-line"
                            placeholder="Ej: ASCPVE0000105540"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            id="codigo_documento"
                            name="codigo_documento"
                            label="Código Documento"
                            icon="ri-barcode-line"
                            placeholder="Máx. 16 caracteres"
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input
                            col="12"
                            id="nro_cuenta"
                            name="nro_cuenta"
                            label="Cuenta"
                            icon="ri-bank-card-line"
                            placeholder="Máx. 6 dígitos"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-9 d-flex align-items-end pb-4">
                        <div class="sic-leyenda-estados">
                            <span class="sic-leyenda-item">
                                <span class="sic-leyenda-dot sic-dot-emitido"></span> Emitido
                            </span>
                            <span class="sic-leyenda-item">
                                <span class="sic-leyenda-dot sic-dot-anulado"></span> Anulado / Extornado
                            </span>
                        </div>
                    </div>
                </div>

                <div id="tablaRegistroDiario"
                     class="sic-tabulator"
                     data-datos="{{ json_encode($lista, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}">
                </div>
            </div>
        </div>

        @include('pages.registro_diario.partials.panel_asiento')
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/registro_diario.js?v=' . $version) }}"></script>
@endpush
