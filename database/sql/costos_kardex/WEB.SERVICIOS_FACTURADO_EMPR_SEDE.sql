-- ============================================================================
-- Procedimiento : WEB.SERVICIOS_FACTURADO_EMPR_SEDE
-- Exportado el  : 2026-12-29 22:33:41
-- Últ. modif BD : 2026-01-23 16:21:49.400
-- Invocado por  : ProcesarKardexFondoCommand.php
-- ============================================================================

CREATE PROCEDURE WEB.SERVICIOS_FACTURADO_EMPR_SEDE
(
	@FEC_INI DATE = ''
)
AS
BEGIN 
	select COD_EMPR, COD_CENTRO from dbo.ServiciosFacturacion(nolock) P
			where MES = MONTH(@FEC_INI)
			AND ANIO = YEAR(@FEC_INI)
		
	group by COD_EMPR, COD_CENTRO
	order by COD_EMPR desc
END
