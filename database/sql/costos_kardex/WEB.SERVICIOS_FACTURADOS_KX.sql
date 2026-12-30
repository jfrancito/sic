-- ============================================================================
-- Procedimiento : WEB.SERVICIOS_FACTURADOS_KX
-- Exportado el  : 2026-12-29 22:33:41
-- Últ. modif BD : 2025-11-26 03:28:14.223
-- Invocado por  : CostoProduccionRecalculoTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.SERVICIOS_FACTURADOS_KX
(
	 @TIPO VARCHAR(1) = '',
	 @COD_EMPR VARCHAR(16) = '',
	 @COD_CENTRO VARCHAR(16) = '',
	 @FEC_INI DATE = '',
	 @FEC_FIN DATE= '',
	 @PROCESO VARCHAR(20) = ''
)
AS
BEGIN 
    IF @TIPO = 'S'  -- SUMA
	BEGIN
		select sum(P.monto) MONTO from dbo.ServiciosFacturacion(nolock) P
		where MES = MONTH(@FEC_INI)
		AND ANIO = YEAR(@FEC_INI)
		and cod_proceso = (select cod_proceso from prd.PROCESO where UPPER(REPLACE(NOM_PROCESO, ' ', '')) = @PROCESO and COD_ESTADO = 1)
		AND P.COD_EMPR = @COD_EMPR
		AND P.COD_CENTRO = IIF (@COD_CENTRO<> '', @COD_CENTRO, P.COD_CENTRO)		
	END
	ELSE
	BEGIN
		select * from dbo.ServiciosFacturacion(nolock) P
		where MES = MONTH(@FEC_INI)
		AND ANIO = YEAR(@FEC_INI)
		and cod_proceso = (select cod_proceso from prd.PROCESO where UPPER(REPLACE(NOM_PROCESO, ' ', '')) = @PROCESO and COD_ESTADO = 1)
		AND P.COD_EMPR = @COD_EMPR
		AND P.COD_CENTRO = IIF (@COD_CENTRO<> '', @COD_CENTRO, P.COD_CENTRO)	
	END
END
