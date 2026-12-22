@extends('layouts.app')
@section('title', 'Reporte de Movimiento de Caja / Bancos')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Reporte de Movimiento de Caja / Bancos</li>
@endsection

@section('content')
    <div class="row" id="reporte_caja_bancos" data-idopcion="{{ $idopcion }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Reporte de Movimiento de Caja / Bancos</h4>
                            <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                        </div>
                        <div class="sic-toolbar d-flex flex-wrap gap-2">
                            <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarCajaBancos">
                                <i class="ri-search-line"></i> Buscar
                            </button>
                            <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelCb">
                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                            </button>
                        </div>
                    </div>

                    <form id="formFiltroCajaBancos" method="POST" target="_blank"
                          action="{{ url('/descargar-archivo-reporte-caja-bancos') }}" novalidate>
                        @csrf
                        <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                        <div class="row g-3 mb-2">
                            <x-form.select
                                col="2"
                                name="centro"
                                id="centro"
                                label="Centro"
                                icon="ri-map-pin-line"
                                :options="$combo_centro"
                                :value="'TODOS'"
                            />
                            <div class="col-lg-2">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary d-block">Tipo</label>
                                    <div class="sic-segmented-group h-55" role="group" aria-label="Tipo">
                                        <input type="radio" class="btn-check" name="tipo" id="optCaja" value="opt_caja" autocomplete="off" checked>
                                        <label class="sic-segmented-btn" for="optCaja">
                                            <i class="bi bi-piggy-bank-fill"></i>
                                            <span>Caja</span>
                                        </label>
                                        <input type="radio" class="btn-check" name="tipo" id="optBanco" value="opt_banco" autocomplete="off">
                                        <label class="sic-segmented-btn" for="optBanco">
                                            <i class="bi bi-bank2"></i>
                                            <span>Bancos</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <x-form.select
                                col="4"
                                name="caja"
                                id="caja"
                                label="Caja / Banco"
                                icon="ri-bank-line"
                                :options="$combo_caja"
                                :value="'TODOS'"
                            />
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

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-secondary small">Mostrar</span>
                            <select id="rcbPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100" selected>100</option>
                                <option value="500">500</option>
                                <option value="1000">1000</option>
                            </select>
                            <span class="text-secondary small">registros</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <label for="filtroCajaBancos" class="mb-0 text-secondary small">Buscar:</label>
                            <input type="search" id="filtroCajaBancos" class="form-control sic-buscador"
                                   placeholder="Buscar en la tabla...">
                        </div>
                    </div>

                    <div id="tablaCajaBancos" class="sic-tabulator" data-datos="[]"></div>
                    <div id="rcbTableInfo" class="text-secondary small mt-2">Mostrando registros del 0 al 0 de un total de 0 registros (clic en una fila para ver/editar el asiento)</div>

                    {{-- Lista de múltiples asientos si el registro tiene varios COD_ASIENTO_DOC --}}
                    <div id="rcbMultiAsientosWrap" class="sic-asiento-panel mt-4 d-none">
                        <div class="sic-asiento-header">
                            <span class="fw-bold">ASIENTOS GENERADOS</span>
                            <button type="button" class="sic-btn sic-btn-soft" id="btnCerrarMultiAsientos">Cerrar</button>
                        </div>
                        <div class="p-3">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-0" id="rcbTablaMultiAsientos">
                                    <thead>
                                        <tr>
                                            <th>Código de Asiento</th>
                                            <th class="text-center" style="width: 160px;">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Panel ASIENTO (idéntico al SIC actual: DATOS GENERALES / DATOS DESCUENTO / DETALLE) --}}
                    <div id="rcbPanelAsiento" class="sic-asiento-panel mt-4 d-none" tabindex="-1">
                        <input type="hidden" id="rcbOperacionAsiento" value="insertar">
                        <div class="sic-asiento-header">
                            <span class="fw-bold fs-6">ASIENTO</span>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="sic-btn sic-btn-save" id="btnRcbGuardarAsiento">
                                    <i class="ri-save-line"></i> Guardar Asiento
                                </button>
                                <button type="button" class="sic-btn sic-btn-warning d-none" id="btnRcbAnularAsiento">
                                    <i class="ri-forbid-line"></i> Anular Asiento
                                </button>
                                <button type="button" class="sic-btn sic-btn-danger-solid d-none" id="btnRcbEliminarAsiento">
                                    <i class="ri-delete-bin-line"></i> Eliminar Asiento
                                </button>
                                <button type="button" class="sic-btn sic-btn-primary" id="btnRcbCancelarAsiento">
                                    Cancelar
                                </button>
                            </div>
                        </div>

                        <div class="p-4">
                            <ul class="nav nav-tabs mb-3" id="rcbAsientoTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-bold" id="rcb-tab-general-btn" data-bs-toggle="tab"
                                            data-bs-target="#rcbTabGeneral" type="button" role="tab">DATOS GENERALES</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-bold" id="rcb-tab-descuento-btn" data-bs-toggle="tab"
                                            data-bs-target="#rcbTabDescuento" type="button" role="tab">DATOS DESCUENTO</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-bold" id="rcb-tab-detalle-btn" data-bs-toggle="tab"
                                            data-bs-target="#rcbTabDetalle" type="button" role="tab">DETALLE</button>
                                </li>
                            </ul>

                            <div class="tab-content">
                                {{-- TAB 1: DATOS GENERALES --}}
                                <div class="tab-pane fade show active" id="rcbTabGeneral" role="tabpanel">
                                    <div class="row g-3 mb-2">
                                        <div class="col-lg-2">
                                            <label class="label text-secondary">Año :</label>
                                            <select id="rcb_anio_asiento" class="form-select form-control h-55">
                                                @foreach($combo_anio as $k => $v)
                                                    <option value="{{ $k }}">{{ $v }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-lg-3">
                                            <label class="label text-secondary">Periodo :</label>
                                            <select id="rcb_periodo_asiento" class="form-select form-control h-55">
                                                @foreach($combo_periodo as $k => $v)
                                                    <option value="{{ $k }}">{{ $v }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-lg-3">
                                            <label class="label text-secondary">Comprobante :</label>
                                            <input type="text" id="rcb_comprobante_asiento" class="form-control h-55 sic-readonly" readonly>
                                        </div>
                                        <div class="col-lg-2">
                                            <label class="label text-secondary">Moneda :</label>
                                            <select id="rcb_moneda_asiento" class="form-select form-control h-55">
                                                @foreach($combo_moneda as $k => $v)
                                                    <option value="{{ $k }}">{{ $v }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-lg-2">
                                            <label class="label text-secondary">Tipo Cambio :</label>
                                            <input type="number" step="0.0001" id="rcb_tipo_cambio_asiento" class="form-control h-55 text-end" value="0.0000">
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-2">
                                        <div class="col-lg-8">
                                            <label class="label text-secondary">Proveedor :</label>
                                            <select id="rcb_empresa_asiento" class="form-select form-control h-55" data-placeholder="Buscar proveedor..."></select>
                                        </div>
                                        <div class="col-lg-2">
                                            <label class="label text-secondary">Tipo Asiento :</label>
                                            <select id="rcb_tipo_asiento" class="form-select form-control h-55">
                                                @foreach($combo_tipo_asiento as $k => $v)
                                                    <option value="{{ $k }}">{{ $v }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-lg-2">
                                            <label class="label text-secondary">Fecha Documento :</label>
                                            <input type="date" id="rcb_fecha_asiento" class="form-control h-55" value="{{ date('Y-m-d') }}">
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-2">
                                        <div class="col-lg-6">
                                            <label class="label text-secondary">Tipo Documento :</label>
                                            <select id="rcb_tipo_documento_asiento" class="form-select form-control h-55">
                                                @foreach($combo_tipo_documento as $k => $v)
                                                    <option value="{{ $k }}">{{ $v }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-lg-3">
                                            <label class="label text-secondary">Serie Documento :</label>
                                            <input type="text" id="rcb_serie_asiento" class="form-control h-55">
                                        </div>
                                        <div class="col-lg-3">
                                            <label class="label text-secondary">Nro. Documento :</label>
                                            <input type="text" id="rcb_numero_asiento" class="form-control h-55">
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-2">
                                        <div class="col-lg-6">
                                            <label class="label text-secondary">Tipo Documento Ref. :</label>
                                            <select id="rcb_tipo_documento_ref" class="form-select form-control h-55" data-placeholder="Seleccione tipo documento">
                                                @foreach($combo_tipo_documento as $k => $v)
                                                    <option value="{{ $k }}">{{ $v }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-lg-3">
                                            <label class="label text-secondary">Serie Documento Ref. :</label>
                                            <input type="text" id="rcb_serie_ref_asiento" class="form-control h-55">
                                        </div>
                                        <div class="col-lg-3">
                                            <label class="label text-secondary">Numero Documento Ref. :</label>
                                            <input type="text" id="rcb_numero_ref_asiento" class="form-control h-55">
                                        </div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-lg-9">
                                            <label class="label text-secondary">Glosa :</label>
                                            <input type="text" id="rcb_glosa_asiento" class="form-control h-55">
                                        </div>
                                        <div class="col-lg-3">
                                            <label class="label text-secondary">Total XML :</label>
                                            <input type="text" id="rcb_total_xml" class="form-control h-55 text-end sic-readonly" value="0.0000" readonly>
                                        </div>
                                    </div>
                                </div>

                                {{-- TAB 2: DATOS DESCUENTO --}}
                                <div class="tab-pane fade" id="rcbTabDescuento" role="tabpanel">
                                    <div class="row g-3">
                                        <div class="col-lg-3">
                                            <label class="label text-secondary">Tipo Descuento :</label>
                                            <select id="rcb_tipo_descuento_asiento" class="form-select form-control h-55" data-placeholder="Seleccione tipo descuento">
                                                @foreach($combo_descuento as $k => $v)
                                                    <option value="{{ $k }}">{{ $v }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-lg-3">
                                            <label class="label text-secondary">Constancia :</label>
                                            <input type="text" id="rcb_const_detraccion_asiento" class="form-control h-55" disabled>
                                        </div>
                                        <div class="col-lg-2">
                                            <label class="label text-secondary">Fecha :</label>
                                            <input type="date" id="rcb_fecha_detraccion_asiento" class="form-control h-55" value="" disabled>
                                        </div>
                                        <div class="col-lg-2">
                                            <label class="label text-secondary">Porcentaje :</label>
                                            <input type="number" step="0.01" id="rcb_porcentaje_detraccion" class="form-control h-55 text-end" value="0.00" disabled>
                                        </div>
                                        <div class="col-lg-2">
                                            <label class="label text-secondary">Total :</label>
                                            <input type="text" id="rcb_total_detraccion_asiento" class="form-control h-55 text-end sic-readonly" value="0.00" readonly disabled>
                                        </div>
                                    </div>
                                </div>

                                {{-- TAB 3: DETALLE --}}
                                <div class="tab-pane fade" id="rcbTabDetalle" role="tabpanel">
                                    <div id="rcbTablaGeneralWrap">
                                        <div class="d-flex flex-column align-items-end gap-2 mb-3">
                                            <button type="button" class="sic-btn sic-btn-save" id="btnRcbAgregarDetalle">
                                                <i class="ri-add-line"></i> Agregar Detalle
                                            </button>
                                            <button type="button" class="sic-btn sic-btn-warning" id="btnRcbRecalcularDecimales">
                                                <i class="ri-refresh-line"></i> Recalcular Decimales Debe - Haber
                                            </button>
                                        </div>

                                        <div class="mb-2 fw-bold small" style="color: #4682b4;">
                                            ** LOS DESTINOS SE GENERAN AUTOMÁTICAMENTE SEGÚN CONFIGURACIÓN DE PLAN CONTABLE **
                                        </div>

                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span class="text-secondary small">Mostrar</span>
                                            <select id="rcbDetPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                                <option value="10">10</option>
                                                <option value="25">25</option>
                                                <option value="50">50</option>
                                                <option value="100">100</option>
                                                <option value="5000" selected>5000</option>
                                            </select>
                                            <span class="text-secondary small">registros</span>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered align-middle mb-0" id="rcbTablaDetalleAsiento">
                                                <thead style="background: #1d3a6d; color: #fff;">
                                                    <tr>
                                                        <th class="text-center" style="width: 50px;">#</th>
                                                        <th style="width: 140px;">Cuenta</th>
                                                        <th>Descripción</th>
                                                        <th class="text-end" style="width: 120px;">Debe MN</th>
                                                        <th class="text-end" style="width: 120px;">Haber MN</th>
                                                        <th class="text-end" style="width: 120px;">Debe ME</th>
                                                        <th class="text-end" style="width: 120px;">Haber ME</th>
                                                        <th class="text-center" style="width: 110px;">Acciones</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                                <tfoot>
                                                    <tr class="fw-bold table-light">
                                                        <td colspan="3" class="text-end">Totales:</td>
                                                        <td class="text-end" id="rcbTotDebeMn">0.0000</td>
                                                        <td class="text-end" id="rcbTotHaberMn">0.0000</td>
                                                        <td class="text-end" id="rcbTotDebeMe">0.0000</td>
                                                        <td class="text-end" id="rcbTotHaberMe">0.0000</td>
                                                        <td></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                        <div id="rcbDetTableInfo" class="text-secondary small mt-2">Mostrando registros del 0 al 0 de un total de 0 registros</div>
                                    </div>

                                    {{-- Sub-panel Registrar / Modificar Detalle (con animación toggle slow) --}}
                                    <div id="rcbEditarDetalleWrap" style="display: none;">
                                        <input type="hidden" id="rcbDetEditIdx" value="">
                                        <div class="rounded-3 px-3 py-2 mb-3 text-white fw-bold" style="background: #1d3a6d;">
                                            <span id="rcbTituloDetalle">Registrar Detalle</span>
                                        </div>

                                        <div class="row g-3 mb-2">
                                            <div class="col-lg-2">
                                                <label class="label text-secondary">Nivel :</label>
                                                <select id="rcb_det_nivel" class="form-select form-control h-55" disabled>
                                                    @foreach($combo_nivel_pc as $k => $v)
                                                        <option value="{{ $k }}" {{ (string) $k === '6' ? 'selected' : '' }}>{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-2">
                                                <label class="label text-secondary">Partida :</label>
                                                <select id="rcb_det_partida_id" class="form-select form-control h-55" data-placeholder="Seleccione partida">
                                                    @foreach($combo_partida as $k => $v)
                                                        <option value="{{ $k }}">{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-8">
                                                <label class="label text-secondary">Cuenta contable :</label>
                                                <select id="rcb_det_cuenta_id" class="form-select form-control h-55" data-placeholder="Seleccione cuenta contable">
                                                    @foreach($combo_cuenta as $k => $v)
                                                        <option value="{{ $k }}">{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-2">
                                            <div class="col-lg-3">
                                                <label class="label text-secondary">Monto :</label>
                                                <input type="number" step="0.0001" id="rcb_det_monto" class="form-control h-55 text-end" placeholder="Monto">
                                            </div>
                                            <div class="col-lg-3">
                                                <label class="label text-secondary">Tipo IGV :</label>
                                                <select id="rcb_det_tipo_igv" class="form-select form-control h-55" data-placeholder="Seleccione tipo igv">
                                                    @foreach($combo_tipo_igv as $k => $v)
                                                        <option value="{{ $k }}">{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-3">
                                                <label class="label text-secondary">% IGV :</label>
                                                <select id="rcb_det_porc_igv" class="form-select form-control h-55" data-placeholder="Seleccione porcentaje" disabled>
                                                    @foreach($combo_porc_tipo_igv as $k => $v)
                                                        <option value="{{ $k }}">{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-3">
                                                <label class="label text-secondary">Tipo IVAP :</label>
                                                <select id="rcb_det_tipo_ivap" class="form-select form-control h-55" data-placeholder="Seleccione tipo ivap">
                                                    @foreach($combo_tipo_ivap as $k => $v)
                                                        <option value="{{ $k }}">{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-3">
                                            <div class="col-lg-3">
                                                <label class="label text-secondary">% IVAP :</label>
                                                <select id="rcb_det_porc_ivap" class="form-select form-control h-55" data-placeholder="Seleccione porcentaje" disabled>
                                                    @foreach($combo_porc_tipo_ivap as $k => $v)
                                                        <option value="{{ $k }}">{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-3">
                                                <label class="label text-secondary">Estado :</label>
                                                <select id="rcb_det_activo" class="form-select form-control h-55" disabled>
                                                    @foreach($combo_activo as $k => $v)
                                                        <option value="{{ $k }}" {{ (string) $k === '1' ? 'selected' : '' }}>{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-3">
                                                <label class="label text-secondary">Cliente / Proveedor Ref. :</label>
                                                <select id="rcb_det_cliente_ref" class="form-select form-control h-55" data-placeholder="Buscar cliente/proveedor..."></select>
                                            </div>
                                            <div class="col-lg-3">
                                                <label class="label text-secondary">Documento Referencia :</label>
                                                <input type="text" id="rcb_det_doc_ref" class="form-control h-55" placeholder="Documento Referencia">
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end gap-2 pt-2">
                                            <button type="button" class="sic-btn sic-btn-soft" id="btnRcbRegresarDetalle">
                                                Regresar
                                            </button>
                                            <button type="button" class="sic-btn sic-btn-save" id="btnRcbRegistrarDetalle">
                                                Registrar
                                            </button>
                                            <button type="button" class="sic-btn sic-btn-primary d-none" id="btnRcbEditarDetalle">
                                                Editar
                                            </button>
                                        </div>
                                    </div>
                                </div>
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
    <script src="{{ asset('js/app/reporte_caja_bancos.js?v=' . $version) }}"></script>
@endpush
