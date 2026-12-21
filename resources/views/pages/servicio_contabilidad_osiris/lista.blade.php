@extends('layouts.app')

@section('title', 'Servicio Contabilidad - Osiris')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Gestión Sub Familia o Servicio Contabilidad - Osiris</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Configuración Cuentas</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="serviciocontabilidadosiris" data-idopcion="{{ $idopcion }}">
    <input type="hidden" id="idopcion" value="{{ $idopcion }}">
    <input type="hidden" id="periodo_id" value="">

    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_tree</span>
                    <div>
                        <h6 class="sic-panel-title mb-0">Configuración de Cuentas — Servicio Contabilidad - Osiris</h6>
                        <small class="text-muted">Asociación de Subfamilias y Servicios Osiris con el Plan Contable y destinos por centro/proceso.</small>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft buscarserviciometaosiris">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-primary agregarserviciometaosiris">
                        <i class="bi bi-plus-circle"></i> Agregar
                    </button>

                    <div class="dropdown">
                        <button type="button" class="sic-btn sic-btn-soft dropdown-toggle" id="menuAccionesSco" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-sliders"></i> Opciones
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end sic-ap-menu shadow-sm" aria-labelledby="menuAccionesSco">
                            <li>
                                <a href="#" class="dropdown-item agregarcuentacontable">
                                    <i class="bi bi-check2-all text-primary"></i>
                                    <span>Agregar cuenta contable (masivo)</span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a href="#" class="dropdown-item buscarcuentascomprassin">
                                    <i class="bi bi-cart-x text-danger"></i>
                                    <span>Cuentas Compras Sin Configurar</span>
                                </a>
                            </li>
                            <li>
                                <a href="#" class="dropdown-item buscarcuentasventassin">
                                    <i class="bi bi-bag-x text-warning"></i>
                                    <span>Cuentas Ventas Sin Configurar</span>
                                </a>
                            </li>
                            <li>
                                <a href="#" class="dropdown-item buscarcuentascomprascon">
                                    <i class="bi bi-cart-check text-success"></i>
                                    <span>Cuentas Compras Configuradas</span>
                                </a>
                            </li>
                            <li>
                                <a href="#" class="dropdown-item buscarcuentasventascon">
                                    <i class="bi bi-bag-check text-info"></i>
                                    <span>Cuentas Ventas Configuradas</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <button type="button" class="sic-btn sic-btn-excel exportarserviciometaosiris">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel (.xlsx)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form id="formFiltrosSco" novalidate>
                    <div class="row align-items-end">
                        <x-form.select
                            label="Año"
                            name="anio"
                            id="anio"
                            icon="ri-calendar-line"
                            :options="$combo_anio_pc"
                            :value="$anio"
                            col="2" />

                        <x-form.select
                            label="Tipo Material"
                            name="tipo_producto_id_listar"
                            id="tipo_producto_id_listar"
                            icon="ri-archive-line"
                            :options="$combo_tipo_producto_listar"
                            :value="$tipo_producto_listar"
                            col="2" />

                        <div class="col-lg-4" id="wrap_familia_listar">
                            <x-form.select
                                label="Familia Osiris"
                                name="familia_id_listar"
                                id="familia_id_listar"
                                icon="ri-folder-2-line"
                                :options="$combo_categoria_producto_listar"
                                :value="$familia_producto_listar"
                                col="12" />
                        </div>

                        <div class="col-lg-4" id="wrap_subfamilia_listar">
                            <x-form.select
                                label="Sub Familia Osiris"
                                name="subfamilia_id_listar"
                                id="subfamilia_id_listar"
                                icon="ri-node-tree"
                                :options="$combo_sub_categoria_listar"
                                :value="$subfamilia_producto_listar"
                                col="12" />
                        </div>

                        <x-form.select
                            label="Familia o Categorización Contabilidad"
                            name="categoria"
                            id="categoria"
                            icon="ri-price-tag-3-line"
                            :options="$combo_categoria"
                            :value="$categoria_id"
                            col="6" />

                        <x-form.select
                            label="Sub Familia o Servicio Contabilidad"
                            name="servicio_id"
                            id="servicio_id"
                            icon="ri-service-line"
                            :options="$combo_servicio"
                            :value="$sel_servicio_id"
                            col="6" />
                    </div>
                </form>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <span class="sic-legend"><span class="sic-dot sic-dot-activo"></span> Activo</span>
                        <span class="sic-legend"><span class="sic-dot sic-dot-inactivo"></span> Inactivo</span>
                        <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1" id="badge_modo_sco">Vista: General</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-secondary bg-opacity-10 text-secondary px-2 py-1" id="badge_total_sco">{{ count($listaservicio) }} registros</span>
                        <span class="badge bg-warning text-dark px-2 py-1 d-none" id="badge_sel_sco">0 seleccionados</span>
                    </div>
                </div>

                <div id="tablaServicioContabilidadOsiris"
                     class="sic-tabulator"
                     data-datos="{{ json_encode($listaservicio, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal 1: Registrar / Modificar / Asignación Masiva --}}
<div class="modal fade sic-modal" id="modal-servicio-contabilidad-osiris" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" id="modal-servicio-contabilidad-osiris-container"></div>
    </div>
</div>

{{-- Modal 2: Documentos Asociados --}}
<div class="modal fade sic-modal" id="modal-documentos-asociados-osiris" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" id="modal-documentos-asociados-osiris-container"></div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/servicio_contabilidad_osiris.js?v=' . $version) }}"></script>
@endpush
