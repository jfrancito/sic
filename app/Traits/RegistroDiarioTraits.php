<?php

namespace App\Traits;

use App\Models\Asiento;
use App\Models\AsientoMovimiento;
use App\Models\Periodo;
use App\Models\PlanContable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use PDO;

/**
 * Lógica, consultas y procedimientos almacenados del módulo Registro Diario.
 */
trait RegistroDiarioTraits
{
    /**
     * Genera el combo de periodos contables por año y empresa (ordenado por mes descendente).
     */
    public function rd_combo_periodo_xanio_xempresa(string $anio, string $empresaId, string $todo = '', string $titulo = 'Seleccione periodo'): array
    {
        $periodos = Periodo::where('COD_ESTADO', '=', 1)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_MES', 'desc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        $combo = ['' => $titulo];
        if ($todo !== '') {
            $combo[$todo] = $todo;
        }

        return $combo + $periodos;
    }

    /**
     * Obtiene el periodo actual por año, mes y empresa.
     */
    public function rd_periodo_actual_xanio_xempresa(string $anio, string $mes, string $empresaId): ?Periodo
    {
        $periodo = Periodo::where('COD_ESTADO', '=', 1)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_MES', '=', (int) $mes)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (is_null($periodo)) {
            $periodo = Periodo::where('COD_ESTADO', '=', 1)
                ->where('COD_ANIO', '=', $anio)
                ->where('COD_EMPR', '=', $empresaId)
                ->orderBy('COD_MES', 'desc')
                ->first();
        }

