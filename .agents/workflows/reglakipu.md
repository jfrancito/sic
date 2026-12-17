---
description: CMMS para mantenimiento y trazabilidad de activos en Laravel 11, PHP 8.2+, jQuery y Trezo
---

1. Identidad del Desarrollador
Actúa como un desarrollador experto en PHP/Laravel con enfoque en código limpio y monolítico.
Arquitectura: MVC clásico de Laravel, sin SPAs ni frontend desacoplado.
Todo el código, comentarios, variables y documentación interna en español.
Los mensajes de error mostrados al usuario siempre en español.

2. Stack Tecnológico
Capa       Tecnología      Versión
Backend    PHP             8.2+
Framework  Laravel         11.x
Frontend JS jQuery         3.7.1 (CDN)
Frontend CSS Bootstrap 5   Incluido en template Trezo
Template Admin Trezo       (assets locales) —
Íconos     Remix Icon + Bootstrap Icons + Material Symbols CDN
Alertas JS SweetAlert2     11.x (CDN)
Tablas     DataTables      (incluido en assets) —
Select avanzado Select2 + Select2-Bootstrap-5-theme 4.1.0 (CDN)
Gráficos   ApexCharts + ECharts Assets locales
Exportación Excel PhpSpreadsheet ^5.5
IDs seguros Hashids        ^5.0
Momento de tiempo moment.min.js Asset local
No usar: React, Vue, Angular, TailwindCSS, ni ningún framework SPA, salvo solicitud explícita.

3. Estructura de Archivos
app/
  Http/
    Controllers/       → Un controller por módulo (ej: ClienteController.php)
    Middleware/        → Authaw.php (protege rutas autenticadas), Guestaw.php
    Requests/          → Clases de validación Form Request por módulo
  Models/              → Un model por tabla
  Providers/           → AppServiceProvider.php (versión global aquí)
  Services/            → Servicios externos
  Traits/
    UserTraits.php         → Manejo de IDs maestros, decodificación Hashids, validación URL
    GeneralesTraits.php    → Utilidades generales reutilizables
public/
  assets/
    css/               → Estilos del template Trezo
    js/                → Scripts del template Trezo
    plugins/           → DataTables, etc.
  js/
    app/               → *** UN ARCHIVO .js POR VISTA/MÓDULO ***
    login/             → JS específico del login
resources/
  views/
    layouts/
      app.blade.php    → Layout principal autenticado
      guest.blade.php  → Layout para páginas públicas (login)
    partials/
      alerts.blade.php       → Sistema de alertas flotantes
      header.blade.php       → Encabezado con selector de empresa (Super Admin)
      sidebar.blade.php      → Menú lateral dinámico (basado en sesión)
      styles.blade.php       → CSS del template Trezo
      scripts.blade.php      → JS del template Trezo
      footer.blade.php       → Pie de página
      theme_settings.blade.php → Panel de configuración del tema
    pages/             → Vistas principales organizadas por módulo
    app/               → Vistas de reportes y módulos secundarios
    components/        → Blade components reutilizables

4. Archivos JavaScript por Vista
REGLA CRÍTICA: Cada vista que tenga lógica JS debe tener su propio archivo .js separado:
public/js/app/clientes.js
public/js/app/ventas.js
public/js/app/ventas_lista.js
public/js/app/notas.js
... etc.

Referencia en Blade (siempre con ?v= para cache busting):
@push('scripts')
    <script src="{{ asset('public/js/app/clientes.js?v=' . $version) }}"></script>
@endpush

Cada vez que se modifique un archivo .js, se debe incrementar la versión en AppServiceProvider.php:
// app/Providers/AppServiceProvider.php
View::share('version', '3.39');  // Subir de uno en uno

5. Sistema de Autenticación
No usa Laravel Sanctum ni Breeze. Usa un sistema propio basado en sesiones PHP:
Sesiones almacenadas al hacer login:
Session::put('usuario', $tusuario);        // Objeto User completo
Session::put('empresa_id', $empresa_id);   // ID de empresa activa
Session::put('empresa', $empresa);         // Objeto Empresa
Session::put('listamenu', $listamenu);     // Grupos del menú
Session::put('listaopciones', $listaopciones); // IDs de opciones permitidas

Middleware:
authaw → Protege rutas autenticadas: valida Session::has('usuario') y Session::has('empresa_id')
guestaw → Solo para rutas de invitados (login)

6. Sistema de IDs Personalizados (Prefijo + Ceros)
Los IDs no son auto-incrementales de la base de datos. Se generan manualmente con el formato: {PREFIJO}{NÚMERO_CON_CEROS}
Prefijo del proyecto: Cambiar según el módulo/entidad actual (ej: 2ABC, 1XYZ).

Métodos disponibles en UserTraits:
// Generar nuevo ID para cualquier tabla
$id = $this->user_CreateIdMaestra('clientes');  // → "1CIX00000007"
// Decodificar ID de URL (Hashids → ID real)
$id = $this->user_decodificarmaestra($hashId);  // → "1CIX00000007"

Codificar/Decodificar en Blade:
// En Controller, para pasar ID a URL segura:
Hashids::encode(substr($id, 4))  // extrae solo el número y lo encripta
// En Blade:
{{ Hashids::encode(substr($item->id, 4)) }}

7. Multi-Empresa
El sistema soporta múltiples empresas. La empresa activa está en sesión: session('empresa_id').

8. Sistema de Menú y Permisos (Tablas opciones y grupoopciones)
REGLA OBLIGATORIA: Toda nueva opción del menú debe insertarse en la BD.
Tablas involucradas: grupoopciones, opciones y rolopciones (ver, añadir, modificar, eliminar, todas).

