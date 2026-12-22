<?php

namespace App\Traits;

use App\Models\Periodo;
use Illuminate\Support\Facades\DB;
use PDO;

trait ReporteContabilidadOperativoTraits
{
    public function rco_combo_reporte(): array
    {
        return [
            '0' => 'VALIDACION DE COMPRAS',
            '1' => 'VALIDACION DE RxH',
            '2' => 'VALIDACIÓN REV. IGV',
            '3' => 'VALIDACIÓN DE VENTAS',
            '4' => 'VALIDACIÓN BC VS ASIENTOS',
            '5' => 'VALIDACIONES CONSOLIDADAS - EGyP',
        ];
    }

    public function rco_combo_periodo($anio, string $empresaId, string $titulo = 'Seleccione periodo'): array
    {
        $array = Periodo::where('COD_ESTADO', '=', 1)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_MES', 'DESC')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return ['' => $titulo] + $array;
    }

    public function rco_obtener_datos(string $periodoIni, string $periodoFin, string $reporteId): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[REPORTES_CONTABILIDAD_ASIENTOS_OPERATIVO]
                @COD_PERIODO = ?,
                @COD_PERIODO_FIN = ?,
                @IND_REPORTE = ?'
        );
        $stmt->bindParam(1, $periodoIni, PDO::PARAM_STR);
        $stmt->bindParam(2, $periodoFin, PDO::PARAM_STR);
        $stmt->bindParam(3, $reporteId, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if ($reporteId === '0' && !empty($rows)) {
            $rows = $this->rco_enriquecer_usuario_aprobacion($rows);
        }

        return $rows;
    }

    private function rco_enriquecer_usuario_aprobacion(array $lista): array
    {
        $userMap = [];
        foreach (DB::table('users')->get(['id', 'name', 'nombre']) as $u) {
            $full = trim((string) ($u->nombre ?: $u->name));
            if (!empty($u->name)) {
                $userMap[trim($u->name)] = $full;
            }
            if (!empty($u->id)) {
                $userMap[trim($u->id)] = $full;
            }
        }
        foreach (DB::table('SGD.USUARIO')->get(['COD_USUARIO', 'NOM_USUARIO', 'NOM_TRABAJADOR']) as $u) {
            $full = trim((string) ($u->NOM_TRABAJADOR ?: $u->NOM_USUARIO));
            if (!empty($u->COD_USUARIO) && !isset($userMap[trim($u->COD_USUARIO)])) {
                $userMap[trim($u->COD_USUARIO)] = $full;
            }
            if (!empty($u->NOM_USUARIO) && !isset($userMap[trim($u->NOM_USUARIO)])) {
                $userMap[trim($u->NOM_USUARIO)] = $full;
            }
        }

        foreach ($lista as &$item) {
            foreach (['USUARIO_APRUEBA', 'COD_USUARIO_APRUEBA', 'USUARIO_CREA'] as $col) {
                if (isset($item[$col]) && isset($userMap[trim((string) $item[$col])])) {
                    $item[$col] = $userMap[trim((string) $item[$col])];
                }
            }
        }

        return $lista;
    }

    public function rco_columnas_dinamicas(array $lista): array
    {
        if (empty($lista)) {
            return [];
        }
        $cols = [];
        $first = $lista[0];
        foreach (array_keys($first) as $key) {
            $upper = strtoupper($key);
            $esNum = preg_match('/(TOTAL|MONTO|IMPORTE|SUBTOTAL|IGV|DEBE|HABER|SALDO|DIFERENCIA|BASE|CAN_|PRECIO)/i', $key) === 1;
            $cols[] = [str_replace('_', ' ', $upper), $key, $esNum ? 'n' : 's'];
        }
        return $cols;
    }
}
