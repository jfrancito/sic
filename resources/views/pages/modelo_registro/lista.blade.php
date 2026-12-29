@extends('layouts.app')

@section('title', 'Modelo Registro')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Modelo Registro</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Modelo Registro</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="modeloregistro"
    data-idopcion="{{ $idopcion }}"
    data-idopcion-am="{{ $idopcion_asiento_modelo }}"
    data-estado-recuperado="{{ json_encode($estado_recuperado, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-primary">account_tree</span>
                        <h6 class="sic-panel-title">Modelo Registro</h6>
                    </div>
                    <div class="sic-legend">
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-activo"></span> Activo</span>
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-inactivo"></span> Inactivo</span>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft" id="btnActualizarMR">
                        <i class="bi bi-arrow-clockwise"></i> Actualizar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelMR">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                {{-- Pestañas principales --}}
                <ul class="nav sic-tabs-pills mb-4" id="tabsModeloRegistro" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-btn-mr" data-bs-toggle="tab"
                            data-bs-target="#tab-modelo-registro" type="button" role="tab"
                            aria-controls="tab-modelo-registro" aria-selected="true">
                            <i class="bi bi-diagram-3"></i>
                            <span>Modelo Registro</span>
                            <span class="sic-tab-count" id="countModeloRegistro">{{ count($listamodels) }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-btn-pp" data-bs-toggle="tab"
                            data-bs-target="#tab-planilla-provision" type="button" role="tab"
                            aria-controls="tab-planilla-provision" aria-selected="false">
                            <i class="bi bi-cash-stack"></i>
                            <span>Planilla y Provisión</span>
                            <span class="sic-tab-count" id="countPlanillaProvision">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    {{-- ==================== TAB 1: MODELO REGISTRO ==================== --}}
                    <div class="tab-pane fade show active" id="tab-modelo-registro" role="tabpanel" aria-labelledby="tab-btn-mr">

                        {{-- Formulario inline de registro / edición --}}
                        <div class="sic-form-section mb-4">
                            <div class="sic-form-section-head">
                                <div class="sic-form-section-title">
                                    <span class="sic-section-icon"><i class="bi bi-sliders2"></i></span>
                                    <span id="tituloFormMR">Registrar Modelo Registro</span>
                                    <span class="sic-modal-pill sic-modal-pill-edit d-none" id="badgeModoEdicionMR">MODO EDICIÓN</span>
                                </div>
                                <span class="sic-badge-req">Campos (*) obligatorios</span>
                            </div>

                            <form id="formModeloRegistro" novalidate>
                                <input type="hidden" name="id_modelo_registro" id="id_modelo_registro" value="">

                                <div class="row">
                                    <x-form.select label="Origen (*)" name="cod_origen" id="cod_origen"
                                        :options="$combo_origen" value=""
                                        icon="ri-compass-3-line" col="4" required="required" />

                                    <x-form.select label="Tipo Documento" name="cod_tipo_documento" id="cod_tipo_documento"
                                        :options="$combo_tipo_documento" value=""
                                        icon="ri-file-text-line" col="4" />

                                    <x-form.select label="Tipo Operación (*)" name="cod_tipo_operacion" id="cod_tipo_operacion"
                                        :options="$combo_tipo_operacion" value=""
                                        icon="ri-exchange-funds-line" col="4" required="required" />
                                </div>

                                <div class="row">
                                    <x-form.select label="Tipo Flujo (*)" name="cod_tipo_flujo" id="cod_tipo_flujo"
                                        :options="$combo_tipo_flujo" value=""
                                        icon="ri-flow-chart" col="4" required="required" />

                                    <x-form.select label="Ítem (*)" name="cod_item" id="cod_item"
                                        :options="$combo_item" value=""
                                        icon="ri-price-tag-3-line" col="4" required="required" />

                                    <x-form.select label="Estado (*)" name="activo" id="activo"
                                        :options="$combo_activo" value="1"
                                        icon="ri-toggle-line" col="4" required="required" />
                                </div>

                                <div class="row align-items-end">
                                    <x-form.select label="Asiento Modelo" name="cod_asiento_modelo" id="cod_asiento_modelo"
                                        :options="$combo_asiento_modelo" value=""
                                        icon="ri-book-2-line" col="6" />

                                    <div class="col-lg-6 mb-4">
                                        <div class="d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                                            @if($idopcion_asiento_modelo !== '')
                                                <button type="button" id="btnNuevoAsientoModelo"
                                                    class="sic-btn sic-btn-primary"
                                                    data-url="{{ url('/agregar-asiento-modelo/' . $idopcion_asiento_modelo) }}"
                                                    title="Crear un nuevo Asiento Modelo conservando los datos ingresados">
                                                    <i class="bi bi-plus-lg"></i> Asiento Modelo
                                                </button>
                                            @endif
                                            <button type="button" id="btnCancelarEdicionMR" class="sic-btn sic-btn-soft d-none">
                                                <i class="bi bi-x-lg"></i> Cancelar Edición
                                            </button>
                                            <button type="submit" id="btnGuardarMR" class="sic-btn sic-btn-save">
                                                <i class="bi bi-check2-circle"></i>
                                                <span id="txtSubmitMR">Registrar</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Resumen informativo de cuentas del Asiento Modelo seleccionado --}}
                                <div id="infoCuentasAsientoModelo" class="sic-mr-cuentas-box d-none">
                                    <div class="sic-mr-cuentas-title">
                                        <i class="bi bi-info-circle-fill"></i> Cuentas Configuradas:
                                    </div>
                                    <div id="infoCuentasContenido" class="sic-mr-cuentas-list"></div>
                                </div>
                            </form>
                        </div>

                        {{-- Filtro de tabla + ayuda contextual --}}
                        <div class="row align-items-end">
                            <x-form.input label="Filtrar en la tabla" name="filtroModeloRegistro"
                                icon="ri-search-line" value=""
                                placeholder="Buscar por origen, tipo documento, operación, flujo, ítem o asiento modelo…"
                                col="6" />
                            <div class="col-lg-6 mb-4 text-lg-end">
                                <span class="sic-mr-hint">
                                    <i class="bi bi-hand-index-thumb"></i>
                                    Doble clic en una fila para ver las cuentas contables (Debe / Haber)
                                </span>
                            </div>
                        </div>

                        {{-- Tabla principal Tabulator --}}
                        <div id="tablaModeloRegistro" class="sic-tabulator"
                            data-datos="{{ json_encode($listamodels, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>

                        {{-- Panel inferior: Detalle de Cuentas Contables del Asiento Modelo seleccionado --}}
                        <div id="panelDetalleCuentasMR" class="sic-mr-detalle-panel d-none mt-4">
                            <div class="sic-mr-detalle-head">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-list-columns-reverse"></i>
                                    <span>Detalle de Cuentas Contables:</span>
                                    <strong id="tituloDetalleCuentasMR" class="sic-mr-detalle-nombre"></strong>
                                </div>
                                <button type="button" class="sic-btn sic-btn-soft sic-mr-btn-cerrar" id="btnCerrarDetalleCuentasMR">
                                    <i class="bi bi-x-lg"></i> Cerrar
                                </button>
                            </div>
                            <div class="p-3">
                                <div id="tablaDetalleCuentasMR" class="sic-tabulator"></div>
                            </div>
                        </div>
                    </div>

                    {{-- ==================== TAB 2: PLANILLA Y PROVISIÓN ==================== --}}
                    <div class="tab-pane fade" id="tab-planilla-provision" role="tabpanel" aria-labelledby="tab-btn-pp">

                        <div class="sic-form-section mb-4">
                            <div class="sic-form-section-head">
                                <div class="sic-form-section-title">
                                    <span class="sic-section-icon"><i class="bi bi-cash-coin"></i></span>
                                    <span id="tituloFormPP">Documentos de Flujo — Planilla y Provisión</span>
                                    <span class="sic-modal-pill sic-modal-pill-edit d-none" id="badgeModoEdicionPP">MODO EDICIÓN</span>
                                </div>
                                <span class="sic-badge-req">Replicación automática en empresas activas</span>
                            </div>

                            <form id="formPlanillaProvision" novalidate>
                                <div class="row">
                                    <x-form.select label="Flujo (*)" name="pp_flujo" id="pp_flujo"
                                        :options="['' => 'SELECCIONE OPCION']" value=""
                                        icon="ri-flow-chart" col="3" required="required" />

                                    <x-form.select label="Ítem (*)" name="pp_item" id="pp_item"
                                        :options="['' => 'SELECCIONE OPCION']" value=""
                                        icon="ri-price-tag-3-line" col="3" required="required" />

                                    <x-form.select label="Producto (Servicio) (*)" name="pp_producto" id="pp_producto"
                                        :options="['' => 'SELECCIONE OPCION']" value=""
                                        icon="ri-service-line" col="3" required="required" />

                                    <x-form.select label="Tipo de Documento (*)" name="pp_tipo_documento" id="pp_tipo_documento"
                                        :options="['' => 'SELECCIONE OPCION']" value=""
                                        icon="ri-file-text-line" col="3" required="required" />
                                </div>

                                <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                                    <button type="button" id="btnCancelarPP" class="sic-btn sic-btn-soft d-none">
                                        <i class="bi bi-x-lg"></i> Cancelar
                                    </button>
                                    <button type="submit" id="btnGuardarPP" class="sic-btn sic-btn-save">
                                        <i class="bi bi-save"></i>
                                        <span id="txtSubmitPP">Guardar y Replicar</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div class="row align-items-end">
                            <x-form.input label="Filtrar en la tabla" name="filtroPlanillaProvision"
                                icon="ri-search-line" value=""
                                placeholder="Buscar por flujo, ítem, producto, tipo documento o usuario…"
                                col="6" />
                            <div class="col-lg-6 mb-4 text-lg-end">
                                <button type="button" class="sic-btn sic-btn-excel" id="btnExcelPP">
                                    <i class="bi bi-file-earmark-excel"></i> Exportar Planilla y Provisión
                                </button>
                            </div>
                        </div>

                        <div id="tablaPlanillaProvision" class="sic-tabulator"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/modelo_registro.js?v=' . $version) }}"></script>
@endpush
