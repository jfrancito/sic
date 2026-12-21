@extends('layouts.app')

@section('title', 'Migración Compras')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Migración Compras</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Contabilidad</span></li>
        <li><span>Migración Compras</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="migracionComprasPage" data-idopcion="{{ $idopcion }}">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">cloud_upload</span>
                    <h6 class="sic-panel-title">Migración de Compras</h6>
                </div>

                <div class="sic-toolbar">
                    <button type="button" class="sic-btn sic-btn-primary" id="btnBuscarMigracionCompras">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <a href="{{ url('/descargar-formato-compras-migracion') }}" class="sic-btn sic-btn-excel">
                        <i class="bi bi-download"></i> Formato Modificación
                    </a>
                    <a href="{{ url('/descargar-formato-compras-migracion-asientos') }}" class="sic-btn sic-btn-soft">
                        <i class="bi bi-download"></i> Formato Creación
                    </a>
                    <button type="button" class="sic-btn sic-btn-excel" id="btnExcelMigracionCompras">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <input type="hidden" id="idopcion" value="{{ $idopcion }}">

                @if(Session::has('migracion_exito'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>{{ Session::get('migracion_exito') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(Session::has('migracion_error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ Session::get('migracion_error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <form method="POST" enctype="multipart/form-data" id="formMigracionCompras"
                      action="{{ url('/migracion-compras/' . $idopcion . '/import') }}" novalidate>
                    @csrf
                    <div class="sic-form-section mb-4">
                        <div class="row align-items-end">
                            <x-form.select label="Año (*)" name="anio" id="mc_anio"
                                :options="$combo_anio_pc" :value="$anio"
                                icon="ri-calendar-line" col="2" />

                            <x-form.select label="Periodo (*)" name="periodo_id" id="mc_periodo_id"
                                :options="$combo_periodo" :value="$sel_periodo"
                                icon="ri-calendar-event-line" col="2" />

                            <x-form.select label="Tipo Asiento" name="tipo_asiento_id" id="mc_tipo_asiento_id"
                                :options="$combo_tipo_asiento" :value="$sel_tipo_asiento"
                                icon="ri-file-list-3-line" col="3" />

                            <div class="col-lg-3">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary">Archivo Excel / CSV (*)</label>
                                    <input type="file" class="form-control h-55" name="select_file" id="mc_select_file" accept=".xlsx,.csv" required>
                                </div>
                            </div>

                            <div class="col-lg-2">
                                <div class="form-group mb-4">
                                    <label class="label text-secondary">Tipo Migración</label>
                                    <div class="btn-group w-100 h-55" role="group">
                                        <input type="radio" class="btn-check" name="opcion" id="mc_opcion1" value="1" autocomplete="off" checked>
                                        <label class="btn btn-outline-primary d-flex align-items-center justify-content-center" for="mc_opcion1">MODIF.</label>
                                        <input type="radio" class="btn-check" name="opcion" id="mc_opcion2" value="2" autocomplete="off">
                                        <label class="btn btn-outline-primary d-flex align-items-center justify-content-center" for="mc_opcion2">CREAC.</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" id="btnSubirMigracionCompras" class="sic-btn sic-btn-save sic-btn-lg">
                                <i class="bi bi-cloud-upload"></i> Subir Archivo
                            </button>
                        </div>
                    </div>
                </form>

                <div id="tablaMigracionCompras" class="sic-tabulator"
                     data-datos="{{ json_encode($listacompras, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/migracion_compras.js?v=' . $version) }}"></script>
@endpush
