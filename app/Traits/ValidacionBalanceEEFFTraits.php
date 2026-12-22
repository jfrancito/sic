<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Lógica de datos exclusiva para "Auditoría y Validación de Balance vs Estados Financieros".
 */
trait ValidacionBalanceEEFFTraits
{
    /**
     * Retorna el combo de años disponibles en el plan contable de la empresa [anio => anio].
     */
    private function vbe_combo_anios(string $empresaId): array
    {
        $anios = DB::table('WEB.cuentacontables')
            ->where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->groupBy('anio')
            ->orderBy('anio', 'desc')
            ->pluck('anio', 'anio')
            ->toArray();

        $anioActual = date('Y');
        if (empty($anios)) {
            $anios = [$anioActual => $anioActual];
        }

        return $anios;
    }

    /**
     * Ejecuta el Stored Procedure [WEB].[SP_AUDITORIA_VALIDACION_BALANCE_EEFF]
     * y retorna los 3 conjuntos de resultados: resumen, diagnosticos y cuentas.
     */
    private function vbe_ejecutar_auditoria(
        string $empresaId,
        string $anio,
        int $mesIni,
        int $mesFin,
        int $nivel,
        int $soloInconsistencias
    ): array {
        $pdo = DB::connection('sqlsrv')->getPdo();
        $stmt = $pdo->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[SP_AUDITORIA_VALIDACION_BALANCE_EEFF]
                @COD_EMPRESA = ?,
                @COD_ANIO = ?,
                @MES_INI = ?,
                @MES_FIN = ?,
                @NIVEL = ?,
                @SOLO_INCONSISTENCIAS = ?'
        );

        $stmt->bindValue(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(2, $anio, PDO::PARAM_STR);
        $stmt->bindValue(3, $mesIni, PDO::PARAM_INT);
        $stmt->bindValue(4, $mesFin, PDO::PARAM_INT);
        $stmt->bindValue(5, $nivel, PDO::PARAM_INT);
        $stmt->bindValue(6, $soloInconsistencias, PDO::PARAM_INT);
        $stmt->execute();

        // Result Set 1: Resumen Ejecutivo
        $resumen = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$resumen) {
            $resumen = null;
        }

        // Result Set 2: Diagnósticos / Incidencias Detectadas
        $diagnosticos = [];
        if ($stmt->nextRowset()) {
            $diagnosticos = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        // Result Set 3: Balance de Comprobación y Hoja de Trabajo
        $cuentas = [];
        if ($stmt->nextRowset()) {
            $cuentas = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $stmt->closeCursor();

        return [
            'resumen'      => $resumen,
            'diagnosticos' => $diagnosticos,
            'cuentas'      => $cuentas,
        ];
    }

    /**
     * Obtiene la cabecera y los movimientos contables de un asiento (aislado por empresa).
     */
    private function vbe_detalle_asiento(string $codAsiento, string $empresaId): array
    {
        $asiento = DB::table('WEB.asientos')
            ->where('COD_ASIENTO', '=', $codAsiento)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$asiento) {
            return [
                'asiento'     => null,
                'movimientos' => collect(),
            ];
        }

        $movimientos = DB::table('WEB.asientomovimientos as M')
            ->leftJoin('WEB.cuentacontables as CTA', function ($join) use ($asiento) {
                $join->on('CTA.nro_cuenta', '=', 'M.TXT_CUENTA_CONTABLE')
                     ->where('CTA.empresa_id', '=', $asiento->COD_EMPR)
                     ->where('CTA.activo', '=', 1);
            })
            ->select(
                'M.NRO_LINEA',
                'M.TXT_CUENTA_CONTABLE',
                DB::raw("COALESCE(CTA.nombre, M.TXT_GLOSA, '') as NOMBRE_CUENTA"),
                'M.TXT_GLOSA',
                'M.CAN_DEBE_MN',
                'M.CAN_HABER_MN',
                'M.CAN_DEBE_ME',
                'M.CAN_HABER_ME',
                'M.COD_ESTADO'
            )
            ->where('M.COD_ASIENTO', '=', $codAsiento)
            ->orderBy('M.NRO_LINEA', 'asc')
            ->get();

        return [
            'asiento'     => $asiento,
            'movimientos' => $movimientos,
        ];
    }
}
