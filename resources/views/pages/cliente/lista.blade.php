@extends('layouts.app')

@section('title', 'Lista de Clientes')
@section('page-title', 'Gestión de Clientes')

@section('breadcrumb')
	<div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
		<h5 class="mb-0">Clientes</h5>
		<ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
			<li class="breadcrumb-item d-inline-block position-relative">
				<a href="{{ url('/') }}" class="d-inline-block position-relative">
					<i class="material-symbols-outlined">home</i> Inicio
				</a>
			</li>
			<li class="breadcrumb-item d-inline-block position-relative">Facturación</li>
			<li class="breadcrumb-item d-inline-block position-relative">Clientes</li>
		</ol>
	</div>
@endsection

@push('styles')
	<link rel="stylesheet" href="{{ asset('assets/plugins/datatables/datatables.min.css') }}">
@endpush

@section('content')
	<div class="card bg-white border-0 rounded-3 mb-4">
		<div class="card-body p-4">
			<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
				<h3 class="mb-0">Clientes Registrados</h3>
				<a href="{{ url('/agregar-cliente/' . $idopcion) }}">
					<button class="btn btn-outline-primary py-1 px-2 px-sm-4 fs-14 fw-medium rounded-3 hover-bg">
						<span class="py-sm-1 d-block">
							<i class="ri-add-line d-none d-sm-inline-block"></i>
							<span>Nuevo Cliente</span>
						</span>
					</button>
				</a>
			</div>

			<div class="default-table-area">
				<div class="table-responsive"
					style="border-radius: 12px; overflow: hidden; box-shadow: 0 0 20px rgba(0,0,0,0.02);">
					<table class="table table-hover align-middle mb-0" id="clientesTable"
						style="border-collapse: collapse;">
						<thead>
							<tr style="background-color: #f7f9fc;">
								<th class="border-0 text-secondary text-uppercase fs-12 fw-bold letter-spacing-1 py-3 px-4">
									Tipo Doc</th>
								<th class="border-0 text-secondary text-uppercase fs-12 fw-bold letter-spacing-1 py-3 px-4">
									Nro. Documento</th>
								<th class="border-0 text-secondary text-uppercase fs-12 fw-bold letter-spacing-1 py-3 px-4">
									Razón Social / Nombre</th>
								<th class="border-0 text-secondary text-uppercase fs-12 fw-bold letter-spacing-1 py-3 px-4">
									Dirección</th>
								<th
									class="border-0 text-secondary text-uppercase fs-12 fw-bold letter-spacing-1 py-3 px-4 text-center">
									Estado</th>
								<th
									class="border-0 text-secondary text-uppercase fs-12 fw-bold letter-spacing-1 py-3 px-4 text-center">
									Acción</th>
							</tr>
						</thead>
						<tbody>
							@foreach($clientes as $item)
								<tr class="transition-all" style="transition: all 0.2s ease;">
									<td class="py-3 px-4 border-bottom text-secondary fw-medium"
										style="border-color: #f0f4fa; font-size: 13px;">
										@if($item->tipo_documento == '6') RUC
										@elseif($item->tipo_documento == '1') DNI
										@elseif($item->tipo_documento == '0') SIN DOC
										@else {{ $item->tipo_documento }}
										@endif
									</td>
									<td class="py-3 px-4 border-bottom fw-bold text-dark fs-14"
										style="border-color: #f0f4fa; letter-spacing: 0.5px;">{{ $item->numero_documento }}</td>
									<td class="py-3 px-4 border-bottom fw-bold text-dark fs-14" style="border-color: #f0f4fa;">
										{{ $item->razon_social }}
									</td>
									<td class="py-3 px-4 border-bottom text-secondary"
										style="border-color: #f0f4fa; font-size: 13px;">{{ $item->direccion ?? '-' }}</td>
									<td class="py-3 px-4 border-bottom text-center" style="border-color: #f0f4fa;">
										@if($item->activo == 1)
											<span
												class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-1 rounded-pill fs-12 fw-medium">Activo</span>
										@else
											<span
												class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-1 rounded-pill fs-12 fw-medium">Inactivo</span>
										@endif
									</td>
									<td class="py-3 px-4 border-bottom text-center" style="border-color: #f0f4fa;">
										<a href="{{ url('/editar-cliente/' . $idopcion . '/' . \Hashids::encode(substr($item->id, 4, 8))) }}"
											class="btn bg-light p-2 rounded-circle border-0 shadow-sm d-inline-flex align-items-center justify-content-center text-primary hover-primary transition-all"
											style="width: 32px; height: 32px;" title="Editar">
											<i class="ri-edit-line fs-16"></i>
										</a>
									</td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
@endsection

@push('scripts')
	<script src="{{ asset('assets/plugins/datatables/datatables.min.js') }}"></script>
	<script>
		document.addEventListener('DOMContentLoaded', function () {
			if (typeof $ !== 'undefined' && typeof $.fn.DataTable !== 'undefined' && $("#clientesTable").length) {
				$('#clientesTable').DataTable({
					responsive: true, autoWidth: false,
					language: window.dtSpanish
				});
			}
		});
	</script>
@endpush