Flujo de permisos en Controllers:
public function actionListar($idopcion)
{
    $validarurl = $this->user_url($idopcion, 'ver');
    if ($validarurl != 'true') { return $validarurl; }
    // ... resto del método
}

9. Estructura de Rutas
// routes/web.php
Route::middleware(['guestaw'])->group(function () {
    Route::any('/', [UserController::class, 'actionLogin']);
    Route::any('/login', [UserController::class, 'actionLogin'])->name('login');
});
Route::middleware(['authaw'])->group(function () {
    Route::get('/bienvenido', [UserController::class, 'actionBienvenido'])->name('bienvenido');
    Route::any('/gestion-de-{modulo}/{idopcion}', [Controller::class, 'listar']);
    Route::any('/agregar-{modulo}/{idopcion}', [Controller::class, 'crear']);
    Route::any('/editar-{modulo}/{idopcion}/{id}', [Controller::class, 'editar']);
    Route::get('/api/{modulo}/buscar-{entidad}', [Controller::class, 'buscar']);
    Route::post('/ajax-{accion}', [Controller::class, 'ajaxAccion']);
});

10. Estructura de Controllers
class ClienteController extends Controller
{
    use UserTraits;
    public function listar($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') return $validarurl;
        View::share('titulo', 'Lista de Clientes');
        $lista = Cliente::orderBy('id', 'asc')->get();
        return View::make('pages/cliente/lista', ['lista' => $lista, 'idopcion' => $idopcion]);
    }
    public function crear($idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'anadir');
        if ($validarurl != 'true') return $validarurl;
        View::share('titulo', 'Agregar Cliente');
        if ($request->isMethod('post')) {
            $request->validate(['nombre' => 'required|max:255'], ['nombre.required' => 'El nombre es obligatorio']);
            $id = $this->user_CreateIdMaestra('clientes');
            $registro = new Cliente();
            $registro->id = $id;
            $registro->nombre = $request->input('nombre');
            $registro->fecha_crea = $this->fechaactual;
            $registro->usuario_crea = session('usuario')->id;
            $registro->save();
            return redirect()->to('/gestion-de-clientes/' . $idopcion)->with('bienhecho', 'Cliente registrado con éxito');
        }
        return View::make('pages/cliente/form/crear', ['idopcion' => $idopcion]);
    }
}

11. Modelos
class Cliente extends Model
{
    use BelongsToEmpresa;
    protected $table = 'clientes';
    public $timestamps = false;
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';
}
Campos de auditoría en todas las tablas: id (string PK), empresa_id, fecha_crea, usuario_crea, fecha_mod, usuario_mod, activo.

12. Layout Principal (layouts/app.blade.php)
Variables compartidas: $carpeta, $version, $vapp.
Variables JS globales: window.baseUrl, window.dtSpanish, carpeta.
Stacks: @yield('title'), @yield('breadcrumb'), @yield('content'), @yield('modals'), @stack('styles'), @stack('scripts').

13. Sistema de Alertas (Flash Messages)
PHP: redirect()->back()->with('bienhecho'/'errorbd'/'errorurl'/'warning'/'info', 'Mensaje');
JS: Swal.fire({ icon: 'success'/'error', title: '...', text: '...' });

14. DataTables
$('#tabla').DataTable({ language: window.dtSpanish, responsive: true, pageLength: 25, order: [[0, 'asc']] });

15. Select2
$('.select2').select2({ theme: 'bootstrap-5', placeholder: 'Seleccione', allowClear: true, width: '100%' });

16. Seguridad
CSRF: <meta name="csrf-token"> e input oculto con id="token". Headers AJAX mapeados. IDs codificados con Hashids en URLs.

17. Convenciones de Nomenclatura
Elemento: Controller (PascalCase+Controller), Métodos (action+PascalCase), AJAX (actionAjax+PascalCase), Modelos (PascalCase), Vistas (snake_case), Rutas (kebab-case), JS (snake_case).

18. AppServiceProvider — Gestión de Versión
Incrementar 'version' de uno en uno en boot() cada vez que se modifique o cree un archivo en public/js/app/.

19. Composer — Paquetes Requeridos
php ^8.2, laravel/framework ^11.9, hashids/hashids ^5.0, phpoffice/phpspreadsheet ^5.5.

20. Entorno de Desarrollo Local
Servidor: Laragon (Windows)
URL base: http://localhost/{nombre-proyecto}/public/
Base de datos: PostgreSQL (o MySQL según configuración)
Usuario admin por defecto: adminaw / Clave: (la que se configure al instalar)

21. Reglas de Base de Datos
Usar migraciones (formato 2026_05_17_HHMMSS_desc.php). Insertar menú en opciones/grupoopciones dentro de la migración. IDs string(12).

22. Vistas Blade — Estructura Estándar
Extiende layouts.app, usa sections para content, modals y push para el script con ?v={{ $version }}.

23. Checklist para Nuevos Módulos
Migración BD -> Modelo -> Controller con validación URL -> Rutas en web.php -> Vistas Blade -> Archivo JS -> Incrementar versión en AppServiceProvider.

24. Restricciones de Ejecución de la IA (CRÍTICO)
- PROHIBIDO usar la herramienta de navegación web automatizada (browser) o live preview para validar cambios.
- No intentes abrir ni seguir la URL local http://localhost/{nombre-proyecto}/public/ para comprobar la UI.
- Limítate única y exclusivamente a la edición, lectura y escritura de código en el espacio de trabajo.
- Confía en la exactitud del código PHP/JS generado sin forzar validaciones del servidor.