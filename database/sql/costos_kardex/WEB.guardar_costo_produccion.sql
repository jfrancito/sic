-- ============================================================================
-- Procedimiento : WEB.guardar_costo_produccion
-- Exportado el  : 2026-12-29 22:33:39
-- Últ. modif BD : 2026-10-04 05:48:07.403
-- Invocado por  : ProcesarKardexHelpersTrait.php
-- ============================================================================

CREATE PROCEDURE web.guardar_costo_produccion
(
    @COD_EMPR   VARCHAR(16),
    @COD_CENTRO VARCHAR(16),
    @ANIO       INT,
    @MES        INT
)
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        BEGIN TRAN;

        /* ======================================
           1. CREAR TABLA TEMPORAL PRODUCCIONES
        ====================================== */
        IF OBJECT_ID('tempdb..#PRODUCCIONES') IS NOT NULL
            DROP TABLE #PRODUCCIONES;

        SELECT DISTINCT COD_PRODUCCION
        INTO #PRODUCCIONES
        FROM alm.REGISTRO_KARDEX
        WHERE COD_EMPR   = @COD_EMPR
          AND COD_CENTRO = @COD_CENTRO
          AND YEAR(FEC_EMISION)  = @ANIO
          AND MONTH(FEC_EMISION) = @MES;

        /* ======================================
           2. DELETE COSTO CALCULADO
        ====================================== */
        DELETE t3
        FROM WEB.costo_produccion_calculado t3
        INNER JOIN #PRODUCCIONES p
            ON t3.produccion_id = p.COD_PRODUCCION;

        /* ======================================
           3. INSERT COSTO CALCULADO CON COLUMNAS EXPLICITAS
        ====================================== */
        INSERT INTO WEB.costo_produccion_calculado (produccion_id, tipo, tipo_det, producto_id, nro_item, can_kg, costo, valor, fecha_mod, activo, fecha)
        SELECT t1.produccion_id, t1.tipo, t1.tipo_det, t1.producto_id, t1.nro_item, t1.can_kg, t1.costo, t1.valor, t1.fecha_mod, t1.activo, t1.fecha
        FROM WEB.costo_produccion_detalle t1
        INNER JOIN #PRODUCCIONES p
            ON t1.produccion_id = p.COD_PRODUCCION
        WHERE t1.VALOR <> 0;

        COMMIT TRAN;

    END TRY
    BEGIN CATCH

        IF @@TRANCOUNT > 0
            ROLLBACK TRAN;

        THROW;

    END CATCH

END
