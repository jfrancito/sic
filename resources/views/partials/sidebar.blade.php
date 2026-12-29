<div class="sidebar-area" id="sidebar-area">
	<div class="logo position-relative">
		<a href="{{ url('/') }}" class="d-block text-decoration-none position-relative">
			<img src="{{ asset('assets/images/bi/logo.png') }}" alt="logo-icon" style="width:24px;">
			<span class="logo-text fw-bold text-dark">SIC</span>
		</a>
		<button
			class="sidebar-burger-menu bg-transparent p-0 border-0 opacity-0 z-n1 position-absolute top-50 end-0 translate-middle-y"
			id="sidebar-burger-menu">
			<i data-feather="x"></i>
		</button>
	</div>

	@if(Session::has('empresa'))
	@php
		$companyColors = [
			'IACHEM0000010394' => '#b03f3f', // Rojo
			'IACHEM0000007086' => '#377d4a', // Verde
			'EMP0000000000007' => '#7f8c8d', // Gris
			'IACHEM0000001339' => '#0ea5e9', // Celeste
			'EMP0000000000001' => '#6366f1', // Indigo
		];
		$activeColor = $companyColors[Session::get('empresa_id')] ?? '#0ea5e9';
	@endphp
	
	<style>
		.active-profile-card {
			transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			overflow: hidden;
		}

		/* Comportamiento cuando el sidebar está minimizado */
		[sidebar-data-theme="sidebar-hide"] .sidebar-area .active-profile-card {
			margin-left: 10px !important;
			margin-right: 10px !important;
			padding: 10px !important;
			display: flex;
			justify-content: center;
			border-left: 1px solid #e2e8f0 !important;
			border-top: 3px solid {{ $activeColor }} !important;
		}

		[sidebar-data-theme="sidebar-hide"] .sidebar-area .active-profile-card .profile-card-text {
			display: none !important;
		}

		[sidebar-data-theme="sidebar-hide"] .sidebar-area .active-profile-card .profile-card-icon {
			margin: 0 !important;
			font-size: 20px !important;
		}

		/* Comportamiento cuando el sidebar minimizado recibe HOVER (se auto-expande) */
		[sidebar-data-theme="sidebar-hide"] .sidebar-area:hover .active-profile-card {
			margin-left: 1rem !important;
			margin-right: 1rem !important;
			padding: 1rem !important;
			border-left: 4px solid {{ $activeColor }} !important;
			border-top: 1px solid #e2e8f0 !important;
		}

		[sidebar-data-theme="sidebar-hide"] .sidebar-area:hover .active-profile-card .profile-card-text {
			display: block !important;
		}

		[sidebar-data-theme="sidebar-hide"] .sidebar-area:hover .active-profile-card .profile-card-icon {
			font-size: 18px !important;
			margin-top: 2px !important;
		}
	</style>

	<div class="active-profile-card mx-3 my-3 p-3 rounded-3" style="background: {{ $activeColor }}0a; border: 1px solid #e2e8f0; border-left: 4px solid {{ $activeColor }} !important; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.01);">
		<div class="d-flex align-items-center gap-2">
			<span class="material-symbols-outlined profile-card-icon" style="font-size: 20px; color: {{ $activeColor }} !important;">domain</span>
			<div class="profile-card-text">
				<div class="fw-bold text-dark" style="font-size: 0.813rem; line-height: 1.2;">{{ Session::get('empresa')->NOM_EMPR }}</div>
			</div>
		</div>
	</div>
	@endif

	@php
		$currentIdOpcion = request()->route('idopcion') ?? ($idopcion ?? null);
		$esInicio = request()->is('bienvenido') || request()->is('/');
	@endphp

	<aside id="layout-menu" class="layout-menu menu-vertical menu active" data-simplebar>
		<ul class="menu-inner">
			<li class="menu-title small text-uppercase">
				<span class="menu-title-text">PRINCIPAL</span>
			</li>


			<li class="menu-item {{ $esInicio ? 'active' : '' }}">
				<a href="{{ route('login') }}" class="menu-link {{ $esInicio ? 'active' : '' }}">
					<span class="material-symbols-outlined menu-icon">home</span>
					<span class="title">Inicio</span>
				</a>
			</li>

			<li class="menu-title small text-uppercase">
				<span class="menu-title-text">OPCIONES </span>
			</li>

			@php $menuSession = Session::get('listamenu'); @endphp
			@if(!is_null($menuSession) && (is_array($menuSession) || is_object($menuSession)))
				@foreach($menuSession as $grupo)
					@php
						$opcionesAutorizadas = [];
						$grupoActivo = false;
						if(isset($grupo->opcion) && (is_array($grupo->opcion) || is_object($grupo->opcion))) {
							foreach($grupo->opcion as $opcion) {
								if(in_array($opcion->id, Session::get('listaopciones') ?? [])) {
									$encodedId = Hashids::encode(substr($opcion->id, -8));
									$pagina = trim((string) $opcion->pagina, '/');
									$opcionActiva = ($currentIdOpcion !== null && (string) $currentIdOpcion === (string) $encodedId)
										|| ($pagina !== '' && (request()->is($pagina) || request()->is($pagina . '/*')));
									if ($opcionActiva) {
										$grupoActivo = true;
									}
									$opcionesAutorizadas[] = [
										'opcion'    => $opcion,
										'encodedId' => $encodedId,
										'activa'    => $opcionActiva,
									];
								}
							}
						}
						if (stripos(trim($grupo->nombre ?? ''), 'Diario') !== false) {
							$ordenDiario = [
								'Entrega de Activos'              => 1,
								'Recepcion de Activos'            => 2,
								'Depreciación y Asiento de Activos' => 3,
								'Cuadro de Depreciaciones'        => 4,
								'Transferencias Realizadas'       => 5,
								'Activos Asignados'               => 6,
								'Reporte Activos Fijos'           => 7,
								'Reversión del igv'               => 8,
								'Distribución de Costo y Gasto'   => 9,
								'Asiento Laborales'               => 10,
							];
							usort($opcionesAutorizadas, function ($a, $b) use ($ordenDiario) {
								$nomA = trim($a['opcion']->nombre ?? '');
								$nomB = trim($b['opcion']->nombre ?? '');
								$ordA = $ordenDiario[$nomA] ?? (is_numeric($a['opcion']->orden ?? null) ? (int) $a['opcion']->orden : 999);
								$ordB = $ordenDiario[$nomB] ?? (is_numeric($b['opcion']->orden ?? null) ? (int) $b['opcion']->orden : 999);
								return $ordA <=> $ordB;
							});
						}
					@endphp
					
					@if(count($opcionesAutorizadas) > 0)
					<li class="menu-item {{ $grupoActivo ? 'open active' : '' }}">
						<a href="javascript:void(0);" class="menu-link menu-toggle {{ $grupoActivo ? 'active' : '' }}">
							<span class="material-symbols-outlined menu-icon">{{ $grupo->icono_va }}</span>
							<span class="title">{{$grupo->nombre}}</span>
						</a>
						<ul class="menu-sub">
							@foreach($opcionesAutorizadas as $item)
								@php
									$opcion = $item['opcion'];
									$opcionActiva = $item['activa'];
								@endphp
								@if($opcion->nombre == 'Entrega de Activos')
									<li class="menu-title small text-uppercase" style="padding-left: 17px; margin-top: 8px; margin-bottom: 4px;">
										<span class="menu-title-text">ACTIVOS FIJOS</span>
									</li>
								@elseif(in_array(trim($opcion->nombre), ['Reversión del igv']))
									<li class="menu-title small text-uppercase" style="padding-left: 17px; margin-top: 8px; margin-bottom: 4px;">
										<span class="menu-title-text">IGV</span>
									</li>
								@elseif(str_starts_with($opcion->nombre, 'Distribución de Costo'))
									<li class="menu-title small text-uppercase" style="padding-left: 17px; margin-top: 8px; margin-bottom: 4px;">
										<span class="menu-title-text">LABORAL</span>
									</li>
								@endif
								<li class="menu-item opcmenu {{ $opcionActiva ? 'active' : '' }}">
									<a href="{{ url('/' . $opcion->pagina . '/' . $item['encodedId']) }}"
										class="menu-link {{ $opcionActiva ? 'active' : '' }}">
										{{$opcion->nombre}}
									</a>
								</li>
							@endforeach
						</ul>
					</li>
					@endif
				@endforeach
			@endif
			<li class="menu-item">
				<a href="{{ url('/select-company') }}" class="menu-link">
					<span class="material-symbols-outlined menu-icon">sync_alt</span>
					<span class="title">Cambiar Perfil</span>
				</a>
			</li>
			<li class="menu-item">
				<form method="POST" action="{{ url('cerrarsession') }}" class="m-0">
					@csrf
					<button type="submit" class="menu-link logout w-100 text-start border-0 bg-transparent">
						<span class="material-symbols-outlined menu-icon">logout</span>
						<span class="title">Salir</span>
					</button>
				</form>
			</li>
		</ul>
	</aside>
</div>