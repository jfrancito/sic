<?php

namespace App\Traits;

use App\Models\ConPeriodo;
use Illuminate\Support\Facades\DB;
use PDO;

trait ReporteContableTraits
{
    private function rc_array_anio_cuentas_contable(string $empresaId): array
    {
        return DB::table('WEB.cuentacontables')
            ->where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->select('anio')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->pluck('anio', 'anio')
            ->toArray();
    }

    private function rc_combo_periodo_xanio_xempresa($anio, string $empresaId): array
    {
        $lista = DB::table('CON.PERIODO')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return ['' => 'SELECCIONE OPCION'] + $lista;
    }

    private function rc_obtener_rango_periodos($anio, string $empresaId, string $periodoInicioId, string $periodoFinId): array
    {
        $pIni = ConPeriodo::where('COD_PERIODO', '=', $periodoInicioId)->first();
        $pFin = ConPeriodo::where('COD_PERIODO', '=', $periodoFinId)->first();
        if (!$pIni || !$pFin) {
            return ['periodos' => [], 'codigos' => [], 'cadena_comillas' => '', 'cadena_simple' => '', 'p_ini' => null, 'p_fin' => null];
        }

        $listaPeriodos = ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_MES', '>=', $pIni->COD_MES)
            ->where('COD_MES', '<=', $pFin->COD_MES)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $codigos = $listaPeriodos->pluck('COD_PERIODO')->toArray();
        $cadenaComillas = implode(',', array_map(fn($c) => "'" . $c . "'", $codigos));
        $cadenaSimple   = implode(',', $codigos);

        return [
            'periodos'        => $listaPeriodos,
            'codigos'         => $codigos,
            'cadena_comillas' => $cadenaComillas,
            'cadena_simple'   => $cadenaSimple,
            'p_ini'           => $pIni,
            'p_fin'           => $pFin,
        ];
    }

    private function rc_generar_balance_general($codAnio, string $codEmpresa, $codPeriodoIni, $codPeriodoFin, string $envio, $nivel): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA
                @COD_ANIO = ?,
                @COD_EMPRESA = ?,
                @COD_PERIODO_INI = ?,
                @COD_PERIODO_FIN = ?,
                @ENVIO = ?'
        );
        $anioStr = (string) $codAnio;
        $iniStr  = (string) $codPeriodoIni;
        $finStr  = (string) $codPeriodoFin;
        $stmt->bindParam(1, $anioStr, PDO::PARAM_STR);
        $stmt->bindParam(2, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $iniStr, PDO::PARAM_STR);
        $stmt->bindParam(4, $finStr, PDO::PARAM_STR);
        $stmt->bindParam(5, $envio, PDO::PARAM_STR);
        $stmt->execute();

        $data = [];
        do {
            if ($stmt->columnCount() > 0) {
                $res = $stmt->fetchAll(PDO::FETCH_BOTH);
                if ($res) {
                    $data = $res;
                    break;
                }
            }
        } while ($stmt->nextRowset());

        if ($envio === 'F') {
            return $data;
        }

        if ((string) $nivel !== '1') {
            $nivelInt = (int) $nivel;
            $filtrados = [];
            foreach ($data as $row) {
                $orden = isset($row[14]) ? (int) $row[14] : $nivelInt;
                if (strlen(trim((string) ($row[0] ?? ''))) === $nivelInt && ($nivelInt === 6 || $orden === $nivelInt)) {
                    $filtrados[] = $row;
                }
            }
            return $filtrados;
        }

        return $data;
    }

    private function rc_generar_estado_situacion_financiera(string $codEmpresa, string $periodos, string $indicador): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.GENERAR_ESTADO_FINANCIERO_AUXILIAR
                @CADENA_PERIODO = ?,
                @COD_EMPRESA = ?,
                @TIPO_REPORTE = ?'
        );
        $stmt->bindParam(1, $periodos, PDO::PARAM_STR);
        $stmt->bindParam(2, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $indicador, PDO::PARAM_STR);
        $stmt->execute();

        $rows = [];
        do {
            if ($stmt->columnCount() > 0) {
                $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($res) {
                    $rows = $res;
                    break;
                }
            }
        } while ($stmt->nextRowset());

        return $rows;
    }

    private function rc_generar_estado_resultado(string $codEmpresa, string $periodos, string $clase, string $indicador): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.ESTADO_DE_RESULTADOS
                @CADENA_PERIODO = ?,
                @COD_EMPRESA = ?,
                @CLASE_REPORTE = ?,
                @TIPO_REPORTE = ?'
        );
        $stmt->bindParam(1, $periodos, PDO::PARAM_STR);
        $stmt->bindParam(2, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $clase, PDO::PARAM_STR);
        $stmt->bindParam(4, $indicador, PDO::PARAM_STR);
        $stmt->execute();

        $rows = [];
        do {
            if ($stmt->columnCount() > 0) {
                $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($res) {
                    $rows = $res;
                    break;
                }
            }
        } while ($stmt->nextRowset());

        return $rows;
    }
}
