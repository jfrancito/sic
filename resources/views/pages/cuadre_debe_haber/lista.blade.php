@extends('layouts.app')

@section('title', 'Cuadre Debe Haber')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Cuadre Debe Haber</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Cuadre Debe Haber</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="cuadredebehaber" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">balance</span>
                    <div>
                        <h6 class="sic-panel-title">CUADRE DEBE HABER</h6>
                        <span class="sic-panel-subtitle">{{ Session::get('empresa')->NOM_EMPR }}</span>
                    </div>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscarcuadredh">
                        <i class="bi bi-search"></i> GENERAR CUADRE
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel exportarcuadredh ocultar" id="btnExportarCuadreDH">
                        <i class="bi bi-file-earmark-excel"></i> Exportar a Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <form id="formFiltrosCuadreDH" novalidate>
                    <div class="row g-2 sic-filtros">
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Año" name="anio" id="anio" :options="$combo_anio"
                                value="" icon="ri-calendar-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Periodo Inicio" name="periodo_inicio_id" id="periodo_inicio_id"
                                :options="$combo_periodo" :value="$sel_periodo" icon="ri-calendar-event-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Periodo Fin" name="periodo_fin_id" id="periodo_fin_id"
                                :options="$combo_periodo" :value="$sel_periodo" icon="ri-calendar-check-line" col="12" required="required" />
                        </div>
                    </div>
                </form>

                {{-- Dashboard de resultados (visible tras consultar) --}}
                <div id="bloqueResultadosCuadreDH" class="ocultar">
                    <div class="sic-cc-kpi-grid mb-3">
                        <div class="sic-cc-kpi-card sic-cc-kpi-total">
                            <div class="sic-cc-kpi-label">Total Asientos</div>
                            <div class="sic-cc-kpi-value" id="kpiTotalRegistros">0</div>
                        </div>
                        <div class="sic-cc-kpi-card sic-cc-kpi-ok">
                            <div class="sic-cc-kpi-label"><i class="bi bi-check-circle me-1"></i> Cuadran</div>
                            <div class="sic-cc-kpi-value" id="kpiTotalOk">0</div>
                        </div>
                        <div class="sic-cc-kpi-card sic-cc-kpi-error">
                            <div class="sic-cc-kpi-label"><i class="bi bi-exclamation-circle me-1"></i> Con Error</div>
                            <div class="sic-cc-kpi-value" id="kpiTotalError">0</div>
                        </div>
                    </div>

                    <div class="sic-leyenda-bar mb-2">
                        <span class="sic-leyenda-label">FILTROS:</span>
                        <div class="sic-pill-group">
                            <button type="button" class="sic-filter-pill sic-pill-err active" data-filter="all">
                                <i class="bi bi-exclamation-circle"></i> TODOS LOS ERRORES
                                <span class="sic-pill-badge" id="badgeErrAll">0</span>
                            </button>
                            <button type="button" class="sic-filter-pill sic-pill-v1" data-filter="v1">
                                <i class="bi bi-x-circle"></i> V1: Debe ≠ Haber
                                <span class="sic-pill-badge" id="badgeErrV1">0</span>
                            </button>
                            <button type="button" class="sic-filter-pill sic-pill-v2" data-filter="v2">
                                <i class="bi bi-x-circle"></i> V2: Mov. Descuadrados
                                <span class="sic-pill-badge" id="badgeErrV2">0</span>
                            </button>
                            <button type="button" class="sic-filter-pill sic-pill-v3" data-filter="v3">
                                <i class="bi bi-x-circle"></i> V3: Asiento ≠ Mov.
                                <span class="sic-pill-badge" id="badgeErrV3">0</span>
                            </button>
                        </div>
                    </div>

                    <small class="text-muted d-block mb-2">
                        <i class="bi bi-info-circle me-1"></i> Doble clic en una fila para ver el detalle de movimientos.
                    </small>

                    <div id="tablaCuadreDebeHaber" class="sic-tabulator"></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detalle Movimientos --}}
<div class="modal fade sic-modal" id="modalDetalleMovDH" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                    <div class="sic-modal-meta">
                        <h5 class="modal-title">Detalle de Movimientos</h5>
                        <span class="sic-modal-pill sic-modal-pill-code" id="modalCodAsiento"></span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="sic-resumen-mov mb-3" id="resumenMovDH"></div>

                <div class="sic-form-section mb-3">
                    <div class="row g-3" id="infoCabeceraAsientoDH">
                        <div class="col-6 col-md-3">
                            <small class="sic-meta-label">Fecha Asiento</small>
                            <div class="sic-meta-val" id="detFechaAsiento">-</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="sic-meta-label">Serie - Nro Doc</small>
                            <div class="sic-meta-val" id="detSerieDoc">-</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="sic-meta-label">Debe Asiento</small>
                            <div class="sic-meta-val text-success fw-bold" id="detDebeAsiento">0.00</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="sic-meta-label">Haber Asiento</small>
                            <div class="sic-meta-val text-danger fw-bold" id="detHaberAsiento">0.00</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <small class="sic-meta-label">Tipo Documento</small>
                            <div class="sic-meta-val" id="detTipoDoc">-</div>
                        </div>
                        <div class="col-12 col-md-8">
                            <small class="sic-meta-label">Glosa Asiento</small>
                            <div class="sic-meta-val fst-italic" id="detGlosaAsiento">-</div>
                        </div>
                    </div>
                </div>

                <div id="tablaDetalleMovDH" class="sic-tabulator"></div>
            </div>
            <div class="modal-footer sic-modal-footer">
                <div class="sic-modal-footer-hint">
                    <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelMovDH">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
                <div class="sic-modal-footer-actions">
                    <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/cuadre_debe_haber.js?v=' . $version) }}"></script>
@endpush
