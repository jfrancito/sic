@extends('layouts.app')

@section('title', 'Gestión de Conciliar Cuentas')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Gestión de Conciliar Cuentas</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Conciliar Cuentas</span></li>
    </ul>
</div>
@endsection

@section('content')
@php
    $countTodos          = count($reporte_conciliado);
    $countSoloSic        = 0;
    $countSoloSiempresoft = 0;
    $countCoincide       = 0;
    $countDesconocido    = 0;

    foreach ($reporte_conciliado as $item) {
        $est = $item['ESTADO'] ?? '';
        if ($est === 'SOLO_SIC') {
            $countSoloSic++;
        } elseif ($est === 'SOLO_SIEMPRESOFT') {
            $countSoloSiempresoft++;
        } elseif ($est === 'COINCIDE') {
            $countCoincide++;
        } else {
            $countDesconocido++;
        }
    }
@endphp

<div class="row" id="conciliarcuentas" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">compare_arrows</span>
                    <div>
                        <h6 class="sic-panel-title">Consultar Conciliación Gvy</h6>
                        <span class="sic-panel-subtitle">Elige el archivo Excel y genera la conciliación (SIC vs SIEMPRESOFT).</span>
                    </div>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelConciliarCuentas">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <form method="POST" id="formImportConciliarCuentas"
                      action="{{ url('/gestion-de-conciliar-cuentas/' . $idopcion . '/import') }}"
                      enctype="multipart/form-data" novalidate class="mb-4">
                    @csrf
                    <div class="row g-2 align-items-end sic-filtros">
                        <div class="col-12 col-md-6">
                            <label class="label text-secondary" for="formFile">Archivo Excel (.xlsx / .csv) <span class="text-danger">*</span></label>
                            <input type="file" class="form-control h-55" name="select_file" id="formFile"
                                   accept=".xlsx,.csv,.txt" required>
                        </div>
                        <div class="col-12 col-md-3">
                            <button type="submit" id="btnSubirConciliarCuentas" class="sic-btn sic-btn-primary w-100 justify-content-center h-55">
                                <i class="bi bi-cloud-upload"></i> SUBIR ARCHIVO
                            </button>
                        </div>
                    </div>
                </form>

                <ul class="nav sic-tabs-pills mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-unificado-btn" data-bs-toggle="tab"
                                data-bs-target="#tab-reporte-unificado" type="button" role="tab">
                            <i class="bi bi-table me-1"></i> Reporte Unificado (SIC vs SIEMPRESOFT)
                            <span class="sic-tab-count" id="countTabUnificado">{{ $countTodos }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-cargados-btn" data-bs-toggle="tab"
                                data-bs-target="#tab-datos-cargados" type="button" role="tab">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Datos Cargados (Excel)
                            <span class="sic-tab-count" id="countTabCargados">{{ count($lista_conciliacion) }}</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    {{-- TAB 1: REPORTE UNIFICADO --}}
                    <div class="tab-pane fade show active" id="tab-reporte-unificado" role="tabpanel">
                        <div class="sic-leyenda-bar mb-3">
                            <span class="sic-leyenda-label">Leyenda del Reporte de Conciliación (Haz clic para filtrar):</span>
                            <div class="sic-pill-group">
                                <button type="button" class="sic-filter-pill sic-pill-todos active" data-estado="TODOS">
                                    Mostrar Todos (<span id="lblCountTodos">{{ $countTodos }}</span>)
                                </button>
                                <button type="button" class="sic-filter-pill sic-pill-solo-sic" data-estado="SOLO_SIC">
                                    Solo en SIC [Falta en Excel] (<span id="lblCountSoloSic">{{ $countSoloSic }}</span>)
                                </button>
                                <button type="button" class="sic-filter-pill sic-pill-solo-ext" data-estado="SOLO_SIEMPRESOFT">
                                    Solo en SiempreSoft [Falta en SIC] (<span id="lblCountSoloSiempresoft">{{ $countSoloSiempresoft }}</span>)
                                </button>
                                <button type="button" class="sic-filter-pill sic-pill-coincide" data-estado="COINCIDE">
                                    Coinciden (<span id="lblCountCoincide">{{ $countCoincide }}</span>)
                                </button>
                                <button type="button" class="sic-filter-pill sic-pill-desconocido {{ $countDesconocido > 0 ? '' : 'ocultar' }}"
                                        id="btnPillDesconocido" data-estado="DESCONOCIDO">
                                    Desconocido (<span id="lblCountDesconocido">{{ $countDesconocido }}</span>)
                                </button>
                            </div>
                        </div>

                        <small class="text-muted d-block mb-2">
                            <i class="bi bi-info-circle me-1"></i> Doble clic en una fila para ver todos los documentos asociados al RUC.
                        </small>

                        <div id="tablaConciliarCuentasUnificado" class="sic-tabulator"
                             data-datos="{{ json_encode($reporte_conciliado, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>

                    {{-- TAB 2: DATOS CARGADOS --}}
                    <div class="tab-pane fade" id="tab-datos-cargados" role="tabpanel">
                        <div id="tablaConciliarCuentasCargados" class="sic-tabulator"
                             data-datos="{{ json_encode($lista_conciliacion, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detalle RUC --}}
<div class="modal fade sic-modal" id="modalRucDetalle" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon">
                        <i class="bi bi-person-vcard"></i>
                    </div>
                    <div class="sic-modal-meta">
                        <h5 class="modal-title" id="modalRucDetalleTitle">Detalles del RUC</h5>
                        <span class="sic-modal-pill sic-modal-pill-code" id="modalRucBadge"></span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="tablaConciliarCuentasModal" class="sic-tabulator"></div>
            </div>
            <div class="modal-footer sic-modal-footer">
                <div class="sic-modal-footer-hint">
                    <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelModalRuc">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel del Modal
                    </button>
                </div>
                <div class="sic-modal-footer-actions">
                    <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar Detalle</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/conciliar_cuentas.js?v=' . $version) }}"></script>
@endpush
