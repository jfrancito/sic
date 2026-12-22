@extends('layouts.app')

@section('title', 'Entrega de Activos Fijos')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Entrega de Activos Fijos</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
            <span class="text-muted small">Listado de productos pendientes de registrar en el módulo</span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Activos Fijos</span></li>
        <li><span>Almacén de Activos</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="almacenActivosFijos" data-idopcion="{{ $idopcion }}" data-modo="almacen">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">inventory_2</span>
                    <h6 class="sic-panel-title">Lista de Productos del Almacén de Activos Fijos</h6>
                </div>

                <div class="sic-toolbar">
                    <a href="{{ url('/registrar-obra-activo-fijo/' . $idopcion) }}" id="btnCrearNuevaObra" class="sic-btn sic-btn-primary" style="display:none;">
                        <i class="bi bi-plus-circle"></i> Crear Nueva Obra
                    </a>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelAlmacenAF">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">

                @if(Session::has('mensaje'))
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>{{ Session::get('mensaje') }}</span>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                    @php Session::forget('mensaje'); @endphp
                @endif

                <div class="row align-items-end">
                    <x-form.input label="Fecha Desde" name="af_fecha_inicio" id="af_fecha_inicio" type="date"
                        icon="ri-calendar-line" value="" col="3" />
                    <x-form.input label="Fecha Hasta" name="af_fecha_fin" id="af_fecha_fin" type="date"
                        icon="ri-calendar-check-line" value="" col="3" />
                    <x-form.input label="Buscar en cualquier columna" name="af_buscar" id="af_buscar"
                        icon="ri-search-line" value="" placeholder="Producto, documento, proveedor, obra…" col="6" />
                </div>

                <ul class="nav sic-tabs-pills mb-4" id="tabsAlmacenAF" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-btn-af-ind" data-bs-toggle="tab"
                            data-bs-target="#tab-af-individuales" type="button" role="tab">
                            <i class="bi bi-box-seam"></i>
                            <span>1. Activos Individuales</span>
                            <span class="sic-tab-count">{{ count($productos) }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-btn-af-comp" data-bs-toggle="tab"
                            data-bs-target="#tab-af-compuestos" type="button" role="tab">
                            <i class="bi bi-layers"></i>
                            <span>2. Activos Compuestos (Por Factura/OC)</span>
                            <span class="sic-tab-count">{{ count($documentos_compuestos) }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-btn-af-obras" data-bs-toggle="tab"
                            data-bs-target="#tab-af-obras" type="button" role="tab">
                            <i class="bi bi-buildings"></i>
                            <span>3. Obras y Proyectos</span>
                            <span class="sic-tab-count">{{ count($obras) }}</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-af-individuales" role="tabpanel">
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            <strong>Activos Fijos Individuales:</strong> Transfiere productos ítem por ítem. Los productos con costo menor a 1/4 UIT están señalizados.
                        </div>
                        <div id="tablaAlmacenIndividuales" class="sic-tabulator"
                            data-datos="{{ json_encode($productos, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>

                    <div class="tab-pane fade" id="tab-af-compuestos" role="tabpanel">
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            <strong>Activos Compuestos:</strong> Agrupa compras con múltiples ítems para consolidarlos en un solo Activo Fijo unificado o sumarlos a una Obra.
                        </div>
                        <div id="tablaAlmacenCompuestos" class="sic-tabulator"
                            data-datos="{{ json_encode($documentos_compuestos, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>

                    <div class="tab-pane fade" id="tab-af-obras" role="tabpanel">
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            <strong>Obras y Proyectos:</strong> Activos contenedores creados para acumular costos de construcción, remodelación o montaje.
                        </div>
                        <div id="tablaAlmacenObras" class="sic-tabulator"
                            data-datos="{{ json_encode($obras, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Iniciar Depreciación de Obra --}}
<div class="modal fade sic-modal" id="modalIniciarDeprecObra" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon"><i class="bi bi-play-circle-fill"></i></div>
                    <div class="sic-modal-meta">
                        <h5 class="modal-title">Culminar Obra e Iniciar Depreciación</h5>
                        <div class="sic-modal-pills">
                            <span class="sic-modal-pill sic-modal-pill-new">PUESTA EN MARCHA</span>
                            <span class="sic-modal-pill sic-modal-pill-code" id="pillObraPle"></span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="formIniciarDeprecObra" method="POST" action="{{ url('/iniciar-depreciacion-obra/' . $idopcion) }}" novalidate>
                @csrf
                <input type="hidden" name="obra_id" id="modal_obra_id" value="">
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Al iniciar la depreciación, la obra se dará por <strong>culminada</strong>. Se consolidará el costo acumulado total y empezará a depreciarse a partir de la fecha indicada.
                    </div>

                    <div class="sic-form-section">
                        <div class="row g-3">
                            <div class="col-lg-12">
                                <div class="form-group mb-3">
                                    <label class="label text-secondary">Obra / Proyecto</label>
                                    <input type="text" id="modal_obra_nombre" class="form-control h-55 bg-light fw-semibold" readonly>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-group mb-3">
                                    <label class="label text-secondary">Código PLE</label>
                                    <input type="text" id="modal_obra_ple" class="form-control h-55 bg-light fw-semibold" readonly>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-group mb-3">
                                    <label class="label text-secondary">Costo Acumulado Registrado</label>
                                    <input type="text" id="modal_obra_costo" class="form-control h-55 bg-light fw-bold text-success" readonly>
                                </div>
                            </div>
                            <x-form.input label="Fecha Inicio Depreciación (*)" name="fecha_inicio_depreciacion"
                                id="modal_fecha_inicio_deprec" type="date" icon="ri-calendar-event-line"
                                value="{{ date('Y-m-d') }}" col="6" required="required" />

                            <x-form.select label="Clasificación / Categoría Destino (Opcional)" name="categoria_id"
                                id="modal_categoria_id" :options="$combo_categoria_activo_fijo" value=""
                                icon="ri-folder-3-line" col="6" />
                        </div>
                    </div>
                </div>

                <div class="sic-modal-footer">
                    <div class="sic-modal-footer-hint">
                        <i class="bi bi-shield-check"></i> Esta acción marca la obra como lista para depreciar
                    </div>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="sic-btn sic-btn-save sic-btn-lg" id="btnConfirmarDeprecObra">
                            <i class="bi bi-check2-circle"></i> Confirmar e Iniciar Depreciación
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/almacen_activos.js?v=' . $version) }}"></script>
@endpush
