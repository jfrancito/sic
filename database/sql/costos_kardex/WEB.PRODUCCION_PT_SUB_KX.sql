-- ============================================================================
-- Procedimiento : WEB.PRODUCCION_PT_SUB_KX
-- Exportado el  : 2026-12-29 22:33:40
-- Últ. modif BD : 2026-05-25 06:47:50.127
-- Invocado por  : CostoProduccionTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.PRODUCCION_PT_SUB_KX
    (
     @COD_EMPR   VARCHAR(16) = '',
     @COD_CENTRO VARCHAR(16) = '',
     @FEC_INI    DATE        = '',
     @FEC_FIN    DATE        = '',
     @PROCESO    VARCHAR(50) = ''
    )
AS
BEGIN
    /*
     * WEB.PRODUCCION_PT_SUB_KX
     * Retorna la produccion de Producto Terminado (PT) y Sub-Productos de un proceso.
     *
     * MODIFICADO: 2026-05-25 - DPZ1
     * Se excluyen los ingresos por transferencia local/entre sedes para que el total
     * de costo de produccion reportado sea equivalente al calculado en la Hoja de
     * Determinacion del Costo (solo produccion propia del proceso).
     * Los ingresos de transferencia se registran en el proceso de origen en el costeo
     * real del Kardex y no deben doble-contabilizarse aqui.
     */
    SELECT
        *,
        MONTH(FEC_EMISION)                     AS NRO_MES,
        CAN_PRODUCTO * CAN_PRECIO_COSTO        AS CAN_PRECIO_TOTAL,
        FEC_EMISION                            AS FECHA,
        CAN_PRODUCTO                           AS CAN_KG
    FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
    OUTER APPLY (
        SELECT TOP 1
            CAN_PRECIO_UNITARIO / P.CAN_PESO_MATERIAL AS PRECIO_MERCADO
        FROM CMP.PRECIO_PRODUCTO(NOLOCK) PP
        LEFT JOIN ALM.PRODUCTO p ON PP.COD_PRODUCTO = P.COD_PRODUCTO
        WHERE PP.COD_EMPR        = t1.COD_EMPR
          AND PP.COD_CENTRO      = t1.COD_CENTRO
          AND PP.COD_ALMACEN     = '0000000000000000'
          AND PP.COD_PRODUCTO    = t1.COD_PRODUCTO
          AND PP.COD_TIPO_PRECIO = 'PRECIO_VENTA'
          AND PP.IND_PRECIO_VIGENTE = 1
          AND PP.COD_ESTADO      = 1
    ) AS TX
    WHERE TIPO_KX     = @PROCESO
      AND OPERACION  LIKE @PROCESO
      AND FEC_EMISION BETWEEN @FEC_INI AND @FEC_FIN
      AND COD_EMPR    = @COD_EMPR
      AND COD_CENTRO  = IIF(@COD_CENTRO <> '', @COD_CENTRO, COD_CENTRO)
      AND COD_ACTIVO  = 1
      -- Excluir ingresos por transferencia: estos ya estan contabilizados
      -- en el proceso de origen y no corresponden a produccion propia.
      AND OPERACION NOT LIKE '%TRANSFERENCIA%'
END
