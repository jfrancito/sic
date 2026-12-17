<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Seleccionar Empresa y Centro | SIC</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @include('partials.styles')

    <style>
        :root {
            --primary: #0a0e17;
            --accent: #cca353;
            --accent-glow: rgba(204, 163, 83, 0.15);
            --bg-body: #090d16;
            --white: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: url('{{ asset('assets/images/accounting_bg_v2.png') }}') no-repeat center center fixed;
            background-size: cover;
            color: var(--text-main);
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        /* Glass overlay backdrop */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(10, 14, 23, 0.96) 0%, rgba(15, 23, 42, 0.86) 100%);
            z-index: 1;
        }

        .selection-container {
            width: 100%;
            max-width: 480px;
            padding: 2.25rem 2rem;
            background: var(--white);
            border: 1px solid rgba(204, 163, 83, 0.25);
            border-radius: 24px;
            box-shadow: 0 25px 70px rgba(10, 14, 23, 0.4);
            z-index: 2;
            position: relative;
            animation: scaleInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            box-sizing: border-box;
        }

        .header {
            text-align: center;
            margin-bottom: 1.25rem;
        }

        .brand-logo {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--primary);
            margin-bottom: 0.5rem;
            letter-spacing: -1.5px;
        }

        .brand-logo span {
            color: var(--accent);
            text-shadow: 0 0 8px rgba(204, 163, 83, 0.35);
        }

        .user-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f1f5f9;
            padding: 5px 12px;
            border-radius: 100px;
            font-size: 0.813rem;
            font-weight: 500;
            border: 1px solid #e2e8f0;
            margin-bottom: 1rem;
            color: #475569;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
        }

        .title {
            font-size: 1.375rem;
            font-weight: 800;
            margin-bottom: 0.375rem;
            color: var(--primary);
            letter-spacing: -0.3px;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 0.844rem;
            line-height: 1.4;
            margin-bottom: 0;
        }

        /* Search Bar styling */
        .search-wrapper {
            position: relative;
            margin-bottom: 1.125rem;
            width: 100%;
        }

        .search-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 18px;
            pointer-events: none;
            transition: color 0.25s ease;
        }

        .search-input {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 10px 14px 10px 42px;
            border-radius: 12px;
            color: var(--primary);
            font-size: 0.875rem;
            font-family: inherit;
            transition: all 0.25s ease;
            box-sizing: border-box;
        }

        .search-input:focus {
            outline: none;
            background: var(--white);
            border-color: var(--accent);
            box-shadow: 0 0 0 4px var(--accent-glow);
        }

        .search-input:focus ~ .search-icon {
            color: var(--accent);
        }

        .search-input::placeholder {
            color: #94a3b8;
        }

        .company-grid {
            display: grid;
            gap: 0.75rem;
            max-height: 250px;
            overflow-y: auto;
            padding-right: 4px;
        }

        /* Custom scrollbar */
        .company-grid::-webkit-scrollbar {
            width: 5px;
        }
        .company-grid::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.02);
            border-radius: 100px;
        }
        .company-grid::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.1);
            border-radius: 100px;
        }
        .company-grid::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.2);
        }

        .company-card {
            background: var(--white);
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 0.875rem 1.125rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.25, 0.8, 0.25, 1);
            text-align: left;
            width: 100%;
            color: var(--primary);
            box-sizing: border-box;
        }

        .company-card:hover {
            background: var(--white);
            border-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(204, 163, 83, 0.15);
        }

        .company-icon {
            width: 38px;
            height: 38px;
            background: #f1f5f9;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent);
            transition: all 0.25s ease;
        }

        .company-icon i {
            font-size: 18px !important;
        }

        .company-card:hover .company-icon {
            background: var(--accent);
            color: var(--white);
            box-shadow: 0 4px 10px rgba(204, 163, 83, 0.25);
        }

        .company-info {
            flex: 1;
        }

        .company-name {
            font-weight: 600;
            font-size: 0.938rem;
            color: var(--primary);
            margin-bottom: 2px;
        }

        .company-code {
            font-size: 0.78rem;
            color: var(--text-muted);
            transition: color 0.25s ease;
        }

        .company-card:hover .company-code {
            color: var(--accent) !important;
        }

        .btn-select {
            background: #f1f5f9;
            color: #475569;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transform: scale(0.8);
            transition: all 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .btn-select i {
            font-size: 16px !important;
        }

        .company-card:hover .btn-select {
            opacity: 1;
            transform: scale(1);
            background: var(--accent);
            color: var(--white);
            box-shadow: 0 4px 10px rgba(204, 163, 83, 0.25);
        }

        /* Solid Company Category Colors as full box backgrounds */
        .color-iin {
            background: #b03f3f !important;
            border-color: #b03f3f !important;
        }
        .color-ico {
            background: #377d4a !important;
            border-color: #377d4a !important;
        }
        .color-itr {
            background: #7f8c8d !important;
            border-color: #7f8c8d !important;
        }
        .color-ich {
            background: #0ea5e9 !important;
            border-color: #0ea5e9 !important;
        }
        .color-iaa {
            background: #6366f1 !important;
            border-color: #6366f1 !important;
        }

        /* Premium adjustments when a full box background color is active */
        .company-card.color-iin:hover { background: #c54b4b !important; border-color: #c54b4b !important; }
        .company-card.color-ico:hover { background: #419056 !important; border-color: #419056 !important; }
        .company-card.color-itr:hover { background: #8e9d9e !important; border-color: #8e9d9e !important; }
        .company-card.color-ich:hover { background: #38bdf8 !important; border-color: #38bdf8 !important; }
        .company-card.color-iaa:hover { background: #818cf8 !important; border-color: #818cf8 !important; }

        .company-card.color-iin .company-name,
        .company-card.color-ico .company-name,
        .company-card.color-itr .company-name,
        .company-card.color-ich .company-name,
        .company-card.color-iaa .company-name {
            color: var(--white) !important;
        }

        .company-card.color-iin .company-code,
        .company-card.color-ico .company-code,
        .company-card.color-itr .company-code,
        .company-card.color-ich .company-code,
        .company-card.color-iaa .company-code {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .company-card.color-iin .company-icon,
        .company-card.color-ico .company-icon,
        .company-card.color-itr .company-icon,
        .company-card.color-ich .company-icon,
        .company-card.color-iaa .company-icon {
            background: rgba(255, 255, 255, 0.2) !important;
            color: var(--white) !important;
        }

        .company-card.color-iin .btn-select,
        .company-card.color-ico .btn-select,
        .company-card.color-itr .btn-select,
        .company-card.color-ich .btn-select,
        .company-card.color-iaa .btn-select {
            background: rgba(255, 255, 255, 0.25) !important;
            color: var(--white) !important;
            opacity: 1 !important;
            transform: scale(1) !important;
        }

        .company-card.color-iin:hover .btn-select,
        .company-card.color-ico:hover .btn-select,
        .company-card.color-itr:hover .btn-select,
        .company-card.color-ich:hover .btn-select,
        .company-card.color-iaa:hover .btn-select {
            background: var(--white) !important;
            color: var(--primary) !important;
            box-shadow: 0 4px 10px rgba(255, 255, 255, 0.2);
        }

        @keyframes scaleInUp {
            from {
                opacity: 0;
                transform: scale(0.95) translateY(20px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }
    </style>
</head>

<body>
    <div class="selection-container">
        <div class="header">
            <div class="brand-logo">SIC<span>.</span></div>
            <div class="user-badge">
                <i class="material-symbols-outlined" style="font-size: 16px">account_circle</i>
                {{ $user->nombre }}
            </div>
            <h1 class="title">Seleccione Empresa</h1>
            <p class="subtitle">Portal Contable &amp; Financiero. Tiene acceso a múltiples entidades. Elija una para continuar.</p>
        </div>

        <div class="search-wrapper">
            <input type="text" id="txtSearch" class="search-input" placeholder="Buscar empresa...">
            <i class="material-symbols-outlined search-icon">search</i>
        </div>

        <form id="frmSelectCompany" method="POST" action="{{ route('select-company') }}">
            {{ csrf_field() }}
            <input type="hidden" name="cod_empr" id="selected_cod_empr">

            <div class="company-grid" id="companyGrid">
                @php
                    $colorsMapping = [
                        'IACHEM0000010394' => 'color-iin',
                        'IACHEM0000007086' => 'color-ico',
                        'EMP0000000000007' => 'color-itr',
                        'IACHEM0000001339' => 'color-ich',
                        'EMP0000000000001' => 'color-iaa',
                    ];
                @endphp
                @foreach($empresas as $empresa)
                    @php
                        $cardClass = $colorsMapping[$empresa->COD_EMPR] ?? '';
                    @endphp
                    <button type="button" class="company-card {{ $cardClass }}"
                        onclick="selectCompany('{{ $empresa->COD_EMPR }}')">
                        <div class="company-icon">
                            <i class="material-symbols-outlined">factory</i>
                        </div>
                        <div class="company-info">
                            <div class="company-name">{{ $empresa->NOM_EMPR }}</div>
                            <div class="company-code">
                                Código: {{ $empresa->COD_EMPR }}
                            </div>
                        </div>
                        <div class="btn-select">
                            <i class="material-symbols-outlined" style="font-size: 16px">arrow_forward</i>
                        </div>
                    </button>
                @endforeach
            </div>
        </form>

        <div style="text-align: center; margin-top: 1.25rem;">
            <a href="{{ url('/login') }}"
                style="color: var(--text-muted); text-decoration: none; font-size: 0.813rem; display: flex; align-items: center; justify-content: center; gap: 6px; transition: color 0.25s ease;"
                onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'">
                <i class="material-symbols-outlined" style="font-size: 16px">logout</i>
                Cerrar sesión e intentar con otro usuario
            </a>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            // Filtro de búsqueda en tiempo real
            $('#txtSearch').on('input', function() {
                let value = $(this).val().toLowerCase().trim();
                
                $('#companyGrid .company-card').each(function() {
                    let companyName = $(this).find('.company-name').text().toLowerCase();
                    
                    if (companyName.indexOf(value) > -1) {
                        $(this).fadeIn(200);
                    } else {
                        $(this).fadeOut(200);
                    }
                });
            });
        });

        function selectCompany(codEmpr) {
            document.getElementById('selected_cod_empr').value = codEmpr;

            Swal.fire({
                title: 'Cargando Entorno...',
                html: 'Preparando panel de reportes de gestión...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            document.getElementById('frmSelectCompany').submit();
        }

        // Mostrar errores si existen
        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '{{ session('error') }}',
                timer: 3000
            });
        @endif
    </script>
</body>

</html>