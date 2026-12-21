<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

trait CompensacionCuentaTraits
{
    public function cc_combo_tipo_compensacion(): array
    {
        return [
            'TODOS'              => '🔍 Todos los Tipos de Compensación',
            'ANTICIPO_CLIENTE'   => '🛒 Anticipos Clientes vs Venta (DIV/Comprobante)',
            'VALE_RENDICION'     => '💼 Rendición Vales de Caja vs Liquidación Gastos',
            'NCI_VENTA'          => '📄 Notas de Crédito Internas (NCI) vs Ventas',
            'PLANILLA_PERSONAL'  => '👥 Planilla Trabajadores vs Préstamos/Descuentos',
            'ANTICIPO_PROVEEDOR' => '🚚 Anticipos Proveedor vs Comprobantes Compra',
            'NC_PROVEEDOR'       => '📋 Notas de Crédito Proveedor vs Facturas',
            'REGULARIZACION'     => '⚙️ Regularizaciones y Otros Cruces',
        ];
    }

    public function cc_combo_estado_asiento(): array
    {
        return [
            'TODOS'     => '📋 Todos (Pendientes, Generados y Observados)',
            'PENDIENTE' => '🔴 Solo Pendientes de Generar Asiento',
            'OBSERVADO' => '⚠️ Solo Observados (Doc. Interno sin Asiento)',
            'GENERADO'  => '🟢 Solo Asientos WEB Generados',
        ];
    }

    public function cc_listar_operativas(string $empresaId, string $fecIni, string $fecFin): array
    {
        $pdo = DB::connection('sqlsrv')->getPdo();
        $opts = defined('PDO::SQLSRV_ATTR_QUERY_TIMEOUT') ? [PDO::SQLSRV_ATTR_QUERY_TIMEOUT => 300] : [];
        $stmt = $pdo->prepare('SET NOCOUNT ON; EXEC WEB_COMPENSASIONES_CUENTA ?, ?, ?', $opts);
        $stmt->bindValue(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(2, $fecIni, PDO::PARAM_STR);
        $stmt->bindValue(3, $fecFin, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function cc_listar_contables(
        string $empresaId,
        string $fecIni,
        string $fecFin,
        string $tipoCompensacion,
        string $estadoAsiento,
        string $tipoListado = 'DETALLE'
    ): array {
        $pdo = DB::connection('sqlsrv')->getPdo();
        $opts = defined('PDO::SQLSRV_ATTR_QUERY_TIMEOUT') ? [PDO::SQLSRV_ATTR_QUERY_TIMEOUT => 300] : [];
        $stmt = $pdo->prepare("
            SET NOCOUNT ON;
            SET ARITHABORT ON;
            EXEC [WEB].[VALIDAR_COMPENSACIONES_ASIENTOS_DETALLE]
                @COD_EMPR = ?,
                @FEC_INI = ?,
                @FEC_FIN = ?,
                @TIPO_COMPENSACION = ?,
                @ESTADO_ASIENTO = ?,
                @TIPO_LISTADO = ?
        ", $opts);
        $stmt->bindValue(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(2, $fecIni, PDO::PARAM_STR);
        $stmt->bindValue(3, $fecFin, PDO::PARAM_STR);
        $stmt->bindValue(4, $tipoCompensacion, PDO::PARAM_STR);
        $stmt->bindValue(5, $estadoAsiento, PDO::PARAM_STR);
        $stmt->bindValue(6, $tipoListado, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function cc_calcular_resumen(array $detalle): array
    {
        $res = [
            'TOTAL_COMPENSACIONES' => count($detalle),
            'TOTAL_GENERADOS'      => 0,
            'TOTAL_PENDIENTES'     => 0,
            'TOTAL_OBSERVADOS'     => 0,
            'MONTO_TOTAL_MN'       => 0.0,
            'MONTO_GENERADO_MN'    => 0.0,
            'MONTO_PENDIENTE_MN'   => 0.0,
            'MONTO_OBSERVADO_MN'   => 0.0,
        ];

        foreach ($detalle as $row) {
            $monto = (float) ($row['TOTAL_COMPENSADO_MN'] ?? 0);
            $estado = (string) ($row['ESTADO_ASIENTO_WEB'] ?? '');
            $res['MONTO_TOTAL_MN'] += $monto;
            if ($estado === 'GENERADO') {
                $res['TOTAL_GENERADOS']++;
                $res['MONTO_GENERADO_MN'] += $monto;
            } elseif ($estado === 'OBSERVADO') {
                $res['TOTAL_OBSERVADOS']++;
                $res['MONTO_OBSERVADO_MN'] += $monto;
            } else {
                $res['TOTAL_PENDIENTES']++;
                $res['MONTO_PENDIENTE_MN'] += $monto;
            }
        }

        return $res;
    }

    public function cc_columnas_contables_excel(): array
    {
        return [
            ['N°', '__index__', 'i'],
            ['FECHA', 'FEC_ASIENTO', 's'],
            ['N° ASIENTO ORIGEN', 'NRO_ASIENTO_ORIGEN', 's'],
            ['TIPO COMPENSACIÓN', 'TXT_TIPO_COMPENSACION', 's'],
            ['RUC / DNI TERCERO', 'RUC_DNI_TERCERO', 's'],
            ['RAZÓN SOCIAL TERCERO', 'NOM_TERCERO', 's'],
            ['DOC DEBE (CARGO)', 'DOC_DEBE_TIPO', 's'],
            ['N° DOC DEBE', 'DOC_DEBE_NUMERO', 's'],
            ['DOC HABER (ABONO)', 'DOC_HABER_TIPO', 's'],
            ['N° DOC HABER', 'DOC_HABER_NUMERO', 's'],
            ['MONEDA', 'TXT_MONEDA', 's'],
            ['MONTO COMPENSADO S/', 'TOTAL_COMPENSADO_MN', 'n'],
            ['ESTADO ASIENTO WEB', 'ESTADO_ASIENTO_WEB', 's'],
            ['N° ASIENTO WEB', 'NRO_ASIENTO_WEB', 's'],
            ['CÓDIGO ASIENTO WEB', 'COD_ASIENTO_WEB', 's'],
            ['GLOSA', 'TXT_GLOSA_ORIGEN', 's'],
        ];
    }

    public function cc_columnas_dinamicas(array $lista): array
    {
        if (empty($lista)) {
            return [];
        }
        $cols = [];
        foreach (array_keys($lista[0]) as $key) {
            $esNum = preg_match('/(TOTAL|MONTO|IMPORTE|DEBE|HABER|SALDO|CAN_)/i', $key) === 1;
            $cols[] = [str_replace('_', ' ', strtoupper($key)), $key, $esNum ? 'n' : 's'];
        }
        return $cols;
    }
}
