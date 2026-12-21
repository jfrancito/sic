@extends('layouts.app')

@section('title', 'Lista de Asientos Laborales')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Asientos Laborales — Planillas</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Planillas / RRHH</span></li>
        <li><span>Asientos Laborales</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="asientoplanilla" data-idopcion="{{ $idopcion }}" data-empresa-pla="{{ $empresa_id }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">receipt_long</span>
                    <h6 class="sic-panel-title">Lista de Periodos</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft buscarperiodosplanilla">
                        <i class="bi bi-arrow-clockwise"></i> Actualizar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargarperiodosplanilla">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                @if(Session::has('errorurl'))
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
                        <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                        <span>{{ Session::get('errorurl') }}</span>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif

                @if(!$tiene_empresa_pla)
                    <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <span>La empresa activa en sesión no tiene una empresa vinculada en la base de datos de Planillas (<code>BDPLAINDUMOL</code>).</span>
                    </div>
                @endif

                <div class="row align-items-end">
                    <x-form.select label="Año" name="filtro_anio_planilla" id="filtro_anio_planilla"
                        :options="$combo_anios" value="" icon="ri-calendar-line" col="3" />

                    <x-form.input label="Filtrar en la tabla" name="filtroPeriodoPlanillaTexto"
                        icon="ri-search-line" value="" placeholder="Periodo, nombre, año, fecha…" col="4" />
                </div>

                <div id="tablaAsientoPlanilla" class="sic-tabulator"
                    data-periodos="{{ json_encode($listaperiodo, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal principal para vista previa y guardado de asientos (Planilla, Liquidación, Gratificación, CTS, Vacaciones) --}}
<div class="modal fade sic-modal" id="modalAsientoPlanilla" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" id="modalAsientoPlanillaContainer"></div>
    </div>
</div>

{{-- Modal para Verificación y Generación de Ajustes (01) --}}
<div class="modal fade sic-modal" id="modalVerificacionPlanilla" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" id="modalVerificacionPlanillaContainer"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/asiento_planilla.js?v=' . $version) }}"></script>
@endpush
