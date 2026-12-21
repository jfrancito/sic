<?php

namespace App\Traits;

use App\Models\Asiento;
use App\Models\AsientoMovimiento;
use App\Models\TipoCambio;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use PDO;

/**
 * Lógica, consultas y SPs del módulo Gestión de Asientos Libres.
 */
trait GestionAsientoTraits
{
    /**
     * Obtiene el tipo de cambio de una fecha (o el último disponible anterior).
     */
    public function ga_obtener_tipo_cambio(string $fecha): ?TipoCambio
    {
        $ts       = strtotime(str_replace('/', '-', $fecha));
        $fechaIso = $ts ? date('Y-m-d', $ts) : date('Y-m-d');

        $tc = TipoCambio::whereRaw('CAST(FEC_CAMBIO AS DATE) = ?', [$fechaIso])
            ->where('COD_ESTADO', '=', 1)
            ->first();

        if (is_null($tc)) {
            $tc = TipoCambio::whereRaw('CAST(FEC_CAMBIO AS DATE) <= ?', [$fechaIso])
                ->where('COD_ESTADO', '=', 1)
                ->orderBy('FEC_CAMBIO', 'desc')
                ->first();
        }

        return $tc;
    }

    /**
     * Genera el combo de documentos de referencia cuando el tipo documento es NC o ND.
     */
    public function ga_combo_documento_referencia(string $tipoDocumento): array
    {
        if (!in_array($tipoDocumento, ['TDO0000000000007', 'TDO0000000000008'], true)) {
            return ['' => 'Seleccione tipo documento'];
        }

        $rows = DB::table('STD.TIPO_DOCUMENTO')
            ->where('COD_ESTADO', '=', 1)
            ->whereIn('COD_TIPO_DOCUMENTO', ['TDO0000000000001', 'TDO0000000000003'])
            ->orderBy('TXT_TIPO_DOCUMENTO', 'asc')
            ->pluck('TXT_TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO')
            ->toArray();

        return ['' => 'Seleccione tipo documento'] + $rows;
    }

