-- ============================================================================
-- Procedimiento : WEB.VC_SALDO_FINAL
-- Exportado el  : 2026-12-29 22:33:42
-- Últ. modif BD : 2026-05-18 08:27:18.620
-- Invocado por  : CostoProduccionTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.VC_SALDO_FINAL
            @COD_EMPR   VARCHAR(50),
            @COD_CENTRO VARCHAR(50),
            @PROCESO    VARCHAR(50),
            @FEC_FIN    DATE
        AS
        BEGIN
            SET NOCOUNT ON;

            DECLARE @FEC_INI DATE = DATEFROMPARTS(YEAR(@FEC_FIN), 1, 1);

            ;WITH MESES AS (
                SELECT EOMONTH(@FEC_INI) AS FEC_FIN_MES
                UNION ALL
                SELECT EOMONTH(DATEADD(MONTH, 1, FEC_FIN_MES))
                FROM MESES
                WHERE EOMONTH(DATEADD(MONTH, 1, FEC_FIN_MES)) <= EOMONTH(@FEC_FIN)
            )
            SELECT 
                K.PRODUCTO_ID AS COD_PRODUCTO,
                P.NOM_PRODUCTO,
                K.CANTIDAD AS CAN_KG,
                K.COSTO_UNI,
                K.TOTAL AS CAN_SALDO,
                MONTH(M.FEC_FIN_MES) AS NRO_MES,
                K.FECHA
            FROM MESES M
            CROSS APPLY (
                SELECT sub.PRODUCTO_ID, sub.CANTIDAD, sub.COSTO_UNI, sub.TOTAL, sub.FECHA
                FROM (
                    SELECT 
                        T1.PRODUCTO_ID,
                        T1.CANTIDAD,
                        T1.COSTO_UNI,
                        T1.TOTAL,
                        T1.FECHA,
                        ROW_NUMBER() OVER (
                            PARTITION BY T1.PRODUCTO_ID 
                            ORDER BY T1.FECHA DESC
                        ) AS rn
                    FROM WEB.KARDEX_SALDO T1 WITH (NOLOCK)
                    WHERE T1.EMPRESA_ID = @COD_EMPR
                      AND (@COD_CENTRO = '' OR T1.CENTRO_ID = @COD_CENTRO)
                      AND T1.PROCESO = @PROCESO
                      AND T1.ACTIVO = 1
                      AND T1.FECHA <= M.FEC_FIN_MES
                ) sub
                WHERE sub.rn = 1 AND sub.TOTAL > 0
            ) K
            INNER JOIN ALM.PRODUCTO P WITH (NOLOCK) ON K.PRODUCTO_ID = P.COD_PRODUCTO
            ORDER BY P.NOM_PRODUCTO, NRO_MES;
        END
