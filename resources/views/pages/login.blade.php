<!DOCTYPE html>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<title>SIC | Sistema Integral Contable</title>
    
    <!-- Google Fonts: Inter para un look profesional y limpio -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    @include('partials.styles')
    
    <!-- SweetAlert2 for premium alerts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary: #0a0e17;
            --primary-light: #161f30;
            --accent: #cca353; /* Brushed Warm Gold representing asset, balance, and precision */
            --accent-soft: rgba(204, 163, 83, 0.1);
            --indigo-accent: #3b82f6; /* Trust Blue for transactions */
            --text-main: #0f172a;
            --text-muted: #64748b;
            --bg-body: #f8fafc;
            --white: #ffffff;
        }

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            overflow: hidden;
            background: var(--bg-body);
            color: var(--text-main);
        }

        .login-layout {
            display: flex;
            height: 100vh;
            width: 100vw;
        }

        /* Hero Visual Section */
        .hero-panel {
            flex: 1.2;
            position: relative;
            background: url('{{ asset('assets/images/accounting_bg_v2.png') }}') no-repeat center center;
            background-size: cover;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .hero-panel::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(135deg, rgba(10, 14, 23, 0.94) 0%, rgba(204, 163, 83, 0.45) 100%);
            z-index: 1;
        }

        /* Abstract quipu accounting grid / transaction mesh using CSS */
        .hero-panel::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background-image: 
                radial-gradient(rgba(204, 163, 83, 0.12) 1px, transparent 1px), 
                radial-gradient(rgba(59, 130, 246, 0.08) 1.5px, transparent 1.5px);
            background-size: 40px 40px;
            background-position: 0 0, 20px 20px;
            opacity: 0.8;
            z-index: 1;
        }

        .hero-glow-1 {
            position: absolute;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(204, 163, 83, 0.08) 0%, rgba(204, 163, 83, 0) 70%);
            top: -100px;
            left: -100px;
            z-index: 1;
            filter: blur(50px);
            pointer-events: none;
        }

        .hero-glow-2 {
            position: absolute;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.06) 0%, rgba(59, 130, 246, 0) 70%);
            bottom: -150px;
            right: -150px;
            z-index: 1;
            filter: blur(60px);
            pointer-events: none;
        }

        .hero-info {
            position: relative;
            z-index: 2;
            color: var(--white);
            padding: 4rem;
            max-width: 640px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(204, 163, 83, 0.25);
            padding: 8px 18px;
            border-radius: 100px;
            font-size: 0.813rem;
            font-weight: 500;
            margin-bottom: 2rem;
            backdrop-filter: blur(12px);
            color: #f7e0b5;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }

        .hero-info h1 {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            letter-spacing: -0.02em;
            color: var(--white);
        }

        .hero-info h1 span {
            color: var(--accent);
            text-shadow: 0 0 15px rgba(204, 163, 83, 0.35);
        }

        .hero-info p {
            font-size: 1.2rem;
            font-weight: 300;
            line-height: 1.6;
            opacity: 0.85;
            color: #cbd5e1;
        }

        /* Login Form Section */
        .auth-panel {
            flex: 0.8;
            background: var(--white);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            box-shadow: -15px 0 50px rgba(0,0,0,0.06);
            z-index: 10;
        }

        .auth-container {
            width: 100%;
            max-width: 400px;
            padding: 2rem;
        }

        .brand-header {
            margin-bottom: 2.5rem;
            text-align: center;
        }

        .brand-logo {
            font-size: 2.75rem;
            font-weight: 900;
            color: var(--primary);
            letter-spacing: -1.5px;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2px;
        }

        .brand-logo span { 
            color: var(--accent);
            text-shadow: 0 0 8px rgba(204, 163, 83, 0.35);
        }

        .auth-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 0.375rem;
            letter-spacing: -0.3px;
        }

        .auth-subtitle {
            color: var(--text-muted);
            font-size: 0.938rem;
        }

        /* Form Styling */
        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 0.5rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 1.25rem;
            transition: color 0.2s ease;
        }

        .form-input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 2.8rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            background: #f8fafc;
            box-sizing: border-box;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent);
            background: var(--white);
            box-shadow: 0 0 0 4px rgba(204, 163, 83, 0.15);
        }

        .form-input:focus + i {
            color: var(--accent);
        }

        .form-input.is-invalid {
            border-color: #ef4444;
            background: #fef2f2;
        }

        .form-input.is-invalid:focus {
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1);
        }

        .error-feedback {
            color: #ef4444;
            font-size: 0.75rem;
            margin-top: 6px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .btn-auth {
            width: 100%;
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            color: var(--white);
            border: 1px solid rgba(204, 163, 83, 0.25);
            padding: 0.95rem;
            border-radius: 14px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 1.75rem;
            box-shadow: 0 4px 12px rgba(10, 14, 23, 0.15);
        }

        .btn-auth:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(204, 163, 83, 0.25);
            background: linear-gradient(135deg, var(--accent) 0%, #b38e44 100%);
            border-color: var(--accent);
            color: var(--primary);
        }

        .auth-footer {
            margin-top: 4rem;
            text-align: center;
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
        }

        /* Animations */
        .animate-in {
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .hero-panel { display: none; }
            .auth-panel { flex: 1; box-shadow: none; }
        }
    </style>
</head>

<body>
    @include('partials.preloader')
    <div class="login-layout">
        <!-- Panel Visual (Izquierda) -->
        <div class="hero-panel">
            <div class="hero-glow-1"></div>
            <div class="hero-glow-2"></div>
            <div class="hero-info animate-in">
                <div class="status-badge">
                    <i class="material-symbols-outlined" style="font-size: 18px">account_balance</i>
                    Sistema Contable &bull; Gestión Financiera Integral
                </div>
                <h1>Balance &amp;<br><span>Precisión.</span></h1>
                <p>Bienvenido a <strong>SIC</strong> (Sistema Integral Contable). El portal centralizado y seguro para la gestión de plan de cuentas, generación de asientos automáticos, control de balances y emisión de reportes financieros consolidados.</p>
            </div>
        </div>

        <!-- Panel de Autenticación (Derecha) -->
        <div class="auth-panel">
            <div class="auth-container animate-in">
                <div class="brand-header">
                    <div class="brand-logo">SIC<span>.</span></div>
                    <h2 class="auth-title">Portal Contable</h2>
                    <p class="auth-subtitle">Identifíquese para acceder a la gestión contable</p>
                </div>

                <form method="POST" action="" id="frmLoginMain">
                    {{ csrf_field() }}

                    <div class="form-group">
                        <label class="form-label" for="usuario">Usuario</label>
                        <div class="input-wrapper">
                            <i class="material-symbols-outlined">person</i>
                            <input type="text" name="name" id="usuario" 
                                class="form-input @error('name') is-invalid @enderror" 
                                placeholder="Ingrese su usuario" 
                                value="{{ old('name') }}"
                                autofocus>
                        </div>
                        @error('name')
                            <div class="error-feedback">
                                <i class="material-symbols-outlined" style="font-size: 14px">error</i>
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Contraseña</label>
                        <div class="input-wrapper">
                            <i class="material-symbols-outlined">lock</i>
                            <input type="password" name="password" id="password" 
                                class="form-input @error('password') is-invalid @enderror" 
                                placeholder="••••••••">
                        </div>
                        @error('password')
                            <div class="error-feedback">
                                <i class="material-symbols-outlined" style="font-size: 14px">error</i>
                                {{ $message }}
                            </div>
                        @enderror
                    </div>



                    <button type="submit" class="btn-auth" id="btnLogin">
                        <span id="btnText">Iniciar Sesión</span>
                        <i class="material-symbols-outlined" id="btnIcon">arrow_forward</i>
                    </button>
                </form>

                <div class="auth-footer">
                    &copy; {{ date('Y') }} SIC - Sistema Integral Contable v4.0
                </div>
            </div>
        </div>
    </div>

    @include('partials.scripts')
    <script src="{{ url('/assets/js/custom/custom.js') }}"></script>

    <script>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        // Mostrar errores de sesión (Credenciales incorrectas, etc)
        @if(session('error'))
            Toast.fire({
                icon: 'error',
                title: '{{ session('error') }}'
            });
        @endif

        // Mostrar mensajes de éxito
        @if(session('success'))
            Toast.fire({
                icon: 'success',
                title: '{{ session('success') }}'
            });
        @endif

        document.getElementById('frmLoginMain').addEventListener('submit', function(e) {
            const nameInput = document.getElementById('usuario');
            const passInput = document.getElementById('password');
            const btn = document.getElementById('btnLogin');
            const btnText = document.getElementById('btnText');
            const btnIcon = document.getElementById('btnIcon');

            // Validación personalizada "Bonita" para campos vacíos
            if (!nameInput.value.trim() || !passInput.value.trim()) {
                e.preventDefault();
                
                if (!nameInput.value.trim()) nameInput.classList.add('is-invalid');
                if (!passInput.value.trim()) passInput.classList.add('is-invalid');

                Toast.fire({
                    icon: 'warning',
                    title: 'Por favor, complete todos los campos'
                });
                return;
            }
            
            // Animación de carga si todo está bien
            btn.disabled = true;
            btnText.innerText = 'Autenticando...';
            btnIcon.innerText = 'sync';
            btnIcon.style.animation = 'spin 1s linear infinite';
        });

        // Limpiar estado de error al escribir
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
                const feedback = this.parentElement.nextElementSibling;
                if (feedback && feedback.classList.contains('error-feedback')) {
                    feedback.style.display = 'none';
                }
            });
        });
    </script>
    
    <style>
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
</body>
</html>
