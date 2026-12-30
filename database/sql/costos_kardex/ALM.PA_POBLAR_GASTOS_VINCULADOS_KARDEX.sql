-- ============================================================================
-- Procedimiento : ALM.PA_POBLAR_GASTOS_VINCULADOS_KARDEX
-- Exportado el  : 2026-12-29 22:33:36
-- Últ. modif BD : 2026-09-29 11:29:28.197
-- Invocado por  : KardexGastosVinculadosTraits.php, ProcesarKardexMotorTrait.php
-- ============================================================================

CREATE PROCEDURE [ALM].[PA_POBLAR_GASTOS_VINCULADOS_KARDEX]
(
    @COD_EMPR   VARCHAR(16)  = 'IACHEM0000010394',
    @FEC_INI    DATE         = '2026-01-01',
    @FEC_FIN    DATE         = '2026-01-31',
    @NRO_CUENTA VARCHAR(20)  = '201111'
)
AS
BEGIN

    SET NOCOUNT ON;

    DECLARE @PERIODO VARCHAR(7) = FORMAT(@FEC_INI, 'yyyy-MM');

    -- ================================================================
    -- PASO 1: Desactivar registros anteriores NO PROCESADOS del mismo
    --         periodo/empresa/cuenta para permitir repoblado limpio.
    --         Los ya procesados (IND_PROCESADO=1) se conservan intactos.
    -- ================================================================
    UPDATE ALM.GASTOS_VINCULADOS_KARDEX
    SET    IND_ACTIVO = 0

    WHERE  COD_EMPR      = @COD_EMPR
      AND  NRO_CUENTA    = @NRO_CUENTA
      AND  PERIODO       = @PERIODO
      AND  IND_PROCESADO = 0;

    INSERT INTO ALM.GASTOS_VINCULADOS_KARDEX
    (
        COD_EMPR,
        COD_CENTRO,
        FEC_EMISION,
        PERIODO,
        NRO_SERIE,
        NRO_DOC,
        RUC_PROVEEDOR,
        NOM_PROVEEDOR,
        MONTO_TOTAL,
        NRO_CUENTA,
		TXT_REFERENCIA,
		PROCESO_KARDEX,
        IND_PROCESADO,
        IND_ACTIVO,
        USER_CREACION,
        created_at,
        updated_at
    )
    SELECT DISTINCT
        A.COD_EMPR,
        A.COD_CENTRO,
        TRY_CAST(A.FEC_ASIENTO AS DATE)                     AS FEC_EMISION,
        FORMAT(TRY_CAST(A.FEC_ASIENTO AS DATE), 'yyyy-MM')  AS PERIODO,
        A.NRO_SERIE,
        A.NRO_DOC,
        ISNULL(E.NRO_DOCUMENTO, '')                         AS RUC_PROVEEDOR,
        ISNULL(E.NOM_EMPR, A.TXT_EMPR_CLI)         
        AS NOM_PROVEEDOR,
        CAST(AM.CAN_DEBE_MN AS NUMERIC(14,4))               AS MONTO_TOTAL,
        @NRO_CUENTA                                         AS NRO_CUENTA,
		A.TXT_REFERENCIA,
        'COMERCIALIZACION'                                  AS PROCESO_KARDEX,
 -- Por defecto; configurable
        0                                                   AS IND_PROCESADO,
        1                                                   AS IND_ACTIVO,
        'SP_AUTO'                                           AS USER_CREACION,
        GETDATE()                                           AS created_at,
        GETDATE()                                           AS updated_at
    FROM WEB.asientos A WITH(NOLOCK)
    -- Líneas del asiento que tocan la cuenta @NRO_CUENTA en elDEBE
    INNER JOIN WEB.asientomovimientos AM WITH(NOLOCK)
        ON  AM.COD_ASIENTO = A.COD_ASIENTO
        AND AM.COD_ESTADO  = 1
        AND AM.CAN_DEBE_MN > 0
    -- Filtrar únicamente la cuenta contable requerida (ej. 201111)
    INNER JOIN WEB.cuentacontables CC WITH(NOLOCK)
        ON  CC.id         = AM.COD_CUENTA_CONTABLE
        AND CC.nro_cuenta = @NRO_CUENTA
        AND CC.empresa_id = A.COD_EMPR
        AND CC.activo     = 1
    -- Proveedor / Emisor
    LEFT JOIN STD.EMPRESA E WITH(NOLOCK)

        ON  E.COD_EMPR = A.COD_EMPR_CLI
    WHERE A.COD_EMPR                     = @COD_EMPR
      AND A.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'  -- Asientos contabilizados
      AND A.COD_ESTADO                   = 1
      AND TRY_CAST(A.FEC_ASIENTO AS DATE) BETWEEN @FEC_INI AND @FEC_FIN
      AND A.NRO_SERIE IS NOT NULL 
      AND A.NRO_SERIE != '' 
      AND A.NRO_SERIE != '000'
	  and A.COD_EMPR_CLI not in ('IACHEM0000007086','IICHEM0000009122')
      -- Anti-duplicados: no insertar si ya existe un registro activo para el mismo comprobante
      AND NOT EXISTS (
          SELECT 1
          FROM ALM.GASTOS_VINCULADOS_KARDEX GV
          WHERE GV.COD_EMPR   = A.COD_EMPR
            AND GV.NRO_CUENTA = @NRO_CUENTA
            AND GV.NRO_SERIE  = A.NRO_SERIE
            AND GV.NRO_DOC    = A.NRO_DOC
            AND GV.IND_ACTIVO = 1
      );

    SELECT @@ROWCOUNT AS REGISTROS_INSERTADOS;
END
