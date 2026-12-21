@extends('layouts.app')

@section('title', 'Auditoría y Validación de Balance vs Estados Financieros')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Auditoría y Validación de Balance vs Estados Financieros</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium hover">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Validación Balance vs EEFF</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="validacionBalanceEeff" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4 shadow-sm">
            <div class="card-body p-4">

                {{-- Encabezado y barra de acciones --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-3 border-bottom">
                    <div>
                        <h5 class="mb-0 fw-semibold">Auditoría y Validación de Balance vs Estados Financieros</h5>
                        <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                    </div>
                    <div class="sic-toolbar">
                        <button type="button" class="sic-btn sic-btn-soft" id="btnLimpiarBalance">
                            <i class="ri-eraser-line"></i><span>Limpiar</span>
                        </button>
                        <button type="button" class="sic-btn sic-btn-excel" id="btnExcelBalance" disabled>
                            <i class="ri-file-excel-2-line"></i><span>Exportar Auditoría Excel</span>
                        </button>
                        <button type="button" class="sic-btn sic-btn-primary" id="btnValidarBalance">
                            <i class="ri-shield-check-line"></i><span>Validar Balance y EEFF</span>
                        </button>
                    </div>
                </div>

                {{-- Filtros (5 combos exactos de meta) --}}
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">
                <div class="row g-2 mb-3 align-items-end sic-filtros">
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            id="anio"
                            name="anio"
                            label="Año"
                            :options="$combo_anio"
                            :value="$sel_anio"
                            icon="ri-calendar-event-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            id="mes_ini"
                            name="mes_ini"
                            label="Mes Inicial"
                            :options="$combo_meses"
                            :value="$sel_mes_ini"
                            icon="ri-calendar-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            id="mes_fin"
                            name="mes_fin"
                            label="Mes Final"
                            :options="$combo_meses"
                            :value="$sel_mes_fin"
                            icon="ri-calendar-check-line"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select
                            id="nivel"
                            name="nivel"
                            label="Nivel Cuentas"
                            :options="$combo_nivel"
                            :value="$sel_nivel"
                            icon="ri-node-tree"
                            col="12"
                        />
                    </div>
                    <div class="col-12 col-sm-12 col-md-6">
                        <x-form.select
                            id="solo_inconsistencias"
                            name="solo_inconsistencias"
                            label="Filtro de Resultados"
                            :options="$combo_filtro"
                            :value="$sel_inconsistencias"
                            icon="ri-filter-3-line"
                            col="12"
                        />
                    </div>
                </div>

                {{-- Estado inicial antes de ejecutar auditoría --}}
                <div id="estadoInicialBalance" class="alert alert-light border text-center py-4 mb-0">
                    <i class="ri-scales-3-line fs-1 text-primary d-block mb-2"></i>
                    <h6 class="fw-semibold mb-1">Seleccione el período y nivel de cuentas</h6>
                    <p class="text-muted small mb-0">
                        Presione <strong>Validar Balance y EEFF</strong> para ejecutar la auditoría contable integral
                        (Situación Financiera, Resultados por Naturaleza, Resultados por Función y Destinos Clase 9 vs 79).
                    </p>
                </div>

                {{-- Resultados de Auditoría --}}
                <div id="contenedorResultadosBalance" class="d-none">

                    {{-- 4 Tarjetas KPI con gradiente --}}
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div id="kpiCardSF" class="sic-kpi-grad sic-kpi-grad-blue">
                                <i class="ri-scales-3-line sic-kpi-icon"></i>
                                <div class="sic-kpi-lbl">1. Situación Financiera</div>
                                <div class="sic-kpi-val" id="kpiValSF">S/ 0.00</div>
                                <div class="sic-kpi-sub">
                                    Activo: S/ <span id="kpiSfActivo">0.00</span><br>
                                    Pasivo+Pat: S/ <span id="kpiSfPasivo">0.00</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div id="kpiCardNat" class="sic-kpi-grad sic-kpi-grad-green">
                                <i class="ri-line-chart-line sic-kpi-icon"></i>
                                <div class="sic-kpi-lbl">2. Resultados por Naturaleza</div>
                                <div class="sic-kpi-val" id="kpiValNat">S/ 0.00</div>
                                <div class="sic-kpi-sub">
                                    Gan: S/ <span id="kpiNatGan">0.00</span> | Pér: S/ <span id="kpiNatPer">0.00</span><br>
                                    <span id="kpiNatEstado" class="sic-vbe-kpi-pill">IGUAL A BALANCE</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div id="kpiCardFun" class="sic-kpi-grad sic-kpi-grad-green">
                                <i class="ri-pie-chart-2-line sic-kpi-icon"></i>
                                <div class="sic-kpi-lbl">3. Resultados por Función</div>
                                <div class="sic-kpi-val" id="kpiValFun">S/ 0.00</div>
                                <div class="sic-kpi-sub">
                                    Gan: S/ <span id="kpiFunGan">0.00</span> | Pér: S/ <span id="kpiFunPer">0.00</span><br>
                                    <span id="kpiFunEstado" class="sic-vbe-kpi-pill">IGUAL A BALANCE</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div id="kpiCardDest" class="sic-kpi-grad sic-kpi-grad-teal">
                                <i class="ri-exchange-funds-line sic-kpi-icon"></i>
                                <div class="sic-kpi-lbl">4. Destinos (Clase 9 vs 79)</div>
                                <div class="sic-kpi-val" id="kpiValDest">CUADRADO</div>
                                <div class="sic-kpi-sub">
                                    Clase 9 Neto: S/ <span id="kpiDestC9">0.00</span><br>
                                    Cuenta 79 Neto: S/ <span id="kpiDestC79">0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Banner de Estado General de Validación --}}
                    <div id="bannerEstadoGeneral" class="alert mb-3 d-none" role="alert"></div>

                    {{-- Pestañas Premium SIC --}}
                    <ul class="nav sic-tabs-pills" id="tabsBalanceEeff" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="btnTabDiagnosticos" data-bs-toggle="tab" data-bs-target="#paneDiagnosticos" type="button" role="tab">
                                <i class="ri-error-warning-line"></i>
                                <span>Diagnóstico de Problemas Detectados</span>
                                <span class="sic-tab-count" id="cntDiagnosticos">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="btnTabBalance" data-bs-toggle="tab" data-bs-target="#paneBalance" type="button" role="tab">
                                <i class="ri-table-line"></i>
                                <span>Balance de Comprobación y Hoja de Trabajo</span>
                                <span class="sic-tab-count" id="cntBalance">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="btnTabDestinos" data-bs-toggle="tab" data-bs-target="#paneDestinos" type="button" role="tab">
                                <i class="ri-git-branch-line"></i>
                                <span>Auditoría Destinos (Clase 9 vs 79)</span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="tabsBalanceEeffContent">
                        {{-- Pestaña 1: Diagnóstico de Problemas Detectados --}}
                        <div class="tab-pane fade show active" id="paneDiagnosticos" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark">
                                        <i class="ri-stethoscope-line text-primary me-1"></i>
                                        Causas y Origen del Descuadre en el Balance
                                    </h6>
                                    <small class="text-muted">
                                        A continuación se detallan las inconsistencias contables detectadas que están generando las diferencias en los estados financieros.
                                    </small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-danger px-3 py-2 fs-12">
                                        Críticos: <span id="cntCriticos">0</span>
                                    </span>
                                    <span class="badge bg-warning text-dark px-3 py-2 fs-12">
                                        Total Alertas: <span id="cntTotalAlertas">0</span>
                                    </span>
                                </div>
                            </div>
                            <div id="tblDiagnosticos" class="sic-tabulator sic-tabulator-compact"></div>
                        </div>

                        {{-- Pestaña 2: Balance de Comprobación y Hoja de Trabajo --}}
                        <div class="tab-pane fade" id="paneBalance" role="tabpanel">
                            <div id="tblHojaBalance" class="sic-tabulator sic-tabulator-compact"></div>
                            <div id="footerResultadoBalance" class="sic-footer-totales d-none"></div>
                        </div>

                        {{-- Pestaña 3: Auditoría Destinos (Clase 9 vs 79) --}}
                        <div class="tab-pane fade" id="paneDestinos" role="tabpanel">
                            <div class="card border shadow-none">
                                <div class="card-header bg-light fw-semibold d-flex align-items-center gap-2">
                                    <i class="ri-exchange-funds-line text-primary"></i>
                                    <span>Cuadre de Cuentas de Destino (Elemento 9 vs Cuenta 79)</span>
                                </div>
                                <div class="card-body p-3">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>CONCEPTO</th>
                                                    <th class="text-end" style="width: 240px;">IMPORTE NETO (S/)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td class="fw-medium">Gastos por Función (Clase 9)</td>
                                                    <td class="text-end fw-semibold sic-num" id="destClase9Val">0.00</td>
                                                </tr>
                                                <tr>
                                                    <td class="fw-medium">Cargas Imputables a Costos y Gastos (Cuenta 79)</td>
                                                    <td class="text-end fw-semibold sic-num" id="destCuenta79Val">0.00</td>
                                                </tr>
                                                <tr id="destRowDif" class="table-success">
                                                    <td class="fw-bold">DIFERENCIA (CLASE 9 - CUENTA 79)</td>
                                                    <td class="text-end fw-bold sic-num" id="destDifVal">0.00</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div id="alertaDestinos" class="alert alert-warning mt-3 mb-0 d-none" role="alert">
                                        <i class="ri-alert-line me-1"></i>
                                        <strong>Descuadre de Destinos detectado:</strong>
                                        La suma neta de cuentas de la Clase 9 no coincide con la Cuenta 79.
                                        Revise la pestaña <em>Diagnóstico de Problemas Detectados</em> para identificar los asientos con destinos incompletos o sin contrapartida 79.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>{{-- /contenedorResultadosBalance --}}

            </div>
        </div>
    </div>
</div>

{{-- Modal de Detalle de Asiento Contable --}}
<div class="modal fade sic-modal" id="modalDetalleAsientoVal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="sic-modal-icon d-flex align-items-center justify-content-center">
                        <i class="ri-file-list-3-line"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0 text-white fw-semibold">Detalle de Asiento Contable</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-code" id="modalAsientoCodigo">—</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="modalDetalleAsientoBody"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/validacion_balance_eeff.js?v=' . $version) }}"></script>
@endpush
