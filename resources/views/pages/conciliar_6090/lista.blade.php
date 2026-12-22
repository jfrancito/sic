@extends('layouts.app')

@section('title', 'Conciliación 60-90')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Conciliación 60-90</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Conciliación 60-90</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="conciliar6090" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_tree</span>
                    <div>
                        <h6 class="sic-panel-title">Conciliación 60-90</h6>
                        <span class="sic-panel-subtitle">Agrupado por Cuenta 6 y Cuenta 9.</span>
                    </div>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcel6090">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <small class="text-muted d-block mb-2">
                    <i class="bi bi-info-circle me-1"></i> Doble clic en una fila (Cuenta 6 o Cuenta 9) para descargar el detalle completo en Excel (.xlsx).
                </small>

                <div id="tablaConciliar6090" class="sic-tabulator"
                     data-datos="{{ json_encode($lista, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/conciliar_6090.js?v=' . $version) }}"></script>
@endpush
