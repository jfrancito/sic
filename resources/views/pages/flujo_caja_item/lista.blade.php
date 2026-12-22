@extends('layouts.app')

@section('title', 'Registro de Flujo Caja e Ítem Movimiento')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Registro de Flujo Caja e Ítem Movimiento</h5>
        <div class="mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
                <span class="mx-1">&middot;</span>
                <i class="bi bi-arrow-repeat me-1"></i>Replicación automática en todas las empresas
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Flujo Caja e Ítem Movimiento</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="flujocajaitem"
    data-idopcion="{{ $idopcion }}"
    data-cod-empresa="{{ $cod_empresa }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-primary">swap_horiz</span>
                        <h6 class="sic-panel-title">Flujo Caja e Ítem Movimiento</h6>
                    </div>
                    <div class="sic-legend">
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-activo"></span> Ingreso (1) / Activo</span>
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-inactivo"></span> Salida (-1) / Inactivo</span>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelFci">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                {{-- Pestañas principales --}}
                <ul class="nav sic-tabs-pills mb-4" id="tabsFlujoCajaItem" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-btn-fc" data-bs-toggle="tab"
                            data-bs-target="#tab-flujo-caja" type="button" role="tab"
                            aria-controls="tab-flujo-caja" aria-selected="true">
                            <i class="bi bi-cash-coin"></i>
                            <span>Flujo Caja</span>
                            <span class="sic-tab-count" id="countFlujoCaja">{{ count($lista_flujo_caja) }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-btn-im" data-bs-toggle="tab"
                            data-bs-target="#tab-item-movimiento" type="button" role="tab"
                            aria-controls="tab-item-movimiento" aria-selected="false">
                            <i class="bi bi-list-ul"></i>
                            <span>Ítem Movimiento</span>
                            <span class="sic-tab-count" id="countItemMovimiento">{{ count($lista_item_movimiento) }}</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    {{-- ==================== TAB 1: FLUJO CAJA ==================== --}}
                    <div class="tab-pane fade show active" id="tab-flujo-caja" role="tabpanel" aria-labelledby="tab-btn-fc">
                        <div class="row align-items-end">
                            <x-form.select label="Empresa" name="fc_filtro_empresa" id="fc_filtro_empresa"
                                :options="$combo_empresas" :value="$cod_empresa"
                                icon="ri-building-line" col="4" />

                            <x-form.input label="Filtrar en la tabla" name="filtroFlujoCaja"
                                icon="ri-search-line" value=""
                                placeholder="Buscar por código, nombre, movimiento o usuario…" col="4" />

                            <div class="col-lg-4 mb-4">
                                <div class="d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                                    <button type="button" id="btnFcListar" class="sic-btn sic-btn-soft">
                                        <i class="bi bi-arrow-clockwise"></i> Listar
                                    </button>
                                    <button type="button" id="btnFcNuevo" class="sic-btn sic-btn-primary">
                                        <i class="bi bi-plus-lg"></i> Nuevo Flujo Caja
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div id="tablaFlujoCaja" class="sic-tabulator"
                            data-datos="{{ json_encode($lista_flujo_caja, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>

                    {{-- ==================== TAB 2: ÍTEM MOVIMIENTO ==================== --}}
                    <div class="tab-pane fade" id="tab-item-movimiento" role="tabpanel" aria-labelledby="tab-btn-im">
                        <div class="row align-items-end">
                            <x-form.select label="Empresa" name="im_filtro_empresa" id="im_filtro_empresa"
                                :options="$combo_empresas" :value="$cod_empresa"
                                icon="ri-building-line" col="4" />

                            <x-form.input label="Filtrar en la tabla" name="filtroItemMovimiento"
                                icon="ri-search-line" value=""
                                placeholder="Buscar por código, nombre, tipo, movimiento o usuario…" col="4" />

                            <div class="col-lg-4 mb-4">
                                <div class="d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                                    <button type="button" id="btnImListar" class="sic-btn sic-btn-soft">
                                        <i class="bi bi-arrow-clockwise"></i> Listar
                                    </button>
                                    <button type="button" id="btnImNuevo" class="sic-btn sic-btn-primary">
                                        <i class="bi bi-plus-lg"></i> Nuevo Ítem Movimiento
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div id="tablaItemMovimiento" class="sic-tabulator"
                            data-datos="{{ json_encode($lista_item_movimiento, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ==================== MODAL FLUJO CAJA ==================== --}}
<div class="modal fade sic-modal sic-modal-compact" id="modalFlujoCaja" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon"><i class="bi bi-cash-coin"></i></div>
                    <div class="sic-modal-meta">
                        <h5 class="modal-title" id="modalFlujoCajaTitle">Nuevo Flujo Caja</h5>
                        <div class="sic-modal-pills">
                            <span class="sic-modal-pill sic-modal-pill-new" id="pillModoFC">NUEVO</span>
                            <span class="sic-modal-pill sic-modal-pill-code">REPLICACIÓN MULTI-EMPRESA</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="formFlujoCaja" class="d-flex flex-column overflow-hidden h-100" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="fc_cod_flujo_caja" value="">

                    <div class="sic-form-section mb-3">
                        <div class="sic-form-section-head">
                            <div class="sic-form-section-title">
                                <span class="sic-section-icon"><i class="bi bi-info-circle-fill"></i></span>
                                <span>Datos del Flujo de Caja</span>
                            </div>
                            <span class="sic-badge-req">Campos (*) obligatorios</span>
                        </div>

                        <div class="row g-3 align-items-end">
                            <div class="col-lg-5">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary">Empresa Base</label>
                                    <div class="form-group position-relative">
                                        <input type="hidden" id="fc_empresa" value="{{ $cod_empresa }}">
                                        <input type="text" class="form-control ps-5 h-55 bg-light fw-semibold"
                                            value="{{ Session::get('empresa')->NOM_EMPR ?? '' }}" readonly>
                                        <i class="ri-building-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-2">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary">Código</label>
                                    <div class="form-group position-relative">
                                        <input type="text" name="fc_codigo" id="fc_codigo"
                                            class="form-control ps-5 h-55 sic-uppercase"
                                            value="" placeholder="Opcional" maxlength="20">
                                        <i class="ri-barcode-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                    </div>
                                </div>
                            </div>

                            <x-form.select label="Movimiento (*)" name="fc_movimiento" id="fc_movimiento"
                                :options="['1' => 'Ingreso', '-1' => 'Salida']" value="1"
                                icon="ri-arrow-left-right-line" col="3" required="required" />

                            <div class="col-lg-2">
                                <div class="form-group mb-4">
                                    <div class="d-flex flex-column gap-2">
                                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                            <input class="form-check-input mt-0" type="checkbox" id="fc_activo" checked>
                                            <label class="form-check-label fw-semibold mb-0" for="fc_activo">Activo</label>
                                        </div>
                                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                            <input class="form-check-input mt-0" type="checkbox" id="fc_estado" checked>
                                            <label class="form-check-label fw-semibold mb-0" for="fc_estado">Estado</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 align-items-end">
                            <x-form.input label="Nombre (*)" name="fc_nombre" id="fc_nombre"
                                icon="ri-edit-line" value="" placeholder="Nombre del flujo de caja"
                                class="sic-uppercase" col="6" required="required" />

                            <x-form.select label="Tipo Flujo (*)" name="fc_tipo_flujo" id="fc_tipo_flujo"
                                :options="$combo_tipos_flujo" value=""
                                icon="ri-flow-chart" col="6" required="required" />
                        </div>
                    </div>

                    <div class="sic-form-section">
                        <div class="sic-form-section-head">
                            <div class="sic-form-section-title">
                                <span class="sic-section-icon"><i class="bi bi-link-45deg"></i></span>
                                <span>Ítems de Movimiento Asociados</span>
                            </div>
                            <span class="sic-badge-req" id="badgeCountFcItems">0 ítems</span>
                        </div>

                        <div class="row align-items-end">
                            <x-form.select label="Ítem Movimiento" name="fc_cmb_item_mov" id="fc_cmb_item_mov"
                                :options="['' => 'SELECCIONE OPCION']" value=""
                                icon="ri-price-tag-3-line" col="9" />

                            <div class="col-lg-3">
                                <div class="form-group mb-4">
                                    <button type="button" id="btnFcAgregarItem" class="sic-btn sic-btn-primary w-100">
                                        <i class="bi bi-plus-lg"></i> Añadir Ítem
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div id="tablaFcItemsDetalle" class="sic-tabulator"></div>
                    </div>
                </div>

                <div class="sic-modal-footer">
                    <div class="sic-modal-footer-hint">
                        <i class="bi bi-arrow-repeat"></i> Al guardar se replica automáticamente en todas las empresas activas
                    </div>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="sic-btn sic-btn-save sic-btn-lg" id="btnFcGuardar">
                            <i class="bi bi-save"></i> Guardar y Replicar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ==================== MODAL ÍTEM MOVIMIENTO ==================== --}}
