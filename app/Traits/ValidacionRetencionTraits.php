<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Consultas, SPs y depuración para Validación de Comprobantes de Retención.
 */
trait ValidacionRetencionTraits
{
    /**
     * Ejecuta [WEB].[SP_VALIDAR_RETENCIONES_ASIENTOS_DETALLE] y calcula los 5 KPIs exactos.
     */
    public function vr_validar_retenciones(string $fechaInicio, string $fechaFin, string $empresaId, string $estadoVal = 'INCONSISTENCIAS'): array
    {
        if (strtoupper($estadoVal) === 'DUPLICADOS') {
            $estadoVal = 'DUPLICADO';
        }

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[SP_VALIDAR_RETENCIONES_ASIENTOS_DETALLE]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @ESTADO_VALIDACION = ?'
        );

        $stmt->bindValue(1, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindValue(2, $fechaFin, PDO::PARAM_STR);
        $stmt->bindValue(3, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(4, $estadoVal, PDO::PARAM_STR);
        $stmt->execute();

        $lista = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $kpi = [
            'total_retenciones'       => count($lista),
            'total_monto_retenciones' => 0.0,
            'total_correctos'         => 0,
            'total_sin_asiento'       => 0,
            'total_duplicados'        => 0,
            'total_descuadrados'      => 0,
        ];

        foreach ($lista as $idx => &$row) {
            $row['_idx'] = $idx + 1;
            $kpi['total_monto_retenciones'] += (float) ($row['MONTO_ESPERADO_MN'] ?? 0);

            $estado = strtoupper(trim((string) ($row['ESTADO_VALIDACION'] ?? '')));
            if ($estado === 'CORRECTO') {
                $kpi['total_correctos']++;
            } elseif ($estado === 'SIN_ASIENTO') {
                $kpi['total_sin_asiento']++;
            } elseif ($estado === 'DUPLICADO') {
                $kpi['total_duplicados']++;
            } elseif ($estado === 'DESCUADRADO') {
                $kpi['total_descuadrados']++;
            }
        }
        unset($row);

        return [
            'lista' => $lista,
            'kpi'   => $kpi,
        ];
    }

    /**
     * Obtiene el comprobante de retención, sus asientos de diario vinculados (activos e inactivos) y sus movimientos.
     */
    public function vr_detalle_asientos_retencion(string $codDocumentoCtble, string $empresaId): array
    {
        $documento = DB::table('CMP.DOCUMENTO_CTBLE as DC')
            ->leftJoin('STD.EMPRESA as REC', 'REC.COD_EMPR', '=', 'DC.COD_EMPR_RECEPTOR')
            ->leftJoin('ALM.CENTRO as CEN', 'CEN.COD_CENTRO', '=', 'DC.COD_CENTRO')
            ->where('DC.COD_DOCUMENTO_CTBLE', '=', $codDocumentoCtble)
            ->where('DC.COD_EMPR', '=', $empresaId)
            ->select(
                'DC.COD_DOCUMENTO_CTBLE',
                'DC.NRO_SERIE',
                'DC.NRO_DOC',
                'DC.FEC_EMISION',
                'DC.COD_EMPR_RECEPTOR',
                'DC.TXT_EMPR_RECEPTOR',
                'REC.NRO_DOCUMENTO as NRO_RUC_RECEPTOR',
                'DC.CAN_TOTAL',
                'DC.TXT_CATEGORIA_MONEDA',
                'DC.CAN_TIPO_CAMBIO',
                'CEN.NOM_CENTRO'
            )
            ->first();

        if (!$documento) {
            return ['documento' => null, 'asientos' => []];
        }

        $nroSerie = trim((string) $documento->NRO_SERIE);
        $nroDoc   = trim((string) $documento->NRO_DOC);

        $asientosRaw = DB::table('WEB.asientos as AST')
            ->where('AST.COD_EMPR', '=', $empresaId)
            ->where('AST.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000007')
            ->where(function ($q) use ($documento, $nroSerie, $nroDoc) {
                $q->where('AST.TXT_REFERENCIA', '=', $documento->COD_DOCUMENTO_CTBLE)
                    ->orWhere(function ($q2) use ($nroSerie, $nroDoc) {
                        $q2->where('AST.NRO_SERIE', '=', $nroSerie)
                            ->where(function ($q3) use ($nroDoc) {
                                $q3->where('AST.NRO_DOC', '=', $nroDoc)
                                    ->orWhereRaw('TRY_CAST(RTRIM(LTRIM(AST.NRO_DOC)) AS BIGINT) = TRY_CAST(RTRIM(LTRIM(?)) AS BIGINT)', [$nroDoc]);
                            });
                    });
            })
            ->orderBy('AST.COD_ESTADO', 'desc')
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
     * Ejecuta [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO] individual o masivo.
     */
    public function vr_ejecutar_generar_asientos(string $usuario, int $regenerar = 0, ?string $codDocumento = null, ?string $fechaInicio = null, ?string $fechaFin = null, ?string $empresaId = null): array
    {
        $pdo = DB::connection('sqlsrv')->getPdo();

        if ($codDocumento !== null) {
            $stmt = $pdo->prepare(
                'SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]
                    @COD_DOCUMENTO = ?,
                    @COD_USUARIO = ?,
                    @REGENERAR = ?'
            );
            $stmt->bindValue(1, $codDocumento, PDO::PARAM_STR);
            $stmt->bindValue(2, $usuario, PDO::PARAM_STR);
            $stmt->bindValue(3, $regenerar, PDO::PARAM_INT);
        } else {
            $stmt = $pdo->prepare(
                'SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]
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
            'STATUS'                    => 'SUCCESS',
            'TOTAL_ASIENTOS_GENERADOS'  => 0,
            'TOTAL_MONTO_RETENCION_MN'  => 0,
            'MENSAJE'                   => 'Proceso finalizado.',
        ];
    }

    /**
     * Inactiva los asientos de diario duplicados de una retención, conservando el COD_ASIENTO más reciente.
     */
    public function vr_inactivar_duplicados_interno(string $codDocumentoCtble, string $empresaId, string $usuario): int
    {
        $documento = DB::table('CMP.DOCUMENTO_CTBLE')
            ->where('COD_DOCUMENTO_CTBLE', '=', $codDocumentoCtble)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$documento) {
            return 0;
        }

        $nroSerie = trim((string) $documento->NRO_SERIE);
        $nroDoc   = trim((string) $documento->NRO_DOC);

        $asientosActivos = DB::table('WEB.asientos')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000007')
            ->where(function ($q) use ($documento, $nroSerie, $nroDoc) {
                $q->where('TXT_REFERENCIA', '=', $documento->COD_DOCUMENTO_CTBLE)
                    ->orWhere(function ($q2) use ($nroSerie, $nroDoc) {
                        $q2->where('NRO_SERIE', '=', $nroSerie)
                            ->where(function ($q3) use ($nroDoc) {
                                $q3->where('NRO_DOC', '=', $nroDoc)
                                    ->orWhereRaw('TRY_CAST(RTRIM(LTRIM(NRO_DOC)) AS BIGINT) = TRY_CAST(RTRIM(LTRIM(?)) AS BIGINT)', [$nroDoc]);
                            });
                    });
            })
            ->orderBy('COD_ASIENTO', 'desc')
            ->pluck('COD_ASIENTO')
            ->map(fn ($v) => trim((string) $v))
            ->toArray();

        if (count($asientosActivos) <= 1) {
            return 0;
        }

        $aInactivar = array_slice($asientosActivos, 1);
        $ahora      = Carbon::now()->format('Ymd H:i:s');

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
