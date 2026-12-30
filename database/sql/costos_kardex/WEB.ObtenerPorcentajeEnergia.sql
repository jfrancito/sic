-- ============================================================================
-- Procedimiento : WEB.ObtenerPorcentajeEnergia
-- Exportado el  : 2026-12-29 22:33:40
-- Últ. modif BD : 2026-05-19 11:48:55.960
-- Invocado por  : ProcesarKardexMotorTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php
-- ============================================================================

CREATE procedure WEB.ObtenerPorcentajeEnergia
(		
	@COD_EMPR VARCHAR(16) = '',
    @COD_CENTRO VARCHAR(16) = '',
	@PROCESO VARCHAR(20) = ''
)
as
	select replace(t2.NOM_PROCESO,' ','') PROCESO, sum(t1.CAN_PORCENTAJE) CAN_PORCENTAJE from con.ENERGIA_PROCESO t1
	inner join prd.PROCESO t2 on t1.COD_PROCESO = t2.COD_PROCESO
	where cod_empr = @COD_EMPR
		and cod_centro = IIF(@COD_CENTRO <> '', @COD_CENTRO, cod_centro)
		AND replace(t2.NOM_PROCESO,' ','') = IIF( @PROCESO <> '', @PROCESO, replace(t2.NOM_PROCESO,' ',''))
	and t1.COD_ESTADO = 1 and t2.COD_ESTADO =1
	GROUP by t2.NOM_PROCESO
