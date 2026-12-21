<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

trait ReporteIntegridadLiquidacionTraits
{
    public function ril_obtener_integridad_liquidacion(string $fechaInicio, string $fechaFin, string $empresaId): array
    {
        $tiposDoc = 'TDO0000000000080,TDO0000000000085,TDO0000000000004,TDO0000000000001';
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.REPORTE_INTEGRIDAD_LIQUIDACION_COMPRA
                @COD_EMPR = ?,
                @FEC_INI = ?,
                @FEC_FIN = ?,
                @COD_TIPO_DOC = ?'
        );
        $stmt->bindParam(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindParam(3, $fechaFin, PDO::PARAM_STR);
        $stmt->bindParam(4, $tiposDoc, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function ril_generar_asientos_masivo(
        string $fechaInicio,
        string $fechaFin,
        string $empresaId,
        string $usuario,
        int $regenerar
    ): array {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @COD_USUARIO = ?,
                @REGENERAR = ?'
        );
        $stmt->bindParam(1, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaFin, PDO::PARAM_STR);
        $stmt->bindParam(3, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(4, $usuario, PDO::PARAM_STR);
        $stmt->bindParam(5, $regenerar, PDO::PARAM_INT);
        $stmt->execute();

        $allResults = [];
        do {
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $allResults[] = $rows;
            }
        } while ($stmt->nextRowset());
        $stmt->closeCursor();

        $final = !empty($allResults) ? end($allResults) : [];

        return !empty($final) ? $final[0] : [
            'status'                 => 'SUCCESS',
            'total_procesados'       => 0,
            'total_asientos_creados' => 0,
            'mensaje'                => 'Proceso ejecutado sin resultados.',
        ];
    }

    public function ril_columnas_excel(): array
    {
        return [
            ['INDICADOR', 'INDIC', 's'],
            ['FECHA DOCUMENTO', 'FEC_DOC', 's'],
            ['TIPO DOCUMENTO', 'TIPO_DOC_FORMAL', 's'],
            ['NOMBRE CENTRO', 'NOM_CENTRO', 's'],
            ['NUMERO SERIE', 'NRO_SERIE_FORMAL', 's'],
            ['NUMERO DOCUMENTO', 'NRO_DOC_FORMAL', 's'],
            ['PROVEEDOR INTERNO', 'TXT_EMPRESA', 's'],
            ['PROVEEDOR FACTURADO', 'EMPR_DOC_FORMAL', 's'],
            ['RUC PROVEEDOR FACTURADO', 'NRO_RUC_FORMAL', 's'],
            ['MEDIO DE PAGO', 'NOM_MEDIO_PAGO', 's'],
            ['FECHA DE OPERACIÓN', 'FEC_OPERACION', 's'],
            ['CAJA / BANCO', 'NOM_CAJA_BANCO', 's'],
            ['SERIE NI', 'TXT_SERIE_NI', 's'],
            ['NUMERO NI', 'TXT_NUMERO_NI', 's'],
            ['CANTIDAD PRODUCTO', 'CAN_PRODUCTO', 'n'],
            ['PRECIO UNIT. IGV', 'CAN_PRECIO_UNIT_IGV', 'n'],
            ['TOTAL IMPORTE', 'CAN_IMPORTE', 'n'],
            ['NOMBRE PRODUCTO', 'TXT_NOMBRE_PRODUCTO', 's'],
            ['GLOSA', 'TXT_GLOSA', 's'],
            ['CÓDIGO DOCUMENTO', 'CODIGO', 's'],
            ['ESTADO DOCUMENTO', 'ESTADO', 's'],
            ['TOTAL DOCUMENTO', 'TOTAL_DOCUMENTO', 'n'],
            ['TOTAL ANTICIPO', 'TOTAL_ANTICIPO_DOC', 'n'],
            ['CÓDIGO ASIENTO', 'COD_ASIENTO', 's'],
            ['TOTAL ASIENTO', 'TOTAL_ASIENTO', 'n'],
            ['PERIODO ASIENTO', 'PERIODO_ASIENTO', 's'],
            ['FECHA ASIENTO', 'FEC_ASIENTO', 's'],
        ];
    }
}
