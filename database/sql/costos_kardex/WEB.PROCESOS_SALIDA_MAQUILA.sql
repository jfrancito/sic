-- ============================================================================
-- Procedimiento : WEB.PROCESOS_SALIDA_MAQUILA
-- Exportado el  : 2026-12-29 22:33:40
-- Últ. modif BD : 2026-04-08 11:58:37.410
-- Invocado por  : ProcesarKardexHelpersTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php
-- ============================================================================

--SP_HELPTEXT 'WEB.PROCESOS_SALIDA_MAQUILA'
CREATE PROCEDURE WEB.PROCESOS_SALIDA_MAQUILA
(
	 @TIPO VARCHAR(1) = '',
	 @COD_EMPR VARCHAR(16) = 'IACHEM0000010394',
	 @COD_CENTRO VARCHAR(16) = 'CEN0000000000001',
	 @FEC_INI DATE = '20260101',
	 @FEC_FIN DATE = '20260131',
	 @PROCESO VARCHAR(50) = 'PILADO',
	 @ES_CONSUMO VARCHAR(1) = '0'
)
AS
BEGIN 	
	if(@TIPO = 'S')
	begin
		select 	REPLACE(operacion, 'CONSUMO ', '') PROCESO_SALIDA, * , MONTH(FEC_EMISION) NRO_MES, CAN_PRODUCTO * CAN_PRECIO_COSTO CAN_PRECIO_TOTAL,FEC_EMISION FECHA	
		from alm.REGISTRO_KARDEX(nolock)
		where TIPO_KX =  @PROCESO 
		and OPERACION like '%CONSUMO%'
		and fec_emision BETWEEN @FEC_INI and @FEC_FIN
		and COD_EMPR = @COD_EMPR
		and COD_CENTRO = @COD_CENTRO
		and cod_activo = 1
		UNION ALL
		select REPLACE(operacion, 'CONSUMO ', '') PROCESO_SALIDA, * , MONTH(FEC_EMISION) NRO_MES, CAN_PRODUCTO * CAN_PRECIO_COSTO CAN_PRECIO_TOTAL,FEC_EMISION FECHA	
		from alm.REGISTRO_KARDEX(nolock)
		where TIPO_KX =  @PROCESO 
		and (OPERACION NOT like '%CONSUMO%' and OPERACION NOT like '%VENTA%' )
		and tipo = 'S'
		and fec_emision BETWEEN @FEC_INI and @FEC_FIN
		and COD_EMPR = @COD_EMPR
		and COD_CENTRO = iif(@COD_CENTRO<>'', @COD_CENTRO, COD_CENTRO)
		and cod_activo = 1
	end 
	else if(@TIPO = 'T')
	begin	 
		select LTRIM(PROCESO) PROCESO, LTRIM(PROCESO_SALIDA) PROCESO_SALIDA, NRO_MES, sum(CAN_PRECIO_TOTAL) CAN_PRECIO_TOTAL from (
			select TIPO_KX PROCESO,	REPLACE(operacion, 'CONSUMO ', 'SALIDA ') PROCESO_SALIDA,  MONTH(FEC_EMISION) NRO_MES, CAN_PRODUCTO * CAN_PRECIO_COSTO CAN_PRECIO_TOTAL,FEC_EMISION FECHA	
				from alm.REGISTRO_KARDEX(nolock)
				where TIPO_KX =  @PROCESO 
				and OPERACION like '%CONSUMO%'
				--and (TIPO_KX = 'PILADO' AND OPERACION LIKE '%CONSUMO%') 
				and fec_emision BETWEEN @FEC_INI and @FEC_FIN
				and COD_EMPR = @COD_EMPR
				and COD_CENTRO = iif(@COD_CENTRO<>'', @COD_CENTRO, COD_CENTRO)
				and cod_activo = 1
				UNION ALL
			select  LTRIM(TIPO_KX) PROCESO, LTRIM(REPLACE(iif(operacion='VENTA','CV',OPERACION), 'CONSUMO ', '')) PROCESO_SALIDA, MONTH(FEC_EMISION) NRO_MES, CAN_PRODUCTO * CAN_PRECIO_COSTO CAN_PRECIO_TOTAL,FEC_EMISION FECHA	
				from alm.REGISTRO_KARDEX(nolock)
				where TIPO_KX =  @PROCESO 
				and (OPERACION NOT like '%CONSUMO%' )
				and tipo = 'S'
				and fec_emision BETWEEN @FEC_INI and @FEC_FIN
				and COD_EMPR = @COD_EMPR
				and COD_CENTRO = iif(@COD_CENTRO<>'', @COD_CENTRO, COD_CENTRO)
				and cod_activo = 1
		) as x group by PROCESO, PROCESO_SALIDA, x.NRO_MES
	end
END
