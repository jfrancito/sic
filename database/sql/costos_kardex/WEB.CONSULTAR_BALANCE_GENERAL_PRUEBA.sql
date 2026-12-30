-- ============================================================================
-- Procedimiento : WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA
-- Exportado el  : 2026-12-29 22:33:38
-- Últ. modif BD : 2026-08-25 14:35:58.997
-- Invocado por  : ValidacionCuentasPTTrait.php, CostoProduccionVs90Traits.php, CostoServicioVs70Traits.php, InventarioVs20Traits.php, Distribucion90Traits.php
-- ============================================================================

CREATE PROCEDURE [WEB].[CONSULTAR_BALANCE_GENERAL_PRUEBA]
    @COD_ANIO CHAR(4) = '',
    @COD_EMPRESA VARCHAR(16) = '',
    @COD_PERIODO_INI VARCHAR(16) = '',
    @COD_PERIODO_FIN VARCHAR(16) = '',
    @ENVIO CHAR(1) = 'D'
AS
BEGIN TRY
    SET ANSI_WARNINGS OFF;
    SET NOCOUNT ON;

    -- Ejecutar directamente el cálculo en tiempo real para el rango exacto solicitado
    EXEC [WEB].[GENERAR_BALANCE_GENERAL_V2] 
        @COD_EMPRESA = @COD_EMPRESA,
        @COD_ANIO = @COD_ANIO,
        @COD_PERIODO_INI = @COD_PERIODO_INI,
        @COD_PERIODO_FIN = @COD_PERIODO_FIN,
        @ENVIO = @ENVIO;

END TRY
BEGIN CATCH
    DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
    DECLARE @ErrorSeverity INT = ERROR_SEVERITY();
    DECLARE @ErrorState INT = ERROR_STATE();
    RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState);
END CATCH;
