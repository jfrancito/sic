@extends('layouts.app')

@section('title', 'Listado de Asientos - ' . $nom_empresa)

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Listado de Asientos - {{ $nom_empresa }}</h5>
    </div>
</div>
@endsection

@section('content')
<div class="row" id="listadoAsientosVbcPage">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
                <h6 class="sic-panel-title mb-0">LISTADO DE ASIENTOS - {{ $nom_empresa }}</h6>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft btn-cerrar-pestana">
                        <i class="bi bi-x-lg"></i> Cerrar Pestaña
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div id="tablaListadoAsientosVbcPage" class="sic-tabulator"
                    data-asientos="{{ json_encode($lista_asientos, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade sic-modal" id="modalDetalleAsientoVbc" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content" id="modalDetalleAsientoVbcContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/validar_bancos_cajas.js?v=' . $version) }}"></script>
@endpush
