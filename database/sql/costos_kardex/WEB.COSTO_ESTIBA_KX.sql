-- ============================================================================
-- Procedimiento : WEB.COSTO_ESTIBA_KX
-- Exportado el  : 2026-12-29 22:33:38
-- Últ. modif BD : 2026-03-17 08:27:41.513
-- Invocado por  : CostoProduccionRecalculoTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.COSTO_ESTIBA_KX
(		
	@TIPO CHAR(1), 
    @COD_EMPR VARCHAR(16) = '',
    @COD_CENTRO VARCHAR(16) = '',
    @FEC_INI DATE,
    @FEC_FIN DATE
)
AS
BEGIN
	
	IF(@TIPO = 'I')
	BEGIN
		SELECT *, month(C.FECHA) NRO_MES,  'FLE0001' COD_SERVICIO, C.IMPORTE TOTAL  
			, DOC.TXT_CATEGORIA_MONEDA MONEDA
		FROM dbo.COSTO_ESTIBA_KX(nolock) C
		INNER JOIN CMP.DOCUMENTO_CTBLE(nolock) DOC ON C.CODIGO = DOC.COD_DOCUMENTO_CTBLE
		WHERE C.COD_EMPR = IIF(@COD_EMPR<>'', @COD_EMPR, C.COD_EMPR)
		AND C.COD_CENTRO = IIF(@COD_CENTRO<>'', @COD_CENTRO, C.COD_CENTRO)
		AND C.FECHA BETWEEN @FEC_INI AND @FEC_FIN
	END
	ELSE
		BEGIN
			SELECT SUM(IMPORTE) TOTAL
			FROM dbo.COSTO_ESTIBA_KX(nolock)  C
			WHERE C.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, C.COD_EMPR)
			  AND C.COD_CENTRO = IIF(@COD_CENTRO <> '', @COD_CENTRO, C.COD_CENTRO)
			  AND C.FECHA BETWEEN @FEC_INI AND @FEC_FIN;
		END

END
