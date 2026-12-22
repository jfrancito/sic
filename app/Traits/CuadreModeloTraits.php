<?php

namespace App\Traits;

use App\Models\ConPeriodo;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de negocio y consultas para Cuadre Modelo.
 */
trait CuadreModeloTraits
{
    /**
     * Combo de años disponibles para la empresa.
     */
    public function cm_combo_anio(string $empresaId): array
    {
        $arrayAnio = ConPeriodo::where('COD_EMPR', '=', $empresaId)
            ->select('COD_ANIO')
            ->distinct()
            ->orderBy('COD_ANIO', 'desc')
            ->pluck('COD_ANIO', 'COD_ANIO')
            ->all();

        return ['' => 'SELECCIONE OPCION'] + $arrayAnio;
    }

    /**
     * Combo de periodos de un año para la empresa.
     */
    public function cm_combo_periodo(string $anio, string $empresaId): array
    {
        $arrayPeriodo = ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_MES', 'asc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->all();

        return ['' => 'SELECCIONE OPCION'] + $arrayPeriodo;
    }

    /**
     * Resuelve el listado de COD_PERIODO dentro del rango de meses seleccionado.
     */
    public function cm_obtener_periodos_rango(string $anio, string $periodoInicioId, string $periodoFinId, string $empresaId): array
    {
        $periodoInicio = ConPeriodo::where('COD_PERIODO', '=', $periodoInicioId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();
        $periodoFin = ConPeriodo::where('COD_PERIODO', '=', $periodoFinId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$periodoInicio || !$periodoFin) {
            return [];
        }

        $mesDesde = min((int) $periodoInicio->COD_MES, (int) $periodoFin->COD_MES);
        $mesHasta = max((int) $periodoInicio->COD_MES, (int) $periodoFin->COD_MES);

        return ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_MES', '>=', $mesDesde)
            ->where('COD_MES', '<=', $mesHasta)
            ->orderBy('COD_PERIODO', 'asc')
            ->pluck('COD_PERIODO')
            ->toArray();
    }

    /**
     * Retorna los asientos modelo con movimiento en el rango de periodos.
     */
    public function cm_combo_asiento_modelo(array $periodoArray, string $empresaId): array
    {
        if (empty($periodoArray)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($periodoArray), '?'));

        $sql = "
            SELECT
                MOD.id AS ASIENTO_MODELO_ID,
                MOD.nombre AS ASIENTO_MODELO_NOMBRE
            FROM WEB.asientos ASI
            INNER JOIN WEB.asientomodelos MOD ON MOD.id = ASI.COD_ASIENTO_MODELO
            WHERE ASI.COD_PERIODO IN ($placeholders)
              AND ASI.COD_EMPR = ?
              AND ASI.COD_ESTADO = 1
            GROUP BY MOD.id, MOD.nombre
            ORDER BY MOD.nombre ASC
        ";

        $params = array_merge($periodoArray, [$empresaId]);
        return DB::connection('sqlsrv')->select($sql, $params);
    }

    /**
     * Validación masiva de descuadres de todos los asientos modelo en el rango.
     */
    public function cm_validar_cuadre_modelo(array $periodoArray, string $empresaId): array
    {
        if (empty($periodoArray)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($periodoArray), '?'));

        $sql = "
            SELECT
                MOD.id AS ASIENTO_MODELO_ID,
                MOD.nombre AS ASIENTO_MODELO_NOMBRE,
                SUM(MOV.CAN_DEBE_MN) AS TOTAL_DEBE,
                SUM(MOV.CAN_HABER_MN) AS TOTAL_HABER,
                ROUND(SUM(MOV.CAN_DEBE_MN) - SUM(MOV.CAN_HABER_MN), 4) AS DIFERENCIA
            FROM WEB.asientos ASI
            INNER JOIN WEB.asientomodelos MOD ON MOD.id = ASI.COD_ASIENTO_MODELO
            INNER JOIN WEB.asientomovimientos MOV ON MOV.COD_ASIENTO = ASI.COD_ASIENTO
            WHERE ASI.COD_PERIODO IN ($placeholders)
              AND ASI.COD_EMPR = ?
              AND ASI.COD_ESTADO = 1
              AND MOV.COD_ESTADO = 1
            GROUP BY MOD.id, MOD.nombre
            ORDER BY ABS(ROUND(SUM(MOV.CAN_DEBE_MN) - SUM(MOV.CAN_HABER_MN), 4)) DESC, MOD.nombre ASC
        ";

        $params = array_merge($periodoArray, [$empresaId]);
        $rows   = DB::connection('sqlsrv')->select($sql, $params);

