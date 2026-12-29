<?php

namespace App\Traits;

use App\Facades\Hashids;
use App\Models\Asiento;
use App\Models\AsientoMovimiento;
use App\Models\CategoriaActivoFijo;
use App\Models\ConPeriodo;
use App\Models\DepreciacionActivoFijo;
use App\Models\DepreciacionActivoFijoAnio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Helpers compartidos por los módulos de Activos Fijos.
 * Prefijo de métodos: af_
 */
trait ActivoFijoTraits
{
    /** Genera un ID estilo ACTF000000000001 (16 chars) compatible con meta. */
    public function af_crear_id_activo_fijo(string $tabla, int $ceros = 12): string
    {
        $inicio = 16 - $ceros + 1;
        $max    = DB::table($tabla)
            ->selectRaw("MAX(SUBSTRING(id, {$inicio}, {$ceros})) as id")
            ->value('id');
        $suma = (int) $max + 1;
        return 'ACTF' . str_pad((string) $suma, $ceros, '0', STR_PAD_LEFT);
    }

    /** Obtiene el idopcion Hashids para una página si el rol actual tiene permiso. */
    public function af_opcion_hash_por_pagina(string $pagina, string $accion = 'ver'): ?string
    {
        $usuario = Session::get('usuario');
        if (!$usuario) {
            return null;
        }
        $opcion = DB::table('WEB.opciones')->where('pagina', '=', $pagina)->first();
        if (!$opcion) {
            return null;
        }
        $rolOpcion = DB::table('WEB.rolopciones')
            ->where('opcion_id', '=', $opcion->id)
            ->where('rol_id', '=', $usuario->rol_id)
            ->where(strtolower($accion), '=', 1)
            ->first();

        if (!$rolOpcion) {
            return null;
        }
        return Hashids::encode((int) substr(trim((string) $opcion->id), -8));
    }

    /** Combo de periodos por año y empresa (últimos $take meses desc). */
    public function af_combo_periodo_xanio_xempresa(int $anio, string $codEmpresa, string $todo = '', string $titulo = 'SELECCIONE OPCION', int $take = 12): array
    {
        $array = ConPeriodo::where('COD_ESTADO', '=', 1)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $codEmpresa)
            ->orderBy('COD_MES', 'desc')
            ->take($take)
            ->pluck('TXT_CODIGO', 'COD_PERIODO')
            ->toArray();

        $limpio = [];
        foreach ($array as $k => $v) {
            $limpio[trim((string) $k)] = trim((string) $v);
        }