    /**
     * Ejecuta [WEB].[ASIENTOS_IUD_PREFIJO] con @PREFIJO = 'ASCBLB' para asientos libres.
     */
    public function ga_crear_asiento_contable(array $p): ?string
    {
        $pdo = DB::connection('sqlsrv')->getPdo();

        $sql = "
            DECLARE @COD_ASIENTO_OUT CHAR(16) = :COD_ASIENTO;

            EXEC [WEB].[ASIENTOS_IUD_PREFIJO]
                @IND_TIPO_OPERACION = :IND_TIPO_OPERACION,
                @COD_ASIENTO = @COD_ASIENTO_OUT OUTPUT,
                @COD_EMPR = :COD_EMPR,
                @COD_CENTRO = :COD_CENTRO,
                @COD_PERIODO = :COD_PERIODO,
                @COD_CATEGORIA_TIPO_ASIENTO = :COD_CATEGORIA_TIPO_ASIENTO,
                @TXT_CATEGORIA_TIPO_ASIENTO = :TXT_CATEGORIA_TIPO_ASIENTO,
                @NRO_ASIENTO = :NRO_ASIENTO,
                @FEC_ASIENTO = :FEC_ASIENTO,
                @TXT_GLOSA = :TXT_GLOSA,
                @COD_CATEGORIA_ESTADO_ASIENTO = :COD_CATEGORIA_ESTADO_ASIENTO,
                @TXT_CATEGORIA_ESTADO_ASIENTO = :TXT_CATEGORIA_ESTADO_ASIENTO,
                @COD_CATEGORIA_MONEDA = :COD_CATEGORIA_MONEDA,
                @TXT_CATEGORIA_MONEDA = :TXT_CATEGORIA_MONEDA,
                @CAN_TIPO_CAMBIO = :CAN_TIPO_CAMBIO,
                @CAN_TOTAL_DEBE = :CAN_TOTAL_DEBE,
                @CAN_TOTAL_HABER = :CAN_TOTAL_HABER,
                @COD_ASIENTO_EXTORNO = :COD_ASIENTO_EXTORNO,
                @COD_ASIENTO_EXTORNADO = :COD_ASIENTO_EXTORNADO,
                @IND_EXTORNO = :IND_EXTORNO,
                @COD_ASIENTO_MODELO = :COD_ASIENTO_MODELO,
                @TXT_TIPO_REFERENCIA = :TXT_TIPO_REFERENCIA,
                @TXT_REFERENCIA = :TXT_REFERENCIA,
                @COD_ESTADO = :COD_ESTADO,
                @COD_USUARIO_REGISTRO = :COD_USUARIO_REGISTRO,
                @COD_MOTIVO_EXTORNO = :COD_MOTIVO_EXTORNO,
                @GLOSA_EXTORNO = :GLOSA_EXTORNO,
                @COD_EMPR_CLI = :COD_EMPR_CLI,
                @TXT_EMPR_CLI = :TXT_EMPR_CLI,
                @COD_CATEGORIA_TIPO_DOCUMENTO = :COD_CATEGORIA_TIPO_DOCUMENTO,
                @TXT_CATEGORIA_TIPO_DOCUMENTO = :TXT_CATEGORIA_TIPO_DOCUMENTO,
                @NRO_SERIE = :NRO_SERIE,
                @NRO_DOC = :NRO_DOC,
                @FEC_DETRACCION = :FEC_DETRACCION,
                @NRO_DETRACCION = :NRO_DETRACCION,
                @CAN_DESCUENTO_DETRACCION = :CAN_DESCUENTO_DETRACCION,
                @CAN_TOTAL_DETRACCION = :CAN_TOTAL_DETRACCION,
                @COD_CATEGORIA_TIPO_DOCUMENTO_REF = :COD_CATEGORIA_TIPO_DOCUMENTO_REF,
                @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = :TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
                @NRO_SERIE_REF = :NRO_SERIE_REF,
                @NRO_DOC_REF = :NRO_DOC_REF,
                @FEC_VENCIMIENTO = :FEC_VENCIMIENTO,
                @IND_AFECTO = :IND_AFECTO,
                @COD_CATEGORIA_MONEDA_CONVERSION = :COD_CATEGORIA_MONEDA_CONVERSION,
                @TXT_CATEGORIA_MONEDA_CONVERSION = :TXT_CATEGORIA_MONEDA_CONVERSION,
                @PREFIJO = :PREFIJO;
            SELECT @COD_ASIENTO_OUT AS COD_ASIENTO;
        ";

        $stmt = $pdo->prepare($sql);
        $p['PREFIJO'] = 'ASCBLB';

        foreach ($p as $key => $value) {
            if (strpos($sql, ":$key") !== false) {
                $stmt->bindValue(":$key", $value);
            }
        }

        $stmt->execute();
        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? trim((string) $row['COD_ASIENTO']) : null;
    }

