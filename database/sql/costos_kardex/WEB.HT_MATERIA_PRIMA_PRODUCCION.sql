-- ============================================================================
-- Procedimiento : WEB.HT_MATERIA_PRIMA_PRODUCCION
-- Exportado el  : 2026-12-29 22:33:39
-- Últ. modif BD : 2025-11-06 02:00:34.653
-- Invocado por  : ProcesarKardexMotorTrait.php
-- ============================================================================

CREATE PROCEDURE WEB.HT_MATERIA_PRIMA_PRODUCCION
(
 @COD_EMPR VARCHAR(16) = 'IACHEM0000010394',
 @COD_CENTRO VARCHAR(16) = 'CEN0000000000001',
 @FEC_INI DATE = '20250101',
 @COD_PRODUCCION VARCHAR(16) = 'PILADO'
)
AS
BEGIN 	
	SELECT 
		CAN_PRECIO_COSTO,
		IND_IN_OUT,
		CAN_KG,
		PRECIO_MERCADO,
		COD_PRODUCTO,
		NOM_PRODUCTO,
		costo_uni,
		COD_LOTE,
		precio_mer
	FROM WEB.VW_HT_MATERIA_PRIMA
	WHERE COD_PRODUCCION = @COD_PRODUCCION
END
