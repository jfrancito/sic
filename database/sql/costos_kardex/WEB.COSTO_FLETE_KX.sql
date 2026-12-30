-- ============================================================================
-- Procedimiento : WEB.COSTO_FLETE_KX
-- Exportado el  : 2026-12-29 22:33:39
-- Últ. modif BD : 2026-03-17 08:20:17.223
-- Invocado por  : CostoProduccionRecalculoTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.COSTO_FLETE_KX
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
		SELECT *, month(C.FEC_CTT) NRO_MES,  'FLE0001' COD_SERVICIO, C.CAN_CTT TOTAL  
			, DOC.TXT_CATEGORIA_MONEDA MONEDA
		FROM dbo.COSTO_FLETE_KX(nolock) C
		INNER JOIN CMP.DOCUMENTO_CTBLE(nolock) DOC ON C.COD_DOC_CTT = DOC.COD_DOCUMENTO_CTBLE
		WHERE C.COD_EMPR = IIF(@COD_EMPR<>'', @COD_EMPR, C.COD_EMPR)
		AND C.COD_CENTRO = IIF(@COD_CENTRO<>'', @COD_CENTRO, C.COD_CENTRO)
		AND C.FEC_CTT BETWEEN @FEC_INI AND @FEC_FIN
	END
	ELSE
		BEGIN
			SELECT SUM(CAN_CTT) TOTAL
			FROM dbo.COSTO_FLETE_KX(nolock) C
			WHERE C.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, C.COD_EMPR)
			  AND C.COD_CENTRO = IIF(@COD_CENTRO <> '', @COD_CENTRO, C.COD_CENTRO)
			  AND C.FEC_CTT BETWEEN @FEC_INI AND @FEC_FIN;		
		END
END
