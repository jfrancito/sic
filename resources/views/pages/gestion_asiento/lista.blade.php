@extends('layouts.app')

@section('title', 'Agregar Asiento')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Asientos Libres</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Crear asiento libre</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="gestion_asiento" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-semibold">Asientos Libres</h5>
                    <small class="text-muted fw-medium">Crear asiento libre — {{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                </div>
            </div>

            <div class="card-body p-4">
                <form id="formasiento" novalidate>
                    <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">
                    <input type="hidden" id="pagocobro" name="pagocobro" value="0">
                    <input type="hidden" id="ultimalinea" name="ultimalinea" value="0">
                    <input type="hidden" id="array_detalle_asiento" name="array_detalle_asiento" value="[]">

                    {{-- SECCIÓN 1: CABECERA ASIENTO --}}
                    <div class="sic-form-section mb-4">
                        <div class="sic-form-section-head mb-3">
                            <div class="sic-section-icon">
                                <i class="ri-file-list-3-line"></i>
                            </div>
                            <h6 class="mb-0 fw-bold">CABECERA ASIENTO</h6>
                        </div>

                        <div class="row g-2 sic-filtros">
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="anio" name="anio" label="Año (*)" icon="ri-calendar-line" :options="$combo_anio_pc" :value="$anio" required="required" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="periodo_id" name="periodo_id" label="Periodo (*)" icon="ri-calendar-event-line" :options="$combo_periodo" required="required" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="tipo_asiento_id" name="tipo_asiento_id" label="Tipo Operación (*)" icon="ri-book-2-line" :options="$combo_tipo_asiento" required="required" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="moneda_id" name="moneda_id" label="Moneda (*)" icon="ri-money-dollar-circle-line" :options="$combo_moneda" required="required" />
                            </div>

                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" id="tipocambio" name="tipocambio" label="Tipo de Cambio (*)" icon="ri-exchange-dollar-line" :value="$tipo_cambio" placeholder="0.0000" required="required" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary">Cliente / Proveedor (*)</label>
                                    <div class="form-group position-relative">
                                        <select id="cliente_id" name="cliente_id" class="form-select form-control ps-5 h-55" data-placeholder="Buscar RUC o razón social..." required>
                                            <option value=""></option>
                                        </select>
                                        <i class="ri-building-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="tipo_documento" name="tipo_documento" label="Tipo Documento" icon="ri-file-text-line" :options="$combo_tipo_documento" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" id="serie" name="serie" label="Nro. Serie" icon="ri-hashtag" placeholder="Ej: F001" />
                            </div>

                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" id="nrocomprobante" name="nrocomprobante" label="Nro. Comprobante" icon="ri-numbers-line" placeholder="Ej: 0001234" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" type="date" id="fechadocumento" name="fechadocumento" label="Fecha Emisión (*)" icon="ri-calendar-2-line" :value="$fecha" required="required" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" type="date" id="fechavencimiento" name="fechavencimiento" label="Fecha Vencimiento" icon="ri-calendar-check-line" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" id="glosa" name="glosa" label="Glosa (*)" icon="ri-chat-1-line" placeholder="Descripción del asiento" required="required" />
                            </div>

                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="tipo_documento_referencia" name="tipo_documento_referencia" label="Tipo Documento Referencia" icon="ri-file-copy-2-line" :options="$combo_tipo_doc_ref" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" id="seriereferencia" name="seriereferencia" label="Serie Referencia" icon="ri-hashtag" placeholder="Serie ref." />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" id="nrocomprobantereferencia" name="nrocomprobantereferencia" label="Número Referencia" icon="ri-numbers-line" placeholder="Número ref." />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" type="date" id="fechareferencia" name="fechareferencia" label="Fecha Referencia" icon="ri-calendar-line" />
                            </div>
                        </div>
                    </div>

                    {{-- SECCIÓN 2: TABLA DE DETALLE --}}
                    <div class="sic-form-section mb-4">
                        <div class="sic-form-section-head mb-3">
                            <div class="sic-section-icon">
                                <i class="ri-table-line"></i>
                            </div>
                            <h6 class="mb-0 fw-bold">DETALLE DEL ASIENTO</h6>
                            <span id="badgeEstadoBalance" class="badge bg-secondary ms-auto fs-13 px-3 py-2">
                                Sin movimientos
                            </span>
                        </div>

                        <div id="tablaDetalleAsientoLibre" class="sic-tabulator"></div>
                    </div>

                    {{-- SECCIÓN 3: AGREGAR DETALLE ASIENTO (INLINE) --}}
                    <div class="sic-form-section mb-4">
                        <div class="sic-form-section-head mb-3">
                            <div class="sic-section-icon">
                                <i class="ri-add-circle-line"></i>
                            </div>
                            <h6 class="mb-0 fw-bold">AGREGAR DETALLE ASIENTO</h6>
                        </div>

                        <input type="hidden" id="nivel" name="nivel" value="6">

                        <div class="row g-2 sic-filtros align-items-end">
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="partida_id" name="partida_id" label="Partida (*)" icon="ri-arrow-left-right-line" :options="$combo_partida" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-6">
                                <x-form.select col="12" id="cuenta_contable_id" name="cuenta_contable_id" label="Cuenta Contable (*)" icon="ri-bank-card-line" :options="$combo_cuenta" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" id="monto" name="monto" label="Monto (*)" icon="ri-money-dollar-circle-line" placeholder="0.0000" />
                            </div>

                            <div class="col-12 col-sm-6 col-md-5">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary">Cliente / Proveedor Ref.</label>
                                    <div class="form-group position-relative">
                                        <select id="cliente_id_ref" name="cliente_id_ref" class="form-select form-control ps-5 h-55" data-placeholder="Buscar cliente/proveedor...">
                                            <option value=""></option>
                                        </select>
                                        <i class="ri-user-search-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6 col-md-4">
                                <x-form.input col="12" id="documento_ref" name="documento_ref" label="Documento Referencia" icon="ri-file-text-line" placeholder="Documento Referencia" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <div class="form-group mb-4">
                                    <button type="button" id="btnInsertarDetalle" class="sic-btn sic-btn-save w-100 justify-content-center h-55">
                                        <i class="ri-add-line"></i>
                                        <span>Insertar</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="button" id="btnGuardarAsientoLibre" class="sic-btn sic-btn-primary sic-btn-lg">
                            <i class="ri-save-3-line"></i>
                            <span>Guardar</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/gestion_asiento.js?v=' . $version) }}"></script>
@endpush
