<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class UserController extends Controller
{
    /**
     * Maneja la visualización y el proceso de inicio de sesión.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    public function actionLogin(Request $request)
    {
        // Si es GET, mostramos la vista de login
        if ($request->isMethod('get')) {
            return view('pages.login');
        }

        // Si la petición es POST, procesamos las credenciales
        if ($request->isMethod('post')) {
            // Validamos que los campos no estén vacíos
            $request->validate([
                'name' => 'required|string',
                'password' => 'required|string',
            ], [
                'name.required' => 'El nombre de usuario es obligatorio.',
                'password.required' => 'La contraseña es obligatoria.',
            ]);

            $name = $request->input('name');
            $password = $request->input('password');

            // Buscamos al usuario según los campos indicados
            $user = DB::table('users')
                ->select('id', 'nombre', 'name', 'passwordmobil', 'activo', 'rol_id')
                ->where('name', $name)
                ->where('passwordmobil', $password)
                ->first();

            if ($user) {
                if ($user->activo == 1) {
                    // Buscamos las empresas autorizadas para este usuario
                    $empresas = DB::table('WEB.userempresacentros as uec')
                        ->join('STD.EMPRESA as e', 'uec.empresa_id', '=', 'e.COD_EMPR')
                        ->select('e.COD_EMPR', 'e.NOM_EMPR', 'e.NRO_DOCUMENTO')
                        ->where('uec.usuario_id', $user->id)
                        ->where('uec.activo', 1)
                        ->groupBy('e.COD_EMPR', 'e.NOM_EMPR', 'e.NRO_DOCUMENTO')
                        ->orderBy('e.COD_EMPR', 'asc')
                        ->get();

                    if ($empresas->isEmpty()) {
                        return redirect()->back()->with('error', 'No tiene empresas asignadas. Contacte al administrador.')->withInput();
                    }

                    // Guardamos el usuario en la sesión temporalmente
                    Session::put('auth_user', $user);
                    Session::put('auth_empresas', $empresas);

                    // Si solo tiene una empresa, la seleccionamos automáticamente
                    if ($empresas->count() == 1) {
                        $empresa = $empresas->first();
                        Session::put('usuario', $user);
                        Session::put('empresa', $empresa);
                        Session::put('empresa_id', $empresa->COD_EMPR);
                        Session::put('centro_id', '');
                        Session::put('centro_nombre', '');

                        // Cargamos los permisos del menú
                        $this->loadUserPermissions($user);

                        Session::forget(['auth_user', 'auth_empresas']);
                        $request->session()->regenerate();

                        return redirect()->intended('/bienvenido')->with('success', 'Bienvenido, ' . $user->nombre);
                    }

                    // Si tiene varias, redirigimos a la selección de empresa
                    return redirect('/select-company');
                } else {
                    return redirect()->back()->with('error', 'Acceso denegado: El usuario no está activo.')->withInput();
                }
            }

            return redirect()->back()->with('error', 'Usuario o contraseña incorrectos.')->withInput();
        }
    }

    /**
     * Maneja la selección de empresa cuando el usuario tiene múltiples permisos.
     */
    public function actionSelectCompany(Request $request)
    {
        // Si no hay sesión de pre-autenticación ni de usuario logueado, redirige a login
        if (!Session::has('auth_user') && !Session::has('usuario')) {
            return redirect('/login');
        }

        // Si ya hay una sesión activa, cargamos dinámicamente sus empresas para permitir cambio de perfil
        if (Session::has('usuario') && (!Session::has('auth_user') || !Session::has('auth_empresas'))) {
            $user = Session::get('usuario');
            $empresas = DB::table('WEB.userempresacentros as uec')
                ->join('STD.EMPRESA as e', 'uec.empresa_id', '=', 'e.COD_EMPR')
                ->select('e.COD_EMPR', 'e.NOM_EMPR', 'e.NRO_DOCUMENTO')
                ->where('uec.usuario_id', $user->id)
                ->where('uec.activo', 1)
                ->groupBy('e.COD_EMPR', 'e.NOM_EMPR', 'e.NRO_DOCUMENTO')
                ->orderBy('e.COD_EMPR', 'asc')
                ->get();

            Session::put('auth_user', $user);
            Session::put('auth_empresas', $empresas);
        }

        if ($request->isMethod('post')) {
            $codEmpr = $request->input('cod_empr');
            $empresas = Session::get('auth_empresas');

            $selected = $empresas->where('COD_EMPR', $codEmpr)->first();

            if ($selected) {
                $user = Session::get('auth_user');
                Session::put('usuario', $user);
                Session::put('empresa', $selected);
                Session::put('empresa_id', $selected->COD_EMPR);
                Session::put('centro_id', '');
                Session::put('centro_nombre', '');

                // Cargamos los permisos del menú
                $this->loadUserPermissions($user);

                Session::forget(['auth_user', 'auth_empresas']);
                $request->session()->regenerate();

                return redirect()->intended('/bienvenido')->with('success', 'Bienvenido, ' . $user->nombre);
            }

            return redirect()->back()->with('error', 'Empresa no válida.');
        }

        return view('pages.select_company', [
            'user' => Session::get('auth_user'),
            'empresas' => Session::get('auth_empresas')
        ]);
    }

    /**
     * Mantiene viva la sesión activa y devuelve un token CSRF vigente (keep-alive).
     */
    public function actionKeepAlive(Request $request)
    {
        return response()->json([
            'ok'   => true,
            'csrf' => csrf_token(),
        ]);
    }

    /**
     * Maneja el cierre de sesión seguro (POST + CSRF).
     */
    public function actionLogout(Request $request)
    {
        Session::flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Sesión cerrada correctamente.');
    }

    /**
     * Carga las opciones de menú y permisos del usuario en la sesión.
     */
    private function loadUserPermissions($user)
    {
        // 1. Obtener todas las OPCIONES permitidas para el rol del usuario que deben estar en el menú
        $todasLasOpciones = DB::table('WEB.rolopciones as ro')
            ->join('WEB.opciones as o', 'ro.opcion_id', '=', 'o.id')
            ->where('ro.rol_id', '=', $user->rol_id)
            ->where('ro.ver', '=', 1)
            ->where('o.ind_sic', '=', 1)
            ->select('o.id', 'o.nombre', 'o.pagina', 'o.grupoopcion_id', 'ro.orden')
            ->orderBy('ro.orden', 'asc')
            ->get();

        // 2. Obtener los GRUPOS de opciones (Menú)
        $listamenu = DB::table('WEB.grupoopciones as go')
            ->join('WEB.opciones as o', 'o.grupoopcion_id', '=', 'go.id')
            ->join('WEB.rolopciones as ro', 'ro.opcion_id', '=', 'o.id')
            ->where('go.activo', '=', 1)
            ->where('ro.rol_id', '=', $user->rol_id)
            ->where('ro.ver', '=', 1)
            ->where('o.ind_sic', '=', 1)
            ->select('go.id', 'go.nombre', 'go.icono', 'go.orden', 'go.icono_va')
            ->groupBy('go.id', 'go.nombre', 'go.icono', 'go.orden', 'go.icono_va')
            ->orderBy('go.orden', 'asc')
            ->get();

        // 3. Vincular las opciones a cada grupo (la vista espera $grupo->opcion)
        foreach ($listamenu as $grupo) {
            $grupo->opcion = $todasLasOpciones->where('grupoopcion_id', $grupo->id)->values();
        }

        // 4. Obtener IDs de opciones permitidas (para validaciones generales, ej: ind_merge)
        $listaopciones = DB::table('WEB.rolopciones as ro')
            ->join('WEB.opciones as o', 'ro.opcion_id', '=', 'o.id')
            ->where('o.ind_sic', '=', 1)
            ->where('ro.rol_id', '=', $user->rol_id)
            ->where('ro.ver', '=', 1)
            ->pluck('ro.opcion_id')
            ->toArray();

        Session::put('listamenu', $listamenu);
        Session::put('listaopciones', $listaopciones);
    }
}
