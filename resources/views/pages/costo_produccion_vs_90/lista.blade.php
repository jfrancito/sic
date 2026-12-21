@extends('layouts.app')

@section('title', 'Costo Producción vs 90')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Costo Producción vs 90</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Costo Producción vs 90</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="costoproduccionvs90" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">balance</span>
                    <h6 class="sic-panel-title">Costo Producción vs 90</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary btn-buscar-vs90">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel btn-exportar-vs90">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel (.xlsx)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formCostoProduccionVs90" action="{{ url('/descargar-costo-produccion-vs-90-excel') }}" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row align-items-end">
                        <x-form.input
                            label="Fecha Inicio (*)"
                            name="fechainicio"
                            type="date"
                            icon="ri-calendar-event-line"
                            :value="$fechainicio"
                            col="3"
                            required="required" />

                        <x-form.input
                            label="Fecha Fin (*)"
                            name="fechafin"
                            type="date"
                            icon="ri-calendar-check-line"
                            :value="$fechafin"
                            col="3"
                            required="required" />

                        <x-form.input
                            label="Filtrar cuenta o nombre"
                            name="filtro_vs90"
                            type="text"
                            icon="ri-search-line"
                            value=""
                            placeholder="Buscar por Nro. Cuenta o Nombre…"
                            col="6" />
                    </div>
                </form>

                <div id="tablaCostoProduccionVs90" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/costo_produccion_vs_90.js?v=' . $version) }}"></script>
@endpush
