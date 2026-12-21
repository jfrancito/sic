@extends('layouts.app')

@section('title', $modo === 'registrar' ? 'Registrar Obra / Proyecto' : 'Modificar Obra / Proyecto')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">{{ $modo === 'registrar' ? 'Registrar Obra / Proyecto' : 'Modificar Obra / Proyecto' }}</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Activos Fijos</span></li>
        <li><span>Obra / Proyecto</span></li>
    </ul>
</div>
@endsection

@section('content')
@php
    $esRegistro = $modo === 'registrar';
    $af         = $activofijo ?? null;
    $formAction = $esRegistro
        ? url('/registrar-obra-activo-fijo/' . $idopcion)
        : url('/modificar-obra/' . $idopcion . '/' . ($af->id ?? ''));
    $volverUrl  = url('/gestion-almacen-activos/' . $idopcion);
@endphp

<div class="row" id="formActivoFijoPage">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">apartment</span>
                    <h6 class="sic-panel-title">{{ $esRegistro ? 'Nueva Obra / Proyecto' : ('Obra — ' . ($af->item_ple ?? '')) }}</h6>
                </div>
                <a href="{{ $volverUrl }}" class="sic-btn sic-btn-soft">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
            </div>

            <div class="card-body">
                @if(Session::has('errorurl'))
                    <div class="alert alert-danger">{{ Session::get('errorurl') }}</div>
                @endif

                <form method="POST" action="{{ $formAction }}" id="formActivoFijo" novalidate>
                    @csrf
                    <input type="hidden" name="cad_trab_asigna_bien" id="cad_trab_asigna_bien" value="{{ $af->CAD_RECIBE ?? '' }}">
                    <input type="hidden" name="estadoconservacion" value="{{ $esRegistro ? 'BUENO' : ($af->estado_conservacion ?? 'BUENO') }}">

                    <ul class="nav sic-tabs-pills mb-4" id="tabsFormObraAF" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-btn-obra-gen" data-bs-toggle="tab" data-bs-target="#tab-obra-gen" type="button" role="tab">
                                Información General
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-btn-obra-costo" data-bs-toggle="tab" data-bs-target="#tab-obra-costo" type="button" role="tab">
                                Costo y Puesta en Marcha
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- TAB 1: Información General --}}
                        <div class="tab-pane fade show active" id="tab-obra-gen" role="tabpanel">
                            <div class="sic-form-section mb-4">
                                <div class="row">
                                    <x-form.input label="Nombre (*)" name="nomproducto" id="nomproducto"
                                        icon="ri-building-4-line" :value="$esRegistro ? '' : ($af->nombre ?? '')"
                                        placeholder="Nombre del Activo Fijo" col="8" required="required" />

                                    <x-form.select label="Asignado A :" name="trab_asigna_bien" id="trab_asigna_bien"
                                        :options="$combo_trabajadores"
                                        :value="$esRegistro ? '' : ($af->COD_RECIBE ?? '')"
                                        icon="ri-user-line" col="4" />
                                </div>

                                <div class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <div class="p-3 rounded border bg-light d-flex align-items-center gap-3">
                                            <i class="bi bi-plus-square text-primary fs-4"></i>
                                            <div>
                                                <div class="small text-muted fw-semibold">Origen</div>
                                                <div class="fw-bold">MANUAL</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="p-3 rounded border bg-light d-flex align-items-center gap-3">
                                            <i class="bi bi-calendar3 text-primary fs-4"></i>
                                            <div>
                                                <div class="small text-muted fw-semibold">Creado</div>
                                                <div class="fw-bold">{{ $esRegistro ? date('d-m-Y') : (!empty($af->fecha_registro) ? date('d-m-Y', strtotime($af->fecha_registro)) : date('d-m-Y')) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="p-3 rounded border bg-light d-flex align-items-center gap-3">
                                            <i class="bi bi-calendar-check text-primary fs-4"></i>
                                            <div>
                                                <div class="small text-muted fw-semibold">Modificado</div>
                                                <div class="fw-bold">{{ $esRegistro ? date('d-m-Y') : (!empty($af->fecha_modificacion) ? date('d-m-Y', strtotime($af->fecha_modificacion)) : date('d-m-Y')) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <x-form.input label="Item PLE (*)" name="itemple" id="itemple" icon="ri-barcode-line"
                                        :value="$esRegistro ? ($item_ple ?? '') : ($af->item_ple ?? '')"
                                        placeholder="Item PLE" col="4" required="required" />

                                    <x-form.select label="Categoría" name="categoria" id="categoria"
                                        :options="$combo_categoria_activo_fijo"
                                        :value="$esRegistro ? '' : ($af->categoria_activo_fijo_id ?? '')"
                                        icon="ri-folder-3-line" col="4" required="required" />

                                    <x-form.select label="Estado" name="estado" id="estado"
                                        :options="$combo_estado"
                                        :value="$esRegistro ? 'OPERATIVO' : ($af->estado ?? 'OPERATIVO')"
                                        icon="ri-checkbox-circle-line" col="4" />
                                </div>

                                <div class="row">
                                    <x-form.input label="Observación" name="observacion" id="observacion" icon="ri-chat-3-line"
                                        :value="$esRegistro ? '' : ($af->observacion ?? '')" placeholder="Observacion" col="12" />
                                </div>

                                <div class="d-flex justify-content-end mt-2">
                                    <button type="button" class="sic-btn sic-btn-primary js-next-tab-af" data-target="#tab-btn-obra-costo">
                                        Siguiente: Costo y Puesta en Marcha <i class="bi bi-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- TAB 2: Costo y Puesta en Marcha --}}
                        <div class="tab-pane fade" id="tab-obra-costo" role="tabpanel">
                            <div class="alert alert-info border-start border-4 border-primary mb-4">
                                <strong>Nota Contable:</strong> Las obras o proyectos en curso <strong>no generan depreciación</strong> mientras están en ejecución. Se acumulan costos y comienzan a depreciar una vez culminadas y puestas en funcionamiento.
                            </div>

                            <div class="sic-form-section mb-4">
                                <div class="row">
                                    <x-form.input label="Costo / Presupuesto Inicial (S/.)" name="basedecalculo" id="basedecalculo" type="number" step="0.01"
                                        icon="ri-money-dollar-circle-line"
                                        :value="$esRegistro ? '0.00' : number_format((float) ($af->base_de_calculo ?? 0), 2, '.', '')" col="4" />

                                    <x-form.input label="Fecha Estimada de Término (Opcional)" name="fechainiciodepreciacion" id="fechainiciodepreciacion"
                                        type="date" icon="ri-calendar-event-line"
                                        :value="$esRegistro ? '' : (!empty($af->fecha_inicio_depreciacion) ? date('Y-m-d', strtotime($af->fecha_inicio_depreciacion)) : '')"
                                        col="4" />

                                    <x-form.input label="Depreciación Acumulada Inicial" name="depreciacionacumulada" id="depreciacionacumulada" type="number" step="0.01"
                                        icon="ri-funds-line"
                                        :value="$esRegistro ? '0.00' : number_format((float) ($af->saldo_inicio_depreciacion_acumulada ?? 0), 2, '.', '')" col="4" />
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ $volverUrl }}" class="sic-btn sic-btn-soft">Cancelar</a>
                                <button type="submit" class="sic-btn sic-btn-save sic-btn-lg">
                                    <i class="bi bi-check2-circle"></i> {{ $esRegistro ? 'Crear Obra' : 'Guardar Cambios' }}
                                </button>
                            </div>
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
<script src="{{ asset('js/app/activo_fijo_form.js?v=' . $version) }}"></script>
@endpush
