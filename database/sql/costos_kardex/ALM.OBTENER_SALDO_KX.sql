-- ============================================================================
-- Procedimiento : ALM.OBTENER_SALDO_KX
-- Exportado el  : 2026-12-29 22:33:36
-- Últ. modif BD : 2026-02-11 17:02:57.967
-- Invocado por  : CostoCascaraTraits.php, KardexCascaraTraits.php
-- ============================================================================

CREATE PROCEDURE ALM.OBTENER_SALDO_KX
(
	@EMPRESA VARCHAR(16) = 'IACHEM0000010394',
	@CENTRO  VARCHAR(16) = 'CEN0000000000001',
	@FECHA   DATE = '20260101',
	@NOM_MAQ VARCHAR(20) = 'cascara'
)
AS
BEGIN
;WITH ULTIMO AS (
		SELECT *,
			   ROW_NUMBER() OVER(
				   PARTITION BY producto_id, centro_id
				   ORDER BY fecha DESC
			   ) rn
		FROM web.kardex_saldo
		WHERE empresa_id = @EMPRESA
		  AND (@CENTRO IS NULL OR @CENTRO = '' OR centro_id = @CENTRO)
		  AND fecha < @FECHA
		  AND proceso = @NOM_MAQ
		  AND activo  = 1
	)
	SELECT 
		t1.*, 
		t2.*, 
		t1.centro_id AS COD_CENTRO,
		t1.cantidad  AS CAN_FIN_MAT,
		t1.costo_uni AS CAN_COSTO
	FROM ULTIMO t1
	INNER JOIN alm.PRODUCTO t2
		ON t1.producto_id = t2.COD_PRODUCTO
	WHERE rn = 1;


	--SELECT * 
	--FROM ALM.FN_OBTENER_SALDO_KX(@EMPRESA, @CENTRO, @FECHA, @NOM_MAQ);

	--select top 1 t1.*, t2.* from web.kardex_saldo t1
	--inner join alm.PRODUCTO t2 on t1.producto_id = t2.COD_PRODUCTO
	--where empresa_id = @EMPRESA
	--and centro_id = @CENTRO and fecha < @FECHA and proceso = @NOM_MAQ
	--and t1.producto_id = 'PRD0000000021925' and t1.activo =1
	--order by t1.fecha desc

	--SELECT t1.*, t2.*, t1.centro_id COD_CENTRO, t1.cantidad CAN_FIN_MAT, t1.costo_uni CAN_COSTO
	--	FROM alm.PRODUCTO t2
	--	CROSS APPLY (
	--		SELECT TOP 1 *
	--		FROM web.kardex_saldo ks
	--		WHERE ks.producto_id = t2.COD_PRODUCTO
	--		  AND ks.empresa_id  = @EMPRESA
	--		  AND ks.centro_id   = @CENTRO
	--		  AND ks.fecha < @FECHA
	--		  AND ks.proceso     = @NOM_MAQ
	--		  AND ks.activo      = 1
	--		ORDER BY ks.fecha DESC
	--	) t1;

END
