-- ============================================================================
-- Procedimiento : dbo.ListarComparacionCostos
-- Exportado el  : 2026-12-29 22:33:37
-- Últ. modif BD : 2025-11-08 08:31:01.117
-- Invocado por  : ResumenCostoTraits.php
-- ============================================================================

CREATE PROCEDURE dbo.ListarComparacionCostos
(
 @COD_EMPR VARCHAR(16) = '',
 @COD_CENTRO VARCHAR(16) = '',
 @FEC_INI DATE = '20250101',
 @FEC_FIN DATE= '20250630'
)
AS
BEGIN 
	SELECT *, (ISNULL(CAN_PRECIO_FAC,0) - ISNULL(COSTO_SAL_KX,0)) CAN_MARGEN  FROM DBO.COMPARACION_COSTOS_KX(NOLOCK)
	WHERE COD_CENTRO = IIF(@COD_CENTRO<>'', @COD_CENTRO, COD_CENTRO)
	AND COD_EMPR = @COD_EMPR
	AND PERIODO BETWEEN CONVERT(CHAR(6), @FEC_INI, 112) AND CONVERT(CHAR(6), @FEC_FIN, 112)
	order by PERIODO, TIPO_kX, SEDE, NOM_PRODUCTO
END
