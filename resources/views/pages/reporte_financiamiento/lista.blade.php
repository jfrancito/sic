@extends('layouts.app')

@section('title', 'Reporte Financiamiento')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Reporte Financiamiento</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Reportes</span></li>
        <li><span>Reporte Financiamiento</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="reporte_financiamiento" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_balance</span>
                    <h6 class="sic-panel-title">Reporte Financiamiento</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft" id="btnBuscarFinanciamiento">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelFin">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form id="formFiltroFinanciamiento" method="POST" target="_blank"
                      action="{{ url('/descargar-archivo-reporte-financiamiento') }}" novalidate>
                    @csrf
                    <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                    <div class="row g-2 sic-filtros align-items-end mb-2">
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.input
                                col="12"
                                type="date"
                                name="startDate"
                                id="startDate"
                                label="Fecha Inicio"
                                icon="ri-calendar-line"
                                :value="$fecha_inicio"
                                required="required"
                            />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.input
                                col="12"
                                type="date"
                                name="endDate"
                                id="endDate"
                                label="Fecha Fin"
                                icon="ri-calendar-check-line"
                                :value="$fecha_fin"
                                required="required"
                            />
                        </div>
                    </div>
                </form>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pt-2 border-top">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-secondary small">Mostrar</span>
                        <select id="rfPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="5000" selected>5000</option>
                        </select>
                        <span class="text-secondary small">registros</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <label for="filtroFinanciamiento" class="mb-0 text-secondary small">Buscar:</label>
                        <input type="search" id="filtroFinanciamiento" class="form-control form-control-sm sic-buscador"
                               placeholder="Buscar en la tabla...">
                    </div>
                </div>

                <div id="tablaFinanciamiento" class="sic-tabulator" data-datos="[]"></div>
                <div class="text-secondary small mt-2">
                    <i class="ri-information-line me-1"></i>Doble clic sobre un pagaré para asociar su fecha de pago.
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Asociar Fecha de Pago --}}
<div class="modal fade sic-modal" id="modalAsociarFechaPago" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon"><i class="ri-calendar-check-line"></i></div>
                    <div class="sic-modal-meta">
                        <h5 class="modal-title mb-0">Asociar Fecha de Pago</h5>
                        <span class="sic-modal-pill-code" id="lblNroPagareModal"></span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="formAsociarFechaPago" novalidate>
                <div class="modal-body">
                    <ul class="nav sic-tabs-pills mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" type="button" role="tab" aria-selected="true">
                                <i class="ri-settings-3-line me-1"></i> Configuración
                            </button>
                        </li>
                    </ul>
                    <div class="sic-form-section">
                        <div class="sic-form-section-head">
                            <span class="sic-section-icon"><i class="ri-edit-line"></i></span>
                            <span>Asociar fecha pago</span>
                            <span class="sic-badge-req">Obligatorio</span>
                        </div>
                        <input type="hidden" id="modalNroPagare" name="nroPagare">
                        <div class="row g-2">
                            <div class="col-12">
                                <x-form.input
                                    col="12"
                                    type="date"
                                    name="fechapago"
                                    id="fechapago"
                                    label="Fecha Pago"
                                    icon="ri-calendar-event-line"
                                    value=""
                                    required="required"
                                />
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer sic-modal-footer">
                    <span class="sic-modal-footer-hint">Se actualizará en FIN_CONFIGURACION</span>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="sic-btn sic-btn-save sic-btn-lg" id="btnGuardarFechaPago">
                            <i class="ri-save-line"></i> Guardar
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
    <script src="{{ asset('js/app/reporte_financiamiento.js?v=' . $version) }}"></script>
@endpush
