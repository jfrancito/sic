@extends('layouts.app')

@section('title', $titulo)

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">{{ $titulo }}</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>{{ $titulo }}</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="kardexcascara" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">inventory_2</span>
                    <h6 class="sic-panel-title">{{ $titulo }}</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary btn-buscar-kc">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel btn-exportar-kc" data-tipo="PRT">
                        <i class="bi bi-file-earmark-excel"></i> Reporte Kardex (.xlsx)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form id="formKardexCascara" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">
                    <input type="hidden" name="cod_empr" id="cod_empr" value="{{ $combo_emp_sel }}">

                    <div class="row align-items-end">
                        <x-form.input
                            label="Fecha Inicio (*)"
                            name="fechainicio"
                            type="date"
                            icon="ri-calendar-event-line"
                            :value="$fecha_inicio"
                            col="3"
                            required="required" />

                        <x-form.input
                            label="Fecha Fin (*)"
                            name="fechafin"
                            type="date"
                            icon="ri-calendar-check-line"
                            :value="$fecha_fin"
                            col="3"
                            required="required" />

                        <x-form.select
                            label="Tipo Kardex (*)"
                            name="cod_proceso"
                            id="cod_proceso"
                            icon="ri-archive-drawer-line"
                            :options="$combo_proceso"
                            :value="$combo_pro_sel"
                            col="3"
                            required="required" />

                        <x-form.select
                            label="Centro (*)"
                            name="cod_centro"
                            id="cod_centro"
                            icon="ri-map-pin-2-line"
                            :options="$combo_centro"
                            :value="$combo_cen_sel"
                            col="3"
                            required="required" />
                    </div>
                </form>

                {{-- Vista estándar Kardex (Cáscara / PT / Envases / Bobinas / etc.) --}}
                <div id="bloqueVistaKardex">
                    <ul class="nav sic-tabs-pills flex-wrap" id="tabsKardexCascara" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabKcMovimientos" type="button" role="tab">
                                <i class="ri-file-list-3-line me-1"></i> Movimientos Kardex
                                <span class="sic-tab-count" id="cntKcProductos">0</span>
                            </button>
                        </li>
                        <li class="nav-item" id="navTabResSoles">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabKcResumenSoles" type="button" role="tab">
                                <i class="ri-money-dollar-circle-line me-1"></i> <span id="lblTabResSoles">Resumen SOLES</span>
                                <span class="sic-tab-count" id="cntKcResSoles">0</span>
                            </button>
                        </li>
                        <li class="nav-item d-none" id="navTabResKg">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabKcResumenKg" type="button" role="tab">
                                <i class="ri-scales-3-line me-1"></i> Resumen KG
                                <span class="sic-tab-count" id="cntKcResKg">0</span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- TAB 1: MOVIMIENTOS POR PRODUCTO (20 columnas exactas de meta) --}}
                        <div class="tab-pane fade show active" id="tabKcMovimientos" role="tabpanel">
                            <div class="row align-items-end mb-3 d-none" id="barraSelectorProducto">
                                <div class="col-lg-6">
                                    <div class="form-group mb-2">
                                        <label class="label text-secondary">Producto / Hoja de Kardex</label>
                                        <div class="form-group position-relative">
                                            <select id="selectProductoKc" class="form-select form-control ps-5 h-55"></select>
                                            <i class="ri-box-3-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6 mb-2">
                                    <div class="sic-cp-hint-op" id="infoResumenProducto">
                                        <i class="ri-information-line"></i>
                                        <span>Seleccione un producto para ver su Kardex valorizado (20 columnas).</span>
                                    </div>
                                </div>
                            </div>
                            <div id="tablaKcMovimientos" class="sic-tabulator"></div>
                        </div>

                        {{-- TAB 2: RESUMEN SOLES (o RESUMEN PT) --}}
                        <div class="tab-pane fade" id="tabKcResumenSoles" role="tabpanel">
                            <div class="row mb-3">
                                <x-form.input
                                    label="Filtrar variedad / producto en resumen"
                                    name="filtro_resumen_soles"
                                    type="text"
                                    icon="ri-search-line"
                                    value=""
                                    placeholder="Escriba el nombre de la variedad o producto…"
                                    col="6" />
                            </div>
                            <div id="tablaKcResumenSoles" class="sic-tabulator"></div>
                        </div>

                        {{-- TAB 3: RESUMEN KG (visible cuando es Cáscara) --}}
                        <div class="tab-pane fade" id="tabKcResumenKg" role="tabpanel">
                            <div class="row mb-3">
                                <x-form.input
                                    label="Filtrar variedad en resumen KG"
                                    name="filtro_resumen_kg"
                                    type="text"
                                    icon="ri-search-line"
                                    value=""
                                    placeholder="Escriba el nombre de la variedad…"
                                    col="6" />
                            </div>
                            <div id="tablaKcResumenKg" class="sic-tabulator"></div>
                        </div>
                    </div>
                </div>

                {{-- Vista Materiales Auxiliares (35 columnas exactas de meta) --}}
                <div id="bloqueVistaMatAux" class="d-none">
                    <div class="sic-cp-card mb-3">
                        <div class="sic-cp-card-head">
                            <i class="ri-tools-line"></i> Hoja de Trabajo — Materiales Auxiliares
                            <span class="sic-tab-count ms-auto" id="cntKcMatAux">0</span>
                        </div>
                        <div id="tablaKcMatAux" class="sic-tabulator"></div>
                    </div>
                </div>

                {{-- Sección adicional de Reportes Producción Lineal / Vertical (paridad 100% con meta) --}}
                <div class="sic-cp-extra-reports mt-4">
                    <div class="sic-cp-extra-title">
                        <i class="ri-file-chart-line"></i> Reportes Adicionales de Producción
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="sic-btn sic-btn-soft btn-exportar-kc" data-tipo="LIN">
                            <i class="bi bi-file-earmark-excel text-success"></i> Reporte Producción Lineal
                        </button>
                        <button type="button" class="sic-btn sic-btn-soft btn-exportar-kc" data-tipo="LIH">
                            <i class="bi bi-file-earmark-excel text-success"></i> Reporte Producción Lineal Histórico
                        </button>
                        <button type="button" class="sic-btn sic-btn-soft btn-exportar-kc" data-tipo="VER">
                            <i class="bi bi-file-earmark-excel text-success"></i> Reporte Producción Vertical
                        </button>
                        <button type="button" class="sic-btn sic-btn-soft btn-exportar-kc" data-tipo="VEH">
                            <i class="bi bi-file-earmark-excel text-success"></i> Reporte Producción Vertical Histórico
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/kardex_cascara.js?v=' . $version) }}"></script>
@endpush
