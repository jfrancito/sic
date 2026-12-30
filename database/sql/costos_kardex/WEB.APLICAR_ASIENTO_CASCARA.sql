-- ============================================================================
-- Procedimiento : WEB.APLICAR_ASIENTO_CASCARA
-- Exportado el  : 2026-12-29 22:33:37
-- Últ. modif BD : 2026-11-04 08:26:11.573
-- Invocado por  : CostoCascaraTraits.php
-- ============================================================================

CREATE PROCEDURE [WEB].[APLICAR_ASIENTO_CASCARA]
    @COD_EMPR    VARCHAR(16),
    @COD_CENTRO  VARCHAR(16),
    @COD_ANIO    VARCHAR(4),
    @COD_MES     VARCHAR(2),
    @COD_USUARIO VARCHAR(16) = 'AUTOMATICO'
AS
BEGIN TRY
    SET NOCOUNT ON;

    DECLARE @COD_PERIODO CHAR(16);
    DECLARE @FEC_INI DATE;
    DECLARE @FEC_FIN DATE;
    DECLARE @FEC_EMISION DATE;
    DECLARE @TXT_MODELO_ASIENTO VARCHAR(128) = '';
    DECLARE @TXT_ABREVIATURA VARCHAR(16) = '';
    DECLARE @TOTAL_CONSUMO DECIMAL(18, 4) = 0.0000;
    DECLARE @p2 VARCHAR(16) = '';
    DECLARE @p3 VARCHAR(16) = '';
    DECLARE @CAN_TIPO_CAMBIO DECIMAL(18, 4) = 1.0000;
    DECLARE @COD_CATEGORIA_MONEDA CHAR(16) = 'MON0000000000001';
    DECLARE @TXT_CATEGORIA_MONEDA VARCHAR(128) = 'SOLES';
    DECLARE @TXT_GLOSA VARCHAR(MAX);
    DECLARE @COD_ASIENTO_MODELO_ID CHAR(16) = '';
    DECLARE @COD_TIPO_ASIENTO VARCHAR(16) = '';
    DECLARE @TXT_CATEGORIA_ASIENTO VARCHAR(MAX) = '';
    DECLARE @COD_EMPR_CLI CHAR(16) = '';
    DECLARE @TXT_EMPR_CLI CHAR(128) = '';
    DECLARE @COD_CUENTA_61 VARCHAR(16) = '';
    DECLARE @TXT_GLOSA_61 VARCHAR(MAX) = 'Variación de Inventarios - Arroz Cáscara';
    DECLARE @COD_CUENTA_24 VARCHAR(16) = '';
    DECLARE @TXT_GLOSA_24 VARCHAR(MAX) = 'Materia Prima - Arroz Cáscara';
    DECLARE @CAN_DEBE_ME DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_HABER_ME DECIMAL(18, 4) = 0.0000;
    DECLARE @COD_CATEGORIA_MONEDA_CONVERSION VARCHAR(16) = '';
    DECLARE @TXT_CATEGORIA_MONEDA_CONVERSION VARCHAR(MAX) = '';

    -- 1. Obtener período contable y rango de fechas
    SELECT TOP 1 
        @COD_PERIODO = COD_PERIODO, 
        @FEC_INI     = FEC_INICIO, 
        @FEC_FIN     = FEC_FIN
    FROM CON.PERIODO (NOLOCK)
    WHERE COD_ANIO = @COD_ANIO
      AND COD_MES  = @COD_MES
      AND COD_EMPR = @COD_EMPR;

    IF @COD_PERIODO IS NULL OR @COD_PERIODO = ''
    BEGIN
        SELECT 'ERROR' AS ESTADO, 'No se encontró el período contable para el año ' + @COD_ANIO + ' y mes ' + @COD_MES AS MENSAJE, '' AS COD_ASIENTO, 0.0000 AS TOTAL;
        RETURN;
    END;

    SET @FEC_EMISION = @FEC_FIN;

    -- 2. Calcular el total acumulado de Consumo de Arroz Cáscara en ALM.REGISTRO_KARDEX
    SELECT @TOTAL_CONSUMO = ISNULL(SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO), 0.0000)
    FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
    WHERE RK.TIPO = 'S'
      AND RK.TIPO_KX IN ('CASCARA', 'CASCARA_UNION')
      AND (RK.OPERACION LIKE '%CONSUMO%' AND RK.OPERACION NOT LIKE N'%UNIÓN%')
      AND (RK.NOM_PRODUCTO LIKE '%CASCARA%' OR RK.NOM_PRODUCTO LIKE '%CÁSCARA%')
      AND RK.FEC_EMISION BETWEEN @FEC_INI AND @FEC_FIN
      AND RK.COD_EMPR   = @COD_EMPR
      AND RK.COD_CENTRO = @COD_CENTRO
      AND RK.COD_ACTIVO = 1;

    -- 3. Anulación preventiva de asientos previos de consumo de cáscara en el período/centro (Evitar duplicados)
    UPDATE WEB.asientomovimientos
    SET COD_ESTADO = 0
    WHERE COD_ASIENTO IN (
        SELECT COD_ASIENTO 
        FROM WEB.asientos (NOLOCK)
        WHERE COD_EMPR   = @COD_EMPR
          AND COD_CENTRO = @COD_CENTRO
          AND COD_PERIODO = @COD_PERIODO
          AND TXT_REFERENCIA = 'SALIDAS'
          AND TXT_TIPO_REFERENCIA = 'OPERACION'
          AND COD_ESTADO = 1
    );

    UPDATE WEB.asientos
    SET COD_ESTADO = 0
    WHERE COD_EMPR   = @COD_EMPR
      AND COD_CENTRO = @COD_CENTRO
      AND COD_PERIODO = @COD_PERIODO
      AND TXT_REFERENCIA = 'SALIDAS'
      AND TXT_TIPO_REFERENCIA = 'OPERACION'
      AND COD_ESTADO = 1;

    -- Si no hay consumo valorizado, terminar limpiamente tras anular cualquier asiento previo
    IF @TOTAL_CONSUMO <= 0.0000
    BEGIN
        SELECT 'SIN_MOVIMIENTO' AS ESTADO, 'No hay consumo valorizado de arroz cáscara para el período.' AS MENSAJE, '' AS COD_ASIENTO, 0.0000 AS TOTAL;
        RETURN;
    END;

    -- 4. Obtener Abreviatura de Empresa y Modelo de Asiento
    SELECT TOP 1 
        @TXT_ABREVIATURA  = ISNULL(TXT_ABREVIATURA, ''),
        @COD_EMPR_CLI     = COD_EMPR,
        @TXT_EMPR_CLI     = NOM_EMPR
    FROM STD.EMPRESA (NOLOCK)
    WHERE COD_EMPR = @COD_EMPR;

    SET @TXT_MODELO_ASIENTO = @TXT_ABREVIATURA + '_CONSUMO_MATERIA_PRIMA';

    SELECT TOP 1
        @COD_ASIENTO_MODELO_ID = ASTMOD.id,
        @COD_TIPO_ASIENTO      = ASTMOD.tipo_asiento_id,
        @TXT_CATEGORIA_ASIENTO = CAT.NOM_CATEGORIA
    FROM WEB.asientomodelos AS ASTMOD (NOLOCK)
    INNER JOIN CMP.CATEGORIA AS CAT (NOLOCK) ON CAT.COD_CATEGORIA = ASTMOD.tipo_asiento_id
    WHERE ASTMOD.empresa_id = @COD_EMPR
      AND ASTMOD.nombre     = @TXT_MODELO_ASIENTO
      AND ASTMOD.activo     = 1
    ORDER BY CASE WHEN ASTMOD.anio = @COD_ANIO THEN 1 ELSE 0 END DESC, ASTMOD.anio DESC;

    -- 5. Tipo de Cambio a la fecha de emisión
    SELECT TOP 1 @CAN_TIPO_CAMBIO = ISNULL(CAN_VENTA, 1.0000)
    FROM CMP.TIPO_CAMBIO (NOLOCK)
    WHERE FEC_CAMBIO <= @FEC_EMISION
      AND CAN_VENTA IS NOT NULL
      AND CAN_VENTA <> 0.0000
    ORDER BY FEC_CAMBIO DESC;

    IF @CAN_TIPO_CAMBIO <= 0.0000
        SET @CAN_TIPO_CAMBIO = 1.0000;

    SET @CAN_DEBE_ME  = ROUND(@TOTAL_CONSUMO / @CAN_TIPO_CAMBIO, 4);
    SET @CAN_HABER_ME = @CAN_DEBE_ME;

    -- 6. Glosa del asiento
    SET @TXT_GLOSA = 'ASIENTO INVENTARIO OPERACION: SALIDAS / PERIODO (' +
                     CONVERT(VARCHAR(10), @FEC_INI, 103) + ' - ' +
                     CONVERT(VARCHAR(10), @FEC_FIN, 103) + ')';

    -- 7. Crear Cabecera del Asiento en WEB.asientos
    EXEC WEB.ASIENTOS_IUD_PREFIJO
         @IND_TIPO_OPERACION         = 'I',
         @COD_ASIENTO                = @p2 OUTPUT,
         @COD_EMPR                   = @COD_EMPR,
         @COD_CENTRO                 = @COD_CENTRO,
         @COD_PERIODO                = @COD_PERIODO,
         @COD_CATEGORIA_TIPO_ASIENTO = @COD_TIPO_ASIENTO,
         @TXT_CATEGORIA_TIPO_ASIENTO = @TXT_CATEGORIA_ASIENTO,
         @NRO_ASIENTO                = '',
         @FEC_ASIENTO                = @FEC_EMISION,
         @TXT_GLOSA                  = @TXT_GLOSA,
         @COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025',
         @TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO',
         @COD_CATEGORIA_MONEDA       = @COD_CATEGORIA_MONEDA,
         @TXT_CATEGORIA_MONEDA       = @TXT_CATEGORIA_MONEDA,
         @CAN_TIPO_CAMBIO            = @CAN_TIPO_CAMBIO,
         @CAN_TOTAL_DEBE             = 0,
         @CAN_TOTAL_HABER            = 0,
         @COD_ASIENTO_EXTORNO        = '',
         @COD_ASIENTO_EXTORNADO      = '',
         @IND_EXTORNO                = 0,
         @COD_ASIENTO_MODELO         = @COD_ASIENTO_MODELO_ID,
         @TXT_TIPO_REFERENCIA        = 'OPERACION',
         @TXT_REFERENCIA             = 'SALIDAS',
         @COD_ESTADO                 = 1,
         @COD_USUARIO_REGISTRO       = @COD_USUARIO,
         @COD_MOTIVO_EXTORNO         = DEFAULT,
         @GLOSA_EXTORNO              = DEFAULT,
         @COD_EMPR_CLI               = @COD_EMPR_CLI,
         @TXT_EMPR_CLI               = @TXT_EMPR_CLI,
         @COD_CATEGORIA_TIPO_DOCUMENTO = '',
         @TXT_CATEGORIA_TIPO_DOCUMENTO = '',
         @NRO_SERIE                  = '',
         @NRO_DOC                    = '',
         @FEC_DETRACCION             = NULL,
         @NRO_DETRACCION             = '',
         @CAN_DESCUENTO_DETRACCION   = 0,
         @CAN_TOTAL_DETRACCION       = 0,
         @COD_CATEGORIA_TIPO_DOCUMENTO_REF = '',
         @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = '',
         @NRO_SERIE_REF              = '',
         @NRO_DOC_REF                = '',
         @FEC_VENCIMIENTO            = @FEC_FIN,
         @IND_AFECTO                 = 0,
         @COD_CATEGORIA_MONEDA_CONVERSION = @COD_CATEGORIA_MONEDA_CONVERSION,
         @TXT_CATEGORIA_MONEDA_CONVERSION = @TXT_CATEGORIA_MONEDA_CONVERSION,
         @PREFIJO                    = 'ASCBIV';

    -- 8. Obtener Cuentas Contables y Glosas
    SELECT TOP 1 
        @COD_CUENTA_61 = id, 
        @TXT_GLOSA_61  = ISNULL(nombre, 'Variación de Inventarios - Arroz Cáscara')
    FROM WEB.cuentacontables (NOLOCK)
    WHERE nro_cuenta = '612101'
      AND empresa_id = @COD_EMPR
      AND anio       = @COD_ANIO;

    IF @COD_CUENTA_61 IS NULL OR @COD_CUENTA_61 = ''
    BEGIN
        SELECT TOP 1 
            @COD_CUENTA_61 = id, 
            @TXT_GLOSA_61  = ISNULL(nombre, 'Variación de Inventarios - Arroz Cáscara')
        FROM WEB.cuentacontables (NOLOCK)
        WHERE nro_cuenta = '612101'
          AND empresa_id = @COD_EMPR
        ORDER BY anio DESC;
    END;

    SELECT TOP 1 
        @COD_CUENTA_24 = id, 
        @TXT_GLOSA_24  = ISNULL(nombre, 'Materia Prima - Arroz Cáscara')
    FROM WEB.cuentacontables (NOLOCK)
    WHERE nro_cuenta = '241111'
      AND empresa_id = @COD_EMPR
      AND anio       = @COD_ANIO;

    IF @COD_CUENTA_24 IS NULL OR @COD_CUENTA_24 = ''
    BEGIN
        SELECT TOP 1 
            @COD_CUENTA_24 = id, 
            @TXT_GLOSA_24  = ISNULL(nombre, 'Materia Prima - Arroz Cáscara')
        FROM WEB.cuentacontables (NOLOCK)
        WHERE nro_cuenta = '241111'
          AND empresa_id = @COD_EMPR
        ORDER BY anio DESC;
    END;

    -- 9. Insertar Línea al DEBE (Cuenta 612101)
    SET @p3 = '';
    EXEC WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO
         @IND_TIPO_OPERACION         = 'I',
         @COD_ASIENTO_MOVIMIENTO     = @p3 OUTPUT,
         @COD_EMPR                   = @COD_EMPR,
         @COD_CENTRO                 = @COD_CENTRO,
         @COD_ASIENTO                = @p2,
         @COD_CUENTA_CONTABLE        = @COD_CUENTA_61,
         @TXT_CUENTA_CONTABLE        = '612101',
         @TXT_GLOSA                  = @TXT_GLOSA_61,
         @CAN_DEBE_MN                = @TOTAL_CONSUMO,
         @CAN_HABER_MN               = 0.0000,
         @CAN_DEBE_ME                = @CAN_DEBE_ME,
         @CAN_HABER_ME               = 0.0000,
         @NRO_LINEA                  = 0,
         @COD_CUO                    = '',
         @IND_EXTORNO                = 0,
         @TXT_TIPO_REFERENCIA        = '',
         @TXT_REFERENCIA             = '',
         @COD_ESTADO                 = 1,
         @COD_USUARIO_REGISTRO       = @COD_USUARIO,
         @COD_DOC_CTBLE_REF          = '',
         @COD_ORDEN_REF              = '',
         @PREFIJO                    = 'ASDTIV';

    -- 10. Insertar Línea al HABER (Cuenta 241111)
    SET @p3 = '';
    EXEC WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO
         @IND_TIPO_OPERACION         = 'I',
         @COD_ASIENTO_MOVIMIENTO     = @p3 OUTPUT,
         @COD_EMPR                   = @COD_EMPR,
         @COD_CENTRO                 = @COD_CENTRO,
         @COD_ASIENTO                = @p2,
         @COD_CUENTA_CONTABLE        = @COD_CUENTA_24,
         @TXT_CUENTA_CONTABLE        = '241111',
         @TXT_GLOSA                  = @TXT_GLOSA_24,
         @CAN_DEBE_MN                = 0.0000,
         @CAN_HABER_MN               = @TOTAL_CONSUMO,
         @CAN_DEBE_ME                = 0.0000,
         @CAN_HABER_ME               = @CAN_HABER_ME,
         @NRO_LINEA                  = 1,
         @COD_CUO                    = '',
         @IND_EXTORNO                = 0,
         @TXT_TIPO_REFERENCIA        = '',
         @TXT_REFERENCIA             = '',
         @COD_ESTADO                 = 1,
         @COD_USUARIO_REGISTRO       = @COD_USUARIO,
         @COD_DOC_CTBLE_REF          = '',
         @COD_ORDEN_REF              = '',
         @PREFIJO                    = 'ASDTIV';

    -- 11. Generar Asiento de Destino Automático (Cuentas 901111 Debe y 791101 Haber)
    EXEC WEB.APLICAR_ASIENTO_DESTINO_RECALCULAR_COMPRAS
         @ANIO                   = @COD_ANIO,
         @EMPRESA                = @COD_EMPR,
         @COD_ASIENTO_R          = @p2,
         @COD_ASIENTO_MOVIMIENTO_R = '',
         @COD_USUARIO            = @COD_USUARIO;

    -- 12. Actualizar Totales del Asiento en WEB.asientos
    UPDATE WEB.ASIENTOS
    SET CAN_TOTAL_DEBE          = (SELECT ISNULL(SUM(CAN_DEBE_MN), 0.0000) FROM WEB.ASIENTOMOVIMIENTOS (NOLOCK) WHERE COD_ASIENTO = @p2),
        CAN_TOTAL_HABER         = (SELECT ISNULL(SUM(CAN_HABER_MN), 0.0000) FROM WEB.ASIENTOMOVIMIENTOS (NOLOCK) WHERE COD_ASIENTO = @p2),
        TOTAL_BASE_IMPONIBLE    = 0.0000,
        TOTAL_BASE_INAFECTA     = 0.0000,
        TOTAL_BASE_EXONERADA    = 0.0000,
        TOTAL_IGV               = 0.0000,
        TOTAL_AFECTO_IVAP       = 0.0000,
        TOTAL_IVAP              = 0.0000,
        TOTAL_OTROS_IMPUESTOS   = 0.0000,
        TOTAL_BASE_IMPONIBLE_10 = 0.0000
    WHERE COD_ASIENTO = @p2;

    -- Retornar resultado exitoso
    SELECT 
        'EXITO' AS ESTADO, 
        'Asiento de consumo de cáscara generado exitosamente.' AS MENSAJE, 
        @p2 AS COD_ASIENTO, 
        @TOTAL_CONSUMO AS TOTAL;

END TRY
BEGIN CATCH
    DECLARE @ErrorMessage NVARCHAR(4000);
    DECLARE @ErrorSeverity INT;
    DECLARE @ErrorState INT;
    SELECT 
        @ErrorMessage = ERROR_MESSAGE(), 
        @ErrorSeverity = ERROR_SEVERITY(), 
        @ErrorState = ERROR_STATE();
    RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState);
END CATCH;
