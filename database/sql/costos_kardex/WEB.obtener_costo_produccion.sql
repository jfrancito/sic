-- ============================================================================
-- Procedimiento : WEB.obtener_costo_produccion
-- Exportado el  : 2026-12-29 22:33:40
-- Últ. modif BD : 2026-03-18 03:40:23.710
-- Invocado por  : CostoProduccionRecalculoCostoServTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.obtener_costo_produccion
(
	 @TIPO VARCHAR(1) = '',
	 @COD_EMPR VARCHAR(16) = 'IACHEM0000007086',
	 @COD_CENTRO VARCHAR(16) = 'CEN0000000000004',
	 @FEC_INI DATE = '20251001',
	 @FEC_FIN DATE= '20251031',
	 @PROCESO VARCHAR(20) = 'pilado'
)
AS
BEGIN 	
  IF @TIPO = 'S'  -- SUMA
	BEGIN
		SELECT sum(t1.valor) valor
		FROM WEB.costo_produccion_calculado(NOLOCK) t1
		inner join ( select DISTINCT(COD_PRODUCCION) from dbo.tb_DatosKardex(NOLOCK) where COD_EMPR = @COD_EMPR and COD_CENTRO = @COD_CENTRO 
				and FEC_EMISION BETWEEN  @FEC_INI and @FEC_FIN and proceso = @proceso ) as t2 on t1.produccion_id = t2.COD_PRODUCCION
		WHERE VALOR <> 0 AND activo=1 and tipo_det in ('AUX','ENE','MNO', 'DEP')
	END
	ELSE
	BEGIN
		select * from web.costo_produccion_calculado(nolock) 
		where produccion_id = @PROCESO
		AND activo=1 and tipo_det in ('AUX','ENE','MNO', 'DEP')
	END
END
