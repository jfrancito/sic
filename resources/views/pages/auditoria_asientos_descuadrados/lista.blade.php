@extends('layouts.app')

@section('title', 'Auditoría de Asientos Descuadrados')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Auditoría de Asientos Descuadrados</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Auditoría Descuadrados</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="auditoriaDescuadradosPage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">troubleshoot</span>
                    <h6 class="sic-panel-title">Auditoría de Asientos Descuadrados, Compras Inactivas y TC SUNAT</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarAD">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelAD">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="sic-form-section mb-4">
                    <div class="row align-items-end">
                        <x-form.select label="Año (*)" name="anio" id="ad_anio"
                            :options="$combo_anio" :value="$anio" icon="ri-calendar-line" col="4" />
                        <x-form.select label="Mes Inicio (*)" name="mes_ini" id="ad_mes_ini"
                            :options="$combo_mes" value="1" icon="ri-calendar-event-line" col="4" />
                        <x-form.select label="Mes Fin (*)" name="mes_fin" id="ad_mes_fin"
                            :options="$combo_mes" value="12" icon="ri-calendar-check-line" col="4" />
                    </div>
                </div>

                <ul class="nav sic-tabs-pills mb-3" id="tabsAuditoriaAD" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-ad-desc" type="button" role="tab">
                            Asientos Descuadrados <span class="sic-tab-count" id="cntAdDesc">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-ad-comp" type="button" role="tab">
                            Compras con Asiento Inactivo <span class="sic-tab-count" id="cntAdComp">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-ad-tc" type="button" role="tab">
                            TC Diferente a SUNAT <span class="sic-tab-count" id="cntAdTc">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-ad-desc" role="tabpanel">
                        <div id="tablaAdDesc" class="sic-tabulator"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-ad-comp" role="tabpanel">
                        <div id="tablaAdComp" class="sic-tabulator"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-ad-tc" role="tabpanel">
                        <div id="tablaAdTc" class="sic-tabulator"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detalle y Regularización de Asiento --}}
<div class="modal fade sic-modal" id="modalDetalleAD" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header sic-modal-header-wrap">
                <div class="d-flex align-items-center gap-3">
                    <div class="sic-modal-icon"><i class="bi bi-wrench-adjustable"></i></div>
                    <div class="sic-modal-meta"><h6 class="modal-title mb-0" id="tituloModalAD">Detalle y Regularización</h6></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="tablaMovsAD" class="mb-4"></div>
                <div class="sic-form-section">
                    <h6 class="fw-bold text-primary mb-3">Agregar Línea de Regularización</h6>
                    <input type="hidden" id="ad_reg_cod_asiento" value="">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="label text-secondary">Cuenta Contable (*)</label>
                            <select id="ad_reg_cuenta" class="form-select form-select-sm" style="height:38px;"></select>
                        </div>
                        <div class="col-md-2">
                            <label class="label text-secondary">Lado (*)</label>
                            <select id="ad_reg_tipo" class="form-select form-select-sm" style="height:38px;">
                                <option value="D">DEBE</option>
                                <option value="H">HABER</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="label text-secondary">Monto MN (*)</label>
                            <input type="number" step="0.0001" id="ad_reg_monto_mn" class="form-control form-control-sm" style="height:38px;" value="0">
                        </div>
                        <div class="col-md-2">
                            <label class="label text-secondary">Monto ME</label>
                            <input type="number" step="0.0001" id="ad_reg_monto_me" class="form-control form-control-sm" style="height:38px;" value="0">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="sic-btn sic-btn-save w-100" style="height:38px;" id="btnAgregarLineaAD">
                                <i class="bi bi-plus-circle"></i> Agregar
                            </button>
                        </div>
                        <div class="col-12 mt-2">
                            <input type="text" id="ad_reg_glosa" class="form-control" value="REGULARIZACION DE ASIENTO" placeholder="Glosa">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer sic-modal-footer">
                <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/auditoria_asientos_descuadrados.js?v=' . $version) }}"></script>
@endpush
