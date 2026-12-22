@extends('layouts.app')

@section('title', 'Gestión de Conciliar Bancas')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Gestión de Conciliar Bancas</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Conciliar Bancas</span></li>
    </ul>
</div>
@endsection

@section('content')
@php
    $countTodos       = count($reporte_conciliado);
    $countSoloSic     = 0;
    $countSoloOsiris  = 0;
    $countCoincide    = 0;
    $countDesconocido = 0;

    foreach ($reporte_conciliado as $item) {
        $est = $item['ESTADO_CONCILIACION'] ?? '';
        if ($est === 'SOLO_SIC') {
            $countSoloSic++;
        } elseif ($est === 'SOLO_OSIRIS') {
            $countSoloOsiris++;
        } elseif ($est === 'COINCIDE') {
            $countCoincide++;
        } else {
            $countDesconocido++;
        }
    }
@endphp

<div class="row" id="conciliarbancas" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_balance</span>
                    <div>
                        <h6 class="sic-panel-title">Consultar Conciliación Bancaria (OSIRIS vs SIC)</h6>
                        <span class="sic-panel-subtitle">Conciliación de bancos.</span>
                    </div>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelBancas">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <ul class="nav sic-tabs-pills mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" type="button" role="tab">
                            <i class="bi bi-table me-1"></i> Reporte Unificado (OSIRIS vs SIC)
                            <span class="sic-tab-count">{{ $countTodos }}</span>
                        </button>
                    </li>
                </ul>

                <div class="sic-leyenda-bar mb-3">
                    <span class="sic-leyenda-label">Leyenda del Reporte de Conciliación (Haz clic para filtrar):</span>
                    <div class="sic-pill-group">
                        <button type="button" class="sic-filter-pill sic-pill-todos active" data-estado="TODOS">
                            Mostrar Todos ({{ $countTodos }})
                        </button>
                        <button type="button" class="sic-filter-pill sic-pill-solo-sic" data-estado="SOLO_SIC">
                            Solo en SIC [Falta Osiris] ({{ $countSoloSic }})
                        </button>
                        <button type="button" class="sic-filter-pill sic-pill-solo-ext" data-estado="SOLO_OSIRIS">
                            Solo en OSIRIS [Falta en SIC] ({{ $countSoloOsiris }})
                        </button>
                        <button type="button" class="sic-filter-pill sic-pill-coincide" data-estado="COINCIDE">
                            Coinciden ({{ $countCoincide }})
                        </button>
                        @if($countDesconocido > 0)
                            <button type="button" class="sic-filter-pill sic-pill-desconocido" data-estado="DESCONOCIDO">
                                Desconocido ({{ $countDesconocido }})
                            </button>
                        @endif
                    </div>
                </div>

                <div id="tablaConciliarBancas" class="sic-tabulator"
                     data-datos="{{ json_encode($reporte_conciliado, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"
                     data-cols-sic="{{ json_encode($cols_sic, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"
                     data-cols-osiris="{{ json_encode($cols_osiris, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/conciliar_bancas.js?v=' . $version) }}"></script>
@endpush
