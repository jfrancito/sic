<?php

namespace App\Traits\ProcesarKardex;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * EmpresaAutorizacionTrait
 * Centraliza la validación multi-empresa contra WEB.userempresacentros y la
 * generación de mensajes de error seguros para respuestas web (redirect/flash),
 * evitando exponer trazas técnicas de SQL/PHP cuando APP_DEBUG=false.
 */
trait EmpresaAutorizacionTrait
{
    /**
     * Construye un mensaje de error seguro para el usuario final.
     * Solo adjunta el detalle técnico de la excepción si APP_DEBUG=true.
     */
    protected function pk_mensaje_error_seguro(\Throwable $e, string $mensajeBase): string
    {
        $detalle = config('app.debug') ? (' — ' . $e->getMessage()) : '';

        return $mensajeBase . $detalle;
    }

    /**
     * Verifica si el usuario en sesión tiene autorización sobre la(s) empresa(s) solicitada(s).
     * Los administradores (rol_id = 1CIX00000001) mantienen acceso irrestricto.
     *
     * @param  string  $codEmpr  Código de empresa (IACHEM...) o 'TOD' para ambas empresas.
     * @param  bool    $esAjax   Indica si debe retornar JsonResponse (true) o RedirectResponse (false).
     * @param  bool    $exigirEmpresaSesion  Cuando es true y $codEmpr !== 'TOD', exige que coincida con la sesión activa.
     * @return string|\Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse  'true' si está autorizado.
     */
    protected function pk_validar_acceso_empresa(string $codEmpr, bool $esAjax = true, bool $exigirEmpresaSesion = false)
    {
        $usuario = Session::get('usuario');
        $empresa = Session::get('empresa');

        if (!$usuario || empty($usuario->id) || !$empresa || empty($empresa->COD_EMPR)) {
            return $esAjax
                ? response()->json(['success' => false, 'message' => 'Sesión de usuario o empresa inválida.'], 401)
                : redirect('/login');
        }

        // El rol administrador conserva acceso total multi-empresa
        if (trim((string) ($usuario->rol_id ?? '')) === '1CIX00000001') {
            return 'true';
        }

        $codEmprNorm = trim($codEmpr);
        if ($codEmprNorm === '') {
            return 'true';
        }

        $empresasSolicitadas = ($codEmprNorm === 'TOD')
            ? ['IACHEM0000007086', 'IACHEM0000010394']
            : [$codEmprNorm];

        $empresasAsignadas = DB::table('WEB.userempresacentros')
            ->where('usuario_id', '=', $usuario->id)
            ->where('activo', '=', 1)
            ->pluck('empresa_id')
            ->map(fn ($e) => trim((string) $e))
            ->unique()
            ->all();

        $sinPermisoEmpresa = array_diff($empresasSolicitadas, $empresasAsignadas);
        if (!empty($sinPermisoEmpresa)) {
            $msg = 'No tiene autorización para operar sobre una empresa no asignada a su usuario.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : redirect()->back()->with('errorurl', $msg);
        }

        if ($exigirEmpresaSesion && $codEmprNorm !== 'TOD' && $codEmprNorm !== trim((string) $empresa->COD_EMPR)) {
            $msg = 'La operación pertenece a otra empresa distinta a la sesión activa.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : redirect()->back()->with('errorurl', $msg);
        }

        return 'true';
    }
}
