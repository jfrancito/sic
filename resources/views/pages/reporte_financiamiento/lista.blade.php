@extends('layouts.app')
@section('title', 'Reporte Financiamiento')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Reporte Financiamiento</li>
@endsection

@section('content')
    <div class="row" id="reporte_financiamiento" data-idopcion="{{ $idopcion }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Reporte Financiamiento</h4>
                            <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                        </div>
                        <div class="sic-toolbar d-flex flex-wrap gap-2">
                            <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarFinanciamiento">
                                <i class="ri-search-line"></i> Buscar
                            </button>
                            <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelFin">
                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                            </button>
                        </div>
                    </div>

                    <form id="formFiltroFinanciamiento" method="POST" target="_blank"
                          action="{{ url('/descargar-archivo-reporte-financiamiento') }}" novalidate>
                        @csrf
                        <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                        <div class="row g-3 mb-2">
                            <x-form.input
                                col="4"
                                type="date"
                                name="startDate"
                                label="Fecha Inicio"
                                icon="ri-calendar-line"
                                :value="$fecha_inicio"
                                required="required"
                            />
                            <x-form.input
                                col="4"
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
                            <select id="rfPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100" selected>100</option>
                                <option value="500">500</option>
                                <option value="1000">1000</option>
                            </select>
                            <span class="text-secondary small">registros</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <label for="filtroFinanciamiento" class="mb-0 text-secondary small">Buscar:</label>
                            <input type="search" id="filtroFinanciamiento" class="form-control sic-buscador"
                                   placeholder="Buscar en la tabla...">
                        </div>
                    </div>

                    <div id="tablaFinanciamiento" class="sic-tabulator" data-datos="[]"></div>
                    <div id="rfTableInfo" class="text-secondary small mt-2">Mostrando registros del 0 al 0 de un total de 0 registros (doble clic en una fila para asociar fecha de pago)</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Asociar Fecha de Pago --}}
    <div class="modal fade sic-modal" id="modalAsociarFechaPago" tabindex="-1" aria-hidden="true">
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
                        <div class="sic-form-section">
                            <div class="sic-form-section-head">
                                <span class="sic-section-icon"><i class="ri-edit-line"></i></span>
                                <span>Datos del Pagaré</span>
                                <span class="sic-badge-req">Obligatorio</span>
                            </div>
                            <input type="hidden" id="modalNroPagare" name="nroPagare">
                            <div class="row g-3">
                                <x-form.input
                                    col="12"
                                    type="date"
                                    name="fechapago"
                                    label="Fecha de Pago"
                                    icon="ri-calendar-event-line"
                                    value=""
                                    required="required"
                                />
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