        if ($todo === 'TODO') {
            return ['' => $titulo, 'TODO' => 'TODO'] + $limpio;
        }
        return ['' => $titulo] + $limpio;
    }

    /** Activos fijos elegibles para depreciación en la empresa actual. */
    public function af_get_activos_depreciables(string $empresaId)
    {
        return DB::table('WEB.activosfijos')
            ->where('estado_depreciacion', '<>', 'DEPRECIADO')
            ->where('estado', '<>', 'BAJA')
            ->where('tipo_activo', '<>', 'COMPUESTO')
            ->where('categoria_activo_fijo_id', '<>', 'CAF0000000000004')
            ->where('base_de_calculo', '>', 0)
            ->where('cod_empresa', '=', $empresaId)
            ->whereNotNull('fecha_inicio_depreciacion')
            ->get();
    }

    /** Tipo de cambio venta vigente USD -> PEN. */
    public function af_obtener_tipo_cambio(): float
    {
        $tc = DB::table('CMP.TIPO_CAMBIO')
            ->select('CAN_VENTA')
            ->where('COD_CATEGORIA_MONEDA_ORIG', '=', 'MON0000000000001')
            ->where('COD_CATEGORIA_MONEDA_DEST', '=', 'MON0000000000002')
            ->orderBy('FEC_CAMBIO', 'desc')
            ->first();

        return $tc ? (float) $tc->CAN_VENTA : 1.0;
    }

    /** Encuentra códigos de asientos activos para activos fijos en un periodo. */
    public function af_encontrar_cod_asiento(string $empresaId, string $centroId, string $periodoId, string $tipoAsientoId, string $tipoReferencia): array
    {
        return Asiento::where('COD_EMPR', '=', $empresaId)
            ->where('COD_CENTRO', '=', $centroId)
            ->where('COD_PERIODO', '=', $periodoId)
            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipoAsientoId)
            ->where('TXT_TIPO_REFERENCIA', '=', $tipoReferencia)
            ->where('COD_ESTADO', '=', 1)
            ->pluck('COD_ASIENTO')
            ->toArray();
    }

    /** Anula asientos y movimientos de activos fijos. */
    public function af_anular_asientos(array $asientosId, string $usuarioId, string $fecha): bool
    {
        if (empty($asientosId)) {
            return true;
        }

        Asiento::whereIn('COD_ASIENTO', $asientosId)->update([
            'COD_CATEGORIA_ESTADO_ASIENTO' => 'IACHTE0000000024',
            'TXT_CATEGORIA_ESTADO_ASIENTO' => 'EXTORNADO',
            'COD_USUARIO_MODIF_AUD'        => $usuarioId,
            'FEC_USUARIO_MODIF_AUD'        => $fecha,
            'COD_ESTADO'                   => '0',
        ]);

        AsientoMovimiento::whereIn('COD_ASIENTO', $asientosId)->update([
            'COD_USUARIO_MODIF_AUD' => $usuarioId,
            'FEC_USUARIO_MODIF_AUD' => $fecha,
            'COD_ESTADO'            => '0',
        ]);

        return true;
    }

    /** Determina la columna de cuenta debe (admi / vtas / prod) según el trabajador asignado. */
    public function af_cuenta_debe_segun_trabajador(string $nroDocumento, string $codEmpr): array
    {
        $mensaje    = '';
        $error      = false;
        $cuentaDebe = 'cuenta_debe_';

        $trabajador = DB::table('STD.TRABAJADOR as T')
            ->join('SGD.USUARIO as U', 'T.COD_TRAB', '=', 'U.COD_TRABAJADOR')
            ->where('T.NRO_DOCUMENTO', '=', $nroDocumento)
            ->where('T.COD_ESTADO', '=', 1)
            ->where('U.IND_ACTIVO', '=', 1)
            ->select('T.*', 'U.COD_USUARIO', 'U.COD_CATEGORIA_AREA')
            ->first();

        if (!$trabajador) {
            return [
                'error'       => true,
                'mensaje'     => 'NO EXISTE EL TRABAJADOR EN LA EMPRESA ACTUAL',
                'cuenta_debe' => $cuentaDebe,
            ];
        }

        $nombreTrabajador = trim((string) ($trabajador->TXT_NOMBRES ?? '')) . ' ' . trim((string) ($trabajador->TXT_APE_MATERNO ?? ''));
        $codArea          = trim((string) ($trabajador->COD_CATEGORIA_AREA ?? ''));

        if ($codArea === '') {
            return [
                'error'       => true,
                'mensaje'     => 'EL TRABAJADOR : ' . $nombreTrabajador . ' / USUARIO: ' . ($trabajador->COD_USUARIO ?? '') . ' NO TIENE AREA ASIGNADA',
                'cuenta_debe' => $cuentaDebe,
            ];
        }

        $categoria = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $codArea)->first();
        if (!$categoria) {
            return [
                'error'       => true,
                'mensaje'     => 'NO EXISTE CATEGORIA CON COD_CATEGORIA : ' . $codArea,
                'cuenta_debe' => $cuentaDebe,
            ];
        }

        $glosa = trim((string) ($categoria->TXT_GLOSA ?? ''));
        if ($glosa === '') {
            return [
                'error'       => true,
                'mensaje'     => 'LA CATEGORIA : ' . ($categoria->TXT_GRUPO ?? '') . ' / ' . ($categoria->NOM_CATEGORIA ?? '') . ' NO TIENE GLOSA ASIGNADA',
                'cuenta_debe' => $cuentaDebe,
            ];
        }

        $cuentaDebe .= strtolower($glosa);

        return [
            'error'       => $error,
            'mensaje'     => $mensaje,
            'cuenta_debe' => $cuentaDebe,
        ];
    }

    /** Combo estándar de estado de conservación. */
    public function af_combo_estado_conservacion(): array
    {
        return [
            ''        => 'SELECCIONE OPCION',
            'BUENO'   => 'BUENO',
            'REGULAR' => 'REGULAR',
            'MALO'    => 'MALO',
        ];
    }

    /** Código de centro activo de sesión. */
    public function af_cod_centro(): string
    {
        $centro = '';
        if (Session::has('centro')) {
            $centro = (string) (Session::get('centro')->COD_CENTRO ?? '');
        } elseif (Session::has('centros')) {
            $centro = (string) (Session::get('centros')->COD_CENTRO ?? '');
        }
        return trim($centro) !== '' ? trim($centro) : 'CEN0000000000001';
    }

    /** Verifica si el usuario autenticado es administrador. */
    public function af_es_admin(): bool
    {
        $u = Session::get('usuario');
        if (!$u) {
            return false;
        }
        return (int) ($u->isadmin ?? 0) === 1 || trim((string) ($u->rol_id ?? '')) === '1CIX00000001';
    }

    /** Obtiene el NRO_DOCUMENTO (DNI) del trabajador asociado al usuario de sesión. */
    public function af_nro_documento_usuario(): string
    {
        $u = Session::get('usuario');
        if (!$u) {
            return '';
        }
        $codOsiris = trim((string) ($u->usuarioosiris_id ?? ''));
        if ($codOsiris !== '') {
            $dni = DB::table('SGD.USUARIO as U')
                ->join('STD.TRABAJADOR as T', 'U.COD_TRABAJADOR', '=', 'T.COD_TRAB')
                ->where('U.COD_USUARIO', '=', $codOsiris)
                ->value('T.NRO_DOCUMENTO');
            if ($dni) {
                return trim((string) $dni);
            }
        }
        return trim((string) ($u->dni ?? $u->nro_documento ?? ''));
    }

    /** Combo de categorías de activo fijo (WEB.categoriaactivofijo). */
    public function af_combo_categoria_activo_fijo(string $titulo = 'SELECCIONE OPCION'): array
    {
        $lista = CategoriaActivoFijo::orderBy('nombre', 'asc')->pluck('nombre', 'id')->toArray();
        $out   = [];
        foreach ($lista as $k => $v) {
            $out[trim((string) $k)] = trim((string) $v);
        }
        return $titulo !== '' ? (['' => $titulo] + $out) : $out;
    }
}
