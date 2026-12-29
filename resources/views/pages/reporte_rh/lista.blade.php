@extends('layouts.app')

@section('title', 'Reporte RH Revertidos SUNAT')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Reporte RH Revertidos SUNAT</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Reporte RH</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="reporteRhPage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">receipt_long</span>
                    <h6 class="sic-panel-title">Auditoría de Recibos por Honorarios Revertidos / Anulados (SUNAT vs OSIRIS)</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelRhActual">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Discrepancias
                    </button>
                    <button type="button" class="sic-btn sic-btn-soft" id="btnExcelRhHistorial">
                        <i class="bi bi-clock-history"></i> Exportar Historial
                    </button>
                </div>
            </div>

            <div class="card-body">
                @if(!empty($mensaje))
                    <div class="alert {{ $tipo_mensaje }} alert-dismissible fade show" role="alert">
                        {{ $mensaje }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="p-3 rounded border bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-muted fw-semibold">DETECTADOS HOY</div>
                                <div class="fs-4 fw-bold text-danger">{{ $conteo_historial['hoy'] ?? 0 }}</div>
                            </div>
                            <i class="bi bi-exclamation-circle text-danger fs-2"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded border bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-muted fw-semibold">PENDIENTES ACUMULADOS</div>
                                <div class="fs-4 fw-bold text-warning">{{ $conteo_historial['acumulado'] ?? 0 }}</div>
                            </div>
                            <i class="bi bi-hourglass-split text-warning fs-2"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded border bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-muted fw-semibold">REGULARIZADOS</div>
                                <div class="fs-4 fw-bold text-success">{{ $conteo_historial['regularizado'] ?? 0 }}</div>
                            </div>
                            <i class="bi bi-check-circle text-success fs-2"></i>
                        </div>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data" id="formReporteRh"
                      action="{{ url('/reporte-rh/' . $idopcion) }}" novalidate>
                    @csrf
                    <div class="sic-form-section mb-4">
                        <div class="row align-items-end">
                            <div class="col-lg-3">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary">Modo de Extracción</label>
                                    <div class="btn-group w-100 h-55" role="group">
                                        <input type="radio" class="btn-check" name="modo" id="rh_modo_manual" value="manual" {{ $modo !== 'automatico' ? 'checked' : '' }}>
                                        <label class="btn btn-outline-primary d-flex align-items-center justify-content-center" for="rh_modo_manual">Manual (.TXT)</label>
                                        <input type="radio" class="btn-check" name="modo" id="rh_modo_auto" value="automatico" {{ $modo === 'automatico' ? 'checked' : '' }}>
                                        <label class="btn btn-outline-primary d-flex align-items-center justify-content-center" for="rh_modo_auto">Automático SUNAT</label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6" id="rhBloqueManual">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary">Archivo Reporte SUNAT (.txt delimitado por |) (*)</label>
                                    <input type="file" class="form-control h-55" name="select_file" id="rh_select_file" accept=".txt,.csv">
                                </div>
                            </div>

                            <div class="col-lg-6 d-none" id="rhBloqueAuto">
                                <div class="row">
                                    <x-form.input label="Fecha Desde (*)" name="fecha_desde" id="rh_fecha_desde" type="date"
                                        :value="$fecha_desde" icon="ri-calendar-line" col="6" />
                                    <x-form.input label="Fecha Hasta (*)" name="fecha_hasta" id="rh_fecha_hasta" type="date"
                                        :value="$fecha_hasta" icon="ri-calendar-check-line" col="6" />
                                </div>
                            </div>

                            <div class="col-lg-3">
                                <div class="form-group mb-4">
                                    <button type="submit" id="btnProcesarRh" class="sic-btn sic-btn-save sic-btn-lg w-100">
                                        <i class="bi bi-play-circle"></i> Procesar Cruce SUNAT
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <ul class="nav sic-tabs-pills mb-3" id="tabsReporteRh" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $procesado ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-rh-actual" type="button" role="tab">
                            <i class="bi bi-search me-1"></i> Discrepancias del Cruce
                            <span class="sic-tab-count">{{ count($listareporte) }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ !$procesado ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-rh-historial" type="button" role="tab">
                            <i class="bi bi-clock-history me-1"></i> Historial de Auditoría
                            <span class="sic-tab-count">{{ count($historial_discrepancias) }}</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade {{ $procesado ? 'show active' : '' }}" id="tab-rh-actual" role="tabpanel">
                        <div id="tablaRhActual" class="sic-tabulator"
                             data-datos="{{ json_encode($listareporte, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>
                    <div class="tab-pane fade {{ !$procesado ? 'show active' : '' }}" id="tab-rh-historial" role="tabpanel">
                        <div id="tablaRhHistorial" class="sic-tabulator"
                             data-datos="{{ json_encode($historial_discrepancias, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/reporte_rh.js?v=' . $version) }}"></script>
@endpush
