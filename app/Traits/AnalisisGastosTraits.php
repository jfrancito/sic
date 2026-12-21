<?php

namespace App\Traits;

use App\Models\Periodo;
use App\Models\PlanContable;
use Illuminate\Support\Facades\DB;
use PDO;

trait AnalisisGastosTraits
{
    public function ag_combo_periodo($anio, string $empresaId, string $titulo = 'Seleccione periodo'): array
    {
        $array = Periodo::where('COD_ESTADO', '=', 1)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_MES', 'DESC')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return ['' => $titulo] + $array;
    }

    public function ag_array_nivel_cuentas(string $empresaId): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->orderBy('nivel', 'asc')
            ->groupBy('nivel')
            ->pluck('nivel', 'nivel')
            ->toArray();
    }

    public function ag_obtener_analisis_gastos(
        string $periodoIni,
        string $periodoFin,
        string $cuentaIni,
        string $cuentaFin,
        string $anio,
        string $empresaId
    ): array {
        $indReporte = '6';
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[REPORTES_CONTABILIDAD_ASIENTOS_OPERATIVO]
                @COD_PERIODO = ?,
                @COD_PERIODO_FIN = ?,
                @IND_REPORTE = ?,
                @COD_CUENTA_INI = ?,
                @COD_CUENTA_FIN = ?,
                @COD_ANIO = ?,
                @COD_EMPRESA = ?'
        );
        $stmt->bindParam(1, $periodoIni, PDO::PARAM_STR);
        $stmt->bindParam(2, $periodoFin, PDO::PARAM_STR);
        $stmt->bindParam(3, $indReporte, PDO::PARAM_STR);
        $stmt->bindParam(4, $cuentaIni, PDO::PARAM_STR);
        $stmt->bindParam(5, $cuentaFin, PDO::PARAM_STR);
        $stmt->bindParam(6, $anio, PDO::PARAM_STR);
        $stmt->bindParam(7, $empresaId, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function ag_columnas_dinamicas(array $lista): array
    {
        if (empty($lista)) {
            return [];
        }
        $headers = array_keys($lista[0]);
        $periodos = count($headers) > 5 ? array_slice($headers, 4, -1) : [];

        $cols = [
            ['CUENTA', 'NRO_CUENTA', 's'],
            ['GLOSA', 'NOM_CUENTA', 's'],
        ];
        foreach ($periodos as $p) {
            $cols[] = [$p, $p, 'n'];
        }
        $cols[] = ['TOTAL', 'TOTAL', 'n'];

        return $cols;
    }
}
