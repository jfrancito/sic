@extends('layouts.app')

@section('title', 'Detalle del Asiento ' . $asiento->COD_ASIENTO)

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Detalle del Asiento: {{ $asiento->COD_ASIENTO }}</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                Referencia: {{ $asiento->TXT_REFERENCIA }}
            </span>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="row" id="detalleAsientoCuadrePage">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
                <h6 class="sic-panel-title mb-0">Movimientos del Asiento {{ $asiento->COD_ASIENTO }}</h6>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft btn-cerrar-pestana">
                        <i class="bi bi-x-lg"></i> Cerrar Pestaña
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3 small">
                    <div class="col-md-6">
                        <div><strong>Empresa/Cliente:</strong> {{ $asiento->TXT_EMPR_CLI }}</div>
                        <div><strong>Tipo Doc:</strong> {{ $asiento->TXT_CATEGORIA_TIPO_DOCUMENTO }}</div>
                        <div><strong>Glosa:</strong> {{ $asiento->TXT_GLOSA }}</div>
                    </div>
                    <div class="col-md-6">
                        <div><strong>Moneda:</strong> {{ $asiento->TXT_CATEGORIA_MONEDA }}</div>
                        <div><strong>Total Debe:</strong> {{ number_format((float) $asiento->CAN_TOTAL_DEBE, 2) }}</div>
                        <div><strong>Total Haber:</strong> {{ number_format((float) $asiento->CAN_TOTAL_HABER, 2) }}</div>
                    </div>
                </div>

                <div id="tablaDetalleAsientoPage" class="sic-tabulator"
                    data-movimientos="{{ json_encode($lista_movimientos, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/cuadre_caja_banco.js?v=' . $version) }}"></script>
@endpush
