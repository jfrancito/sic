@extends('layouts.app')

@section('title', 'Registrar Activo Compuesto')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Registrar Activo Compuesto</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Activos Fijos</span></li>
        <li><span>Activo Compuesto</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="formActivoFijoPage">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">layers</span>
                    <h6 class="sic-panel-title">Consolidar Ítems de Factura {{ ($doc_cabecera->NRO_SERIE ?? '') . '-' . ($doc_cabecera->NRO_DOC ?? '') }}</h6>
                </div>
                <a href="{{ url('/gestion-almacen-activos/' . $idopcion) }}" class="sic-btn sic-btn-soft">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
            </div>

            <div class="card-body">
                @if(Session::has('errorurl'))
                    <div class="alert alert-danger">{{ Session::get('errorurl') }}</div>
                @endif

                <form method="POST" action="{{ url('/registrar-activo-compuesto/' . $idopcion . '/' . $iddocumento) }}" id="formActivoFijo" novalidate>
                    @csrf
                    <input type="hidden" name="hruc_empresa" value="{{ $doc_cabecera->NRO_DOCUMENTO ?? '' }}">
                    <input type="hidden" name="hfactura" value="{{ trim((string) ($doc_cabecera->NRO_SERIE ?? '')) . '-' . trim((string) ($doc_cabecera->NRO_DOC ?? '')) }}">
                    <input type="hidden" name="hfechaemision" value="{{ substr((string) ($doc_cabecera->FEC_EMISION ?? ''), 0, 10) }}">
                    <input type="hidden" name="hproveedor" value="{{ $doc_cabecera->NOM_EMPR ?? '' }}">
                    <input type="hidden" name="cad_trab_asigna_bien" id="cad_trab_asigna_bien" value="">
                    <input type="hidden" id="cuarto_uit_ref" value="{{ (float) ($cuarto_uit ?? 1337.50) }}">

                    {{-- Banner superior de documento --}}
                    <div class="p-3 mb-4 rounded-3 text-white" style="background: linear-gradient(135deg, #0f4c81 0%, #1d6fa5 100%);">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-4">
                                <div class="small opacity-75 text-uppercase fw-semibold">Documento / Factura</div>
                                <div class="fs-5 fw-bold">{{ trim((string) ($doc_cabecera->NRO_SERIE ?? '')) . ' - ' . trim((string) ($doc_cabecera->NRO_DOC ?? '')) }}</div>
                                <div class="small opacity-75">Ref: {{ $iddocumento }}</div>
                            </div>
                            <div class="col-md-5">
                                <div class="small opacity-75 text-uppercase fw-semibold">Proveedor</div>
                                <div class="fw-bold">{{ $doc_cabecera->NOM_EMPR ?? '-' }}</div>
                                <div class="small opacity-75">RUC: {{ $doc_cabecera->NRO_DOCUMENTO ?? '-' }}</div>
                            </div>
                            <div class="col-md-3 text-md-end">
                                <div class="small opacity-75 text-uppercase fw-semibold">Fecha de Compra</div>
                                <div class="fs-6 fw-bold">{{ !empty($doc_cabecera->FEC_EMISION) ? date('d/m/Y', strtotime((string) $doc_cabecera->FEC_EMISION)) : '-' }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- Paso 1: Selección de ítems --}}
                    <div class="sic-form-section mb-4">
                        <div class="sic-form-section-head">
                            <div class="sic-form-section-title">
                                <span class="sic-section-icon"><i class="bi bi-check2-square"></i></span>
                                <span>Paso 1: Selecciona los ítems que formarán el activo</span>
                            </div>
                            <button type="button" id="btnToggleTodosCompuesto" class="sic-btn sic-btn-soft btn-sm">
                                Marcar / Desmarcar Todos
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0" id="tablaItemsCompuesto">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:45px;" class="text-center">
                                            <input type="checkbox" class="form-check-input" id="chkAllItemsCompuesto" checked>
                                        </th>
                                        <th style="width:150px;">CÓDIGO</th>
                                        <th>DESCRIPCIÓN DEL PRODUCTO / REPUESTO</th>
                                        <th style="width:185px;">CANTIDADES / HISTORIAL</th>
                                        <th class="text-center" style="width:130px;">CANT. A TRANSFERIR</th>
                                        <th class="text-end" style="width:130px;">PRECIO UNIT.</th>
                                        <th class="text-end" style="width:140px;">SUBTOTAL</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($items_documento as $it)
                                        @php
                                            $codP = trim((string) ($it->COD_PRODUCTO ?? ''));
                                            $cant = (float) ($it->CAN_PRODUCTO ?? 1);
                                            $prec = (float) ($it->CAN_PRECIO_UNIT ?? 0);
                                        @endphp
                                        <tr class="js-row-item-compuesto" data-precio="{{ $prec }}">
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input js-chk-item-compuesto" name="items_seleccionados[]" value="{{ $codP }}" checked>
                                                <input type="hidden" name="precios[{{ $codP }}]" value="{{ $prec }}">
                                                <input type="hidden" name="nombres[{{ $codP }}]" value="{{ $it->NOM_PRODUCTO ?? '' }}">
                                            </td>
                                            <td class="text-muted small fw-semibold">{{ $codP }}</td>
                                            <td class="fw-semibold">{{ $it->NOM_PRODUCTO ?? '' }}</td>
                                            <td class="small">
                                                <div>Total Factura: <span class="badge bg-light text-dark border">{{ (int) $cant }}</span></div>
                                                <div>Disponible / Saldo: <span class="badge bg-success">{{ (int) $cant }}</span></div>
                                            </td>
                                            <td class="text-center">
                                                <input type="number" class="form-control form-control-sm text-center js-cant-compuesto"
                                                    name="cantidades[{{ $codP }}]" value="{{ (int) $cant }}" min="1" max="{{ (int) $cant }}" step="1">
                                            </td>
                                            <td class="text-end">S/ {{ number_format($prec, 4) }}</td>
                                            <td class="text-end fw-bold text-success js-subtotal-compuesto">S/ {{ number_format($cant * $prec, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="row g-3 mt-3 p-3 rounded border border-dashed bg-light align-items-center">
                            <div class="col-md-4">
                                <div class="small text-muted text-uppercase fw-semibold">Ítems Seleccionados</div>
                                <div class="fs-5 fw-bold" id="lblItemsSelCompuesto">{{ count($items_documento) }}/{{ count($items_documento) }}</div>
                            </div>
                            <div class="col-md-4 text-md-center">
                                <div class="small text-muted text-uppercase fw-semibold">Base de Cálculo Total</div>
                                <div class="fs-5 fw-bold text-success" id="lblTotalCompuesto">S/ 0.00</div>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="small text-muted text-uppercase fw-semibold">Control 1/4 UIT (Ref: S/ {{ number_format($cuarto_uit, 2) }})</div>
                                <span id="badgeControlUitCompuesto" class="badge bg-warning text-dark">Calculando…</span>
                            </div>
                        </div>
                    </div>

                    {{-- Paso 2: Datos del Activo Fijo Resultante --}}
                    <div class="sic-form-section mb-4">
                        <div class="sic-form-section-head">
                            <div class="sic-form-section-title">
                                <span class="sic-section-icon"><i class="bi bi-gear"></i></span>
                                <span>Paso 2: Datos del Activo Fijo Resultante</span>
                            </div>
                        </div>

                        <div class="row">
                            <x-form.input label="Nombre del Activo Fijo Consolidado (*)" name="nomproducto" id="nomproducto"
                                icon="ri-edit-line" :value="'ACTIVO COMPUESTO - ' . ($doc_cabecera->NOM_EMPR ?? '')"
                                placeholder="Nombre consolidado del activo" col="6" required="required" />

                            <x-form.select label="Categoría de Activo Fijo (*)" name="categoria" id="categoria"
                                :options="$combo_categoria_activo_fijo" value=""
                                icon="ri-folder-3-line" col="6" required="required" />
                        </div>

                        <div class="row">
                            <div class="col-lg-6">
                                <div class="row">
                                    <x-form.select label="Activo Principal / Obra Destino (Opcional)" name="activoprincipal" id="activoprincipal"
                                        :options="$combo_obra" value=""
                                        icon="ri-building-4-line" col="12" />
                                </div>
                                <small class="text-muted d-block mt-n3 mb-3">Selecciona una Obra o Máquina existente si esta compra se sumará a ella; déjalo vacío si es un activo independiente.</small>
                            </div>

                            <x-form.select label="Personal Asignado / Responsable (*)" name="trab_asigna_bien" id="trab_asigna_bien"
                                :options="$combo_trabajadores" value=""
                                icon="ri-user-line" col="6" required="required" />
                        </div>

                        <div class="row">
                            <x-form.input label="Tipo de Activo" name="tipoactivo_display" id="tipoactivo_display"
                                icon="ri-layers-line" value="COMPUESTO" col="3" readonly="readonly" />
                            <input type="hidden" name="tipoactivo" value="COMPUESTO">

                            <div class="col-lg-3">
                                <div class="row">
                                    <x-form.input label="Ítem PLE (Código Activo)" name="itemple" id="itemple" icon="ri-barcode-line"
                                        :value="$item_ple" col="12" readonly="readonly" />
                                </div>
                                <small class="text-muted d-block mt-n3 mb-3">Generado automáticamente.</small>
                            </div>

                            <x-form.select label="Estado del Activo (*)" name="estado" id="estado"
                                :options="$combo_estado ?? ['OPERATIVO' => 'OPERATIVO', 'BAJA' => 'BAJA', 'EN MANTENIMIENTO' => 'EN MANTENIMIENTO']"
                                value="OPERATIVO" icon="ri-checkbox-circle-line" col="3" required="required" />

                            <x-form.select label="Estado de Conservación (*)" name="estadoconservacion" id="estadoconservacion"
                                :options="$combo_estado_conservacion" value="BUENO"
                                icon="ri-shield-check-line" col="3" required="required" />
                        </div>

                        <div class="row">
                            <div class="col-lg-4">
                                <div class="row">
                                    <x-form.input label="Fecha Inicio Depreciación" name="fechainiciodepreciacion" id="fechainiciodepreciacion"
                                        type="date" icon="ri-calendar-event-line" value="" col="12" />
                                </div>
                                <small class="text-muted d-block mt-n3 mb-3">Si es Obra o no opera, déjala vacía.</small>
                            </div>

                            <x-form.input label="Observación / Justificación" name="observacion" id="observacion" icon="ri-chat-3-line"
                                value="" placeholder="Detalle o justificación de la compra compuesta" col="8" />
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ url('/gestion-almacen-activos/' . $idopcion) }}" class="sic-btn sic-btn-soft">Cancelar</a>
                        <button type="submit" class="sic-btn sic-btn-save sic-btn-lg">
                            <i class="bi bi-layers"></i> Transferir Activo Compuesto
                        </button>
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
