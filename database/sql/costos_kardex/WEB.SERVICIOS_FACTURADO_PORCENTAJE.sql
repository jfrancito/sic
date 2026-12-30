-- ============================================================================
-- Procedimiento : WEB.SERVICIOS_FACTURADO_PORCENTAJE
-- Exportado el  : 2026-12-29 22:33:41
-- Últ. modif BD : 2026-01-19 22:19:25.000
-- Invocado por  : CostoProduccionRecalculoCostoServTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.SERVICIOS_FACTURADO_PORCENTAJE
(
	 @COD_EMPR VARCHAR(16) = '',
	 @COD_CENTRO VARCHAR(16) = '',
	 @FEC_INI DATE = '',
	 @FEC_FIN DATE= '',
	 @PROCESO VARCHAR(20) = ''
)
AS
BEGIN 
		select sum(P.monto) MONTO from dbo.ServiciosFacturacion(nolock) P
		where MES = MONTH(@FEC_INI)
		AND ANIO = YEAR(@FEC_INI)
		and cod_proceso = (select cod_proceso from prd.PROCESO where UPPER(REPLACE(NOM_PROCESO, ' ', '')) = @PROCESO and COD_ESTADO = 1)
		AND P.COD_EMPR = @COD_EMPR
		AND P.COD_CENTRO = IIF (@COD_CENTRO<> '', @COD_CENTRO, P.COD_CENTRO)		
END
