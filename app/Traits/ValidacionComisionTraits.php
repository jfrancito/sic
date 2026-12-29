<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Lógica de datos exclusiva para "Validación de Comisiones Bancarias y Generación de Asientos".
 */
trait ValidacionComisionTraits
{
    /**
     * Retorna el combo de bancos/proveedores con comprobantes de comisión [ruc => "Razon Social (cant)"].
     */
    private function vc_combo_bancos(): array
    {
        $bancos = DB::table('FE_DOCUMENTO')
            ->select('RUC_PROVEEDOR', 'RZ_PROVEEDOR', DB::raw('COUNT(*) as CANT'))
            ->where('OPERACION', '=', 'COMISION')
            ->groupBy('RUC_PROVEEDOR', 'RZ_PROVEEDOR')
            ->orderBy('CANT', 'desc')
            ->get();

        $combo = ['' => '(TODOS LOS BANCOS)'];
        foreach ($bancos as $b) {
            $ruc = trim((string) ($b->RUC_PROVEEDOR ?? ''));
            if ($ruc === '') {
                continue;
            }
            $rz = trim((string) ($b->RZ_PROVEEDOR ?? ''));
            $combo[$ruc] = $rz . ' (' . (int) $b->CANT . ')';
        }

        return $combo;
    }

    /**
     * Ejecuta [WEB].[sp_WEB_VALIDAR_COMISIONES_ASIENTOS_DETALLE] y devuelve KPIs + lista.
     */
    private function vc_validar_comisiones(
        string $empresaId,
        string $fechaInicio,
        string $fechaFin,
        string $rucBanco,
        string $estadoValidacion
    ): array {
        $pdo  = DB::connection('sqlsrv')->getPdo();
        $stmt = $pdo->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[sp_WEB_VALIDAR_COMISIONES_ASIENTOS_DETALLE]
                @empresa = ?,
                @fecha_inicio = ?,
                @fecha_fin = ?,
                @ruc_banco = ?,
                @estado_validacion = ?'
        );
        $stmt->bindValue(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(2, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindValue(3, $fechaFin, PDO::PARAM_STR);
        $stmt->bindValue(4, $rucBanco, PDO::PARAM_STR);
        $stmt->bindValue(5, $estadoValidacion, PDO::PARAM_STR);
        $stmt->execute();

        // Result Set 1: KPIs
        $kpiRaw = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        // Result Set 2: Lista de comprobantes de comisión
        $lista = [];
        if ($stmt->nextRowset()) {
            $lista = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
        $stmt->closeCursor();

        $kpi = [
            'total_comprobantes'        => (int) ($kpiRaw['TOTAL_COMPROBANTES'] ?? 0),
            'total_monto'               => (float) ($kpiRaw['TOTAL_MONTO_COMPROBANTES'] ?? 0),
            'total_con_asiento'         => (int) ($kpiRaw['TOTAL_CON_ASIENTO'] ?? 0),
            'monto_con_asiento'         => (float) ($kpiRaw['MONTO_CON_ASIENTO'] ?? 0),
            'total_sin_asiento_regular' => (int) ($kpiRaw['TOTAL_SIN_ASIENTO_REGULAR'] ?? 0),
            'monto_sin_asiento_regular' => (float) ($kpiRaw['MONTO_SIN_ASIENTO_REGULAR'] ?? 0),
            'total_scotiabank_pura'     => (int) ($kpiRaw['TOTAL_SCOTIABANK_PURA'] ?? 0),
            'monto_scotiabank_pura'     => (float) ($kpiRaw['MONTO_SCOTIABANK_PURA'] ?? 0),
            'total_scotiabank_mixto'    => (int) ($kpiRaw['TOTAL_SCOTIABANK_MIXTO'] ?? 0),
            'monto_scotiabank_mixto'    => (float) ($kpiRaw['MONTO_SCOTIABANK_MIXTO'] ?? 0),
            'total_duplicados'          => (int) ($kpiRaw['TOTAL_DUPLICADOS'] ?? 0),
            'total_descuadrados'        => (int) ($kpiRaw['TOTAL_DESCUADRADOS'] ?? 0),
        ];

        return [
            'kpi'   => $kpi,
            'lista' => $lista,
        ];
    }

    /**
     * Genera el asiento individual de una comisión mediante [WEB].[CREAR_ASIENTO_COMPRAS_FE_DOCUMENTO_COMISION].
     */
    private function vc_generar_asiento_individual(string $idDocumento, string $empresaId, string $codUsuario): array
    {
        $doc = DB::table('FE_DOCUMENTO')
            ->where('ID_DOCUMENTO', '=', $idDocumento)
            ->first();

        if (!$doc) {
            return ['status' => 'ERROR', 'http' => 404, 'message' => 'Documento de comisión no encontrado.'];
        }

        // Verificar que la empresa del documento corresponda a la empresa activa (anti-IDOR)
        $empr = DB::table('STD.EMPRESA')
            ->where('NRO_DOCUMENTO', '=', $doc->ID_CLIENTE)
            ->where('COD_ESTADO', '=', 1)
            ->where('IND_SISTEMA', '=', 1)
            ->first();

        if (!$empr) {
            return ['status' => 'ERROR', 'http' => 404, 'message' => 'Empresa del comprobante no encontrada en STD.EMPRESA.'];
        }

        if (trim((string) $empr->COD_EMPR) !== trim($empresaId)) {
            return ['status' => 'ERROR', 'http' => 403, 'message' => 'El comprobante no pertenece a la empresa activa.'];
        }

        // Validación Scotiabank mixto (FE02 con detalle menor al total)
        if (trim((string) ($doc->RUC_PROVEEDOR ?? '')) === '20100043140' && trim((string) ($doc->SERIE ?? '')) === 'FE02') {
            $totalDetalle = (float) DB::table('FE_DETALLE_DOCUMENTO')
                ->where('ID_DOCUMENTO', '=', $idDocumento)
                ->selectRaw('ISNULL(SUM(ISNULL(VAL_VENTA_ORIG, 0)), 0) as TOTAL_DETALLE')
                ->value('TOTAL_DETALLE');

            if ($totalDetalle < ((float) $doc->TOTAL_VENTA_ORIG - 0.05)) {
                return [
                    'status'   => 'WARNING',
                    'http'     => 200,
                    'es_mixto' => true,
                    'message'  => 'Este documento de Scotiabank tiene desglose mixto (Interés/Comisión). Utilice la opción "Resolver Scotiabank Mixto" para desglosarlo con exactitud.',
                ];
            }
        }

        $anio = date('Y', strtotime((string) $doc->FEC_VENTA));

        $pdo  = DB::connection('sqlsrv')->getPdo();
        $stmt = $pdo->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[CREAR_ASIENTO_COMPRAS_FE_DOCUMENTO_COMISION]
                @anio = ?,
                @empresa = ?,
                @cod_contable = ?,
                @ind_anulado = 0,
                @igv = 0,
                @ind_recalcular = 0,
                @centro_costo = ?,
                @ind_igv = 0,
                @cod_usuario_registra = ?'
        );
        $stmt->bindValue(1, $anio, PDO::PARAM_STR);
        $stmt->bindValue(2, $empr->COD_EMPR, PDO::PARAM_STR);
        $stmt->bindValue(3, $idDocumento, PDO::PARAM_STR);
        $stmt->bindValue(4, '', PDO::PARAM_STR);
        $stmt->bindValue(5, $codUsuario, PDO::PARAM_STR);
        $stmt->execute();

        $ultimoResultado = [];
        do {
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($filas)) {
                $ultimoResultado = $filas;
            }
        } while ($stmt->nextRowset());
        $stmt->closeCursor();

        $resp = trim((string) ($ultimoResultado[0]['RESPUESTA'] ?? ''));

        if ($resp === 'ASIENTO CORRECTO' || strpos($resp, 'AST') === 0) {
            DB::table('FE_DOCUMENTO')
                ->where('ID_DOCUMENTO', '=', $idDocumento)
                ->update([
                    'COD_ESTADO' => 'ETM0000000000008',
                    'TXT_ESTADO' => 'TERMINADA',
                    'fecha_uc'   => Carbon::now()->format('Ymd H:i:s'),
                    'usuario_uc' => $codUsuario,
                ]);

            return [
                'status'      => 'SUCCESS',
                'http'        => 200,
                'message'     => 'Asiento de comisión generado exitosamente.',
                'cod_asiento' => $resp,
            ];
        }

        return [
            'status'  => 'ERROR',
            'http'    => 422,
            'message' => $resp !== '' ? $resp : 'No se pudo generar el asiento contable.',
        ];
    }

