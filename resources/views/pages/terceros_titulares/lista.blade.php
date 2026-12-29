@extends('layouts.app')

@section('title', 'Reporte de Documentos Compra/Venta Terceros Titulares')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Reporte de Documentos Compra/Venta Terceros Titulares</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Reportes</span></li>
        <li><span>Terceros Titulares</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="tercerostitulares" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">group</span>
                    <h6 class="sic-panel-title">Reporte de Documentos Compra/Venta Terceros Titulares</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscareporte">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargararchivo">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formTercerosTitulares" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row g-2 sic-filtros">
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.input label="Fecha Inicio (*)" name="fecha_inicio" type="date"
                                icon="ri-calendar-event-line" :value="$fecha_inicio" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.input label="Fecha Fin (*)" name="fecha_fin" type="date"
                                icon="ri-calendar-check-line" :value="$fecha_fin" col="12" required="required" />
                        </div>
                    </div>
                </form>

                <div id="tablaTercerosTitulares" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/terceros_titulares.js?v=' . $version) }}"></script>
@endpush
