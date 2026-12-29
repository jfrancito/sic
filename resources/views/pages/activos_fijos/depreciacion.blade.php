@extends('layouts.app')

@section('title', 'Depreciación de Activos Fijos')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Panel de Depreciación de Activos Fijos</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
            <span class="text-muted small">Ejecución y simulación del proceso mensual de depreciación</span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Activos Fijos</span></li>
        <li><span>Depreciación</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="depreciacionActivoFijo" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">trending_down</span>
                    <h6 class="sic-panel-title">Proceso de Depreciación</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelDeprecAF">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">

                <form id="formDepreciarAF" novalidate>
                    <div class="sic-form-section mb-4">
                        <div class="sic-form-section-head">
                            <div class="sic-form-section-title">
                                <span class="sic-section-icon"><i class="bi bi-sliders2"></i></span>
                                <span>Parámetros de Ejecución</span>
                            </div>
                            <span class="sic-badge-req" id="badgeSeleccionDeprec">0 activos seleccionados</span>
                        </div>

                        <div class="row align-items-end">
                            <x-form.select label="Periodo Contable (*)" name="periodo_id" id="dep_periodo_id"
                                :options="$combo_periodo" value=""
                                icon="ri-calendar-event-line" col="3" required="required" />

                            <x-form.select label="Cálculo de Depreciación (*)" name="calculo" id="dep_calculo"
                                :options="['ultimo' => 'Hasta el Periodo elegido', 'unico' => 'Del periodo elegido']" value="ultimo"
                                icon="ri-calculator-line" col="3" required="required" />

                            <x-form.select label="Condición del Proceso (*)" name="condicion" id="dep_condicion"
                                :options="['simulado' => 'Simular depreciación', 'procesado' => 'Procesar depreciación']" value="simulado"
                                icon="ri-play-circle-line" col="3" required="required" />

                            <div class="col-lg-3">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary">Asientos Contables</label>
                                    <div class="form-check form-switch sic-fci-switch">
                                        <input class="form-check-input" type="checkbox" id="dep_asientos" name="asientos">
                                        <label class="form-check-label fw-semibold" for="dep_asientos">Generar Asientos</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex gap-2">
                                <button type="button" class="sic-btn sic-btn-soft" id="btnSeleccionarTodosDeprec">
                                    <i class="bi bi-check2-all"></i> Seleccionar Todos
                                </button>
                                <button type="button" class="sic-btn sic-btn-soft" id="btnLimpiarSeleccionDeprec">
                                    <i class="bi bi-x-square"></i> Limpiar Selección
                                </button>
                            </div>

                            <button type="submit" class="sic-btn sic-btn-save sic-btn-lg" id="btnProcesarDeprec">
                                <i class="bi bi-play-fill"></i> Procesar Depreciación
                            </button>
                        </div>
                    </div>
                </form>

                <div class="row align-items-end">
                    <x-form.input label="Filtrar activos" name="filtroDeprecAF"
                        icon="ri-search-line" value=""
                        placeholder="Buscar por nombre, marca, modelo, serie o asignado…" col="6" />
                </div>

                <div id="tablaDepreciacionAF" class="sic-tabulator"
                    data-datos="{{ json_encode($listaactivos, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/depreciacion_activo_fijo.js?v=' . $version) }}"></script>
@endpush
