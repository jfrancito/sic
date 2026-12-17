@extends('layouts.app')

@section('title', 'Reporte Cuadrilla Jalada Motos')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Reporte Cuadrilla Varios y Jalada de Motos</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Reportes</span></li>
        <li><span>Cuadrilla Jalada Motos</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="reportecuadrillajalada" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">local_shipping</span>
                    <h6 class="sic-panel-title">Reporte Cuadrilla Jalada Motos</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary buscareporte">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="button" class="sic-btn sic-btn-excel descargararchivo">
                        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" id="formdescargar" action="{{ url('/descargar-archivo-reporte-cuadrilla-jalada-motos') }}" novalidate>
                    @csrf
                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                    <div class="row align-items-end">
                        <x-form.input label="Fecha Inicio (*)" name="fecha_inicio" type="date"
                            icon="ri-calendar-event-line" :value="$fecha_inicio" col="3" required="required" />
                        <x-form.input label="Fecha Fin (*)" name="fecha_fin" type="date"
                            icon="ri-calendar-check-line" :value="$fecha_fin" col="3" required="required" />
                        <x-form.input label="Filtrar en la tabla" name="filtroCuadrilla"
                            icon="ri-search-line" value="" placeholder="Proveedor, nro. doc., servicio, glosa…" col="6" />
                    </div>
                </form>

                <div id="tablaCuadrillaJaladaMotos" class="sic-tabulator"
                    data-reporte="{{ json_encode($lista_reporte, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal de detalle al hacer doble clic en una fila del reporte --}}
<div class="modal fade sic-modal" id="modalDetalleCuadrilla" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="sic-modal-header-wrap">
                    <div class="sic-modal-icon">
                        <i class="ri-file-list-3-line"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0" id="detTituloDoc">Detalle del Documento</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-code" id="detCodigoDoc">—</span>
                            <span class="sic-modal-subtitle" id="detSubtituloDoc">Cuadrilla Jalada Motos</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="sic-form-section mb-0">
                    <div class="sic-form-section-head">
                        <h6 class="sic-form-section-title">
                            <span class="sic-section-icon"><i class="ri-information-line"></i></span>
                            Información Completa del Registro
                        </h6>
                    </div>
                    <div class="row" id="detContenidoCuadrilla"></div>
                </div>
                <div class="sic-modal-footer mt-3">
                    <span class="sic-modal-footer-hint">
                        <i class="ri-eye-line text-primary"></i> Vista de consulta del documento.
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
<script src="{{ asset('js/app/cuadrilla_jalada_motos.js?v=' . $version) }}"></script>
@endpush
