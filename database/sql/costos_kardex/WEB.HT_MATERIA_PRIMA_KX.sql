-- ============================================================================
-- Procedimiento : WEB.HT_MATERIA_PRIMA_KX
-- Exportado el  : 2026-12-29 22:33:39
-- Últ. modif BD : 2026-05-19 11:47:41.837
-- Invocado por  : CostoProduccionTraits.php, ResumenCostoTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.HT_MATERIA_PRIMA_KX
    (
    	 @COD_EMPR VARCHAR(16) = 'IACHEM0000010394',
    	 @COD_CENTRO VARCHAR(16) = 'CEN0000000000001',
    	 @FEC_INI DATE = '20250101',
    	 @FEC_FIN DATE = '20250131',
    	 @PROCESO VARCHAR(50) = 'PILADO'
    )
    AS
    BEGIN 	
    	select t1.*, MONTH(FEC_EMISION) NRO_MES, CAN_PRODUCTO * CAN_PRECIO_COSTO CAN_PRECIO_TOTAL,FEC_EMISION FECHA, T2.NOM_ALMACEN
    	from alm.REGISTRO_KARDEX(nolock) T1
    	INNER JOIN ALM.ALMACEN(NOLOCK) T2 ON T1.COD_ALMACEN = T2.COD_ALMACEN
    	where T1.OPERACION like '%CONSUMO%' + IIF(@PROCESO<>'',@PROCESO,'')
    	and T1.fec_emision BETWEEN @FEC_INI and @FEC_FIN
    	and T1.COD_EMPR = @COD_EMPR
    	and T1.COD_CENTRO = IIF(@COD_CENTRO <> '', @COD_CENTRO, T1.COD_CENTRO)
    	and T1.cod_activo = 1
    	and t1.TIPO_KX not in ('ENVASES','BOBINAS','COMPRAS_ENVASES')
    END
