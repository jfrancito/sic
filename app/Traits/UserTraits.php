<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use App\Facades\Hashids;
use Carbon\Carbon;

trait UserTraits
{
    /**
     * Fecha actual del sistema en formato Y-m-d
     */
    public string $fechaactual;

    /**
     * Inicializar la fecha actual al instanciar el trait
     */
    public function initializeUserTraits(): void
    {
        $this->fechaactual = Carbon::now()->format('Y-m-d');
    }

    /**
     * Genera un nuevo ID maestro para una tabla dada.
     * Formato: {PREFIJO}{NÚMERO_CON_CEROS} — ej: 1KPC00000001
     *
     * @param  string  $tabla      Nombre de la tabla en la BD
     * @param  string  $prefijo    Prefijo de 4 caracteres (ej: 1KPC)
     * @param  int     $longitud   Longitud total del ID (default 12)
     * @return string
     */
    public function user_CreateIdMaestra(string $tabla, string $prefijo = '1KPC', int $longitud = 12): string
    {
        // Busca el último ID de la tabla
        $ultimo = DB::table($tabla)->orderByRaw("CAST(SUBSTRING(id FROM 5) AS BIGINT) DESC")->value('id');

        if ($ultimo) {
            $numero = (int) substr($ultimo, 4) + 1;
        } else {
            $numero = 1;
        }

        // Rellenar con ceros a la izquierda para completar la longitud total
        $longitudNumero = $longitud - strlen($prefijo);
        return $prefijo . str_pad($numero, $longitudNumero, '0', STR_PAD_LEFT);
    }

    /**
     * Decodifica un ID encriptado con Hashids que viene de una URL.
     * Retorna el ID completo de la tabla (string con prefijo).
     *
     * @param  string  $hashId   ID encriptado recibido de la URL
     * @param  string  $prefijo  Prefijo de la entidad (ej: 1KPC)
     * @return string|null
     */
    public function user_decodificarmaestra(string $hashId, string $prefijo = '1KPC'): ?string
    {
        $decoded = Hashids::decode($hashId);

        if (empty($decoded)) {
            return null;
        }

        $numero = $decoded[0];
        $longitudNumero = 12 - strlen($prefijo);
        return $prefijo . str_pad($numero, $longitudNumero, '0', STR_PAD_LEFT);
    }

    /**
     * Valida si el usuario tiene permiso para acceder a una opción del menú.
     * Retorna 'true' (string) si tiene acceso, o una redirección si no lo tiene.
     *
     * @param  string  $hashIdOpcion  ID encriptado de la opción (viene de la URL)
     * @param  string  $permiso       Permiso requerido: 'ver', 'anadir', 'modificar', 'eliminar'
     * @return mixed   'true' | redirect()
     */
    public function user_url(string $hashIdOpcion, string $permiso = 'ver'): mixed
    {
        // Decodificar variable
        $decidopcion = Hashids::decode($hashIdOpcion);
        
        // Ver si viene con errores la cadena codificada
        if (count($decidopcion) == 0) {
            return redirect()->back()->withInput()->with('errorurl', 'Indices de la url con errores');
        }

        // Concatenar con ceros (8 caracteres de relleno a la izquierda)
        $idopcioncompleta = str_pad($decidopcion[0], 8, "0", STR_PAD_LEFT);
        
        // Concatenar prefijo 1CIX
        $idopcioncompleta = '1CIX' . $idopcioncompleta;

        // Ver si la opción existe y tiene permisos para la acción
        // En SQL Server, las columnas de permisos ver/anadir/modificar/eliminar están en minúsculas.
        $opcion = DB::table('WEB.rolopciones')
            ->where('opcion_id', '=', $idopcioncompleta)
            ->where('rol_id', '=', Session::get('usuario')->rol_id)
            ->where(strtolower($permiso), '=', 1)
            ->first();

        if (!$opcion) {
            return redirect()->back()->withInput()->with('errorurl', 'No tiene autorización para ' . $permiso . ' aquí');
        }

        return 'true';
    }
}
