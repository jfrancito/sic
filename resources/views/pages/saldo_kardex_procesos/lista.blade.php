@extends('layouts.app')

@section('title', 'Saldos Kardex por Procesos a la Fecha')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Saldos Kardex por Procesos a la Fecha</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Kardex</span></li>
        <li><span>Saldos por Procesos</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="saldokardexprocesos" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">inventory_2</span>
                    <div>
                        <h6 class="sic-panel-title mb-0">Saldos Kardex por Procesos a la Fecha</h6>
                        <small class="text-muted">Consulta de Saldos Kardex Físicos y Valorizados a la Fecha por Procesos</small>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary btn-buscar-skp">
                        <i class="bi bi-search"></i> Buscar Saldos
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel btn-exportar-skp">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel (.xlsx)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formSaldoKardexProcesos" action="{{ url('/descargar-excel-saldo-kardex-procesos') }}" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row align-items-end">
                        <x-form.select
                            label="Empresa (*)"
                            name="cod_empr"
                            id="cod_empr"
                            icon="ri-building-2-line"
                            :options="$combo_empresas"
                            :value="$cod_empr"
                            col="3"
                            required="required" />

                        <x-form.select
                            label="Sede / Centro"
                            name="cod_centro"
                            id="cod_centro"
                            icon="ri-map-pin-2-line"
                            :options="$combo_centros"
                            value=""
                            col="3" />

                        <x-form.select
                            label="Proceso"
                            name="proceso"
                            id="proceso"
                            icon="ri-flow-chart"
                            :options="$combo_procesos"
                            value="TODOS"
                            col="3" />

                        <x-form.input
                            label="Fecha Hasta (*)"
                            name="fechahasta"
                            type="date"
                            icon="ri-calendar-check-line"
                            :value="$fechahasta"
                            col="3"
                            required="required" />
                    </div>

                    <div class="row align-items-end">
                        <x-form.input
                            label="Filtro rápido en tabla"
                            name="filtro_skp"
                            type="text"
                            icon="ri-search-line"
                            value=""
                            placeholder="Buscar por Proceso, Código, Nombre de Producto o Serie - N° Doc…"
                            col="6" />
                    </div>
                </form>

                <div id="tablaSaldoKardexProcesos" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/saldo_kardex_procesos.js?v=' . $version) }}"></script>
@endpush
