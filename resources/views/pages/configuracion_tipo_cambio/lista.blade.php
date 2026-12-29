@extends('layouts.app')

@section('title', 'Configuración de tipo de cambio')

@section('breadcrumb')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h3 class="mb-0">Tipo de cambio</h3>
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb align-items-center mb-0 lh-1">
            <li class="breadcrumb-item">
                <a href="{{ url('/bienvenido') }}" class="d-flex align-items-center text-decoration-none">
                    <i class="ri-home-4-line fs-18 text-primary me-1"></i>
                    <span class="text-secondary fw-medium">Inicio</span>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <span class="fw-medium">Tipo de cambio</span>
            </li>
        </ol>
    </nav>
</div>
@endsection

@section('content')
<div class="row" id="configuracion_tipo_cambio" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card bg-white border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-semibold">Tipo de cambio</h5>
                    <small class="text-muted fw-medium">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                </div>
                <div class="sic-toolbar">
                    <button type="button" id="btnBuscarTipoCambio" class="sic-btn sic-btn-soft">
                        <i class="ri-search-line"></i>
                        <span>Buscar</span>
                    </button>
                    <button type="button" id="btnGuardarTipoCambio" class="sic-btn sic-btn-save">
                        <i class="ri-save-3-line"></i>
                        <span>Guardar</span>
                    </button>
                </div>
            </div>

            <div class="card-body p-4">
                <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">

                <form id="formImportarTC" enctype="multipart/form-data" novalidate>
                    <div class="row g-2 mb-3 sic-filtros align-items-center">
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select
                                col="12"
                                id="anio"
                                name="anio"
                                label="Año"
                                icon="ri-calendar-line"
                                :options="$combo_anio_pc"
                                :value="$anio"
                            />
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <x-form.select
                                col="12"
                                id="mes"
                                name="mes"
                                label="Mes"
                                icon="ri-calendar-event-line"
                                :options="$combo_mes"
                                :value="$mes"
                            />
                        </div>
                        <div class="col-12 col-sm-8 col-md-4">
                            <div class="form-group mb-4">
                                <label class="label text-secondary">Archivo</label>
                                <div class="form-group position-relative">
                                    <input type="file"
                                           class="form-control text-dark h-55"
                                           name="select_file"
                                           id="formFile"
                                           accept=".xlsx,.csv">
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4 col-md-2">
                            <div class="form-group mb-4">
                                <div class="d-flex flex-column gap-2">
                                    <button type="submit" id="btnSubirTC" class="sic-btn sic-btn-primary w-100 justify-content-center py-2">
                                        <i class="ri-upload-2-line"></i>
                                        <span>Subir</span>
                                    </button>
                                    <a id="btnFormatoTC"
                                       href="{{ url('/descargar-formato-tc-migracion') }}"
                                       class="sic-btn sic-btn-excel w-100 justify-content-center py-2">
                                        <i class="ri-download-2-line"></i>
                                        <span>Formato</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <div id="tablaTipoCambio"
                     class="sic-tabulator sic-tabulator-compact"
                     data-datos="{{ json_encode($lista, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}">
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/configuracion_tipo_cambio.js?v=' . $version) }}"></script>
@endpush
