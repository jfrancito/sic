@extends('layouts.app')
@section('title', 'Análisis por Referencia y Documento')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/bienvenido') }}">Inicio</a></li>
    <li class="breadcrumb-item active" aria-current="page">Análisis por Referencia y Documento</li>
@endsection

@section('content')
    <div class="row" id="analisis_cuenta" data-idopcion="{{ $idopcion }}">
        <div class="col-12">
            <div class="card bg-white border-0 rounded-10 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold">Análisis por Referencia y Documento</h4>
                            <small class="text-muted">{{ Session::get('empresa')->NOM_EMPR ?? '' }}</small>
                        </div>
                        <div class="sic-toolbar d-flex flex-wrap gap-2">
                            <button type="button" class="sic-btn sic-btn-excel" id="btnDescargarExcelAc">
                                <i class="ri-file-excel-2-line"></i> Descargar Excel
                            </button>
                        </div>
                    </div>

                    <form id="formFiltroAnalisisCuenta" method="POST" target="_blank"
                          action="{{ url('/descargar-archivo-analisis-cuenta') }}" novalidate>
                        @csrf
                        <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">
                        <input type="hidden" id="anio" name="anio" value="{{ $anio }}">

                        <div class="sic-form-section">
                            <div class="sic-form-section-head">
                                <h6 class="sic-form-section-title">
                                    <span class="sic-section-icon"><i class="ri-building-line"></i></span>
                                    REFERENCIA
                                </h6>
                            </div>
                            <div class="row g-3">
                                <div class="col-lg-12">
                                    <div class="form-group mb-3">
                                        <label class="label text-secondary">Cliente / Proveedor</label>
                                        <div class="form-group position-relative">
                                            <select name="cliente_id_inicio" id="cliente_id_inicio"
                                                    class="form-select form-control ps-5 h-55"
                                                    data-placeholder="Escriba RUC o razón social...">
                                                <option value=""></option>
                                            </select>
                                            <i class="ri-building-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="sic-form-section">
                            <div class="sic-form-section-head">
                                <h6 class="sic-form-section-title">
                                    <span class="sic-section-icon"><i class="ri-calendar-2-line"></i></span>
                                    PERIODO
                                </h6>
                            </div>
                            <div class="row g-3">
                                <x-form.select
                                    col="3"
                                    name="nivel"
                                    id="nivel"
                                    label="Nivel"
                                    icon="ri-node-tree"
                                    :options="$combo_nivel_pc"
                                    :value="$defecto_nivel"
                                />
                                <div class="col-lg-6">
                                    <div class="form-group mb-4">
                                        <label class="label text-secondary">Cuenta Refleja</label>
                                        <div class="form-group position-relative">
                                            <select name="cuenta_id[]" id="cuenta_id"
                                                    class="form-select form-control ps-5 h-55"
                                                    multiple="multiple" required>
                                                @foreach($combo_nro_cuenta as $key => $text)
                                                    <option value="{{ $key }}">{{ $text }}</option>
                                                @endforeach
                                            </select>
                                            <i class="ri-book-open-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3">
                                    <div class="form-group mb-4">
                                        <div class="d-flex align-items-center gap-3 label">
                                            <div class="form-check form-check-inline d-inline-flex align-items-center gap-1 mb-0" style="min-height: 0;">
                                                <input class="form-check-input mt-0" type="radio" name="groupmes" id="almes" value="<=" checked>
                                                <label class="form-check-label text-secondary" for="almes">Al mes</label>
                                            </div>
                                            <div class="form-check form-check-inline d-inline-flex align-items-center gap-1 mb-0" style="min-height: 0;">
                                                <input class="form-check-input mt-0" type="radio" name="groupmes" id="delmes" value="=">
                                                <label class="form-check-label text-secondary" for="delmes">Del mes</label>
                                            </div>
                                        </div>
                                        <div class="form-group position-relative">
                                            <input type="number" id="mes" name="mes" min="1" max="12" step="1"
                                                   class="form-control text-dark ps-5 h-55" value="{{ $mes }}" required>
                                            <i class="ri-calendar-2-line position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="sic-form-section">
                            <div class="sic-form-section-head">
                                <h6 class="sic-form-section-title">
                                    <span class="sic-section-icon"><i class="ri-filter-3-line"></i></span>
                                    ALCANCE REPORTE
                                </h6>
                            </div>
                            <div class="row g-3">
                                <x-form.select
                                    col="4"
                                    name="moneda_id"
                                    id="moneda_id"
                                    label="Tipo Moneda"
                                    icon="ri-money-dollar-circle-line"
                                    :options="$combo_moneda"
                                    :value="$defecto_moneda"
                                    required="required"
                                />
                                <x-form.select
                                    col="4"
                                    name="orden_id"
                                    id="orden_id"
                                    label="Tipo Orden"
                                    icon="ri-sort-asc"
                                    :options="$combo_orden"
                                    :value="$defecto_orden"
                                    required="required"
                                />
                                <x-form.select
                                    col="4"
                                    name="analisis_id"
                                    id="analisis_id"
                                    label="Tipo Análisis"
                                    icon="ri-bar-chart-2-line"
                                    :options="$combo_analisis"
                                    :value="$defecto_analisis"
                                    required="required"
                                />
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/analisis_cuenta.js?v=' . $version) }}"></script>
@endpush
