@extends('layouts.app')

@section('title', 'Configuración de Porcentaje de Depreciación')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Configuración de Porcentaje de Depreciación</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Activos Fijos</span></li>
        <li><span>Porcentaje de Depreciación</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="porcentajedepreciacion" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">percent</span>
                    <h6 class="sic-panel-title">Tasas de Depreciación y Cuentas Contables</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft" id="btnRecargarDepreciacion">
                        <i class="bi bi-arrow-clockwise"></i> Recargar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelDepreciacion">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <div class="row align-items-end">
                    <x-form.input label="Filtrar categoría" name="filtroPorcentajeDepreciacion"
                        icon="ri-search-line" value=""
                        placeholder="Buscar por código, categoría, descripción o cuenta contable…"
                        col="6" />
                    <div class="col-lg-6 mb-4 text-lg-end">
                        <span class="sic-mr-hint">
                            <i class="bi bi-hand-index-thumb"></i>
                            Doble clic en una fila o clic en Editar para configurar cuentas y tasa (%)
                        </span>
                    </div>
                </div>

                <div id="tablaPorcentajeDepreciacion" class="sic-tabulator"
                    data-datos="{{ json_encode($listacategoria, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Premium: Editar Cuentas y Tasa de Depreciación --}}
<div class="modal fade sic-modal" id="modalEditarCuentasCategoria" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon"><i class="bi bi-sliders2-vertical"></i></div>
                    <div class="sic-modal-meta">
                        <h5 class="modal-title">Editar Cuentas y Tasa de Depreciación</h5>
                        <div class="sic-modal-pills">
                            <span class="sic-modal-pill sic-modal-pill-edit">CONFIGURACIÓN</span>
                            <span class="sic-modal-pill sic-modal-pill-code" id="modalCatCodigoPill"></span>
                            <span class="sic-modal-pill sic-modal-pill-new" id="modalCatNombrePill"></span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="formEditarCuentasCategoria" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="modal_cat_id" name="id" value="">

                    <div class="sic-form-section">
                        <div class="sic-form-section-head">
                            <div class="sic-form-section-title">
                                <span class="sic-section-icon"><i class="bi bi-journal-bookmark-fill"></i></span>
                                <span>Cuentas Contables y Tasa Anual</span>
                            </div>
                            <span class="sic-badge-req">Tasa entre 0% y 100%</span>
                        </div>

                        <div class="row">
                            <x-form.select label="Cta. Activo" name="modal_cuenta_activo" id="modal_cuenta_activo"
                                :options="$combo_cuentas" value=""
                                icon="ri-bank-card-line" col="6" />

                            <x-form.select label="Cta. Haber (Dep.)" name="modal_cuenta_haber" id="modal_cuenta_haber"
                                :options="$combo_cuentas" value=""
                                icon="ri-scales-3-line" col="6" />
                        </div>

                        <div class="row">
                            <x-form.select label="Cta. Admi" name="modal_cuenta_debe_admi" id="modal_cuenta_debe_admi"
                                :options="$combo_cuentas" value=""
                                icon="ri-building-2-line" col="6" />

                            <x-form.select label="Cta. Vtas" name="modal_cuenta_debe_vtas" id="modal_cuenta_debe_vtas"
                                :options="$combo_cuentas" value=""
                                icon="ri-store-2-line" col="6" />
                        </div>

                        <div class="row">
                            <x-form.select label="Cta. Prod" name="modal_cuenta_debe_prod" id="modal_cuenta_debe_prod"
                                :options="$combo_cuentas" value=""
                                icon="ri-settings-4-line" col="6" />

                            <x-form.input label="Tasa Depreciación (%) (*)" name="modal_tasa_depreciacion"
                                id="modal_tasa_depreciacion" type="number" step="0.01" min="0" max="100"
                                icon="ri-percent-line" value="0.00" placeholder="0.00" col="6" required="required" />
                        </div>
                    </div>
                </div>

                <div class="sic-modal-footer">
                    <div class="sic-modal-footer-hint">
                        <i class="bi bi-shield-check"></i> Los cambios se guardan directamente en <code>WEB.categoriaactivofijo</code>
                    </div>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="sic-btn sic-btn-save sic-btn-lg" id="btnGuardarCuentasModal">
                            <i class="bi bi-check2-circle"></i> Guardar Cambios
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
<script src="{{ asset('js/app/porcentaje_depreciacion.js?v=' . $version) }}"></script>
@endpush
