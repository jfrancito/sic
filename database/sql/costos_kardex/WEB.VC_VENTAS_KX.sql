-- ============================================================================
-- Procedimiento : WEB.VC_VENTAS_KX
-- Exportado el  : 2026-12-29 22:33:42
-- Últ. modif BD : 2025-09-26 11:16:08.040
-- Invocado por  : CostoProduccionTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.VC_VENTAS_KX
(	
	 @COD_EMPR VARCHAR(16) = 'IACHEM0000010394',
	 @COD_CENTRO VARCHAR(16) = 'CEN0000000000001',
	 @FEC_INI DATE = '20250101',
	 @FEC_FIN DATE = '20250131',
	 @PROCESO VARCHAR(50) = 'PILADO'
)
AS
BEGIN 	
	select 	*, MONTH(FEC_EMISION) NRO_MES, CAN_PRODUCTO * CAN_PRECIO_COSTO CAN_PRECIO_TOTAL,FEC_EMISION FECHA	
	from alm.REGISTRO_KARDEX(nolock)
	where TIPO_KX =  @PROCESO 
	and OPERACION like '%VENTA%'
	and fec_emision BETWEEN @FEC_INI and @FEC_FIN
	and COD_EMPR = @COD_EMPR
	and COD_CENTRO = @COD_CENTRO
	and cod_activo = 1
END
