@extends('layouts.app')

@section('title', 'Cuadre Modelo')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Cuadre Modelo</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Cuadre Modelo</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="cuadremodelo" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">fact_check</span>
                    <div>
                        <h6 class="sic-panel-title">CUADRE MODELO</h6>
                        <span class="sic-panel-subtitle">{{ Session::get('empresa')->NOM_EMPR }}</span>
                    </div>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscarcuadrmodelo">
                        <i class="bi bi-search"></i> GENERAR CUADRE
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel exportarcuadrmodelo">
                        <i class="bi bi-file-earmark-excel"></i> EXPORTAR EXCEL
                    </button>
                    <button type="button" class="sic-btn sic-btn-warning validarcuadrmodelo">
                        <i class="bi bi-exclamation-triangle"></i> VALIDAR DESCUADRES
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                <form id="formFiltrosCuadreModelo" novalidate>
                    <div class="row g-2 sic-filtros">
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Año" name="anio" id="anio" :options="$combo_anio"
                                value="" icon="ri-calendar-line" col="12" required="required" />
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
                            <x-form.select label="Asiento Modelo" name="asiento_modelo_id" id="asiento_modelo_id"
                                :options="$combo_asiento_modelo" value="" icon="ri-file-list-3-line" col="12" />
                        </div>
                    </div>
                </form>

                {{-- Panel 1: Resultado Cuadre por Modelo --}}
                <div id="panelCuadreModelo" class="ocultar">
                    <div class="alert alert-info d-flex align-items-center gap-2 py-2 px-3 mb-2" role="alert">
                        <i class="bi bi-info-circle-fill"></i>
                        <span>
                            <strong>Tip:</strong> Haz <b>doble click</b> en una fila para exportar el detalle del asiento de esa cuenta.
                            Las filas amarillas indican <b>Destinos</b> (IND_PRODUCTO = 2).
                        </span>
                    </div>
                    <div id="tablaCuadreModelo" class="sic-tabulator"></div>
                </div>

                {{-- Panel 2: Validación Masiva de Descuadres --}}
                <div id="panelValidaCuadreModelo" class="ocultar">
                    <div class="alert alert-warning d-flex align-items-center gap-2 py-2 px-3 mb-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span>
                            <strong>Resumen de Validación:</strong> Se muestran todos los modelos encontrados en el periodo.
                            Las filas en <b>rojo</b> indican que el modelo está descuadrado (Diferencia != 0).
                            Haz <b>doble click</b> en una fila para cargar ese modelo y generar su cuadre.
                        </span>
                    </div>
                    <div id="tablaValidaCuadreModelo" class="sic-tabulator"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/cuadre_modelo.js?v=' . $version) }}"></script>
@endpush
