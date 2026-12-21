@php
    $codReg      = trim((string) ($registro->COD_SERV_CONT_SERV_OSIRIS ?? ''));
    $esNuevo     = ((int) $ind_registro === 1 && !$es_masivo);
    $estadoReg   = isset($registro->COD_ESTADO) ? (int) $registro->COD_ESTADO : 1;
    $bloquearCta = ($ind_elemento === 0);

    $v = static function ($prop) use ($registro): string {
        return trim((string) ($registro->{$prop} ?? ''));
    };
@endphp

<div class="modal-header">
    <div class="d-flex align-items-center gap-3 position-relative">
        <div class="sic-modal-icon d-flex align-items-center justify-content-center">
            <i class="bi {{ $es_masivo ? 'bi-check2-all' : ($esNuevo ? 'bi-plus-circle' : 'bi-pencil-square') }}"></i>
        </div>
        <div>
            <h5 class="modal-title fw-bold mb-0 text-white">
                @if($es_masivo)
                    Asignación Masiva — Servicio Contabilidad - Osiris
                @elseif($esNuevo)
                    Registrar — Servicio Contabilidad - Osiris
                @else
                    Modificar — Servicio Contabilidad - Osiris
                @endif
            </h5>
            <div class="sic-modal-meta">
                @if($es_masivo)
                    <span class="sic-modal-pill sic-modal-pill-edit">{{ $cantidad_masivo }} filas seleccionadas</span>
                @elseif($esNuevo)
                    <span class="sic-modal-pill sic-modal-pill-new">Nuevo registro</span>
                @else
                    <span class="sic-modal-pill sic-modal-pill-code">{{ $codReg }}</span>
                    <span class="sic-modal-pill sic-modal-pill-edit">{{ trim((string) ($registro->TXT_PRODUCTO ?? '')) }}</span>
                @endif
                <span class="sic-modal-pill sic-modal-pill-code">Año {{ $anio }}</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<form id="formServicioContabilidadOsiris" novalidate>
    <div class="modal-body">
        <input type="hidden" name="ind_registro" id="ind_registro" value="{{ $ind_registro }}">
        <input type="hidden" name="servicio_contabilidad_osiris_id" id="servicio_contabilidad_osiris_id" value="{{ $codReg }}">
        <input type="hidden" name="array_productos" id="array_productos" value="{{ $array_productos_json }}">
        <input type="hidden" name="modal_anio_sco" id="modal_anio_sco" value="{{ $anio }}">

        <ul class="nav sic-tabs-pills mb-3" id="tabsScoModal" role="tablist">
            <li class="nav-item" role="presentation">
                <button type="button" class="nav-link active" id="detalletab" data-bs-toggle="tab" data-bs-target="#sco-tab-detalle" role="tab">
                    <i class="bi bi-card-list me-1"></i> Detalle
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button type="button" class="nav-link" id="ventastab" data-bs-toggle="tab" data-bs-target="#sco-tab-ventas" role="tab">
                    <i class="bi bi-bag-check me-1"></i> Ventas
                </button>
            </li>
            <li class="nav-item {{ in_array($ind_elemento, [2, 3], true) ? 'd-none' : '' }}" id="li-comprastab" role="presentation">
                <button type="button" class="nav-link" id="comprastab" data-bs-toggle="tab" data-bs-target="#sco-tab-compras" role="tab">
                    <i class="bi bi-cart3 me-1"></i> Compras, Costo / Gasto
                </button>
            </li>
            <li class="nav-item d-none" id="li-otrastab" role="presentation">
                <button type="button" class="nav-link" id="otrastab" data-bs-toggle="tab" data-bs-target="#sco-tab-otras" role="tab">
                    Otras Cuentas
                </button>
            </li>
            <li class="nav-item {{ $ind_elemento !== 2 ? 'd-none' : '' }}" id="li-ccostotab" role="presentation">
                <button type="button" class="nav-link" id="ccostotab" data-bs-toggle="tab" data-bs-target="#sco-tab-ccosto" role="tab">
                    <i class="bi bi-diagram-3 me-1"></i> Destino Centro Costo
                </button>
            </li>
            <li class="nav-item {{ $ind_elemento !== 0 ? 'd-none' : '' }}" id="li-costogastoestibatab" role="presentation">
                <button type="button" class="nav-link" id="costogastoestibatab" data-bs-toggle="tab" data-bs-target="#sco-tab-estiba" role="tab">
                    <i class="bi bi-box-seam me-1"></i> Destino Estiba
                </button>
            </li>
            <li class="nav-item {{ $ind_elemento !== 1 ? 'd-none' : '' }}" id="li-costogastotransportetab" role="presentation">
                <button type="button" class="nav-link" id="costogastotransportetab" data-bs-toggle="tab" data-bs-target="#sco-tab-transporte" role="tab">
                    <i class="bi bi-truck me-1"></i> Destino Transporte
                </button>
            </li>
            <li class="nav-item {{ $ind_elemento !== 3 ? 'd-none' : '' }}" id="li-energiatab" role="presentation">
                <button type="button" class="nav-link" id="energiatab" data-bs-toggle="tab" data-bs-target="#sco-tab-energia" role="tab">
                    <i class="bi bi-lightning-charge me-1"></i> Destino Energía Eléctrica
                </button>
            </li>
        </ul>

        <div class="tab-content">
            {{-- TAB 1: DETALLE --}}
            <div class="tab-pane fade show active" id="sco-tab-detalle" role="tabpanel">
                <div class="sic-form-section">
                    <div class="sic-form-section-head">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sic-section-icon"><i class="bi bi-sliders"></i></span>
                            <span class="sic-form-section-title">Identificación Osiris y Contabilidad</span>
                        </div>
                        <span class="sic-badge-req">Obligatorio</span>
                    </div>

                    <div class="row">
                        <div class="col-12 {{ $es_masivo ? 'd-none ocultar' : '' }}">
                            <div class="row">
                                <x-form.select
                                    label="Categoría Producto Osiris (*)"
                                    name="tipo_producto_id"
                                    id="tipo_producto_id"
                                    icon="ri-archive-line"
                                    :options="$combo_tipo_producto"
                                    :value="$tipo_producto"
                                    col="4"
                                    :required="$es_masivo ? '' : 'required'" />

                                <div class="col-lg-4" id="wrap_familia_modal">
                                    <x-form.select
                                        :label="$label_familia"
                                        name="familia_id"
                                        id="familia_id"
                                        icon="ri-folder-2-line"
                                        :options="$combo_categoria_producto"
                                        :value="$familia_producto"
                                        col="12"
                                        :required="$es_masivo ? '' : 'required'" />
                                </div>

                                <div class="col-lg-4" id="wrap_subfamilia_modal">
                                    <x-form.select
                                        :label="$label_subfamilia"
                                        name="subfamilia_id"
                                        id="subfamilia_id"
                                        icon="ri-node-tree"
                                        :options="$combo_sub_categoria"
                                        :value="$subfamilia_producto"
                                        col="12"
                                        :required="$es_masivo ? '' : 'required'" />
                                </div>
                            </div>
                        </div>

                        <x-form.select
                            label="Familia o Categoría Contabilidad {{ $es_masivo ? '' : '(*)' }}"
                            name="categoria_enviar_id"
                            id="categoria_enviar_id"
                            icon="ri-price-tag-3-line"
                            :options="$combo_enviar_categoria_id"
                            :value="$categoria_enviar_id"
                            col="6"
                            :required="$es_masivo ? '' : 'required'" />

                        <x-form.select
                            label="Sub Familia o Servicio Contabilidad {{ $es_masivo ? '' : '(*)' }}"
                            name="servicio_enviar_id"
                            id="servicio_enviar_id"
                            icon="ri-service-line"
                            :options="$combo_enviar_servicio_id"
                            :value="$servicio_enviar_id"
                            col="6"
                            :required="$es_masivo ? '' : 'required'" />
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-lg-8">
                            <label class="label text-secondary fw-semibold mb-2 d-block">Indicadores de Destino:</label>
                            <div class="d-flex flex-wrap gap-2">
                                <label class="sic-sco-radio-pill" for="rad10">
                                    <input class="form-check-input sco-radio-ind" type="radio" name="indicadores" id="rad10" value="0" {{ $ind_elemento === 0 ? 'checked' : '' }}>
                                    <span>Estiba</span>
                                </label>
                                <label class="sic-sco-radio-pill" for="rad12">
                                    <input class="form-check-input sco-radio-ind" type="radio" name="indicadores" id="rad12" value="1" {{ $ind_elemento === 1 ? 'checked' : '' }}>
                                    <span>Transporte</span>
                                </label>
                                <label class="sic-sco-radio-pill" for="rad14">
                                    <input class="form-check-input sco-radio-ind" type="radio" name="indicadores" id="rad14" value="2" {{ $ind_elemento === 2 ? 'checked' : '' }}>
                                    <span>Centro de Costo</span>
                                </label>
                                <label class="sic-sco-radio-pill" for="rad16">
                                    <input class="form-check-input sco-radio-ind" type="radio" name="indicadores" id="rad16" value="3" {{ $ind_elemento === 3 ? 'checked' : '' }}>
                                    <span>Energía Eléctrica</span>
                                </label>
                                <label class="sic-sco-radio-pill" for="rad18">
                                    <input class="form-check-input sco-radio-ind" type="radio" name="indicadores" id="rad18" value="4" {{ $ind_elemento === 4 ? 'checked' : '' }}>
                                    <span>Sin indicador</span>
                                </label>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <label class="label text-secondary fw-semibold mb-2 d-block">Estado:</label>
                            <div class="d-flex flex-wrap gap-2">
                                <label class="sic-sco-radio-pill" for="rad6">
                                    <input class="form-check-input" type="radio" name="activo" id="rad6" value="1" {{ $estadoReg === 1 ? 'checked' : '' }}>
                                    <span class="text-success fw-semibold">Activado</span>
                                </label>
                                <label class="sic-sco-radio-pill" for="rad8">
                                    <input class="form-check-input" type="radio" name="activo" id="rad8" value="0" {{ $estadoReg === 0 ? 'checked' : '' }}>
                                    <span class="text-danger fw-semibold">Desactivado</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 2: VENTAS --}}
            <div class="tab-pane fade" id="sco-tab-ventas" role="tabpanel">
                <div class="sic-form-section">
                    <div class="sic-form-section-head">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sic-section-icon"><i class="bi bi-bag-check"></i></span>
                            <span class="sic-form-section-title">Cuentas Contables de Ventas</span>
                        </div>
                    </div>
                    <div class="row">
                        <x-form.select label="Cuenta contable relacionada" name="cuenta_contable_rel_id" id="cuenta_contable_rel_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_VENTA_RELACIONADO')" col="6" />
                        <x-form.select label="Cuenta contable relacionada no emitida" name="cuenta_contable_rel_ne_id" id="cuenta_contable_rel_ne_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA')" col="6" />
                        <x-form.select label="Cuenta contable tercero" name="cuenta_contable_ter_id" id="cuenta_contable_ter_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_VENTA_TERCERO')" col="6" />
                        <x-form.select label="Cuenta contable tercero no emitida" name="cuenta_contable_ter_ne_id" id="cuenta_contable_ter_ne_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_VENTA_TERCERO_NO_EMITIDA')" col="6" />
                        <x-form.select label="Cuenta contable costo venta" name="cuenta_contable_costo_venta_id" id="cuenta_contable_costo_venta_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_COSTO_VENTA')" col="6" />
                        <x-form.select label="Cuenta contable costo venta no emitida" name="cuenta_contable_costo_venta_ne_id" id="cuenta_contable_costo_venta_ne_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_COSTO_VENTA_NO_EMITIDA')" col="6" />
                    </div>
                </div>
            </div>

            {{-- TAB 3: COMPRAS, COSTO / GASTO --}}
            <div class="tab-pane fade" id="sco-tab-compras" role="tabpanel">
                <div class="sic-form-section">
                    <div class="sic-form-section-head">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sic-section-icon"><i class="bi bi-cart3"></i></span>
                            <span class="sic-form-section-title">Cuentas de Compras, Costo y Gasto</span>
                        </div>
                    </div>
                    <div class="row">
                        <x-form.select label="Cuenta contable compras" name="cuenta_contable_compra_id" id="cuenta_contable_compra_id" icon="ri-shopping-cart-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_COMPRA')" col="12" :disabled="$bloquearCta ? 'disabled' : ''" />
                        <x-form.select label="Cuenta contable costo" name="cuenta_contable_costo_id" id="cuenta_contable_costo_id" icon="ri-coins-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_COSTO')" col="6" />
                        <x-form.select label="Cuenta contable costo no emitido" name="cuenta_contable_costo_no_emitida_id" id="cuenta_contable_costo_no_emitida_id" icon="ri-coins-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_COSTO_NO_EMITIDA')" col="6" :disabled="$bloquearCta ? 'disabled' : ''" />
                        <x-form.select label="Cuenta contable gasto" name="cuenta_contable_gasto_id" id="cuenta_contable_gasto_id" icon="ri-wallet-3-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_GASTO')" col="6" />
                        <x-form.select label="Cuenta contable gasto no emitido" name="cuenta_contable_gasto_no_emitida_id" id="cuenta_contable_gasto_no_emitida_id" icon="ri-wallet-3-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_GASTO_NO_EMITIDA')" col="6" :disabled="$bloquearCta ? 'disabled' : ''" />
                    </div>
                </div>
            </div>

            {{-- TAB 4: OTRAS CUENTAS (oculta por paridad con meta) --}}
            <div class="tab-pane fade d-none ocultar" id="sco-tab-otras" role="tabpanel">
                <div class="sic-form-section">
                    <div class="row">
                        <x-form.select label="Cuenta contable consumo" name="cuenta_contable_consumo_id" id="cuenta_contable_consumo_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_CONSUMO')" col="12" />
                        <x-form.select label="Cuenta contable existencia" name="cuenta_contable_existencia_id" id="cuenta_contable_existencia_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_EXISTENCIA')" col="6" />
                        <x-form.select label="Cuenta contable existencia no emitida" name="cuenta_contable_existencia_ne_id" id="cuenta_contable_existencia_ne_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$v('COD_CUENTA_EXISTENCIA_NO_EMITIDA')" col="6" />
                    </div>
                </div>
            </div>

            {{-- TAB 5: DESTINO CENTRO DE COSTO --}}
            <div class="tab-pane fade" id="sco-tab-ccosto" role="tabpanel">
                <div class="sic-form-section">
                    <div class="sic-form-section-head">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sic-section-icon"><i class="bi bi-diagram-3"></i></span>
                            <span class="sic-form-section-title">Destino de Costo y Gasto (Centro de Costo)</span>
                        </div>
                    </div>
                    <div class="row">
                        <x-form.select label="Cuenta contable compras (Gasto Administrativo)" name="cuenta_contable_compra_gasto_admin_id" id="cuenta_contable_compra_gasto_admin_id" icon="ri-building-line" :options="$combo_cuentas" :value="$cat_admin['id']" col="12" />
                        <x-form.select label="Cuenta contable compras (Gasto Ventas)" name="cuenta_contable_compra_gasto_venta_id" id="cuenta_contable_compra_gasto_venta_id" icon="ri-store-2-line" :options="$combo_cuentas" :value="$cat_venta['id']" col="12" />
                        <x-form.select label="Cuenta contable compras (Gasto Producción)" name="cuenta_contable_compra_gasto_prod_id" id="cuenta_contable_compra_gasto_prod_id" icon="ri-settings-4-line" :options="$combo_cuentas" :value="$cat_prod['id']" col="12" />
                    </div>
                </div>
            </div>

            {{-- TAB 6: DESTINO ESTIBA --}}
            <div class="tab-pane fade" id="sco-tab-estiba" role="tabpanel">
                <div class="sic-form-section">
                    <div class="sic-form-section-head">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sic-section-icon"><i class="bi bi-box-seam"></i></span>
                            <span class="sic-form-section-title">Destino Costo y Gasto — Estiba (CGE)</span>
                        </div>
                    </div>
                    <div class="row">
                        <x-form.select label="Cuenta Costo No Emitido" name="cuenta_contable_costo_ne_id" id="cuenta_contable_costo_ne_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_ne['id']" col="6" />
                        <x-form.select label="Cuenta Gasto No Emitido" name="cuenta_contable_gasto_ne_id" id="cuenta_contable_gasto_ne_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_ne['id']" col="6" />
                        <x-form.select label="Cuenta Costo Arroz Cáscara" name="cuenta_contable_costo_cascara_id" id="cuenta_contable_costo_cascara_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_cascara['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Arroz Cáscara" name="cuenta_contable_gasto_cascara_id" id="cuenta_contable_gasto_cascara_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_cascara['id']" col="6" />
                        <x-form.select label="Cuenta Costo Producto Terminado y Subproducto" name="cuenta_contable_costo_pt_id" id="cuenta_contable_costo_pt_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_pt['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Producto Terminado y Subproducto" name="cuenta_contable_gasto_pt_id" id="cuenta_contable_gasto_pt_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_pt['id']" col="6" />
                        <x-form.select label="Cuenta Costo Pacas" name="cuenta_contable_costo_pacas_id" id="cuenta_contable_costo_pacas_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_pacas['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Pacas" name="cuenta_contable_gasto_pacas_id" id="cuenta_contable_gasto_pacas_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_pacas['id']" col="6" />
                        <x-form.select label="Cuenta Costo Envases" name="cuenta_contable_costo_envases_id" id="cuenta_contable_costo_envases_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_envases['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Envases" name="cuenta_contable_gasto_envases_id" id="cuenta_contable_gasto_envases_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_envases['id']" col="6" />
                        <x-form.select label="Cuenta Costo Fertilizantes" name="cuenta_contable_costo_fertilizantes_id" id="cuenta_contable_costo_fertilizantes_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_fertilizantes['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Fertilizantes" name="cuenta_contable_gasto_fertilizantes_id" id="cuenta_contable_gasto_fertilizantes_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_fertilizantes['id']" col="6" />
                        <x-form.select label="Cuenta Costo Materiales / Suministros" name="cuenta_contable_costo_suministros_id" id="cuenta_contable_costo_suministros_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_suministros['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Materiales / Suministros" name="cuenta_contable_gasto_suministros_id" id="cuenta_contable_gasto_suministros_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_suministros['id']" col="6" />
                    </div>
                </div>
            </div>

            {{-- TAB 7: DESTINO TRANSPORTE --}}
            <div class="tab-pane fade" id="sco-tab-transporte" role="tabpanel">
                <div class="sic-form-section">
                    <div class="sic-form-section-head">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sic-section-icon"><i class="bi bi-truck"></i></span>
                            <span class="sic-form-section-title">Destino Costo y Gasto — Transporte (CGT)</span>
                        </div>
                    </div>
                    <div class="row">
                        <x-form.select label="Cuenta Costo No Emitido" name="cuenta_contable_costo_transporte_ne_id" id="cuenta_contable_costo_transporte_ne_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_transporte_ne['id']" col="6" />
                        <x-form.select label="Cuenta Gasto No Emitido" name="cuenta_contable_gasto_transporte_ne_id" id="cuenta_contable_gasto_transporte_ne_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_transporte_ne['id']" col="6" />
                        <x-form.select label="Cuenta Costo Arroz Cáscara" name="cuenta_contable_costo_transporte_cascara_id" id="cuenta_contable_costo_transporte_cascara_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_transporte_cascara['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Arroz Cáscara" name="cuenta_contable_gasto_transporte_cascara_id" id="cuenta_contable_gasto_transporte_cascara_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_transporte_cascara['id']" col="6" />
                        <x-form.select label="Cuenta Costo Producto Terminado y Subproducto" name="cuenta_contable_costo_transporte_pt_id" id="cuenta_contable_costo_transporte_pt_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_transporte_pt['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Producto Terminado y Subproducto" name="cuenta_contable_gasto_transporte_pt_id" id="cuenta_contable_gasto_transporte_pt_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_transporte_pt['id']" col="6" />
                        <x-form.select label="Cuenta Costo Pacas" name="cuenta_contable_costo_transporte_pacas_id" id="cuenta_contable_costo_transporte_pacas_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_transporte_pacas['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Pacas" name="cuenta_contable_gasto_transporte_pacas_id" id="cuenta_contable_gasto_transporte_pacas_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_transporte_pacas['id']" col="6" />
                        <x-form.select label="Cuenta Costo Envases" name="cuenta_contable_costo_transporte_envases_id" id="cuenta_contable_costo_transporte_envases_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_transporte_envases['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Envases" name="cuenta_contable_gasto_transporte_envases_id" id="cuenta_contable_gasto_transporte_envases_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_transporte_envases['id']" col="6" />
                        <x-form.select label="Cuenta Costo Fertilizantes" name="cuenta_contable_costo_transporte_fertilizantes_id" id="cuenta_contable_costo_transporte_fertilizantes_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_transporte_fertilizantes['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Fertilizantes" name="cuenta_contable_gasto_transporte_fertilizantes_id" id="cuenta_contable_gasto_transporte_fertilizantes_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_transporte_fertilizantes['id']" col="6" />
                        <x-form.select label="Cuenta Costo Materiales / Suministros" name="cuenta_contable_costo_transporte_suministros_id" id="cuenta_contable_costo_transporte_suministros_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_costo_transporte_suministros['id']" col="6" />
                        <x-form.select label="Cuenta Gasto Materiales / Suministros" name="cuenta_contable_gasto_transporte_suministros_id" id="cuenta_contable_gasto_transporte_suministros_id" icon="ri-booklet-line" :options="$combo_cuentas" :value="$cat_gasto_transporte_suministros['id']" col="6" />
                    </div>
                </div>
            </div>

            {{-- TAB 8: DESTINO ENERGÍA ELÉCTRICA --}}
            <div class="tab-pane fade" id="sco-tab-energia" role="tabpanel">
                <div class="sic-form-section">
                    <div class="sic-form-section-head">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sic-section-icon"><i class="bi bi-lightning-charge"></i></span>
                            <span class="sic-form-section-title">Destino Energía Eléctrica (CEE — Suma 100%)</span>
                        </div>
                    </div>
                    <div class="row align-items-end">
                        <x-form.select label="Cuenta Gasto Producción" name="cuenta_contable_energia_prod_id" id="cuenta_contable_energia_prod_id" icon="ri-flashlight-line" :options="$combo_cuentas" :value="$cat_energia_prod['id']" col="8" />
                        <x-form.input label="% Producción" name="porcentaje_producccion" type="number" icon="ri-percent-line" :value="$cat_energia_prod['nro_orden']" col="4" />

                        <x-form.select label="Cuenta Gasto Administrativo" name="cuenta_contable_energia_admi_id" id="cuenta_contable_energia_admi_id" icon="ri-flashlight-line" :options="$combo_cuentas" :value="$cat_energia_admi['id']" col="8" />
                        <x-form.input label="% Administrativo" name="porcentaje_administracion" type="number" icon="ri-percent-line" :value="$cat_energia_admi['nro_orden']" col="4" />
                    </div>
                </div>
            </div>
        </div>

        <div class="sic-modal-footer mt-3">
            <div class="sic-modal-footer-hint">
                <i class="bi bi-shield-check"></i>
                <span>Los cambios se guardarán de forma transaccional en <code>WEB.SERV_CONT_SERV_OSIRIS</code>.</span>
            </div>
            <div class="sic-modal-footer-actions">
                <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
                    <i class="bi bi-x-lg"></i> Cancelar
                </button>
                <button type="submit" class="sic-btn sic-btn-save sic-btn-lg btn-guardar-servicio-contabilidad-osiris">
                    <i class="bi bi-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</form>
