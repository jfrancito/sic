@extends('layouts.app')

@section('title', 'Situación Financiera Cuenta Saldo')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Situación Financiera Cuenta Saldo</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Reportes</span></li>
        <li><span>Cuenta Saldo</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="sfCuentaSaldo" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_balance_wallet</span>
                    <h6 class="sic-panel-title">Situación Financiera Cuenta Saldo</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscarcsc">
                        <i class="bi bi-search"></i> Generar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargararchivo" title="Descargar Excel con saldos contables y gestión PA">
                        <i class="bi bi-file-earmark-excel"></i> Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formCuentaSaldo" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row g-2 sic-filtros">
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Año" name="anio" id="anio" :options="$combo_anio_pc"
                                :value="$anio" icon="ri-calendar-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Periodo Inicio" name="periodo_inicio_id" id="periodo_inicio_id"
                                :options="$combo_periodo" :value="$sel_periodo" icon="ri-calendar-event-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Periodo Fin" name="periodo_fin_id" id="periodo_fin_id"
                                :options="$combo_periodo" :value="$sel_periodo" icon="ri-calendar-check-line" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <div class="form-group mb-4">
                                <label class="label text-secondary" for="filtroCuentaSaldo">Buscar en tiempo real</label>
                                <input type="search" id="filtroCuentaSaldo" class="form-control h-55 sic-buscador w-100"
                                    placeholder="Cliente o categoría...">
                            </div>
                        </div>
                    </div>
                </form>

                <div class="small text-muted mb-2">
                    <i class="bi bi-info-circle me-1"></i>Haga doble clic en una entidad (nivel 4) para descargar el detalle comparativo en Excel (DIV Saldos y Pagar Saldo 485).
                </div>

                <div id="tablaCuentaSaldo" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/situacion_financiera_cuenta_saldo.js?v=' . $version) }}"></script>
@endpush
