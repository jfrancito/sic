<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Consultas, SPs y lógica de depuración para Validación de Liquidaciones de Compra.
 */
trait ValidacionLiquidacionTraits
{
    /**
     * Ejecuta [WEB].[VALIDAR_LIQUIDACIONES_ASIENTOS_DETALLE] y calcula los 5 KPIs exactos.
     */
    public function vl_validar_liquidaciones(string $fechaInicio, string $fechaFin, string $empresaId, string $tipoLiq = 'TODOS', string $estadoVal = 'INCONSISTENCIAS'): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[VALIDAR_LIQUIDACIONES_ASIENTOS_DETALLE]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @TIPO_LIQUIDACION = ?,
                @ESTADO_VALIDACION = ?'
        );

        $stmt->bindValue(1, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindValue(2, $fechaFin, PDO::PARAM_STR);
        $stmt->bindValue(3, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(4, $tipoLiq, PDO::PARAM_STR);
        $stmt->bindValue(5, $estadoVal, PDO::PARAM_STR);
        $stmt->execute();

        $lista = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $kpi = [
            'total_liquidaciones'  => count($lista),
            'total_anticipos'      => 0,
            'total_deducciones'    => 0,
            'total_estandar'       => 0,
            'total_correctos'      => 0,
            'total_falta_asientos' => 0,
            'total_falta_diario'   => 0,
            'total_sin_asientos'   => 0,
            'total_duplicados'     => 0,
            'total_descuadrados'   => 0,
        ];

        foreach ($lista as $idx => &$row) {
            $row['_idx'] = $idx + 1;

            $tipo = strtoupper(trim((string) ($row['TIPO_LIQUIDACION'] ?? '')));
            if ($tipo === 'ANTICIPO') {
                $kpi['total_anticipos']++;
            } elseif ($tipo === 'DEDUCCION') {
                $kpi['total_deducciones']++;
            } else {
                $kpi['total_estandar']++;
            }

            $estado = strtoupper(trim((string) ($row['ESTADO_VALIDACION'] ?? '')));
            switch ($estado) {
                case 'CORRECTO':
                    $kpi['total_correctos']++;
                    break;
                case 'DUPLICADO':
                    $kpi['total_duplicados']++;
                    break;
                case 'DESCUADRADO':
                    $kpi['total_descuadrados']++;
                    break;
                case 'FALTA_DIARIO':
                    $kpi['total_falta_asientos']++;
                    $kpi['total_falta_diario']++;
                    break;
                case 'SIN_ASIENTOS':
                    $kpi['total_falta_asientos']++;
                    $kpi['total_sin_asientos']++;
                    break;
                default:
                    $kpi['total_falta_asientos']++;
                    break;
            }
        }
        unset($row);

        return [
            'lista' => $lista,
            'kpi'   => $kpi,
        ];
    }

    /**
     * Obtiene el documento de liquidación, sus asientos vinculados (activos e inactivos) y sus movimientos.
     */
    public function vl_detalle_asientos_liquidacion(string $codDocumentoCtble, string $empresaId): array
    {
        $documento = DB::table('CMP.DOCUMENTO_CTBLE as LIQ')
            ->leftJoin('STD.EMPRESA as CLI', 'CLI.COD_EMPR', '=', 'LIQ.COD_EMPR_EMISOR')
            ->leftJoin('ALM.CENTRO as CEN', 'CEN.COD_CENTRO', '=', 'LIQ.COD_CENTRO')
            ->where('LIQ.COD_DOCUMENTO_CTBLE', '=', $codDocumentoCtble)
            ->where('LIQ.COD_EMPR', '=', $empresaId)
            ->select(
                'LIQ.COD_DOCUMENTO_CTBLE',
                'LIQ.NRO_SERIE',
                'LIQ.NRO_DOC',
                'LIQ.FEC_EMISION',
                'LIQ.COD_EMPR_EMISOR',
                'LIQ.TXT_EMPR_EMISOR',
                'CLI.NRO_DOCUMENTO as NRO_RUC_EMISOR',
                'LIQ.CAN_TOTAL',
                'LIQ.CAN_ANTICIPO',
                'LIQ.IND_ANTICIPO',
                'LIQ.TXT_CATEGORIA_MONEDA',
                'LIQ.CAN_TIPO_CAMBIO',
                'CEN.NOM_CENTRO'
            )
            ->first();

        if (!$documento) {
            return ['documento' => null, 'asientos' => []];
        }

        $nroSerie  = trim((string) $documento->NRO_SERIE);
        $nroDoc    = trim((string) $documento->NRO_DOC);
        $codEmisor = trim((string) $documento->COD_EMPR_EMISOR);

        $asientosRaw = DB::table('WEB.asientos as AST')
            ->where('AST.COD_EMPR', '=', $empresaId)
            ->where(function ($q) use ($documento, $nroSerie, $nroDoc, $codEmisor) {
                $q->where('AST.TXT_REFERENCIA', '=', $documento->COD_DOCUMENTO_CTBLE)
                    ->orWhere(function ($q2) use ($nroSerie, $nroDoc, $codEmisor) {
                        $q2->where('AST.NRO_SERIE', '=', $nroSerie)
                            ->where('AST.COD_EMPR_CLI', '=', $codEmisor)
                            ->where(function ($q3) use ($nroDoc) {
                                $q3->where('AST.NRO_DOC', '=', $nroDoc)
                                    ->orWhereRaw('TRY_CAST(RTRIM(LTRIM(AST.NRO_DOC)) AS BIGINT) = TRY_CAST(RTRIM(LTRIM(?)) AS BIGINT)', [$nroDoc]);
                            });
                    });
            })
            ->orderBy('AST.COD_ESTADO', 'desc')
            ->orderBy('AST.COD_CATEGORIA_TIPO_ASIENTO', 'asc')
            ->orderBy('AST.COD_ASIENTO', 'desc')
            ->get();

        $asientos = [];
        foreach ($asientosRaw as $ast) {
            $movs = DB::table('WEB.asientomovimientos as MOV')
                ->leftJoin('WEB.cuentacontables as CTA', 'CTA.id', '=', 'MOV.COD_CUENTA_CONTABLE')
                ->where('MOV.COD_ASIENTO', '=', $ast->COD_ASIENTO)
                ->where('MOV.COD_EMPR', '=', $empresaId)
                ->orderBy('MOV.NRO_LINEA', 'asc')
                ->select(
                    'MOV.NRO_LINEA',
                    'MOV.TXT_CUENTA_CONTABLE',
                    'CTA.nombre as NOM_CUENTA',
                    'MOV.TXT_GLOSA',
                    'MOV.CAN_DEBE_MN',
                    'MOV.CAN_HABER_MN',
                    'MOV.CAN_DEBE_ME',
                    'MOV.CAN_HABER_ME',
                    'MOV.COD_ESTADO'
                )
                ->get();

            $asientos[] = [
                'cabecera'    => $ast,
                'movimientos' => $movs,
            ];
        }

        return [
            'documento' => $documento,
            'asientos'  => $asientos,
        ];
    }

    /**
     * Ejecuta [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO] (individual o masivo, generar o regenerar).
     */
    public function vl_ejecutar_generar_asientos(string $fechaInicio, string $fechaFin, string $empresaId, string $usuario, int $regenerar = 0, ?string $codDocumentoCtble = null): array
    {
        $pdo = DB::connection('sqlsrv')->getPdo();

        if ($codDocumentoCtble !== null) {
            $stmt = $pdo->prepare(
                'SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
                    @FEC_INICIO = ?,
                    @FEC_FIN = ?,
                    @COD_EMPR = ?,
                    @COD_USUARIO = ?,
                    @REGENERAR = ?,
                    @COD_DOCUMENTO_CTBLE = ?'
            );
            $stmt->bindValue(1, $fechaInicio, PDO::PARAM_STR);
            $stmt->bindValue(2, $fechaFin, PDO::PARAM_STR);
            $stmt->bindValue(3, $empresaId, PDO::PARAM_STR);
            $stmt->bindValue(4, $usuario, PDO::PARAM_STR);
            $stmt->bindValue(5, $regenerar, PDO::PARAM_INT);
            $stmt->bindValue(6, $codDocumentoCtble, PDO::PARAM_STR);
        } else {
            $stmt = $pdo->prepare(
                'SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
                    @FEC_INICIO = ?,
                    @FEC_FIN = ?,
                    @COD_EMPR = ?,
                    @COD_USUARIO = ?,
                    @REGENERAR = ?'
            );
            $stmt->bindValue(1, $fechaInicio, PDO::PARAM_STR);
            $stmt->bindValue(2, $fechaFin, PDO::PARAM_STR);
            $stmt->bindValue(3, $empresaId, PDO::PARAM_STR);
            $stmt->bindValue(4, $usuario, PDO::PARAM_STR);
            $stmt->bindValue(5, $regenerar, PDO::PARAM_INT);
        }

        $stmt->execute();
        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: [
            'status'                 => 'SUCCESS',
            'total_procesados'       => 0,
            'total_anticipos'        => 0,
            'total_deducciones'      => 0,
            'total_estandar'         => 0,
            'total_asientos_creados' => 0,
            'mensaje'                => 'Proceso finalizado.',
        ];
    }

    /**
     * Inactiva los asientos excedentes duplicados de una liquidación, conservando el más reciente por tipo.
     */
    public function vl_inactivar_duplicados_interno(string $codDocumentoCtble, string $empresaId, string $usuario): int
    {
        $documento = DB::table('CMP.DOCUMENTO_CTBLE')
            ->where('COD_DOCUMENTO_CTBLE', '=', $codDocumentoCtble)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$documento) {
            return 0;
        }

        $nroSerie  = trim((string) $documento->NRO_SERIE);
        $nroDoc    = trim((string) $documento->NRO_DOC);
        $codEmisor = trim((string) $documento->COD_EMPR_EMISOR);

        $asientosActivos = DB::table('WEB.asientos')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->where(function ($q) use ($documento, $nroSerie, $nroDoc, $codEmisor) {
                $q->where('TXT_REFERENCIA', '=', $documento->COD_DOCUMENTO_CTBLE)
                    ->orWhere(function ($q2) use ($nroSerie, $nroDoc, $codEmisor) {
                        $q2->where('NRO_SERIE', '=', $nroSerie)
                            ->where('COD_EMPR_CLI', '=', $codEmisor)
                            ->where(function ($q3) use ($nroDoc) {
                                $q3->where('NRO_DOC', '=', $nroDoc)
                                    ->orWhereRaw('TRY_CAST(RTRIM(LTRIM(NRO_DOC)) AS BIGINT) = TRY_CAST(RTRIM(LTRIM(?)) AS BIGINT)', [$nroDoc]);
                            });
                    });
            })
            ->orderBy('COD_ASIENTO', 'desc')
            ->get();

        $compras = [];
        $diario  = [];
        foreach ($asientosActivos as $ast) {
            $tipo = trim((string) $ast->COD_CATEGORIA_TIPO_ASIENTO);
            if ($tipo === 'TAS0000000000004') {
                $compras[] = trim((string) $ast->COD_ASIENTO);
            } elseif ($tipo === 'TAS0000000000007') {
                $diario[] = trim((string) $ast->COD_ASIENTO);
            }
        }

        $aInactivar = array_merge(
            count($compras) > 1 ? array_slice($compras, 1) : [],
            count($diario) > 1 ? array_slice($diario, 1) : []
        );

        if (empty($aInactivar)) {
            return 0;
        }

        $ahora = Carbon::now()->format('Ymd H:i:s');

        DB::table('WEB.asientos')
            ->where('COD_EMPR', '=', $empresaId)
            ->whereIn('COD_ASIENTO', $aInactivar)
            ->update([
                'COD_ESTADO'            => 0,
                'COD_USUARIO_MODIF_AUD' => $usuario,
                'FEC_USUARIO_MODIF_AUD' => $ahora,
            ]);

        DB::table('WEB.asientomovimientos')
            ->where('COD_EMPR', '=', $empresaId)
            ->whereIn('COD_ASIENTO', $aInactivar)
            ->update([
                'COD_ESTADO'            => 0,
                'COD_USUARIO_MODIF_AUD' => $usuario,
                'FEC_USUARIO_MODIF_AUD' => $ahora,
            ]);

        return count($aInactivar);
    }
}
