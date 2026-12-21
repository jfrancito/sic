@extends('layouts.app')

@section('title', 'Lista de Trabajadores - Centro de Costo')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Lista de Trabajadores — Distribución de Costo y Gasto</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Planillas / RRHH</span></li>
        <li><span>Trabajadores Centro de Costo</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="trabajadorcentrocosto" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-primary">badge</span>
                        <h6 class="sic-panel-title">Lista de Trabajadores</h6>
                    </div>
                    <div class="sic-legend">
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-activo"></span> Activo / Subsidiado</span>
                        <span class="sic-legend-item"><span class="sic-legend-dot sic-legend-dot-inactivo"></span> Baja</span>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-soft buscartrabajadores">
                        <i class="bi bi-arrow-clockwise"></i> Actualizar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargartrabajadores">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                @if(!$tiene_empresa_pla)
                    <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <span>La empresa activa en sesión no tiene una empresa vinculada en la base de datos de Planillas (<code>BDPLAINDUMOL</code>).</span>
                    </div>
                @endif

                <div class="row align-items-end">
                    <x-form.select label="Estado Trabajador" name="filtro_estado" id="filtro_estado"
                        :options="$combo_estado" value="" icon="ri-user-follow-line" col="3" />

                    <x-form.select label="Sede" name="filtro_sede" id="filtro_sede"
                        :options="$combo_sede" value="" icon="ri-map-pin-2-line" col="2" />

                    <x-form.select label="Centro Costo" name="filtro_cc" id="filtro_cc"
                        :options="$combo_centro_costo" value="" icon="ri-pie-chart-2-line" col="2" />

                    <x-form.select label="Grupo Centro Costo" name="filtro_grupo_cc" id="filtro_grupo_cc"
                        :options="$combo_grupo_cc" value="" icon="ri-folders-line" col="2" />

                    <x-form.input label="Filtrar en la tabla" name="filtroTrabajadorTexto"
                        icon="ri-search-line" value="" placeholder="DNI, trabajador, cargo, área…" col="3" />
                </div>

                <div class="sic-summary-strip" id="resumenTrabajadoresCC">
                    <span class="sic-summary-chip sic-summary-chip-total">
                        <i class="bi bi-people-fill"></i>
                        <span>Total Trabajadores:</span>
                        <strong id="cntTrabTotal">{{ $resumen['total'] ?? 0 }}</strong>
                    </span>
                    <span class="sic-summary-chip sic-summary-chip-ok">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Activos / Otros:</span>
                        <strong id="cntTrabActivos">{{ $resumen['activos'] ?? 0 }}</strong>
                    </span>
                    <span class="sic-summary-chip sic-summary-chip-warn">
                        <i class="bi bi-person-dash-fill"></i>
                        <span>Baja:</span>
                        <strong id="cntTrabBajas">{{ $resumen['bajas'] ?? 0 }}</strong>
                    </span>
                </div>

                <div id="tablaTrabajadorCentroCosto" class="sic-tabulator"
                    data-trabajadores="{{ json_encode($listatrabajadores, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal de detalle del trabajador (doble clic en fila) --}}
<div class="modal fade sic-modal" id="modalDetalleTrabajadorCC" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon">
                        <i class="ri-user-2-line"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0" id="detTrabNombre">Detalle del Trabajador</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-code" id="detTrabDni">—</span>
                            <span class="sic-modal-subtitle" id="detTrabCargo">Distribución de Costo y Gasto</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="sic-form-section mb-0">
                    <div class="sic-form-section-head">
                        <h6 class="sic-form-section-title">
                            <span class="sic-section-icon"><i class="ri-id-card-line"></i></span>
                            Información Laboral y Contable
                        </h6>
                    </div>
                    <div class="row" id="detTrabContenido"></div>
                </div>
                <div class="sic-modal-footer mt-3">
                    <span class="sic-modal-footer-hint">
                        <i class="ri-eye-line text-primary"></i> Vista de consulta desde Planillas (BDPLAINDUMOL).
                    </span>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/trabajador_centro_costo.js?v=' . $version) }}"></script>
@endpush