    /**
     * Obtiene datos del comprobante y sugerencias de desglose para el modal Resolver Scotiabank Mixto.
     */
    private function vc_datos_resolver_scotiabank(string $idDocumento, string $empresaId): ?array
    {
        $doc = DB::table('FE_DOCUMENTO')
            ->where('ID_DOCUMENTO', '=', $idDocumento)
            ->first();

        if (!$doc) {
            return null;
        }

        // Verificar aislamiento por empresa
        $rucEmpresa = DB::table('STD.EMPRESA')
            ->where('COD_EMPR', '=', $empresaId)
            ->value('NRO_DOCUMENTO');
        if ($rucEmpresa && trim((string) $doc->ID_CLIENTE) !== trim((string) $rucEmpresa)) {
            return null;
        }

        $detalles = DB::table('FE_DETALLE_DOCUMENTO')
            ->where('ID_DOCUMENTO', '=', $idDocumento)
            ->get();

        $montoComisionSug = 0.0;
        $montoItfSug      = 0.0;
        foreach ($detalles as $d) {
            $prod = mb_strtoupper((string) ($d->PRODUCTO ?? ''), 'UTF-8');
            $val  = (float) ($d->VAL_VENTA_ORIG ?? 0);
            if (strpos($prod, 'COMISION') !== false || strpos($prod, 'MANTENIMIENTO') !== false || strpos($prod, 'PORTE') !== false) {
                $montoComisionSug += $val;
            } elseif (strpos($prod, 'ITF') !== false) {
                $montoItfSug += $val;
            }
        }

        $totalDoc = (float) ($doc->TOTAL_VENTA_ORIG ?? 0);
        if ($montoComisionSug <= 0 && $totalDoc > 5.00) {
            $montoComisionSug = 5.00;
        }
        $montoInteresSug = max(0.0, round($totalDoc - $montoComisionSug - $montoItfSug, 2));

        return [
            'documento'          => $doc,
            'detalles'           => $detalles,
            'monto_comision_sug' => round($montoComisionSug, 2),
            'monto_interes_sug'  => $montoInteresSug,
            'monto_itf_sug'      => round($montoItfSug, 2),
        ];
    }

