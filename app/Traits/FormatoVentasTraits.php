<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Consultas y SP del módulo Formato de Asientos de Ventas.
 */
trait FormatoVentasTraits
{
    /**
     * Ejecuta WEB.LISTAR_FORMATO_ASIENTOS_VENTAS para un rango de fechas, empresa y tipo de emisión.
     */
    public function fv_obtener_tabla_formato_ventas(string $fechaInicio, string $fechaFin, string $empresaId, string $emitida = 'E'): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.LISTAR_FORMATO_ASIENTOS_VENTAS
                @FECHA_INICIO = ?,
                @FECHA_FIN = ?,
                @COD_EMPRESA = ?,
                @EMITIDA = ?'
        );

        $stmt->bindValue(1, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindValue(2, $fechaFin, PDO::PARAM_STR);
        $stmt->bindValue(3, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(4, $emitida, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $idx => &$row) {
            $row['ID_CORRELATIVO'] = $idx + 1;
        }
        unset($row);

        return $rows;
    }
}
