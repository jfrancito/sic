@extends('layouts.app')

@section('title', 'Plan Contable')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Plan Contable</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Plan Contable</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="plancontable" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_tree</span>
                    <h6 class="sic-panel-title">Plan contable</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft buscarplancontable">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-primary agregarcuentaplan">
                        <i class="bi bi-plus-lg"></i> Agregar cuenta
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargarplancontable">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formdescargar" action="{{ url('/descargar-plan-contable') }}">
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">
                    <div class="row align-items-end">
                        <x-form.select label="Año" name="anio" id="anio" :options="$combo_anio_pc"
                            :value="$anio" icon="ri-calendar-line" col="3" required="required" />
                        <div class="col-lg-4">
                            <div class="form-group mb-4">
                                <label class="label text-secondary">Filtrar en la tabla</label>
                                <input type="search" id="filtroPlanContable" class="form-control h-55 sic-buscador w-100"
                                    placeholder="Nro. cuenta, nombre, clase...">
                            </div>
                        </div>
                    </div>
                </form>

                <div id="tablaPlanContable" class="sic-tabulator"
                    data-cuentas="{{ json_encode($listacuentacontable, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal (alta / modificación): el contenido se carga por AJAX --}}
<div class="modal fade sic-modal" id="modalPlanContable" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content" id="modalPlanContableContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/plan_contable.js?v=' . $version) }}"></script>
@endpush
