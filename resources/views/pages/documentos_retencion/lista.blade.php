@extends('layouts.app')
@section('title', 'Documentos Retención')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Documentos Retención</li>
@endsection

@section('content')
    <div class="row" id="documentos_retencion" data-idopcion="{{ $idopcion }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Documentos Retención</h4>
                            <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                        </div>
                        <div class="sic-toolbar d-flex flex-wrap gap-2">
                            <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarRetencion">
                                <i class="ri-search-line"></i> Buscar
                            </button>
                            <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelRet">
                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                            </button>
                        </div>
                    </div>

                    <form id="formFiltroRetencion" method="POST" target="_blank"
                          action="{{ url('/descargar-archivo-pagos-retencion') }}" novalidate>
                        @csrf
                        <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                        <div class="row g-3 mb-2">
                            <x-form.input
                                col="3"
                                type="date"
                                name="startDate"
                                label="Fecha Pago Inicio"
                                icon="ri-calendar-line"
                                :value="$fecha_inicio"
                                required="required"
                            />
                            <x-form.input
                                col="3"
                                type="date"
                                name="endDate"
                                label="Fecha Pago Fin"
                                icon="ri-calendar-check-line"
                                :value="$fecha_fin"
                                required="required"
                            />
                            <x-form.input
                                col="3"
                                type="text"
                                name="serie"
                                label="Serie Documento"
                                icon="ri-hashtag"
                                :value="$sel_serie"
                                placeholder="Serie Documento"
                            />
                            <x-form.input
                                col="3"
                                type="text"
                                name="documento"
                                label="Número Documento"
                                icon="ri-file-list-line"
                                :value="$sel_nrodoc"
                                placeholder="Nro Documento"
                            />
                        </div>
                    </form>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-secondary small">Mostrar</span>
                            <select id="drPageSize" class="form-select form-select-sm w-auto sic-page-size-select">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100" selected>100</option>
                                <option value="500">500</option>
                                <option value="1000">1000</option>
                            </select>
                            <span class="text-secondary small">registros</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <label for="filtroDocumentosRetencion" class="mb-0 text-secondary small">Buscar:</label>
                            <input type="search" id="filtroDocumentosRetencion" class="form-control sic-buscador"
                                   placeholder="Buscar en la tabla...">
                        </div>
                    </div>

                    <div id="tablaDocumentosRetencion" class="sic-tabulator" data-datos="[]"></div>
                    <div id="drTableInfo" class="text-secondary small mt-2">Mostrando registros del 0 al 0 de un total de 0 registros</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/documentos_retencion.js?v=' . $version) }}"></script>
@endpush
