-- ============================================================================
-- Procedimiento : WEB.PRODUCCION_TOTAL_MES
-- Exportado el  : 2026-12-29 22:33:41
-- Últ. modif BD : 2025-11-18 18:44:14.200
-- Invocado por  : CostoProduccionRecalculoTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.PRODUCCION_TOTAL_MES
(
	 @TIPO VARCHAR(1) = '',
	 @COD_EMPR VARCHAR(16) = '',
	 @COD_CENTRO VARCHAR(16) = '',
	 @FEC_INI DATE = '',
	 @FEC_FIN DATE= ''
)
AS
BEGIN 
    IF @TIPO = 'S'  -- SUMA
	BEGIN
		select sum(P.CAN_PRODUCTO) CAN_PRODUCTO from dbo.tb_DatosKardex(nolock) P
		where FEC_EMISION BETWEEN @FEC_INI AND @FEC_FIN
		and operacion in (select UPPER(REPLACE(NOM_PROCESO, ' ', ''))  from prd.PROCESO where COD_ESTADO = 1)
		AND P.COD_EMPR = @COD_EMPR
		AND P.COD_CENTRO = IIF (@COD_CENTRO<> '', @COD_CENTRO, P.COD_CENTRO)		
	END
	ELSE
	BEGIN
		select * from dbo.tb_DatosKardex(nolock) P
		where FEC_EMISION BETWEEN @FEC_INI AND @FEC_FIN
		and operacion in (select UPPER(REPLACE(NOM_PROCESO, ' ', '')) from prd.PROCESO where COD_ESTADO = 1)
		AND P.COD_EMPR = @COD_EMPR
		AND P.COD_CENTRO = IIF (@COD_CENTRO<> '', @COD_CENTRO, P.COD_CENTRO)
	END
END
