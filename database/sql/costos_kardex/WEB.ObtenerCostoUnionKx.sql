-- ============================================================================
-- Procedimiento : WEB.ObtenerCostoUnionKx
-- Exportado el  : 2026-12-29 22:33:39
-- Últ. modif BD : 2026-11-22 07:25:36.620
-- Invocado por  : CostoCascaraTraits.php, ProcesarKardexMotorTrait.php
-- ============================================================================

CREATE PROCEDURE WEB.ObtenerCostoUnionKx
(
 @COD_LOTE VARCHAR(16)
)
AS
BEGIN 	
    SET NOCOUNT ON;
    DECLARE @COSTO DECIMAL(24,10) = 0;

    -- 1.A Búsqueda directa cuando @COD_LOTE es el Lote Resultante de la unión
    -- (Los lotes componentes consumidos tienen TXT_REFERENCIA = @COD_LOTE en CMP.ORDEN_PRODUCTO_LOTE)
    SELECT @COSTO = ISNULL(SUM(k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO)/NULLIF(SUM(k.CAN_PRODUCTO), 0), 0)
    FROM ALM.REGISTRO_KARDEX k (NOLOCK)
    WHERE k.COD_LOTE IN (
        SELECT opl.COD_LOTE 
        FROM CMP.ORDEN_PRODUCTO_LOTE opl (NOLOCK) 
        WHERE opl.TXT_REFERENCIA = @COD_LOTE 
          AND opl.COD_ESTADO = 1
    )
    AND k.TIPO = 'S'
    AND (k.OPERACION LIKE '%UN%' OR k.OPERACION LIKE '%UNIÓN%')
    AND k.COD_ACTIVO = 1;

    -- 1.B Búsqueda cuando @COD_LOTE es un lote componente consumido
    -- (Busca el lote resultante en TXT_REFERENCIA y luego los demás componentes hermanos)
    IF @COSTO IS NULL OR @COSTO = 0
    BEGIN
        SELECT @COSTO = ISNULL(SUM(k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO)/NULLIF(SUM(k.CAN_PRODUCTO), 0), 0)
        FROM ALM.REGISTRO_KARDEX k (NOLOCK) 
        WHERE k.COD_LOTE IN (
            SELECT opl2.COD_LOTE 
            FROM CMP.ORDEN_PRODUCTO_LOTE opl2 (NOLOCK) 
            WHERE opl2.TXT_REFERENCIA = (
                SELECT TOP 1 opl1.TXT_REFERENCIA 
                FROM CMP.ORDEN_PRODUCTO_LOTE opl1 (NOLOCK) 
                WHERE opl1.COD_LOTE = @COD_LOTE 
                  AND opl1.TXT_REFERENCIA <> '' 
                  AND opl1.COD_ESTADO = 1
                  AND opl1.COD_ORDEN LIKE '%OR%'
            )  
            AND opl2.COD_ESTADO = 1
        )
        AND k.TIPO = 'S'
        AND (k.OPERACION LIKE '%UN%' OR k.OPERACION LIKE '%UNIÓN%')
        AND k.COD_ACTIVO = 1;
    END

    -- 2. Fallback por orden de salida CMP.ORDEN (TXT_REFERENCIA = @COD_LOTE o referencia de orden) en ALM.REGISTRO_KARDEX
    IF @COSTO IS NULL OR @COSTO = 0
    BEGIN
        SELECT @COSTO = ISNULL(SUM(k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO)/NULLIF(SUM(k.CAN_PRODUCTO), 0), 0)
        FROM ALM.REGISTRO_KARDEX k (NOLOCK)
        INNER JOIN ALM.REGISTRO_INVENTARIO ri (NOLOCK) ON k.COD_REGISTRO_INVENTARIO = ri.COD_REGISTRO_INVENTARIO
        INNER JOIN CMP.ORDEN o (NOLOCK) ON ri.COD_ORDEN = o.COD_ORDEN
        WHERE (
            o.TXT_REFERENCIA = @COD_LOTE
            OR o.TXT_REFERENCIA IN (SELECT COD_ORDEN FROM CMP.ORDEN_PRODUCTO_LOTE (NOLOCK) WHERE COD_LOTE = @COD_LOTE)
        )
          AND k.TIPO = 'S'
          AND (k.OPERACION LIKE '%UN%' OR k.OPERACION LIKE '%UNIÓN%')
          AND k.COD_ACTIVO = 1;
    END

    -- 3. Fallback por NRO_PROCESO de la salida de unión en ALM.REGISTRO_KARDEX
    IF @COSTO IS NULL OR @COSTO = 0
    BEGIN
        SELECT @COSTO = ISNULL(SUM(k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO)/NULLIF(SUM(k.CAN_PRODUCTO), 0), 0)
        FROM ALM.REGISTRO_KARDEX k (NOLOCK)
        WHERE k.NRO_PROCESO IN (SELECT NRO_PROCESO FROM ALM.REGISTRO_KARDEX (NOLOCK) WHERE COD_LOTE = @COD_LOTE AND TIPO = 'E')
          AND k.TIPO = 'S'
          AND (k.OPERACION LIKE '%UN%' OR k.OPERACION LIKE '%UNIÓN%')
          AND k.COD_ACTIVO = 1;
    END

    SELECT ISNULL(@COSTO, 0) AS CAN_COSTO;
END
