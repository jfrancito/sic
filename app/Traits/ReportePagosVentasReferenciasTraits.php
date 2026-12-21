<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

trait ReportePagosVentasReferenciasTraits
{
    public function rpvr_obtener_datos(string $fechaIni, string $fechaFin, string $empresaId): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[REPORTE_PAGOS_VENTAS_REFERENCIAS]
                @COD_EMPR = ?,
                @FECHA_INI = ?,
                @FECHA_FIN = ?'
        );
        $stmt->bindParam(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaIni, PDO::PARAM_STR);
        $stmt->bindParam(3, $fechaFin, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function rpvr_columnas_excel(): array
    {
        return [
            ['FECHA COBRO', 'FEC_COBRO', 's'],
            ['NRO OPERACION COBRO', 'NRO_OPERACION_COBRO', 's'],
            ['CUENTA COBRO', 'CUENTA_COBRO', 's'],
            ['IMPORTE COBRO', 'IMPORTE_COBRO', 'n'],
            ['TIPO DOCUMENTO COBRO', 'TIPO_DOCUMENTO_COBRO', 's'],
            ['DOCUMENTO COBRO', 'DOCUMENTO_COBRO', 's'],
            ['CODIGO DIV', 'COD_DIV', 's'],
            ['CLIENTE DIV', 'CLIENTE_DIV', 's'],
            ['FECHA DIV', 'FECHA_DIV', 's'],
            ['DOC DIV', 'DOC_DIV', 's'],
            ['TOTAL DIV', 'TOTAL_DIV', 'n'],
            ['CODIGO FACTURA', 'COD_FACT', 's'],
            ['CLIENTE FACTURA', 'CLIENTE_FACT', 's'],
            ['CLIENTE ALTERNO FACTURA', 'CLIENTE_ALTERNOFACT', 's'],
            ['TIPO FACTURA', 'TIPO_FACT', 's'],
            ['DOCUMENTO FACTURA', 'DOCUMENTO_FACT', 's'],
            ['FECHA FACTURA', 'FECHA_FACT', 's'],
            ['TOTAL FACTURA', 'TOTAL_FACT', 'n'],
            ['IMPORTE AMORTIZADO', 'IMPORTE_AMORTIZADO', 'n'],
            ['DETALLE AMORTIZACION', 'DETALLE_AMORTIZACION', 's'],
            ['FECHA COMPENSACION', 'FECHA_COMPENSACION', 's'],
            ['COMPENSACION', 'COMPENSACION', 's'],
        ];
    }
}