        return $periodo;
    }

    /**
     * Genera el combo de tipos de documento SUNAT.
     */
    public function rd_combo_tipo_documento_sunat(string $titulo = 'Seleccione tipo documento'): array
    {
        $rows = DB::table('STD.TIPO_DOCUMENTO')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('TXT_TIPO_DOCUMENTO', 'asc')
            ->pluck('TXT_TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO')
            ->toArray();

        return ['' => $titulo] + $rows;
    }

    /**
     * Genera el combo de tipo de descuento / detracción.
     */
    public function rd_combo_detraccion(string $titulo = 'Seleccione tipo descuento'): array
    {
        $rows = DB::table('CMP.CATEGORIA')
            ->where('COD_ESTADO', '=', 1)
            ->where('TXT_GRUPO', '=', 'DESCUENTO')
            ->where('COD_CATEGORIA', '=', 'DCT0000000000002')
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        return ['' => $titulo] + $rows;
    }

    /**
     * Obtiene los niveles distintos del plan contable por empresa y año.
     */
    public function rd_array_nivel_cuentas_contable(string $empresaId, string $anio): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->select('nivel')
            ->distinct()
            ->orderBy('nivel', 'asc')
            ->pluck('nivel', 'nivel')
            ->toArray();
    }

    /**
     * Ejecuta el SP WEB.OBTENER_ASIENTOS_DIARIO para listar asientos del registro diario.
     */
    public function rd_obtener_asientos_diario(array $filtros, string $empresaId): array
    {
        $tipoAsientoId = (string) ($filtros['tipo_asiento_id'] ?? '');
        if ($tipoAsientoId === 'TODO') {
            $tipoAsientoId = '';
        }
        $periodoId         = (string) ($filtros['periodo_id'] ?? '');
        $periodoFinId      = (string) ($filtros['periodo_fin_id'] ?? '');
        $codEstado         = 'IACHTE0000000025';
        $tipoDocumento     = (string) ($filtros['tipo_documento'] ?? '');
        $numeroComprobante = (string) ($filtros['numero_comprobante'] ?? '');
        $codigoDocumento   = (string) ($filtros['codigo_documento'] ?? '');
        $cuenta            = (string) ($filtros['cuenta'] ?? '');
        $dia               = (string) ($filtros['dia'] ?? '');
        $codigoAsiento     = (string) ($filtros['codigo_asiento'] ?? '');

        $serie  = '';
        $numero = '';
        if (strpos($numeroComprobante, '-') !== false) {
            [$serie, $numero] = explode('-', $numeroComprobante, 2);
        }

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.OBTENER_ASIENTOS_DIARIO
                @COD_TIPO_ASIENTO = ?,
                @COD_EMPR = ?,
                @COD_PERIODO = ?,
                @COD_ESTADO_ASIENTO = ?,
                @NRO_SERIE = ?,
                @NRO_DOC = ?,
                @COD_DOCUMENTO = ?,
                @TIPO_DOCUMENTO = ?,
                @CUENTA = ?,
                @DIA = ?,
                @COD_PERIODO_FIN = ?,
                @COD_ASIENTO = ?'
        );

        $stmt->bindParam(1, $tipoAsientoId, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(3, $periodoId, PDO::PARAM_STR);
        $stmt->bindParam(4, $codEstado, PDO::PARAM_STR);
        $stmt->bindParam(5, $serie, PDO::PARAM_STR);
        $stmt->bindParam(6, $numero, PDO::PARAM_STR);
        $stmt->bindParam(7, $codigoDocumento, PDO::PARAM_STR);
        $stmt->bindParam(8, $tipoDocumento, PDO::PARAM_STR);
        $stmt->bindParam(9, $cuenta, PDO::PARAM_STR);
        $stmt->bindParam(10, $dia, PDO::PARAM_STR);
        $stmt->bindParam(11, $periodoFinId, PDO::PARAM_STR);
        $stmt->bindParam(12, $codigoAsiento, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ejecuta un SP que devuelve múltiples conjuntos de resultados.
     */
    public function rd_ejecutar_sp(string $sql, array $params = []): array
    {
        $pdo  = DB::connection('sqlsrv')->getPdo();
        $stmt = $pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();

        $resultados = [];
        do {
            if ($stmt->columnCount() > 0) {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($rows) {
                    $resultados[] = $rows;
                }
            }
        } while ($stmt->nextRowset());

        return $resultados;
    }

    /**
     * Ejecuta [WEB].[ASIENTOS_IUD_PREFIJO] con @PREFIJO = 'ASTSIC' y retorna el COD_ASIENTO generado.
     */
    public function rd_ejecutar_asientos_iud_con_salida(array $p): ?string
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
        $p['PREFIJO'] = 'ASTSIC';

        foreach ($p as $key => $value) {
            if (strpos($sql, ":$key") !== false) {
                $stmt->bindValue(":$key", $value);
            }
        }

        $stmt->execute();
        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $row['COD_ASIENTO'] : null;
    }

    /**
     * Ejecuta [WEB].[ASIENTO_MOVIMIENTOS_IUD_PREFIJO] con @PREFIJO = 'MOVSIC'.
     */
    public function rd_ejecutar_asientos_movimientos_iud_con_salida(array $params): ?string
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
        $params['prefijo'] = 'MOVSIC';

        foreach ($params as $key => $value) {
            if (strpos($sql, ":$key") !== false) {
                $stmt->bindValue(":$key", $value);
            }
        }

        $stmt->execute();
        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $row['COD_ASIENTO_MOVIMIENTO'] : null;
    }

    /**
     * Genera los asientos destino automáticos según configuración de plan contable.
     */
    public function rd_generar_destinos_compras(string $anio, string $empresa, string $codAsiento, string $codAsientoMovimiento, string $codUsuario): void
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.APLICAR_ASIENTO_DESTINO_RECALCULAR_COMPRAS
                @ANIO = ?,
                @EMPRESA = ?,
                @COD_ASIENTO_R = ?,
                @COD_ASIENTO_MOVIMIENTO_R = ?,
                @COD_USUARIO = ?'
        );

        $stmt->bindParam(1, $anio, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $codAsiento, PDO::PARAM_STR);
        $stmt->bindParam(4, $codAsientoMovimiento, PDO::PARAM_STR);
        $stmt->bindParam(5, $codUsuario, PDO::PARAM_STR);
        $stmt->execute();
    }

    /**
     * Recalcula CAN_TOTAL_DEBE y CAN_TOTAL_HABER en la cabecera del asiento.
     */
    public function rd_generar_total_asientos(string $codAsiento, string $empresaId): void
    {
        $asiento = Asiento::where('COD_ASIENTO', '=', $codAsiento)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (is_null($asiento)) {
            return;
        }

        $movimientos = AsientoMovimiento::where('COD_ASIENTO', '=', $codAsiento)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', '1')
            ->where('IND_PRODUCTO', '<>', '2')
            ->orderBy('NRO_LINEA', 'asc')
            ->get();

        $totalDebe  = 0;
        $totalHaber = 0;

        foreach ($movimientos as $item) {
            $totalDebe  += (float) $item->CAN_DEBE_MN;
            $totalHaber += (float) $item->CAN_HABER_MN;
        }

        $usuario = Session::get('usuario');
        $asiento->CAN_TOTAL_DEBE        = $totalDebe;
        $asiento->CAN_TOTAL_HABER       = $totalHaber;
        $asiento->FEC_USUARIO_MODIF_AUD = Carbon::now()->format('Ymd H:i:s');
        $asiento->COD_USUARIO_MODIF_AUD = $usuario->name ?? ($usuario->id ?? '');
        $asiento->save();
    }

    /**
     * Ejecuta el SP WEB.ACTUALIZAR_ASIENTO_COMPRAS_TOTALES.
     */
    public function rd_calcular_totales_compras(string $codAsiento): void
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.ACTUALIZAR_ASIENTO_COMPRAS_TOTALES @COD_ASIENTO = ?'
        );

        $stmt->bindParam(1, $codAsiento, PDO::PARAM_STR);
        $stmt->execute();
    }

    /**
     * Gestiona las 3 opciones de eliminación cuando el asiento proviene de dbo.FE_DOCUMENTO.
     */
    public function rd_gestionar_extorno_fe_documento(string $idoc, int $linea, string $opcionEliminar, string $descripcion = ''): void
    {
        if ($opcionEliminar === 'regresar') {
            DB::table('dbo.FE_DOCUMENTO')
                ->where('ID_DOCUMENTO', '=', $idoc)
                ->where('DOCUMENTO_ITEM', '=', $linea)
                ->update([
                    'COD_ESTADO' => 'ETM0000000000003',
                    'TXT_ESTADO' => 'POR APROBAR CONTABILIDAD',
                ]);
            return;
        }

        if ($opcionEliminar === 'eliminar_solo_asiento') {
            return;
        }

        $fedocumento = DB::table('dbo.FE_DOCUMENTO')
            ->where('ID_DOCUMENTO', '=', $idoc)
            ->where('DOCUMENTO_ITEM', '=', $linea)
            ->first();

        DB::table('dbo.FE_DOCUMENTO')
            ->where('ID_DOCUMENTO', '=', $idoc)
            ->where('DOCUMENTO_ITEM', '=', $linea)
            ->update([
                'TXT_REFERENCIA' => $idoc,
            ]);

        if ($fedocumento) {
            $usuario = Session::get('usuario');
            DB::table('dbo.FE_DOCUMENTO_HISTORIAL')->insert([
                'ID_DOCUMENTO'   => $fedocumento->ID_DOCUMENTO,
                'DOCUMENTO_ITEM' => $fedocumento->DOCUMENTO_ITEM,
                'FECHA'          => Carbon::now()->format('Ymd H:i:s'),
                'USUARIO_ID'     => $usuario->id ?? '',
                'USUARIO_NOMBRE' => $usuario->nombre ?? ($usuario->name ?? ''),
                'TIPO'           => 'DOCUMENTO EXTORNADO',
                'MENSAJE'        => $descripcion,
            ]);
        }

        DB::table('dbo.FE_DOCUMENTO')
            ->where('ID_DOCUMENTO', '=', $idoc)
            ->where('DOCUMENTO_ITEM', '=', $linea)
            ->update([
                'ID_DOCUMENTO'    => $idoc . 'X',
                'COD_ESTADO'      => 'ETM0000000000006',
                'TXT_ESTADO'      => 'RECHAZADO',
                'ind_observacion' => 0,
            ]);

        foreach (['dbo.FE_DETALLE_DOCUMENTO', 'dbo.FE_DOCUMENTO_HISTORIAL', 'dbo.FE_FORMA_PAGO', 'dbo.ARCHIVOS'] as $tabla) {
            DB::table($tabla)
                ->where('ID_DOCUMENTO', '=', $idoc)
                ->where('DOCUMENTO_ITEM', '=', $linea)
                ->update(['ID_DOCUMENTO' => $idoc . 'X']);
        }
    }
}