<div class="modal fade sic-modal" id="modalItemMovimiento" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon"><i class="bi bi-list-check"></i></div>
                    <div class="sic-modal-meta">
                        <h5 class="modal-title" id="modalItemMovTitle">Nuevo Ítem Movimiento</h5>
                        <div class="sic-modal-pills">
                            <span class="sic-modal-pill sic-modal-pill-new" id="pillModoIM">NUEVO</span>
                            <span class="sic-modal-pill sic-modal-pill-code">REPLICACIÓN MULTI-EMPRESA</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="formItemMovimiento" class="d-flex flex-column overflow-hidden h-100" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="im_cod_item_mov" value="">

                    <div class="sic-form-section">
                        <div class="sic-form-section-head">
                            <div class="sic-form-section-title">
                                <span class="sic-section-icon"><i class="bi bi-tags-fill"></i></span>
                                <span>Datos del Ítem Movimiento</span>
                            </div>
                            <span class="sic-badge-req">Campos (*) obligatorios</span>
                        </div>

                        <div class="row g-3 align-items-end">
                            <div class="col-lg-6">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary">Empresa Base</label>
                                    <div class="form-group position-relative">
                                        <input type="hidden" id="im_empresa" value="{{ $cod_empresa }}">
                                        <input type="text" class="form-control ps-5 h-55 bg-light fw-semibold"
                                            value="{{ Session::get('empresa')->NOM_EMPR ?? '' }}" readonly>
                                        <i class="ri-building-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                    </div>
                                </div>
                            </div>

                            <x-form.input label="Código" name="im_codigo" id="im_codigo"
                                icon="ri-barcode-line" value="" placeholder="Opcional" maxlength="20"
                                class="sic-uppercase" col="3" />

                            <div class="col-lg-3">
                                <div class="form-group mb-4">
                                    <div class="d-flex flex-column gap-2">
                                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                            <input class="form-check-input mt-0" type="checkbox" id="im_activo" checked>
                                            <label class="form-check-label fw-semibold mb-0" for="im_activo">Activo</label>
                                        </div>
                                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                            <input class="form-check-input mt-0" type="checkbox" id="im_estado" checked>
                                            <label class="form-check-label fw-semibold mb-0" for="im_estado">Estado</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 align-items-end">
                            <x-form.input label="Nombre (*)" name="im_nombre" id="im_nombre"
                                icon="ri-edit-line" value="" placeholder="Nombre del ítem movimiento"
                                class="sic-uppercase" col="6" required="required" />

                            <x-form.select label="Tipo Ítem Movimiento (*)" name="im_tipo_item" id="im_tipo_item"
                                :options="$combo_tipos_item_mov" value=""
                                icon="ri-folder-2-line" col="6" required="required" />
                        </div>

                        <div class="row g-3 align-items-end">
                            <x-form.select label="Movimiento (*)" name="im_movimiento" id="im_movimiento"
                                :options="['1' => 'Ingreso', '-1' => 'Salida']" value="1"
                                icon="ri-arrow-left-right-line" col="4" required="required" />
                        </div>
                    </div>
                </div>

                <div class="sic-modal-footer">
                    <div class="sic-modal-footer-hint">
                        <i class="bi bi-arrow-repeat"></i> Al guardar se replica automáticamente en todas las empresas activas
                    </div>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="sic-btn sic-btn-save sic-btn-lg" id="btnImGuardar">
                            <i class="bi bi-save"></i> Guardar y Replicar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/flujo_caja_item.js?v=' . $version) }}"></script>
@endpush
