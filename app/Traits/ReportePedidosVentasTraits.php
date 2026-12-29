<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Lógica de datos exclusiva para "Reporte Pedidos - Ventas".
 */
trait ReportePedidosVentasTraits
{
    /**
     * Retorna el combo de empresas activas del sistema ['' => 'TODAS LAS EMPRESAS', COD_EMPR => NOM_EMPR].
     */
    private function rpv_combo_empresas(): array
    {
        $empresas = DB::connection('sqlsrv')
            ->table('STD.EMPRESA')
            ->where('COD_ESTADO', '=', 1)
            ->where('IND_SISTEMA', '=', 1)
            ->orderBy('NOM_EMPR', 'asc')
            ->pluck('NOM_EMPR', 'COD_EMPR')
            ->toArray();

        return ['' => 'TODAS LAS EMPRESAS'] + $empresas;
    }

    /**
     * Ejecuta el Stored Procedure [WEB].[PEDIDOS_VENTAS] con parámetros nombrados.
     */
    private function rpv_consultar_pedidos_ventas(string $codEmpr, string $fechaInicio, string $fechaFin): array
    {
        $pdo  = DB::connection('sqlsrv')->getPdo();
        $stmt = $pdo->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[PEDIDOS_VENTAS]
                @COD_EMPR = ?,
                @FECHA_INICIO = ?,
                @FECHA_FIN = ?'
        );
        $stmt->bindValue(1, $codEmpr, PDO::PARAM_STR);
        $stmt->bindValue(2, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindValue(3, $fechaFin, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();

        return $rows;
    }
}
