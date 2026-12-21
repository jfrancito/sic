@extends('layouts.app')

@section('title', 'Asociar Banco y Caja')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Lista Caja y Banco</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Asociar Banco y Caja</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="asociar_banco_caja" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-semibold">Lista Caja y Banco</h5>
                    <small class="text-muted fw-medium">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                </div>
            </div>

            <div class="card-body p-4">
                <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                <div id="tablaAsociarBancoCaja"
                     class="sic-tabulator"
                     data-datos="{{ json_encode($lista, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}">
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade sic-modal" id="modalAsociarBancoCaja" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" id="modalAsociarBancoCajaContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/asociar_banco_caja.js?v=' . $version) }}"></script>
@endpush
