@extends('layouts.app')

@section('title', 'Balance de Comprobación')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Balance de Comprobación</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Reportes Contables</span></li>
        <li><span>Balance de Comprobación</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="balanceComprobacionPage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">balance</span>
                    <h6 class="sic-panel-title">Balance de Comprobación</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-danger" id="btnGenerarBC">
                        <i class="bi bi-arrow-repeat"></i> Generar Balance Comprobación
                    </button>
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarBC">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelBC">
                        <i class="bi bi-file-earmark-excel"></i> Balance General
                    </button>
                    <button type="button" class="sic-btn sic-btn-soft" id="btnExcelCustomBC">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Balance Personalizado (6 y 9)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">

                <div class="sic-form-section mb-4">
                    <div class="row align-items-end">
                        <x-form.select label="Año (*)" name="anio" id="bc_anio"
                            :options="$combo_anio_pc" :value="$anio"
                            icon="ri-calendar-line" col="3" />

                        <x-form.select label="Periodo Inicio (*)" name="periodo_inicio_id" id="bc_periodo_inicio"
                            :options="$combo_periodo" value=""
                            icon="ri-calendar-event-line" col="3" />

                        <x-form.select label="Periodo Fin (*)" name="periodo_fin_id" id="bc_periodo_fin"
                            :options="$combo_periodo" value=""
                            icon="ri-calendar-check-line" col="3" />

                        <div class="col-lg-3">
                            <div class="form-group mb-4">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="bc_nivelg" value="1">
                                    <label class="form-check-label label text-secondary fw-semibold" for="bc_nivelg">
                                        Nivel de Cuenta (Dígitos):
                                    </label>
                                </div>
                                <input type="number" id="bc_digitos" name="digitos" class="form-control h-55"
                                       min="2" max="6" step="1" value="{{ $digitos }}" disabled>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="tablaBalanceComprobacion" class="sic-tabulator"></div>
                <div id="footerBalanceComprobacion" class="mt-2"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/balance_comprobacion.js?v=' . $version) }}"></script>
@endpush
