@extends('layouts.app')

@section('title', 'Cuadre Caja Banco')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Cuadre Caja Banco</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Caja y Bancos</span></li>
        <li><span>Cuadre Caja Banco</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="cuadreCajaBanco" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">balance</span>
                    <h6 class="sic-panel-title">Cuadre Caja Banco</h6>
                </div>
                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft limpiarcuadrecajebanco">
                        <i class="bi bi-eraser"></i> Limpiar
                    </button>
                    <button type="button" class="sic-btn sic-btn-primary buscarcuadrecajebanco">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                </div>
            </div>

            <div class="card-body">
                <ul class="nav sic-tabs-pills mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tabBtnFusionCcb" data-bs-toggle="tab"
                            data-bs-target="#fusion" type="button" role="tab">
                            <i class="bi bi-layers me-1"></i> Fusión
                            <span class="sic-tab-count" id="countFusionCcb">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tabBtnDetalleCcb" data-bs-toggle="tab"
                            data-bs-target="#detalle" type="button" role="tab">
                            <i class="bi bi-journal-text me-1"></i> Detalle
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="fusion" role="tabpanel">
                        <form method="POST" id="formCuadreCajaBanco" novalidate>
                            @csrf
                            <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                            <div class="row g-2 sic-filtros">
                                <div class="col-12 col-sm-6 col-md-3">
                                    <x-form.select label="Periodo" name="periodo_id" id="periodo_id"
                                        :options="$combo_periodo" value="" icon="ri-calendar-line" col="12" required="required" />
                                </div>
                                <div class="col-12 col-sm-6 col-md-6">
                                    <x-form.select label="Caja / Banco" name="caja_banco_id" id="caja_banco_id"
                                        :options="$combo_cajabanco" value="" icon="ri-bank-line" col="12" />
                                </div>
                            </div>
                        </form>

                        {{-- Tablero Comparativo de Saldos y Métricas --}}
                        <div id="resumenCuadreCajaBanco" class="d-none mb-3">
                            <div class="card border shadow-none mb-3 sic-ccb-card">
                                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3">
                                    <div>
                                        <span class="fw-bold" id="ccbBancoNombre"></span>
                                        <span class="badge bg-info text-dark ms-2" id="ccbCuentaBanco"></span>
                                        <small class="d-block text-muted" id="ccbPeriodoInfo"></small>
                                    </div>
                                    <div id="ccbEstadoBadge"></div>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-12 col-lg-8">
                                            <div class="table-responsive">
                                                <table class="table table-bordered table-sm mb-0 sic-ccb-summary-table">
                                                    <thead>
                                                        <tr>
                                                            <th>CONCEPTO DE SALDO</th>
                                                            <th class="text-end">OPERATIVO (TESORERÍA)</th>
                                                            <th class="text-end">CONTABLE (LIBRO BANCOS)</th>
                                                            <th class="text-end">DIFERENCIA</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td class="fw-semibold">Saldo Inicial (<span id="ccbFecIni"></span>)</td>
                                                            <td class="text-end fw-bold" id="ccbSaldoIniOp">0.00</td>
                                                            <td class="text-end fw-bold" id="ccbSaldoIniCt">0.00</td>
                                                            <td class="text-end fw-bold" id="ccbDifIni">0.00</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="fw-semibold text-success">+ Ingresos del Periodo (Debe)</td>
                                                            <td class="text-end fw-bold text-success" id="ccbIngOp">0.00</td>
                                                            <td class="text-end fw-bold text-success" id="ccbDebCt">0.00</td>
                                                            <td class="text-end fw-bold" id="ccbDifIng">0.00</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="fw-semibold text-danger">- Egresos del Periodo (Haber)</td>
                                                            <td class="text-end fw-bold text-danger" id="ccbEgrOp">0.00</td>
                                                            <td class="text-end fw-bold text-danger" id="ccbHabCt">0.00</td>
                                                            <td class="text-end fw-bold" id="ccbDifEgr">0.00</td>
                                                        </tr>
                                                        <tr class="sic-ccb-final-row">
                                                            <td class="fw-bold">(=) SALDO FINAL DE CAJA / BANCO</td>
                                                            <td class="text-end fw-bold" id="ccbSaldoFinOp">0.00</td>
                                                            <td class="text-end fw-bold" id="ccbSaldoFinCt">0.00</td>
                                                            <td class="text-end fw-bold" id="ccbDifFin">0.00</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-12 col-lg-4">
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <div class="sic-cc-kpi-card sic-cc-kpi-info">
                                                        <div class="sic-cc-kpi-label">Total Movimientos</div>
                                                        <div class="sic-cc-kpi-val" id="ccbKpiTotal">0</div>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="sic-cc-kpi-card sic-cc-kpi-success">
                                                        <div class="sic-cc-kpi-label">Con Asiento</div>
                                                        <div class="sic-cc-kpi-val" id="ccbKpiConAsiento">0</div>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="sic-cc-kpi-card sic-cc-kpi-danger">
                                                        <div class="sic-cc-kpi-label">Sin Asiento (Falta)</div>
                                                        <div class="sic-cc-kpi-val" id="ccbKpiSinAsiento">0</div>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="sic-cc-kpi-card sic-cc-kpi-warning">
                                                        <div class="sic-cc-kpi-label">Sin Asiento Modelo</div>
                                                        <div class="sic-cc-kpi-val" id="ccbKpiSinModelo">0</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="sic-btn sic-btn-primary btn_filtro_estado active" data-filtro="todos">
                                        Todos <span class="badge bg-light text-dark ms-1" id="ccbCntTodos">0</span>
                                    </button>
                                    <button type="button" class="sic-btn sic-btn-soft btn_filtro_estado" data-filtro="sin_asiento">
                                        Faltan Asiento <span class="badge bg-danger ms-1" id="ccbCntSinAsiento">0</span>
                                    </button>
                                    <button type="button" class="sic-btn sic-btn-soft btn_filtro_estado" data-filtro="diferencia">
                                        Con Diferencia <span class="badge bg-warning text-dark ms-1" id="ccbCntDiferencia">0</span>
                                    </button>
                                    <button type="button" class="sic-btn sic-btn-soft btn_filtro_estado" data-filtro="cuadrados">
                                        Cuadrados <span class="badge bg-success ms-1" id="ccbCntCuadrados">0</span>
                                    </button>
                                </div>
                                <div class="sic-toolbar">
                                    <button type="button" class="sic-btn sic-btn-danger btn_generar_lote_pendientes d-none" id="btnGenerarLoteCcb">
                                        <i class="bi bi-lightning-fill"></i> Generar <span id="ccbLoteCant">0</span> Asientos Pendientes
                                    </button>
                                    <button type="button" class="sic-btn sic-btn-excel btn_exportar_excel_cuadre">
                                        <i class="bi bi-file-earmark-excel"></i> Exportar
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div id="tablaCuadreCajaBanco" class="sic-tabulator"></div>
                    </div>

                    <div class="tab-pane fade" id="detalle" role="tabpanel">
                        <div id="detalleAsientoCuadre">
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-info-circle fs-1 d-block mb-2 opacity-50"></i>
                                <p class="mb-0">Haga doble clic en una fila con asiento o presione el botón ver para consultar el detalle aquí.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/cuadre_caja_banco.js?v=' . $version) }}"></script>
@endpush
