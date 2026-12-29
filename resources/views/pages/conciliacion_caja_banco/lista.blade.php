@extends('layouts.app')

@section('title', 'Conciliación Operaciones Caja Banco')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Conciliación Operaciones Caja Banco</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Conciliación Caja Banco</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="conciliacion_caja_banco" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-semibold">Conciliación Operaciones Caja Banco</h5>
                    <small class="text-muted fw-medium">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                </div>
                <div class="sic-toolbar">
                    <button type="button" id="buscar_conciliacion" class="sic-btn sic-btn-soft">
                        <i class="ri-search-line"></i>
                        <span>Buscar</span>
                    </button>
                    <button type="button" id="descargar_excel" class="sic-btn sic-btn-excel">
                        <i class="ri-file-excel-2-line"></i>
                        <span>Descargar Excel</span>
                    </button>
                </div>
            </div>

            <div class="card-body p-4">
                <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">
                <input type="hidden" id="tipo_vista" name="tipo_vista" value="operativo_vs_contable">

                {{-- Selector de 3 Modos de Conciliación --}}
                <ul class="nav sic-tabs-pills mb-4" id="modosConciliacion" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active btn-tipo-vista" id="btn_modo_operativo" data-modo="operativo_vs_contable" type="button">
                            <i class="ri-exchange-funds-line me-1"></i> Operativo vs Contable
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link btn-tipo-vista" id="btn_modo_contable" data-modo="contable_vs_operativo" type="button">
                            <i class="ri-book-2-line me-1"></i> Contable vs Operativo
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link btn-tipo-vista" id="btn_modo_comparativo_balance" data-modo="comparativo_balance_vs_osiris" type="button">
                            <i class="ri-scales-3-line me-1"></i> Comparativo Balance vs Osiris
                        </button>
                    </li>
                </ul>

                {{-- 5 Filtros exactos en grilla uniforme --}}
                <div class="row g-2 mb-3 sic-filtros">
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" type="date" id="fechainicio" name="fechainicio" label="Fecha Inicio" icon="ri-calendar-line" :value="$fechainicio" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.input col="12" type="date" id="fechafin" name="fechafin" label="Fecha Fin" icon="ri-calendar-check-line" :value="$fechafin" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select col="12" id="cod_centro" name="cod_centro" label="Centro" icon="ri-building-2-line" :options="$combo_centro" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-form.select col="12" id="txt_referencia" name="txt_referencia" label="Cuenta Contable / Ref." icon="ri-bank-card-line" :options="$combo_cuenta_contable" />
                    </div>
                    <div class="col-12 col-sm-6 col-md-6">
                        <x-form.select col="12" id="cod_caja_banco" name="cod_caja_banco" label="Caja / Banco" icon="ri-bank-line" :options="$combo_caja_banco" />
                    </div>
                </div>

                {{-- Contenedor Modo 1: Operativo vs Contable --}}
                <div id="contenedorModoOperativo">
                    <ul class="nav sic-tabs-pills mb-3" id="subTabsOperativo" role="tablist">
                        <li class="nav-item"><button class="nav-link active subtab-op" data-filtro="todos" type="button">Todos <span class="sic-tab-count" id="cntOpTodos">0</span></button></li>
                        <li class="nav-item"><button class="nav-link subtab-op" data-filtro="sin_saldo" type="button">Saldo en Cero <span class="sic-tab-count" id="cntOpSinSaldo">0</span></button></li>
                        <li class="nav-item"><button class="nav-link subtab-op" data-filtro="no_concuerda" type="button">Op vs Asiento No Concuerda <span class="sic-tab-count" id="cntOpNoConcuerda">0</span></button></li>
                        <li class="nav-item"><button class="nav-link subtab-op" data-filtro="sin_asiento" type="button">Op Sin Asiento Generado <span class="sic-tab-count" id="cntOpSinAsiento">0</span></button></li>
                        <li class="nav-item"><button class="nav-link subtab-op" data-filtro="asiento_sin_op" type="button">Asientos Sin Op Osiris <span class="sic-tab-count" id="cntOpAstSinOp">0</span></button></li>
                    </ul>
                    <div id="kpiResumenOperativo" class="row g-3 mb-3 d-none"></div>
                    <div id="tablaModoOperativo" class="sic-tabulator"></div>
                    <div id="footerTotalesOperativo" class="sic-footer-totales d-none"></div>
                </div>

                {{-- Contenedor Modo 2: Contable vs Operativo --}}
                <div id="contenedorModoContable" class="d-none">
                    <ul class="nav sic-tabs-pills mb-3" id="subTabsContable" role="tablist">
                        <li class="nav-item"><button class="nav-link active subtab-ctb" data-filtro="todos" type="button">Todos <span class="sic-tab-count" id="cntCtbTodos">0</span></button></li>
                        <li class="nav-item"><button class="nav-link subtab-ctb" data-filtro="cuadrados" type="button">Cuadrados <span class="sic-tab-count" id="cntCtbCuadrados">0</span></button></li>
                        <li class="nav-item"><button class="nav-link subtab-ctb" data-filtro="asiento_de_mas" type="button">Asiento de Más <span class="sic-tab-count" id="cntCtbDeMas">0</span></button></li>
                        <li class="nav-item"><button class="nav-link subtab-ctb" data-filtro="sin_operativo" type="button">Sin Operativo <span class="sic-tab-count" id="cntCtbSinOp">0</span></button></li>
                        <li class="nav-item"><button class="nav-link subtab-ctb" data-filtro="op_anulada" type="button">Op Anulada <span class="sic-tab-count" id="cntCtbAnulada">0</span></button></li>
                        <li class="nav-item"><button class="nav-link subtab-ctb" data-filtro="monto_difiere" type="button">Monto Difiere <span class="sic-tab-count" id="cntCtbDifiere">0</span></button></li>
                        <li class="nav-item"><button class="nav-link subtab-ctb" data-filtro="fecha_cruzada" type="button">Fecha Cruzada <span class="sic-tab-count" id="cntCtbFecha">0</span></button></li>
                    </ul>
                    <div id="kpiResumenContable" class="row g-3 mb-3 d-none"></div>
                    <div id="tablaModoContable" class="sic-tabulator"></div>
                    <div id="footerTotalesContable" class="sic-footer-totales d-none"></div>
                </div>

                {{-- Contenedor Modo 3: Comparativo Balance vs Osiris --}}
                <div id="contenedorModoComparativo" class="d-none">
                    <div id="kpiResumenComparativo" class="row g-3 mb-3 d-none"></div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <ul class="nav sic-tabs-pills" id="subTabsComparativo" role="tablist">
                            <li class="nav-item">
                                <button class="nav-link active" id="tab-resumen-cuentas-btn" data-bs-toggle="tab" data-bs-target="#tab_resumen_cuentas" type="button" role="tab">
                                    Resumen por Cuenta Contable <span class="sic-tab-count" id="cntCompCuentas">0</span>
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" id="tab-todas-cajas-btn" data-bs-toggle="tab" data-bs-target="#tab_todas_cajas" type="button" role="tab">
                                    Todas las Cajas y Bancos <span class="sic-tab-count" id="cntCompCajas">0</span>
                                </button>
                            </li>
                        </ul>
                        <div class="sic-toolbar" id="toolbarTreeComparativo">
                            <button type="button" class="sic-btn sic-btn-soft btn-expand-all">
                                <i class="ri-node-tree"></i> <span>Expandir Todas</span>
                            </button>
                            <button type="button" class="sic-btn sic-btn-soft btn-collapse-all">
                                <i class="ri-subtract-line"></i> <span>Colapsar Todas</span>
                            </button>
                        </div>
                    </div>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tab_resumen_cuentas" role="tabpanel">
                            <div id="tablaResumenCuentas" class="sic-tabulator"></div>
                        </div>
                        <div class="tab-pane fade" id="tab_todas_cajas" role="tabpanel">
                            <div id="tablaTodasCajas" class="sic-tabulator"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sección Inline de Detalle de Operación / Asiento --}}
        <div id="seccion-detalle-operacion" class="card bg-white border-0 rounded-3 mb-4 sic-asiento-panel d-none">
            <div class="card-header sic-asiento-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="ri-search-eye-line fs-5 text-warning"></i>
                    <h5 class="mb-0 fw-bold text-white">Detalle de Operación y Asiento Contable</h5>
                </div>
                <button type="button" class="sic-btn sic-btn-soft btn-cerrar-detalle-inline">
                    <i class="ri-close-line"></i>
                    <span>Cerrar Detalle</span>
                </button>
            </div>
            <div class="card-body p-4 panel-body-detalle-inline"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/conciliacion_caja_banco.js?v=' . $version) }}"></script>
@endpush
