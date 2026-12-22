@extends('layouts.app')

@section('title', 'Cuentas por Cobrar / Pagar - Saldos')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sic-conciliacion-cuadres.css?v=' . $version) }}">
@endpush

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Cuentas por Cobrar / Pagar - Saldos</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Reportes</span></li>
        <li><span>Saldos Cobrar / Pagar</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="saldoscobrarpagar" data-idopcion="{{ $idopcion }}" data-empresa="{{ Session::get('empresa')->NOM_EMPR }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_balance_wallet</span>
                    <h6 class="sic-panel-title">CUENTAS POR COBRAR / PAGAR - SALDOS</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscarccp">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargararchivo">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formSaldosCobrarPagar" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row g-2 sic-filtros">
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Centro" name="centro" id="centro"
                                :options="$combo_centro" value="" icon="ri-building-2-line" col="12" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select label="Cobrar / Pagar" name="tipocontrato" id="tipocontrato"
                                :options="$combo_tipo_contrato" value="" icon="ri-exchange-dollar-line" col="12" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.input label="Fecha Al (*)" name="endDate" type="date"
                                icon="ri-calendar-event-line" :value="$fecha_fin" col="12" required="required" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.input label="TC Venta" name="tc_venta" type="number"
                                icon="ri-money-dollar-circle-line" :value="$tipo_cambio['CAN_VENTA']"
                                placeholder="TC Venta" col="12" />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.input label="TC Compra" name="tc_compra" type="number"
                                icon="ri-money-dollar-circle-line" :value="$tipo_cambio['CAN_COMPRA']"
                                placeholder="TC Compra" col="12" />
                        </div>
                    </div>
                </form>

                {{-- 4 Pestañas idénticas a proyecto/meta --}}
                <ul class="nav sic-tabs-pills flex-wrap" id="tabsSaldosCP" role="tablist">
                    <li class="nav-item" id="liTabCxcT">
                        <button class="nav-link active" id="btnTabCxcT" data-bs-toggle="tab" data-bs-target="#tabCxcTerceros" type="button">
                            <i class="ri-user-received-line me-1"></i> Cuentas por Cobrar Terceros
                            <span class="sic-tab-count" id="cntCxcT">0</span>
                        </button>
                    </li>
                    <li class="nav-item" id="liTabCxcR">
                        <button class="nav-link" id="btnTabCxcR" data-bs-toggle="tab" data-bs-target="#tabCxcRelacionadas" type="button">
                            <i class="ri-community-line me-1"></i> Cuentas por Cobrar Relacionadas
                            <span class="sic-tab-count" id="cntCxcR">0</span>
                        </button>
                    </li>
                    <li class="nav-item" id="liTabCxpT">
                        <button class="nav-link" id="btnTabCxpT" data-bs-toggle="tab" data-bs-target="#tabCxpTerceros" type="button">
                            <i class="ri-user-shared-line me-1"></i> Cuentas por Pagar Terceros
                            <span class="sic-tab-count" id="cntCxpT">0</span>
                        </button>
                    </li>
                    <li class="nav-item" id="liTabCxpR">
                        <button class="nav-link" id="btnTabCxpR" data-bs-toggle="tab" data-bs-target="#tabCxpRelacionadas" type="button">
                            <i class="ri-building-4-line me-1"></i> Cuentas por Pagar Relacionadas
                            <span class="sic-tab-count" id="cntCxpR">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabCxcTerceros">
                        <div id="tablaCxcTerceros" class="sic-tabulator"></div>
                    </div>
                    <div class="tab-pane fade" id="tabCxcRelacionadas">
                        <div id="tablaCxcRelacionadas" class="sic-tabulator"></div>
                    </div>
                    <div class="tab-pane fade" id="tabCxpTerceros">
                        <div id="tablaCxpTerceros" class="sic-tabulator"></div>
                    </div>
                    <div class="tab-pane fade" id="tabCxpRelacionadas">
                        <div id="tablaCxpRelacionadas" class="sic-tabulator"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/saldos_cobrar_pagar.js?v=' . $version) }}"></script>
@endpush
