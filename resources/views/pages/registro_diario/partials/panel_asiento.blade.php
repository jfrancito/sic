<div id="panelAsientoContable" class="card bg-white border-0 rounded-3 mb-4 sic-asiento-panel d-none" tabindex="1">
    <div class="card-header sic-asiento-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <i class="ri-file-list-3-line fs-5 text-warning"></i>
            <h5 class="mb-0 fw-bold text-white">ASIENTO CONTABLE</h5>
            <span class="badge bg-warning text-dark fw-semibold" id="badgeCodAsiento">-</span>
        </div>

        <div class="sic-toolbar">
            <button type="button" class="sic-btn sic-btn-save btn-guardar-asiento">
                <i class="ri-save-3-line"></i>
                <span>Guardar Asiento</span>
            </button>
            <button type="button" class="sic-btn sic-btn-warning btn-anular-asiento">
                <i class="ri-forbid-line"></i>
                <span>Anular Asiento</span>
            </button>
            <button type="button" class="sic-btn sic-btn-danger btn-eliminar-asiento">
                <i class="ri-delete-bin-6-line"></i>
                <span>Eliminar Asiento</span>
            </button>
            <button type="button" class="sic-btn sic-btn-soft btn-cancelar-asiento">
                <i class="ri-close-line"></i>
                <span>Cancelar</span>
            </button>
        </div>
    </div>

    <div class="card-body p-4">
        <input type="hidden" id="asiento_cabecera_compra" name="asiento_cabecera_compra" value="">
        <input type="hidden" id="asiento_detalle_compra" name="asiento_detalle_compra" value="">

        <ul class="nav sic-tabs-pills mb-4" id="tabsAsiento" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-general-btn" data-bs-toggle="tab" data-bs-target="#astcabgeneral" type="button" role="tab">
                    <i class="ri-file-info-line me-1"></i> DATOS GENERALES
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-descuento-btn" data-bs-toggle="tab" data-bs-target="#astcabcomplementario" type="button" role="tab">
                    <i class="ri-percent-line me-1"></i> DATOS DESCUENTO
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-detalle-btn" data-bs-toggle="tab" data-bs-target="#astdetgeneral" type="button" role="tab">
                    <i class="ri-table-line me-1"></i> DETALLE
                    <span class="sic-tab-count" id="contadorMovimientos">0</span>
                </button>
            </li>
        </ul>

        <div class="tab-content">
            {{-- PESTAÑA 1: DATOS GENERALES --}}
            <div class="tab-pane fade show active" id="astcabgeneral" role="tabpanel">
                <div class="row g-2 sic-filtros">
                    <div class="col-12 col-sm-6 col-md-2">
                        <x-form.select col="12" id="anio_asiento" name="anio_asiento" label="Año" icon="ri-calendar-line" :options="$combo_anio_pc" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select col="12" id="periodo_asiento" name="periodo_asiento" label="Periodo" icon="ri-calendar-event-line" :options="$combo_periodo" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" id="comprobante_asiento" name="comprobante_asiento" label="Comprobante" icon="ri-file-text-line" placeholder="Comprobante" disabled="readonly" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <x-form.select col="12" id="moneda_asiento" name="moneda_asiento" label="Moneda" icon="ri-money-dollar-circle-line" :options="$combo_moneda_asiento" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <x-form.input col="12" id="tipo_cambio_asiento" name="tipo_cambio_asiento" label="Tipo Cambio" icon="ri-exchange-dollar-line" placeholder="0.0000" value="0.0000" />
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="form-group mb-4">
                            <label class="label text-secondary">Proveedor / Cliente</label>
                            <div class="form-group position-relative">
                                <select id="empresa_asiento" name="empresa_asiento" class="form-select form-control ps-5 h-55" data-placeholder="Escriba RUC o razón social...">
                                    <option value=""></option>
                                </select>
                                <i class="ri-building-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select col="12" id="tipo_asiento" name="tipo_asiento" label="Tipo Asiento" icon="ri-book-2-line" :options="$combo_tipo_asiento" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" type="date" id="fecha_asiento" name="fecha_asiento" label="Fecha Documento" icon="ri-calendar-2-line" :value="date('Y-m-d')" />
                    </div>

                    <div class="col-12 col-md-6">
                        <x-form.select col="12" id="tipo_documento_asiento" name="tipo_documento_asiento" label="Tipo Documento" icon="ri-file-list-line" :options="$combo_tipo_documento" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" id="serie_asiento" name="serie_asiento" label="Serie Documento" icon="ri-hashtag" placeholder="Serie" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" id="numero_asiento" name="numero_asiento" label="Nro. Documento" icon="ri-numbers-line" placeholder="Número" />
                    </div>

                    <div class="col-12 col-md-6">
                        <x-form.select col="12" id="tipo_documento_ref" name="tipo_documento_ref" label="Tipo Documento Ref." icon="ri-file-copy-2-line" :options="$combo_tipo_documento" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" id="serie_ref_asiento" name="serie_ref_asiento" label="Serie Documento Ref." icon="ri-hashtag" placeholder="Serie Ref." />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" id="numero_ref_asiento" name="numero_ref_asiento" label="Número Documento Ref." icon="ri-numbers-line" placeholder="Número Ref." />
                    </div>

                    <div class="col-12 col-md-9">
                        <x-form.input col="12" id="glosa_asiento" name="glosa_asiento" label="Glosa" icon="ri-chat-1-line" placeholder="Descripción o glosa del asiento" />
                    </div>
                    <div class="col-12 col-md-3">
                        <x-form.input col="12" id="total_xml" name="total_xml" label="Total XML" icon="ri-money-dollar-box-line" placeholder="0.0000" value="0.0000" disabled="readonly" />
                    </div>
                </div>
            </div>

            {{-- PESTAÑA 2: DATOS DESCUENTO --}}
            <div class="tab-pane fade" id="astcabcomplementario" role="tabpanel">
                <div class="row g-2 sic-filtros">
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select col="12" id="tipo_descuento_asiento" name="tipo_descuento_asiento" label="Tipo Descuento" icon="ri-coupon-3-line" :options="$combo_descuento" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" id="const_detraccion_asiento" name="const_detraccion_asiento" label="Constancia" icon="ri-file-shield-2-line" placeholder="Nro. Constancia" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <x-form.input col="12" type="date" id="fecha_detraccion_asiento" name="fecha_detraccion_asiento" label="Fecha" icon="ri-calendar-line" :value="date('Y-m-d')" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <x-form.input col="12" id="porcentaje_detraccion" name="porcentaje_detraccion" label="Porcentaje (%)" icon="ri-percent-line" placeholder="0.00" value="0.00" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <x-form.input col="12" id="total_detraccion_asiento" name="total_detraccion_asiento" label="Total" icon="ri-calculator-line" placeholder="0.00" value="0.00" disabled="readonly" />
                    </div>
                </div>
            </div>

            {{-- PESTAÑA 3: DETALLE --}}
            <div class="tab-pane fade" id="astdetgeneral" role="tabpanel">
                <div class="tablageneral">
                    <div id="asientototales" class="sic-totales-grid mb-3">
                        <div class="sic-total-card">
                            <span class="sic-total-label">Afecto IGV 18%</span>
                            <span class="sic-total-val col-base-imponible">0.0000</span>
                        </div>
                        <div class="sic-total-card">
                            <span class="sic-total-label">Afecto IGV 10%</span>
                            <span class="sic-total-val col-base-imponible-10">0.0000</span>
                        </div>
                        <div class="sic-total-card">
                            <span class="sic-total-label">Afecto IVAP</span>
                            <span class="sic-total-val col-base-ivap">0.0000</span>
                        </div>
                        <div class="sic-total-card">
                            <span class="sic-total-label">Inafecto</span>
                            <span class="sic-total-val col-base-inafecto">0.0000</span>
                        </div>
                        <div class="sic-total-card">
                            <span class="sic-total-label">Exonerado</span>
                            <span class="sic-total-val col-base-exonerado">0.0000</span>
                        </div>
                        <div class="sic-total-card">
                            <span class="sic-total-label">IGV</span>
                            <span class="sic-total-val col-igv">0.0000</span>
                        </div>
                        <div class="sic-total-card">
                            <span class="sic-total-label">IVAP</span>
                            <span class="sic-total-val col-ivap">0.0000</span>
                        </div>
                        <div class="sic-total-card sic-total-card-main">
                            <span class="sic-total-label">Total</span>
                            <span class="sic-total-val col-total">0.0000</span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <span id="mensaje_asiento" class="text-primary fw-semibold small">
                            <i class="ri-information-line me-1"></i>
                            LOS DESTINOS SE GENERAN AUTOMÁTICAMENTE SEGÚN CONFIGURACIÓN DE PLAN CONTABLE
                        </span>
                        <div class="sic-toolbar">
                            <button data="C" type="button" class="sic-btn sic-btn-primary agregar-linea">
                                <i class="ri-add-line"></i>
                                <span>Agregar Detalle</span>
                            </button>
                            <button data="C" type="button" class="sic-btn sic-btn-warning diferencia-montos">
                                <i class="ri-refresh-line"></i>
                                <span>Recalcular Decimales Debe - Haber</span>
                            </button>
                        </div>
                    </div>

                    <div id="tablaAsientoDetalle" class="sic-tabulator"></div>
                </div>

                {{-- SUBFORMULARIO AGREGAR / MODIFICAR MOVIMIENTO --}}
                <div class="editarcuentas d-none">
                    <div class="sic-form-section">
                        <div class="sic-form-section-head mb-3">
                            <div class="sic-section-icon">
                                <i class="ri-edit-box-line"></i>
                            </div>
                            <h6 class="mb-0 fw-bold" id="titulodetalle">Agregar o Modificar Detalle</h6>
                        </div>

                        <input type="hidden" name="asiento_id_editar" id="asiento_id_editar" value="">
                        <input type="hidden" name="moneda_id_editar" id="moneda_id_editar" value="">
                        <input type="hidden" name="tc_editar" id="tc_editar" value="">

                        <div class="row g-2 sic-filtros">
                            <div class="col-12 col-sm-6 col-md-2">
                                <x-form.select col="12" id="nivel" name="nivel" label="Nivel" icon="ri-bar-chart-horizontal-line" :options="$combo_nivel_pc" value="6" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="partida_id" name="partida_id" label="Partida" icon="ri-arrow-left-right-line" :options="$combo_partida" />
                            </div>
                            <div class="col-12 col-md-7">
                                <x-form.select col="12" id="cuenta_contable_id" name="cuenta_contable_id" label="Cuenta Contable" icon="ri-bank-card-line" :options="$combo_cuenta" />
                            </div>

                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" id="monto" name="monto" label="Monto" icon="ri-money-dollar-circle-line" placeholder="0.0000" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="tipo_igv_id" name="tipo_igv_id" label="Tipo IGV" icon="ri-percent-line" :options="$combo_tipo_igv" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="porc_tipo_igv_id" name="porc_tipo_igv_id" label="% IGV" icon="ri-pie-chart-line" :options="$combo_porc_tipo_igv" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="tipo_ivap_id" name="tipo_ivap_id" label="Tipo IVAP" icon="ri-percent-line" :options="$combo_tipo_ivap" />
                            </div>

                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="porc_tipo_ivap_id" name="porc_tipo_ivap_id" label="% IVAP" icon="ri-pie-chart-2-line" :options="$combo_porc_tipo_ivap" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.select col="12" id="activo" name="activo" label="Estado" icon="ri-toggle-line" :options="$combo_activo" value="1" />
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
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
                            <div class="col-12 col-sm-6 col-md-3">
                                <x-form.input col="12" id="documento_ref" name="documento_ref" label="Documento Referencia" icon="ri-file-text-line" placeholder="Documento Referencia" />
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-2">
                            <button type="button" class="sic-btn sic-btn-soft btn-regresar-lista">
                                <i class="ri-arrow-left-line"></i>
                                <span>Regresar</span>
                            </button>
                            <button type="button" class="sic-btn sic-btn-save btn-registrar-movimiento">
                                <i class="ri-check-line"></i>
                                <span>Registrar</span>
                            </button>
                            <button type="button" class="sic-btn sic-btn-primary btn-editar-movimiento d-none">
                                <i class="ri-edit-line"></i>
                                <span>Actualizar</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