    /**
     * Ejecuta [WEB].[sp_WEB_GENERAR_ASIENTO_COMISION_SCOTIABANK_DESGLOSADO].
     */
    private function vc_generar_asiento_scotiabank_desglosado(
        string $idDocumento,
        float $montoComision,
        float $montoInteres,
        float $montoItf,
        string $ctaComision,
        string $ctaInteres,
        string $ctaItf,
        string $codUsuario
    ): array {
        $pdo  = DB::connection('sqlsrv')->getPdo();
        $stmt = $pdo->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[sp_WEB_GENERAR_ASIENTO_COMISION_SCOTIABANK_DESGLOSADO]
                @id_documento = ?,
                @monto_comision = ?,
                @monto_interes = ?,
                @monto_itf = ?,
                @nro_cuenta_comision = ?,
                @nro_cuenta_interes = ?,
                @nro_cuenta_itf = ?,
                @cod_usuario_registra = ?'
        );
        $stmt->bindValue(1, $idDocumento, PDO::PARAM_STR);
        $stmt->bindValue(2, $montoComision, PDO::PARAM_STR);
        $stmt->bindValue(3, $montoInteres, PDO::PARAM_STR);
        $stmt->bindValue(4, $montoItf, PDO::PARAM_STR);
        $stmt->bindValue(5, $ctaComision, PDO::PARAM_STR);
        $stmt->bindValue(6, $ctaInteres, PDO::PARAM_STR);
        $stmt->bindValue(7, $ctaItf, PDO::PARAM_STR);
        $stmt->bindValue(8, $codUsuario, PDO::PARAM_STR);
        $stmt->execute();

