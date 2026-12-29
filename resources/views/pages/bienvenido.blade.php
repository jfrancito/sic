@extends('layouts.app')

@section('title', 'SIC - Bienvenido')

@section('page-title', 'Inicio')

@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Bienvenido</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">SIC</li>
            <li class="breadcrumb-item d-inline-block position-relative">Bienvenido</li>
        </ol>
    </div>
@endsection

@push('styles')
    <style>
        .welcome-card {
            background: linear-gradient(135deg, #0a0e17 0%, #161f30 100%);
            color: #fff;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(10, 14, 23, 0.4);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(204, 163, 83, 0.2);
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(204, 163, 83, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .welcome-card::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .info-badge-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .info-badge-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08);
            border-color: #cbd5e1;
        }

        .info-icon-wrapper {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 16px;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .icon-user {
            background-color: rgba(99, 102, 241, 0.1);
            color: #6366f1;
        }

        .icon-company {
            background-color: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .icon-center {
            background-color: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .welcome-avatar {
            font-size: 3.5rem;
            color: #cca353;
            margin-bottom: 20px;
            display: inline-block;
        }

        .welcome-title {
            font-size: 2.2rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin-bottom: 12px;
            background: linear-gradient(to right, #ffffff, #cbd5e1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .welcome-subtitle {
            font-size: 1.1rem;
            color: #94a3b8;
            max-width: 600px;
            line-height: 1.6;
            margin-bottom: 0;
        }

        .info-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .info-value {
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 0;
            line-height: 1.3;
        }

        .trace-logo-brand {
            border: 1.5px solid rgba(204, 163, 83, 0.25);
            border-radius: 8px;
            padding: 4px 12px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 1px;
            color: #cca353;
            text-transform: uppercase;
            display: inline-block;
            margin-bottom: 15px;
        }

        .welcome-instruction-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 25px;
            border: 1px dashed #cbd5e1;
            margin-top: 30px;
        }

        /* Modo oscuro */
        [data-theme=dark] .info-badge-card {
            background: #131c2e;
            border-color: rgba(255, 255, 255, 0.08);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
        }

        [data-theme=dark] .info-badge-card:hover {
            border-color: rgba(204, 163, 83, 0.35);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.35);
        }

        [data-theme=dark] .info-label {
            color: #94a3b8;
        }

        [data-theme=dark] .info-value {
            color: #f1f5f9;
        }

        [data-theme=dark] .welcome-instruction-card {
            background: #131c2e;
            border-color: rgba(255, 255, 255, 0.12);
        }

        [data-theme=dark] .welcome-instruction-card h5 {
            color: #f1f5f9 !important;
        }

        [data-theme=dark] .welcome-instruction-card p {
            color: #94a3b8 !important;
        }
    </style>
@endpush

@section('content')
    <div class="main-content-container">
        <div class="row">
            <div class="col-12 mb-4">
                <!-- Welcome Card Banner -->
                <div class="welcome-card">
                    <div class="trace-logo-brand">Gestión Contable</div>
                    <div class="welcome-avatar">
                        <i class="ri-user-smile-line"></i>
                    </div>
                    <h2 class="welcome-title">¡Hola, {{ session('usuario')->nombre }}!</h2>
                    <p class="welcome-subtitle">
                        Te damos la bienvenida al panel de control de <strong>SIC</strong> (Sistema Integral Contable). 
                        Desde aquí puedes acceder a todas las opciones de contabilidad, conciliaciones, estados financieros y reportes autorizados para tu perfil.
                    </p>
                </div>
            </div>
        </div>

        <!-- Info Grid -->
        <div class="row g-4">
            <!-- Usuario Activo -->
            <div class="col-md-6">
                <div class="info-badge-card">
                    <div class="info-icon-wrapper icon-user">
                        <i class="ri-shield-user-line"></i>
                    </div>
                    <div>
                        <div class="info-label">Usuario Activo</div>
                        <div class="info-value text-truncate">{{ session('usuario')->name }}</div>
                    </div>
                </div>
            </div>

            <!-- Empresa Activa -->
            <div class="col-md-6">
                <div class="info-badge-card">
                    <div class="info-icon-wrapper icon-company">
                        <i class="ri-building-4-line"></i>
                    </div>
                    <div>
                        <div class="info-label">Empresa Seleccionada</div>
                        <div class="info-value text-truncate" title="{{ session('empresa')->NOM_EMPR ?? 'Empresa Activa' }}">
                            {{ session('empresa')->NOM_EMPR ?? 'Empresa Activa' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Instruction Alert -->
        <div class="row">
            <div class="col-12">
                <div class="welcome-instruction-card text-center d-flex flex-column align-items-center justify-content-center">
                    <i class="ri-menu-2-line text-secondary mb-2" style="font-size: 2rem;"></i>
                    <h5 class="text-dark font-weight-bold mb-1">Empieza a gestionar</h5>
                    <p class="text-muted mb-0 max-width-600">
                        Por favor, utiliza el menú lateral izquierdo para acceder a los módulos de contabilidad, 
                        configuración de parámetros y reportes financieros asignados a tu cuenta.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('public/js/app/bienvenido.js?v=' . $version) }}" type="text/javascript"></script>
@endpush