        return array_map(function ($item) {
            $dif = (float) ($item->DIFERENCIA ?? 0);
            return [
                'ASIENTO_MODELO_ID'     => $item->ASIENTO_MODELO_ID,
                'ASIENTO_MODELO_NOMBRE' => $item->ASIENTO_MODELO_NOMBRE,
                'TOTAL_DEBE'            => (float) ($item->TOTAL_DEBE ?? 0),
                'TOTAL_HABER'           => (float) ($item->TOTAL_HABER ?? 0),
                'DIFERENCIA'            => $dif,
                'ESTADO'                => abs($dif) > 0.0001 ? 'DESCUADRADO' : 'CUADRADO',
            ];
        }, $rows);
    }

    /**
     * Lista el cuadre consolidado por cuenta contable de un asiento modelo.
     */
    public function cm_listar_cuadre_modelo(array $periodoArray, string $empresaId, string $asientoModeloId): array
    {
        if (empty($periodoArray)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($periodoArray), '?'));

        $sql = "
            SELECT
                CUE.nro_cuenta,
                CUE.nombre,
                SUM(MOV.CAN_DEBE_MN) AS TOTAL_DEBE,
                SUM(MOV.CAN_HABER_MN) AS TOTAL_HABER,
                MAX(MOV.IND_PRODUCTO) AS MAX_IND_PRODUCTO
            FROM WEB.asientos ASI
            INNER JOIN WEB.asientomovimientos MOV ON MOV.COD_ASIENTO = ASI.COD_ASIENTO
            INNER JOIN WEB.cuentacontables CUE ON CUE.id = MOV.COD_CUENTA_CONTABLE
            WHERE ASI.COD_PERIODO IN ($placeholders)
              AND ASI.COD_EMPR = ?
              AND ASI.COD_ASIENTO_MODELO = ?
              AND ASI.COD_ESTADO = 1
              AND MOV.COD_ESTADO = 1
            GROUP BY CUE.nro_cuenta, CUE.nombre
            ORDER BY MAX(MOV.IND_PRODUCTO) ASC, CUE.nro_cuenta ASC
        ";

        $params = array_merge($periodoArray, [$empresaId, $asientoModeloId]);
        $rows   = DB::connection('sqlsrv')->select($sql, $params);

        return array_map(function ($item) {
            return [
                'nro_cuenta'       => $item->nro_cuenta,
                'nombre'           => $item->nombre,
                'TOTAL_DEBE'       => (float) ($item->TOTAL_DEBE ?? 0),
                'TOTAL_HABER'      => (float) ($item->TOTAL_HABER ?? 0),
                'MAX_IND_PRODUCTO' => (int) ($item->MAX_IND_PRODUCTO ?? 0),
            ];
        }, $rows);
    }

    /**
     * Obtiene el detalle de movimientos por cuenta contable para exportación Excel.
     */
    public function cm_obtener_detalle_cuenta(array $periodoArray, string $empresaId, string $asientoModeloId, string $nroCuenta): array
    {
        if (empty($periodoArray)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($periodoArray), '?'));

        $sql = "
            SELECT
                ASI.COD_PERIODO,
                ASI.COD_EMPR,
                ASI.COD_ASIENTO,
                ASI.TXT_EMPR_CLI,
                ASI.TXT_CATEGORIA_TIPO_DOCUMENTO,
                ASI.TXT_CATEGORIA_TIPO_ASIENTO,
                ASI.FEC_ASIENTO,
                ASI.TXT_CATEGORIA_MONEDA,
                ASI.NRO_SERIE,
                ASI.NRO_DOC,
                MOD.id AS ASIENTO_MODELO_ID,
                MOD.nombre AS ASIENTO_MODELO_NOMBRE,
                MOD.alias AS ASIENTO_MODELO_ALIAS,
                CUE.nro_cuenta,
                CUE.nombre,
                CUE.id AS CUENTA_ID,
                MOV.COD_ASIENTO_MOVIMIENTO,
                MOV.CAN_DEBE_MN,
                MOV.CAN_HABER_MN,
                MOV.IND_PRODUCTO
            FROM WEB.asientos ASI
            INNER JOIN WEB.asientomodelos MOD ON MOD.id = ASI.COD_ASIENTO_MODELO
            INNER JOIN WEB.asientomovimientos MOV ON MOV.COD_ASIENTO = ASI.COD_ASIENTO
            INNER JOIN WEB.cuentacontables CUE ON CUE.id = MOV.COD_CUENTA_CONTABLE
            WHERE ASI.COD_PERIODO IN ($placeholders)
              AND ASI.COD_EMPR = ?
              AND ASI.COD_ASIENTO_MODELO = ?
              AND CUE.nro_cuenta = ?
              AND ASI.COD_ESTADO = 1
              AND MOV.COD_ESTADO = 1
            ORDER BY ASI.FEC_ASIENTO ASC, ASI.COD_ASIENTO ASC
        ";

        $params = array_merge($periodoArray, [$empresaId, $asientoModeloId, $nroCuenta]);
        $rows   = DB::connection('sqlsrv')->select($sql, $params);

        return array_map(fn ($item) => (array) $item, $rows);
    }
}