    /**
     * Ejecuta [WEB].[ASIENTO_MOVIMIENTOS_IUD_PREFIJO] con @PREFIJO = 'ASDELB'.
     */
    public function ga_crear_detalle_asiento_contable(array $params): ?string
    {
        $pdo = DB::connection('sqlsrv')->getPdo();

        $sql = "
            DECLARE @COD_ASIENTO_MOVIMIENTO_OUT CHAR(16) = :asientoMovimiento;

            EXEC [WEB].[ASIENTO_MOVIMIENTOS_IUD_PREFIJO]
                @IND_TIPO_OPERACION       = :op,
                @COD_ASIENTO_MOVIMIENTO   = @COD_ASIENTO_MOVIMIENTO_OUT OUTPUT,
                @COD_EMPR                 = :empresa,
                @COD_CENTRO               = :centro,
                @COD_ASIENTO              = :asiento,
                @COD_CUENTA_CONTABLE      = :cuenta,
                @TXT_CUENTA_CONTABLE      = :txtCuenta,
                @TXT_GLOSA                = :glosa,
                @CAN_DEBE_MN              = :debeMN,
                @CAN_HABER_MN             = :haberMN,
                @CAN_DEBE_ME              = :debeME,
                @CAN_HABER_ME             = :haberME,
                @NRO_LINEA                = :linea,
                @COD_CUO                  = :codCuo,
                @IND_EXTORNO              = :indExtorno,
                @TXT_TIPO_REFERENCIA      = :txtTipoReferencia,
                @TXT_REFERENCIA           = :txtReferencia,
                @COD_ESTADO               = :codEstado,
                @COD_USUARIO_REGISTRO     = :codUsuario,
                @COD_DOC_CTBLE_REF        = :codDocCtableRef,
                @COD_ORDEN_REF            = :codOrdenRef,
                @IND_PRODUCTO             = :indProducto,
                @COD_PRODUCTO             = :codProducto,
                @TXT_NOMBRE_PRODUCTO      = :txtNombreProducto,
                @COD_LOTE                 = :codLote,
                @NRO_LINEA_PRODUCTO       = :nroLineaProducto,
                @COD_EMPR_CLI_REF         = :codEmprCliRef,
                @TXT_EMPR_CLI_REF         = :txtEmprCliRef,
                @DOCUMENTO_REF            = :documentoRef,
                @PREFIJO                  = :prefijo;
            SELECT @COD_ASIENTO_MOVIMIENTO_OUT AS COD_ASIENTO_MOVIMIENTO;
        ";

        $stmt = $pdo->prepare($sql);
        $params['prefijo'] = 'ASDELB';

        foreach ($params as $key => $value) {
            if (strpos($sql, ":$key") !== false) {
                $stmt->bindValue(":$key", $value);
            }
        }

        $stmt->execute();
        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? trim((string) $row['COD_ASIENTO_MOVIMIENTO']) : null;
    }

    /**
     * Ejecuta los procesos post-guardado de un asiento libre (destinos, totales cabecera y compras).
     */
    public function ga_post_procesar_asiento(string $anio, string $empresaId, string $codAsiento, string $usuarioId): void
    {
        $pdo = DB::connection('sqlsrv')->getPdo();

        $stmt1 = $pdo->prepare(
            'SET NOCOUNT ON; EXEC WEB.APLICAR_ASIENTO_DESTINO_RECALCULAR_COMPRAS
                @ANIO = ?,
                @EMPRESA = ?,
                @COD_ASIENTO_R = ?,
                @COD_ASIENTO_MOVIMIENTO_R = ?,
                @COD_USUARIO = ?'
        );
        $vacio = '';
        $stmt1->bindParam(1, $anio, PDO::PARAM_STR);
        $stmt1->bindParam(2, $empresaId, PDO::PARAM_STR);
        $stmt1->bindParam(3, $codAsiento, PDO::PARAM_STR);
        $stmt1->bindParam(4, $vacio, PDO::PARAM_STR);
        $stmt1->bindParam(5, $usuarioId, PDO::PARAM_STR);
        $stmt1->execute();

        $asiento = Asiento::where('COD_ASIENTO', '=', $codAsiento)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if ($asiento) {
            $movs = AsientoMovimiento::where('COD_ASIENTO', '=', $codAsiento)
                ->where('COD_EMPR', '=', $empresaId)
                ->where('COD_ESTADO', '=', '1')
                ->where('IND_PRODUCTO', '<>', '2')
                ->get();

            $asiento->CAN_TOTAL_DEBE        = $movs->sum('CAN_DEBE_MN');
            $asiento->CAN_TOTAL_HABER       = $movs->sum('CAN_HABER_MN');
            $asiento->FEC_USUARIO_MODIF_AUD = Carbon::now()->format('Ymd H:i:s');
            $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario')->name ?? $usuarioId;
            $asiento->save();
        }

        $stmt2 = $pdo->prepare('SET NOCOUNT ON; EXEC WEB.ACTUALIZAR_ASIENTO_COMPRAS_TOTALES @COD_ASIENTO = ?');
        $stmt2->bindParam(1, $codAsiento, PDO::PARAM_STR);
        $stmt2->execute();
    }
}
