@extends('layouts.app')
@section('title', 'Gestión de Compensaciones y Contabilización')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Compensaciones de Cuentas</li>
@endsection

@section('content')
    <div class="row" id="compensacion_cuenta" data-idopcion="{{ $idopcion }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Gestión de Compensaciones y Contabilización</h4>
                            <small class="text-muted">
                                Empresa: {{ Session::get('empresa')->NOM_EMPR ?? '' }}
                                @if(!empty(Session::get('empresa')->NRO_DOCUMENTO))
                                    | RUC: {{ Session::get('empresa')->NRO_DOCUMENTO }}
                                @endif
                            </small>
                        </div>
                    </div>

                    <ul class="nav sic-tabs-pills mb-4" id="tabsCompensacion" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-contable-btn" data-bs-toggle="tab"
                                    data-bs-target="#tabContable" type="button" role="tab">
                                <i class="ri-book-open-line me-1"></i> Control y Generación de Asientos (WEB)
                                <span class="sic-tab-count" id="cntContable">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-operativa-btn" data-bs-toggle="tab"
                                    data-bs-target="#tabOperativa" type="button" role="tab">
                                <i class="ri-list-check-2 me-1"></i> Compensaciones Operativas (ERP / Navasoft)
                                <span class="sic-tab-count" id="cntOperativa">0</span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- PESTAÑA 1: CONTROL Y GENERACIÓN DE ASIENTOS (WEB) --}}
                        <div class="tab-pane fade show active" id="tabContable" role="tabpanel">
                            <form id="formCompContable" method="POST" target="_blank"
                                  action="{{ url('/excel-compensaciones-contables') }}" novalidate>
                                @csrf
                                <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                                <div class="row g-3 align-items-end mb-2">
                                    <div class="col-lg-2">
                                        <div class="form-group mb-4">
                                            <label class="label text-secondary">Fecha Inicio:</label>
                                            <div class="form-group position-relative">
                                                <input type="date" id="cc_fecha_inicio" name="fecha_inicio"
                                                       class="form-control text-dark ps-5 h-55" value="{{ $fecha_inicio }}" required>
                                                <i class="ri-calendar-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-2">
                                        <div class="form-group mb-4">
                                            <label class="label text-secondary">Fecha Fin:</label>
                                            <div class="form-group position-relative">
                                                <input type="date" id="cc_fecha_fin" name="fecha_fin"
                                                       class="form-control text-dark ps-5 h-55" value="{{ $fecha_fin }}" required>
                                                <i class="ri-calendar-check-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <x-form.select col="3" name="tipo_compensacion" id="tipo_compensacion"
                                                   label="Tipo de Compensación:" icon=""
                                                   :options="$combo_tipo_compensacion" :value="'TODOS'" />
                                    <x-form.select col="3" name="estado_asiento" id="estado_asiento"
                                                   label="Estado Asiento:" icon=""
                                                   :options="$combo_estado_asiento" :value="'TODOS'" />
                                    <div class="col-lg-2">
                                        <div class="form-group mb-4 d-flex flex-wrap gap-2 align-items-center" style="min-height: 55px;">
                                            <button type="button" class="sic-btn sic-btn-primary flex-grow-1 justify-content-center" id="btnBuscarCompCont">
                                                <i class="ri-search-line"></i> Buscar
                                            </button>
                                            <button type="button" class="sic-btn sic-btn-excel flex-grow-1 justify-content-center" id="btnExcelCompCont">
                                                <i class="ri-file-excel-2-line"></i> Excel
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>

                            {{-- 4 Tarjetas KPI (diseño SIC actual) --}}
                            <div class="row g-3 mb-3" id="kpiCompensaciones">
                                <div class="col-12 col-sm-6 col-xl-3">
                                    <div class="sic-kpi-card sic-kpi-total">
                                        <i class="ri-arrow-left-right-line sic-kpi-icon-bg"></i>
                                        <p>TOTAL COMPENSACIONES</p>
                                        <h3 id="kpiTotalComp">0</h3>
                                        <div class="sic-kpi-sub" id="kpiMontoTotal">Monto Total: S/ 0.00</div>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-6 col-xl-3">
                                    <div class="sic-kpi-card sic-kpi-generados">
                                        <i class="ri-check-double-line sic-kpi-icon-bg"></i>
                                        <p>ASIENTOS WEB GENERADOS</p>
                                        <h3 id="kpiGenerados">0</h3>
                                        <div class="sic-kpi-sub" id="kpiMontoGenerado">0% contabilizados (S/ 0.00)</div>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-6 col-xl-3">
                                    <div class="sic-kpi-card sic-kpi-generados" id="kpiCardPendientes">
                                        <i class="ri-error-warning-line sic-kpi-icon-bg"></i>
                                        <p>PENDIENTES DE ASIENTO</p>
                                        <h3 id="kpiPendientes">0</h3>
                                        <div class="sic-kpi-sub" id="kpiMontoPendiente">Monto Pendiente: S/ 0.00</div>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-6 col-xl-3">
                                    <div class="sic-kpi-card sic-kpi-observados">
                                        <i class="ri-alert-line sic-kpi-icon-bg"></i>
                                        <p>DOC. INTERNO (SIN ASIENTO)</p>
                                        <h3 id="kpiObservados">0</h3>
                                        <div class="sic-kpi-sub" id="kpiMontoObservado">Monto Observado: S/ 0.00</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Banner Didáctico Contable --}}
                            <div class="sic-info-banner mb-3">
                                <div class="row g-3">
                                    <div class="col-12 col-lg-7 sic-info-banner-left">
                                        <h6 class="fw-bold mb-2">
                                            <i class="ri-information-line text-primary me-1"></i>
                                            Contabilización de Compensaciones en el Libro Diario WEB
                                        </h6>
                                        <p class="small mb-1">
                                            Las compensaciones operativas cancelan saldos pendientes entre cuentas deudoras y acreedoras (Anticipos vs Comprobantes, Vales a Rendir vs Liquidación de Gastos, Notas de Crédito, Planillas vs Préstamos).
                                        </p>
                                        <p class="small mb-0 opacity-75">
                                            El motor automático genera el asiento contable en <code>WEB.asientos</code> con tipo <strong>DIARIO</strong>, preservando el número de asiento operativo y asignando las cuentas contables validadas en el Plan Contable de la empresa.
                                        </p>
                                    </div>
                                    <div class="col-12 col-lg-5">
                                        <h6 class="fw-bold mb-2">
                                            <i class="ri-flashlight-fill text-warning me-1"></i>
                                            Acciones Disponibles
                                        </h6>
                                        <ul class="small mb-0 ps-3">
                                            <li><strong>Generación Individual:</strong> Clic en el botón <strong>"Generar"</strong> en la fila correspondiente.</li>
                                            <li><strong>Generación por Lote:</strong> Marque las casillas deseadas y use <strong>"Generar Asientos Seleccionados (N)"</strong>.</li>
                                            <li><strong>Generación Total:</strong> Botón <strong>"Generar Todas las Pendientes"</strong> para contabilizar en un solo clic todas las compensaciones pendientes del período filtrado.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            {{-- Barra de Acciones Masivas --}}
                            <div class="sic-batch-toolbar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="checkTodosComp">
                                    <label class="form-check-label fw-semibold" for="checkTodosComp">
                                        Seleccionar Todos los Registros
                                    </label>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <button type="button" class="sic-btn sic-btn-soft" id="btnSeleccionarSoloPendientes">
                                        <i class="ri-filter-2-line"></i> Seleccionar Solo Pendientes
                                    </button>
                                    <button type="button" class="sic-btn sic-btn-warning" id="btnGenerarSeleccionados" disabled>
                                        <i class="ri-play-circle-line"></i> Generar Asientos Seleccionados (<span id="cantCompSel">0</span>)
                                    </button>
                                    <button type="button" class="sic-btn sic-btn-danger-solid d-none" id="btnGenerarTodasPendientes">
                                        <i class="ri-flashlight-line"></i> Generar Todas las Pendientes (<span id="cantTodasPendientes">0</span>)
                                    </button>
                                </div>
                            </div>

                            {{-- Encabezado de Tabla Evaluada --}}
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                                <div class="fw-bold d-flex align-items-center gap-2">
                                    <i class="ri-list-check-2 text-primary"></i>
                                    <span id="lblCompEvaluadas">Compensaciones Evaluadas (0 registros)</span>
                                </div>
                                <span class="badge bg-dark text-white px-3 py-2 rounded-pill" id="lblResumenFiltroComp">
                                    Tipo: TODOS | Estado: TODOS
                                </span>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-secondary small">Mostrar</span>
                                    <select id="ccContPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                        <option value="10">10</option>
                                        <option value="25" selected>25</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                        <option value="500">500</option>
                                    </select>
                                    <span class="text-secondary small">registros</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 ms-auto">
                                    <label for="filtroCompCont" class="mb-0 text-secondary small">Buscar en resultados:</label>
                                    <input type="search" id="filtroCompCont" class="form-control sic-buscador"
                                           placeholder="Buscar en resultados...">
                                </div>
                            </div>

                            <div id="tablaCompContable" class="sic-tabulator" data-datos="[]"></div>
                            <div id="ccContTableInfo" class="text-secondary small mt-2">Mostrando 0 a 0 de 0 compensaciones</div>
                        </div>

                        {{-- PESTAÑA 2: COMPENSACIONES OPERATIVAS (ERP / NAVASOFT) --}}
                        <div class="tab-pane fade" id="tabOperativa" role="tabpanel">
                            <form id="formCompOperativa" method="POST" target="_blank"
                                  action="{{ url('/excel-gestion-compensaciones-cuentas') }}" novalidate>
                                @csrf
                                <input type="hidden" name="idopcion" value="{{ $idopcion }}">
                                <div class="row g-3 align-items-end mb-2">
                                    <x-form.input col="2" type="date" name="fecha_inicio" label="Fecha Inicio:"
                                                  icon="ri-calendar-line" :value="$fecha_inicio" required="required" />
                                    <x-form.input col="2" type="date" name="fecha_fin" label="Fecha Fin:"
                                                  icon="ri-calendar-check-line" :value="$fecha_fin" required="required" />
                                    <div class="col-lg-8">
                                        <div class="form-group mb-4 d-flex flex-wrap gap-2 align-items-center" style="min-height: 55px;">
                                            <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarCompOp">
                                                <i class="ri-search-line"></i> Buscar Operativas
                                            </button>
                                            <button type="button" class="sic-btn sic-btn-excel" id="btnExcelCompOp">
                                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-secondary small">Mostrar</span>
                                    <select id="ccOpPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                        <option value="25" selected>25</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                        <option value="500">500</option>
                                    </select>
                                    <span class="text-secondary small">registros</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 ms-auto">
                                    <label for="filtroCompOp" class="mb-0 text-secondary small">Buscar:</label>
                                    <input type="search" id="filtroCompOp" class="form-control sic-buscador"
                                           placeholder="Buscar en la tabla...">
                                </div>
                            </div>
                            <div id="tablaCompOperativa" class="sic-tabulator" data-datos="[]"></div>
                            <div id="ccOpTableInfo" class="text-secondary small mt-2">Haga clic en "Buscar Operativas" para consultar los movimientos detallados de ERP / Navasoft.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Detalle Compensación --}}
    <div class="modal fade sic-modal" id="modalDetalleCompensacion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="sic-modal-header-wrap">
                        <div class="sic-modal-icon"><i class="ri-file-list-3-line"></i></div>
                        <div class="sic-modal-meta">
                            <h5 class="modal-title mb-0">Detalle de la Compensación y Cruce de Documentos</h5>
                            <span class="sic-modal-pill-code" id="lblCodAsientoOrigen"></span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="bodyDetalleCompensacion"></div>
                <div class="modal-footer sic-modal-footer">
                    <span class="sic-modal-footer-hint">Comparativo Asiento Operativo vs Asiento WEB</span>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
                        <button type="button" class="sic-btn sic-btn-save sic-btn-lg" id="btnGenerarIndividualModal">
                            <i class="ri-magic-line"></i> Generar / Regenerar Asiento WEB
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/compensacion_cuenta.js?v=' . $version) }}"></script>
@endpush