        $ultimoResultado = [];
        do {
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($filas)) {
                $ultimoResultado = $filas;
            }
        } while ($stmt->nextRowset());
        $stmt->closeCursor();

        $resp       = trim((string) ($ultimoResultado[0]['RESPUESTA'] ?? ''));
        $codAsiento = trim((string) ($ultimoResultado[0]['COD_ASIENTO'] ?? ''));

        if ($resp === 'ASIENTO CORRECTO' || $codAsiento !== '') {
            return [
                'status'      => 'SUCCESS',
                'cod_asiento' => $codAsiento,
                'message'     => 'Asiento desglosado de Scotiabank generado exitosamente.',
            ];
        }

        return [
            'status'  => 'ERROR',
            'message' => $resp !== '' ? $resp : 'No se pudo generar el asiento desglosado de Scotiabank.',
        ];
    }

    /**
     * Ejecuta [WEB].[sp_WEB_GENERAR_ASIENTOS_COMISIONES_MASIVO].
     */
    private function vc_generar_asientos_masivo(
        string $fechaInicio,
        string $fechaFin,
        string $empresaId,
        string $rucBanco,
        int $incluirScotiabankPura,
        string $codUsuario
    ): array {
        $pdo  = DB::connection('sqlsrv')->getPdo();
        $stmt = $pdo->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[sp_WEB_GENERAR_ASIENTOS_COMISIONES_MASIVO]
                @fecha_inicio = ?,
                @fecha_fin = ?,
                @empresa_id = ?,
                @ruc_banco = ?,
                @incluir_scotiabank_pura = ?,
                @cod_usuario = ?'
        );
        $stmt->bindValue(1, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindValue(2, $fechaFin, PDO::PARAM_STR);
        $stmt->bindValue(3, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(4, $rucBanco, PDO::PARAM_STR);
        $stmt->bindValue(5, $incluirScotiabankPura, PDO::PARAM_INT);
        $stmt->bindValue(6, $codUsuario, PDO::PARAM_STR);
        $stmt->execute();

        $summary = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $details = [];
        if ($stmt->nextRowset()) {
            $details = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
        $stmt->closeCursor();

        return [
            'summary' => $summary,
            'details' => $details,
        ];
    }

    /**
     * Obtiene el detalle del comprobante de comisión, sus líneas FE_DETALLE_DOCUMENTO
     * y los asientos contables + movimientos asociados.
     */
    private function vc_detalle_asientos_comision(string $idDocumento, string $empresaId): array
    {
        $doc = DB::table('FE_DOCUMENTO')
            ->where('ID_DOCUMENTO', '=', $idDocumento)
            ->first();

        if (!$doc) {
            return ['documento' => null, 'detalles' => collect(), 'asientos' => []];
        }

        $rucEmpresa = DB::table('STD.EMPRESA')
            ->where('COD_EMPR', '=', $empresaId)
            ->value('NRO_DOCUMENTO');
        if ($rucEmpresa && trim((string) $doc->ID_CLIENTE) !== trim((string) $rucEmpresa)) {
            return ['documento' => null, 'detalles' => collect(), 'asientos' => []];
        }

        $detalles = DB::table('FE_DETALLE_DOCUMENTO')
            ->where('ID_DOCUMENTO', '=', $idDocumento)
            ->get();

        $asientosRaw = DB::table('WEB.asientos')
            ->where('TXT_REFERENCIA', '=', $idDocumento)
            ->where('TXT_TIPO_REFERENCIA', '=', 'dbo.FE_DOCUMENTO')
            ->orderBy('COD_ESTADO', 'desc')
            ->orderBy('COD_ASIENTO', 'desc')
            ->get();

        $asientos = [];
        foreach ($asientosRaw as $ast) {
            $movs = DB::table('WEB.asientomovimientos as MOV')
                ->leftJoin('WEB.cuentacontables as CTA', 'CTA.id', '=', 'MOV.COD_CUENTA_CONTABLE')
                ->select(
                    'MOV.NRO_LINEA',
                    'MOV.TXT_CUENTA_CONTABLE',
                    'CTA.nombre as NOM_CUENTA',
                    'MOV.TXT_GLOSA',
                    'MOV.CAN_DEBE_MN',
                    'MOV.CAN_HABER_MN',
                    'MOV.CAN_DEBE_ME',
                    'MOV.CAN_HABER_ME',
                    'MOV.IND_PRODUCTO',
                    'MOV.TXT_NOMBRE_PRODUCTO',
                    'MOV.COD_ESTADO'
                )
                ->where('MOV.COD_ASIENTO', '=', $ast->COD_ASIENTO)
                ->orderBy('MOV.NRO_LINEA', 'asc')
                ->get();

            $asientos[] = [
                'cabecera'    => $ast,
                'movimientos' => $movs,
            ];
        }

        return [
            'documento' => $doc,
            'detalles'  => $detalles,
            'asientos'  => $asientos,
        ];
    }
}
