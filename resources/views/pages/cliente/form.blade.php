@extends('layouts.app')

@section('title', $modo == 'crear' ? 'Nuevo Cliente' : 'Editar Cliente')
@section('page-title', $modo == 'crear' ? 'Registrar Cliente' : 'Editar Cliente')

@section('breadcrumb')
	<div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
		<h5 class="mb-0">{{ $modo == 'crear' ? 'Nuevo Cliente' : 'Editar Cliente' }}</h5>
		<ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
			<li class="breadcrumb-item d-inline-block position-relative">
				<a href="{{ url('/') }}"><i class="material-symbols-outlined">home</i> Inicio</a>
			</li>
			<li class="breadcrumb-item d-inline-block position-relative">
				<a href="{{ url('/gestion-de-clientes/' . $idopcion) }}">Clientes</a>
			</li>
			<li class="breadcrumb-item d-inline-block position-relative">{{ $modo == 'crear' ? 'Nuevo' : 'Editar' }}</li>
		</ol>
	</div>
@endsection

@section('content')
<div class="card bg-white border-0 rounded-3 mb-4">
	<div class="card-body p-4">
		<h5 class="mb-4"><i class="material-symbols-outlined align-middle text-primary">person_add</i> Datos del Cliente</h5>

			@php
				$url_accion = ($modo == 'crear') ? url('/agregar-cliente/' . $idopcion) : url('/editar-cliente/' . $idopcion . '/' . $id_hash);
			@endphp
			<form action="{{ $url_accion }}" method="POST" class="needs-validation" novalidate>
				@csrf
				<div class="row">
					<div class="col-lg-6 mb-3">
						<label class="form-label fw-semibold">Tipo de Documento <span class="text-danger">*</span></label>
						<div class="input-icon-wrapper">
							<i class="ri-article-line input-icon"></i>
							<select class="form-select ps-5" name="tipo_documento" required>
								<option value="1" {{ (old('tipo_documento', $cliente?->tipo_documento ?? '') == '1') ? 'selected' : '' }}>DNI</option>
								<option value="6" {{ (old('tipo_documento', $cliente?->tipo_documento ?? '') == '6') ? 'selected' : '' }}>RUC</option>
								<option value="4" {{ (old('tipo_documento', $cliente?->tipo_documento ?? '') == '4') ? 'selected' : '' }}>CARNET DE EXTRANJERÍA</option>
								<option value="7" {{ (old('tipo_documento', $cliente?->tipo_documento ?? '') == '7') ? 'selected' : '' }}>PASAPORTE</option>
								<option value="0" {{ (old('tipo_documento', $cliente?->tipo_documento ?? '') == '0') ? 'selected' : '' }}>SIN DOCUMENTO</option>
							</select>
						</div>
						<div class="invalid-feedback">Por favor seleccione el tipo de documento.</div>
					</div>
					<div class="col-lg-6 mb-3">
						<label class="form-label fw-semibold">Número de Documento <span class="text-danger">*</span></label>
						<div class="input-group">
							<input type="text" class="form-control" name="numero_documento" id="numero_documento" value="{{ old('numero_documento', $cliente?->numero_documento ?? '') }}" required placeholder="Ej: 20601234567" maxlength="15">
							<button class="btn btn-primary d-flex align-items-center" type="button" id="btn_consultar_cliente_api" title="Consultar RUC/DNI en Tiempo Real">
								<i class="material-symbols-outlined fs-20">person_search</i>
							</button>
						</div>
						<div class="invalid-feedback">Por favor ingrese el número de documento.</div>
					</div>
					<div class="col-lg-12 mb-3">
						<label class="form-label fw-semibold">Nombre / Razón Social <span class="text-danger">*</span></label>
						<input type="text" class="form-control" name="razon_social" value="{{ old('razon_social', $cliente?->razon_social ?? '') }}" required placeholder="Ej: Inversiones S.A.C.">
						<div class="invalid-feedback">Por favor ingrese el Nombre o Razón Social.</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-6 mb-3">
						<label class="form-label fw-semibold">Dirección</label>
						<input type="text" class="form-control" name="direccion" id="direccion" value="{{ old('direccion', $cliente?->direccion ?? '') }}">
					</div>
					<div class="col-md-6 mb-3">
						<label class="form-label fw-semibold">Ubigeo (Distrito)</label>
						<div class="input-icon-wrapper">
							<i class="ri-map-pin-line input-icon"></i>
							<div class="w-100 ps-5-select2">
								<select class="form-control select2-ubigeo" name="ubigeo" id="ubigeo">
									@if($cliente && $cliente->ubigeo)
										<option value="{{ $cliente->ubigeo }}" selected>Cargando ubigeo...</option>
									@endif
								</select>
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-md-4 mb-3" id="div_licencia" style="{{ (old('tipo_documento', $cliente?->tipo_documento ?? '') == '1') ? '' : 'display:none;' }}">
						<label class="form-label fw-semibold">Licencia de Conducir</label>
						<input type="text" class="form-control" name="licencia" id="licencia" value="{{ old('licencia', $cliente?->licencia ?? '') }}" placeholder="Ej: Q45312656">
					</div>
					<div class="col-md-2 mb-3 div_mtc_extra" style="{{ (old('tipo_documento', $cliente?->tipo_documento ?? '') == '1') ? '' : 'display:none;' }}">
						<label class="form-label fw-semibold">Categoría</label>
						<input type="text" class="form-control" name="licencia_categoria" id="licencia_categoria" value="{{ old('licencia_categoria', $cliente?->licencia_categoria ?? '') }}" readonly>
					</div>
					<div class="col-md-3 mb-3 div_mtc_extra" style="{{ (old('tipo_documento', $cliente?->tipo_documento ?? '') == '1') ? '' : 'display:none;' }}">
						<label class="form-label fw-semibold">Vencimiento</label>
						<input type="text" class="form-control" name="licencia_vencimiento" id="licencia_vencimiento" value="{{ old('licencia_vencimiento', $cliente?->licencia_vencimiento ?? '') }}" readonly>
					</div>
					<div class="col-md-3 mb-3 div_mtc_extra" style="{{ (old('tipo_documento', $cliente?->tipo_documento ?? '') == '1') ? '' : 'display:none;' }}">
						<label class="form-label fw-semibold">Estado MTC</label>
						<input type="text" class="form-control" name="licencia_estado" id="licencia_estado" value="{{ old('licencia_estado', $cliente?->licencia_estado ?? '') }}" readonly>
					</div>
				{{-- Sección de Establecimientos Anexos para RUC --}}
				@php
					$valEst = old('establecimientos', $cliente?->establecimientos ?? '');
					if (!is_string($valEst)) {
						$valEst = json_encode($valEst);
					}
				@endphp
				<input type="hidden" name="establecimientos" id="establecimientos_json" value="{{ $valEst }}">
				<div class="row mt-4" id="div_establecimientos" style="{{ (old('tipo_documento', $cliente?->tipo_documento ?? '') == '6') ? '' : 'display:none;' }}">
					<div class="col-lg-12">
						<div class="p-3 bg-light rounded-3 border">
							<h6 class="mb-3 text-primary"><i class="material-symbols-outlined align-middle me-1">location_on</i> Establecimientos Anexos (SUNAT)</h6>
							<div class="table-responsive">
								<table class="table table-sm table-hover mb-0" id="tabla_establecimientos">
									<thead class="table-light">
										<tr>
											<th width="80">Código</th>
											<th width="150">Tipo</th>
											<th>Dirección</th>
											<th>Ubigeo</th>
										</tr>
									</thead>
									<tbody>
										@if($cliente && $cliente->establecimientos)
											@php $estabs = $cliente->establecimientos; @endphp
											@if(is_array($estabs))
												@foreach($estabs as $est)
													<tr>
														<td><span class="badge bg-secondary">{{ $est['cod'] ?? ($est['codigo'] ?? '---') }}</span></td>
														<td>{{ $est['tipo'] ?? 'ESTABLECIMIENTO' }}</td>
														<td>{{ $est['direccion'] ?? ($est['domicilio'] ?? '---') }}</td>
														<td>{{ (isset($est['ubigeo']) && is_array($est['ubigeo'])) ? end($est['ubigeo']) : ($est['ubigeo'] ?? '---') }}</td>
													</tr>
												@endforeach
											@else
												<tr class="no-estabs">
													<td colspan="4" class="text-center text-muted">No hay locales registrados.</td>
												</tr>
											@endif
										@else
											<tr class="no-estabs">
												<td colspan="4" class="text-center text-muted">Use el botón azul para cargar locales anexos.</td>
											</tr>
										@endif
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</div>

				<div class="row mt-3">
					<div class="col-md-6 mb-3">
						<label class="form-label fw-semibold">Correo</label>
						<input type="email" class="form-control" name="correo" value="{{ old('correo', $cliente?->correo ?? '') }}">
					</div>
					<div class="col-md-6 mb-3">
						<label class="form-label fw-semibold">Teléfono</label>
						<input type="text" class="form-control" name="telefono" value="{{ old('telefono', $cliente?->telefono ?? '') }}">
					</div>
				</div>

			<hr>
			<div class="d-flex gap-3">
				<button type="submit" class="btn btn-primary px-4">
					<i class="material-symbols-outlined align-middle fs-18">save</i>
					{{ $modo == 'crear' ? 'Registrar' : 'Guardar Cambios' }}
				</button>
				<a href="{{ url('/gestion-de-clientes/' . $idopcion) }}" class="btn btn-outline-secondary px-4">Cancelar</a>
			</div>
		</form>
	</div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/app/clientes.js?v='.$version) }}"></script>
@endpush
