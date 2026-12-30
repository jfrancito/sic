-- ============================================================================
-- Procedimiento : WEB.APLICAR_ASIENTO_MAQUILA
-- Exportado el  : 2026-12-29 22:33:38
-- Últ. modif BD : 2026-12-12 11:07:41.560
-- Invocado por  : CostoMaquilaTraits.php
-- ============================================================================

-- =========================================================================================
-- Procedimiento Almacenado: [WEB].[APLICAR_ASIENTO_MAQUILA]
-- Descripción: Genera y actualiza directamente los asientos contables de Kardex para 
--              Productos Terminados y Maquilas (Envases, Bobinas, Materiales, Servicios, 
--              Producción y Costo de Ventas PT/Subproductos/Mercaderías).
--              Implementación NATIVA directa (sin depender de APLICAR_ASIENTO_KARDEX_NUEVO).
--              TODAS las operaciones filtran estrictamente por @COD_CENTRO.
-- =========================================================================================

CREATE PROCEDURE [WEB].[APLICAR_ASIENTO_MAQUILA]
    @COD_EMPR    VARCHAR(16),
    @COD_CENTRO  VARCHAR(16),
    @COD_ANIO    VARCHAR(4),
    @COD_MES     VARCHAR(2),
    @COD_USUARIO VARCHAR(16) = 'AUTOMATICO'
AS
BEGIN TRY
    SET NOCOUNT ON;

    DECLARE @max INT = 0;
    DECLARE @contador INT = 1;
    DECLARE @max01 INT = 0;
    DECLARE @contador01 INT = 1;
    DECLARE @contadorpro INT = 0;
    DECLARE @nro_cuenta VARCHAR(20);
    DECLARE @partida_id CHAR(16);
    DECLARE @p3 CHAR(16);
    DECLARE @p2 CHAR(16);
    DECLARE @COD_ASIENTO_MODELO_ID CHAR(16);
    DECLARE @COD_USUARIO_CREACION_AUD CHAR(16) = @COD_USUARIO;
    DECLARE @COD_PERIODO CHAR(16);
    DECLARE @FEC_INI DATE;
    DECLARE @FEC_FIN DATE;
    DECLARE @FEC_EMISION DATE;
    DECLARE @TXT_GLOSA VARCHAR(MAX);
    DECLARE @COD_CATEGORIA_MONEDA CHAR(16) = 'MON0000000000001';
    DECLARE @TXT_CATEGORIA_MONEDA VARCHAR(128) = 'SOLES';
    DECLARE @CAN_TIPO_CAMBIO DECIMAL(18, 4) = 1.0000;
    DECLARE @CAN_TOTAL DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_TOTAL_DEBE DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_TOTAL_HABER DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_IMPUESTO_VTA DECIMAL(18, 4) = 0.0000;
    DECLARE @COD_CUENTA_CONTABLE CHAR(16);
    DECLARE @CAN_DEBE_MN DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_HABER_MN DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_DEBE_ME DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_HABER_ME DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_VALOR DECIMAL(18, 4);
    DECLARE @CAN_DEBE DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_HABER DECIMAL(18, 4) = 0.0000;
    DECLARE @COD_EMPR_CLI CHAR(16) = '';
    DECLARE @TXT_EMPR_CLI CHAR(128) = '';
    DECLARE @COD_CATEGORIA_TIPO_DOCUMENTO CHAR(16) = '';
    DECLARE @TXT_CATEGORIA_TIPO_DOCUMENTO CHAR(128) = '';
    DECLARE @NRO_SERIE VARCHAR(8) = '';
    DECLARE @NRO_DOC VARCHAR(16) = '';
    DECLARE @FEC_DETRACCION DATE;
    DECLARE @NRO_DETRACCION VARCHAR(50) = '';
    DECLARE @CAN_DESCUENTO_DETRACCION DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_TOTAL_DETRACCION DECIMAL(18, 4) = 0.0000;
    DECLARE @COD_CATEGORIA_TIPO_DOCUMENTO_REF CHAR(16) = '';
    DECLARE @TXT_CATEGORIA_TIPO_DOCUMENTO_REF VARCHAR(MAX) = '';
    DECLARE @NRO_SERIE_REF VARCHAR(8) = '';
    DECLARE @NRO_DOC_REF VARCHAR(16) = '';
    DECLARE @FEC_VENCIMIENTO DATE;
    DECLARE @IND_AFECTO INT = 0;
    DECLARE @COD_CATEGORIA_MONEDA_CONVERSION CHAR(16) = '';
    DECLARE @TXT_CATEGORIA_MONEDA_CONVERSION VARCHAR(128) = '';
    DECLARE @COD_TIPO_ASIENTO VARCHAR(16);
    DECLARE @TXT_CATEGORIA_ASIENTO VARCHAR(MAX);
    DECLARE @TXT_MODELO_ASIENTO VARCHAR(MAX) = '';
    DECLARE @TXT_REFERENCIA VARCHAR(MAX) = '';
    DECLARE @TXT_GLOSA_CUENTA VARCHAR(MAX);
    DECLARE @TXT_ABREVIATURA VARCHAR(16) = '';
    DECLARE @IND_ANTICIPO INT = 0;
    DECLARE @IND_GRATUITO INT = 0;
    DECLARE @IND_TIPO_CLIENTE INT = 0;
    DECLARE @IND_MATERIAL_SERVICIO VARCHAR(16) = 'M';
    DECLARE @SUM_CAN_DEBE_MN DECIMAL(18, 4) = 0.0000;
    DECLARE @SUM_CAN_HABER_MN DECIMAL(18, 4) = 0.0000;
    DECLARE @SUM_CAN_DEBE_ME DECIMAL(18, 4) = 0.0000;
    DECLARE @SUM_CAN_HABER_ME DECIMAL(18, 4) = 0.0000;
    DECLARE @COD_ASIENTO_MOVIMIENTO_CEN VARCHAR(16) = '';
    DECLARE @IND_PRODUCTO INT = 0;

    -- 1. Obtener período contable y fechas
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
        SELECT 0 AS IND_TIPO, 'ERROR' AS OPERACION, 'ERROR' AS ESTADO, '' AS COD_ASIENTO, 0.0000 AS TOTAL,
               'No se encontró el período contable para el año ' + @COD_ANIO + ' y mes ' + @COD_MES AS MENSAJE;
        RETURN;
    END;

    SET @FEC_EMISION = @FEC_FIN;
    SET @FEC_VENCIMIENTO = @FEC_FIN;

    SELECT TOP 1 
        @TXT_ABREVIATURA = ISNULL(TXT_ABREVIATURA, ''),
        @COD_EMPR_CLI    = COD_EMPR,
        @TXT_EMPR_CLI    = NOM_EMPR,
        @IND_TIPO_CLIENTE = ISNULL(IND_RELACIONADO, 0)
    FROM STD.EMPRESA (NOLOCK)
    WHERE COD_EMPR = @COD_EMPR;

    SELECT TOP 1 @CAN_TIPO_CAMBIO = ISNULL(CAN_VENTA, 1.0000)
    FROM CMP.TIPO_CAMBIO (NOLOCK)
    WHERE FEC_CAMBIO <= @FEC_EMISION
      AND CAN_VENTA IS NOT NULL
      AND CAN_VENTA <> 0.0000
    ORDER BY FEC_CAMBIO DESC;

    IF @CAN_TIPO_CAMBIO <= 0.0000
        SET @CAN_TIPO_CAMBIO = 1.0000;

    -- 2. Anulación preventiva de asientos previos exclusivamente en este centro, empresa y período
    UPDATE MOV
    SET COD_ESTADO = 0
    FROM WEB.asientomovimientos MOV
    INNER JOIN WEB.asientos AST ON AST.COD_ASIENTO = MOV.COD_ASIENTO
    WHERE AST.COD_EMPR = @COD_EMPR
      AND AST.COD_CENTRO = @COD_CENTRO
      AND AST.COD_PERIODO = @COD_PERIODO
      AND AST.TXT_TIPO_REFERENCIA = 'OPERACION'
      AND AST.TXT_REFERENCIA IN (
          'ENVASES', 'BOBINAS', 'MATERIALES', 'PRODUCCION_CASCARILLA', 
          'COSTO_CASCARILLA', 'TRANSFERENCIA_IMPORTACION', 'COSTO_VENTA_MERCADERIA', 'NOTAS', 
          'COSTO_ENVASES', 'COSTO_BOBINAS', 'COSTO_FERTILIZANTES', 
          'COSTO_SERVICIO', 'PRODUCCION_SERVICIO', 'COSTO_VENTA_SERVICIO', 
          'PRODUCCION', 'COSTO_VENTA', 'TRANSFERENCIA_TEMPORAL', 'TRANSFERENCIA_PT'
      )
      AND AST.COD_ESTADO = 1;

    UPDATE AST
    SET COD_ESTADO = 0
    FROM WEB.asientos AST
    WHERE AST.COD_EMPR = @COD_EMPR
      AND AST.COD_CENTRO = @COD_CENTRO
      AND AST.COD_PERIODO = @COD_PERIODO
      AND AST.TXT_TIPO_REFERENCIA = 'OPERACION'
      AND AST.TXT_REFERENCIA IN (
          'ENVASES', 'BOBINAS', 'MATERIALES', 'PRODUCCION_CASCARILLA', 
          'COSTO_CASCARILLA', 'TRANSFERENCIA_IMPORTACION', 'COSTO_VENTA_MERCADERIA', 'NOTAS', 
          'COSTO_ENVASES', 'COSTO_BOBINAS', 'COSTO_FERTILIZANTES', 
          'COSTO_SERVICIO', 'PRODUCCION_SERVICIO', 'COSTO_VENTA_SERVICIO', 
          'PRODUCCION', 'COSTO_VENTA', 'TRANSFERENCIA_TEMPORAL', 'TRANSFERENCIA_PT'
      )
      AND AST.COD_ESTADO = 1;

    -- Tabla de resultados
    CREATE TABLE #TBL_RESULTADO_MAQUILA (
        IND_TIPO    INT,
        OPERACION   VARCHAR(64),
        ESTADO      VARCHAR(32),
        COD_ASIENTO VARCHAR(16),
        TOTAL       DECIMAL(18, 4),
        MENSAJE     VARCHAR(500)
    );

    CREATE TABLE #CAT_TIPOS_MAQUILA (
        IND_TIPO  INT,
        OPERACION VARCHAR(64),
        REF_NAME  VARCHAR(64)
    );

    INSERT INTO #CAT_TIPOS_MAQUILA (IND_TIPO, OPERACION, REF_NAME) VALUES
        (1,  'CONSUMO_ENVASES',             'ENVASES'),
        (2,  'CONSUMO_BOBINAS',             'BOBINAS'),
        (3,  'CONSUMO_MATERIALES',          'MATERIALES'),
        (4,  'PRODUCCION_CASCARILLA',       'PRODUCCION_CASCARILLA'),
        (5,  'COSTO_VENTA_CASCARILLA',      'COSTO_CASCARILLA'),
        (6,  'COSTO_VENTA_MERCADERIA',      'COSTO_VENTA_MERCADERIA'),
        (7,  'NOTAS_AJUSTE',                'NOTAS'),
        (8,  'COSTO_VENTA_ENVASES',         'COSTO_ENVASES'),
        (9,  'COSTO_VENTA_BOBINAS',         'COSTO_BOBINAS'),
        (10, 'COSTO_VENTA_FERTILIZANTES',   'COSTO_FERTILIZANTES'),
        (11, 'COSTO_SERVICIO_90_91',        'COSTO_SERVICIO'),
        (12, 'PRODUCCION_SERVICIO',         'PRODUCCION_SERVICIO'),
        (13, 'COSTO_VENTA_SERVICIO',        'COSTO_VENTA_SERVICIO'),
        (14, 'PRODUCCION_PT_SUBPRODUCTOS',  'PRODUCCION'),
        (15, 'COSTO_VENTA_PT_SUBPRODUCTOS', 'COSTO_VENTA');
        -- (16, 'TRANSFERENCIA_TEMPORAL', 'TRANSFERENCIA_TEMPORAL') DESACTIVADO

    DECLARE @curr_tipo INT;
    DECLARE @curr_operacion VARCHAR(64);
    DECLARE @curr_ref VARCHAR(64);
    DECLARE @IND_TIPO INT;

    DECLARE cur_maquila CURSOR LOCAL FAST_FORWARD FOR
        SELECT IND_TIPO, OPERACION, REF_NAME
        FROM #CAT_TIPOS_MAQUILA
        ORDER BY IND_TIPO ASC;

    OPEN cur_maquila;
    FETCH NEXT FROM cur_maquila INTO @curr_tipo, @curr_operacion, @curr_ref;

    WHILE @@FETCH_STATUS = 0
    BEGIN
        SET @IND_TIPO = @curr_tipo;
        SET @p2 = '';
        SET @TXT_REFERENCIA = @curr_ref;
        SET @TXT_MODELO_ASIENTO = '';

        IF OBJECT_ID('tempdb..#tamd') IS NOT NULL DROP TABLE #tamd;
        IF OBJECT_ID('tempdb..#TBL_OPERACION') IS NOT NULL DROP TABLE #TBL_OPERACION;
        IF OBJECT_ID('tempdb..#TBL_MATERIALES') IS NOT NULL DROP TABLE #TBL_MATERIALES;
        IF OBJECT_ID('tempdb..#TBL_COSTO_VENTA_SERVICIO') IS NOT NULL DROP TABLE #TBL_COSTO_VENTA_SERVICIO;
        IF OBJECT_ID('tempdb..#TBL_COSTO_VENTA_SERVICIO_1') IS NOT NULL DROP TABLE #TBL_COSTO_VENTA_SERVICIO_1;
        IF OBJECT_ID('tempdb..#TBL_COSTO_VENTA_SERVICIO_2') IS NOT NULL DROP TABLE #TBL_COSTO_VENTA_SERVICIO_2;
        IF OBJECT_ID('tempdb..#TBL_CASCARILLA') IS NOT NULL DROP TABLE #TBL_CASCARILLA;
        IF OBJECT_ID('tempdb..#TBL_COSTO_SERVICIO_75') IS NOT NULL DROP TABLE #TBL_COSTO_SERVICIO_75;
        IF OBJECT_ID('tempdb..#TBL_COSTO_PRODUCCION') IS NOT NULL DROP TABLE #TBL_COSTO_PRODUCCION;
        IF OBJECT_ID('tempdb..#TBL_COSTO_PRODUCCION_SERV') IS NOT NULL DROP TABLE #TBL_COSTO_PRODUCCION_SERV;
        IF OBJECT_ID('tempdb..#TBL_COSTO_VENTA') IS NOT NULL DROP TABLE #TBL_COSTO_VENTA;

        CREATE TABLE #TBL_OPERACION (
            TIPO_OPERACION VARCHAR(MAX) NOT NULL,
            SUM_OPERACION DECIMAL(18, 4) NULL,
            NRO_CUENTA_21_24 VARCHAR(MAX) NOT NULL,
            NRO_CUENTA_69_71_61 VARCHAR(MAX) NOT NULL,
            FILA INT NOT NULL
        );

        BEGIN TRY
            IF @IND_TIPO = 1
            BEGIN
INSERT INTO #TBL_OPERACION
                    SELECT 'ENVASES',
                           SUM(P.total_envases),
                           '261111',
                           '614101',
                           1
                    FROM (SELECT SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO) AS total_envases
                          FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
                          WHERE RK.TIPO = 'S'
                            AND RK.COD_EMPR = @COD_EMPR
                            AND RK.COD_CENTRO = @COD_CENTRO
                            AND TIPO_KX IN ('ENVASES', 'COMPRAS_ENVASES')
                            AND MONTH(RK.FEC_EMISION) = @COD_MES
                            AND YEAR(RK.FEC_EMISION) = @COD_ANIO
                            AND RK.OPERACION LIKE '%consumo%'
                          UNION
                          select sum(x.CAN_TOTAL) as total_envases
                          from (select doc.CAN_TOTAL
                                from prd.PRODUCCION p
                                         inner join prd.REGISTRO_PRODUCCION_SERVICIO rpp
                                                    on p.COD_PRODUCCION = rpp.COD_PRODUCCION
                                         inner join cmp.REFERENCIA_ASOC ovr on rpp.COD_DOCUMENTO_CTBLE = ovr.COD_TABLA
                                         inner join cmp.DOCUMENTO_CTBLE doc on ovr.COD_TABLA_ASOC = doc.COD_DOCUMENTO_CTBLE
                                where p.COD_EMPR = @COD_EMPR
                                  and p.COD_CENTRO in ('CEN0000000000004', 'CEN0000000000006')
                   and p.COD_EMPR_CLIENTE = @COD_EMPR
                                  and p.COD_EMPR_MAQUILA <> @COD_EMPR
                                  AND P.COD_CENTRO = @COD_CENTRO
                                  and rpp.COD_SERVICIO = 'PRD0000000014330'
                               AND MONTH(p.FEC_PRDC) = @COD_MES
                                  AND YEAR(p.FEC_PRDC) = @COD_ANIO
                                  and p.COD_ESTADO = 1
                                  and rpp.COD_ESTADO = 1
                                  and doc.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000001') as x) AS P
                    SELECT @TXT_MODELO_ASIENTO =
                           @TXT_MODELO_ASIENTO + TXT_ABREVIATURA +
                           '_CONSUMO_ENVASES'
                    FROM STD.EMPRESA
                    WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 2
            BEGIN
INSERT INTO #TBL_OPERACION
                            SELECT 'BOBINAS',
                                   SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO),
                                   '261112',
                                   '614102',
                                   1
                            FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
                            WHERE RK.TIPO = 'S'
                              AND TIPO_KX IN ('BOBINAS')
                              AND MONTH(RK.FEC_EMISION) = @COD_MES
                              AND YEAR(RK.FEC_EMISION) = @COD_ANIO
                              AND RK.COD_CENTRO = @COD_CENTRO
                              AND RK.COD_EMPR = @COD_EMPR
                              AND RK.OPERACION LIKE '%consumo%'
                            SELECT @TXT_MODELO_ASIENTO =
                                   @TXT_MODELO_ASIENTO +
                                   TXT_ABREVIATURA +
                                   '_CONSUMO_BOBINAS'
                            FROM STD.EMPRESA
                            WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 3
            BEGIN
/*SELECT X.COD_PRODUCTO,
                                           X.NOM_PRODUCTO,
                                           X.CAN_MAT,
                                           X.CAN_COSTO,
                                           X.COD_CATEGORIA_FAMILIA,
                                           X.COD_CATEGORIA_SUB_FAMILIA
                                    INTO #TBL_MATERIALES
                                    FROM (SELECT OS.*,
                                                 REPLACE(CC.PROCESO_COSTO, ' ', '') NOM_PRO_CEN,
                                                 P.COD_CATEGORIA_FAMILIA,
                                                 P.COD_CATEGORIA_SUB_FAMILIA
                                          FROM RPS.FN_SALIDA_REQUERIMIENTO(
                                                       @COD_EMPR, @COD_CENTRO,
                                                       @FEC_INI, @FEC_FIN) OS
                                                   LEFT JOIN CON.CENTRO_COSTO (NOLOCK) CC ON OS.COD_CEN_COS = CC.COD_CENTRO_COSTO
                                                   INNER JOIN ALM.PRODUCTO P ON OS.COD_PRODUCTO = P.COD_PRODUCTO
                                          WHERE CC.COD_ESTADO = 1
                                            AND OS.MOV NOT LIKE '%EXTORNO%'
                                            AND CC.PROCESO_COSTO <> '') X
                                    WHERE X.NOM_PRO_CEN IN
                                          (SELECT REPLACE(NOM_PROCESO, ' ', '')
                                           FROM PRD.PROCESO
                                           WHERE COD_ESTADO = 1)
                           union ALL
                                    SELECT Y.COD_PRODUCTO,
                                           Y.NOM_PRODUCTO,
                                           Y.CAN_MAT,
                                           Y.CAN_COSTO,
                                           Y.COD_CATEGORIA_FAMILIA,
                                           Y.COD_CATEGORIA_SUB_FAMILIA
                                    FROM (SELECT OS.*,
                                                 REPLACE(CC.PROCESO_COSTO, ' ', '') NOM_PRO_CEN,
                                                 P.COD_CATEGORIA_FAMILIA,
                                                 P.COD_CATEGORIA_SUB_FAMILIA
                                          FROM RPS.FN_SALIDA_REQUERIMIENTO(
                                                       @COD_EMPR, @COD_CENTRO,
                                                       @FEC_INI, @FEC_FIN) OS
                                                   LEFT JOIN CON.CENTRO_COSTO (NOLOCK) CC ON OS.COD_CEN_COS = CC.COD_CENTRO_COSTO
                                                   INNER JOIN ALM.PRODUCTO P ON OS.COD_PRODUCTO = P.COD_PRODUCTO
                                          WHERE CC.COD_ESTADO = 1
                                            AND OS.MOV NOT LIKE '%EXTORNO%'
                                            AND CC.PROCESO_COSTO <> '') Y
                                    WHERE Y.NOM_PRO_CEN = 'CIF'*/
                                    SELECT proceso, sum(CANTIDAD_CONSUMIDA * can_costo) SUMA
                                    INTO #TBL_MATERIALES
                                    FROM tb_ConsumoMatAux
                                    WHERE COD_EMPR = @COD_EMPR
                                      AND COD_CENTRO = @COD_CENTRO
                                      AND FEC_MOV BETWEEN @FEC_INI and @FEC_FIN
                                    GROUP BY proceso
                                    INSERT INTO #TBL_OPERACION
                                    SELECT PROCESO, SUMA, '251101', '613101', ROW_NUMBER() OVER (ORDER BY PROCESO)
                                    FROM #TBL_MATERIALES
                                    SELECT @TXT_MODELO_ASIENTO =
                                           @TXT_MODELO_ASIENTO +
                                           TXT_ABREVIATURA +
                                           '_CONSUMO_MATERIALES_SUMINISTROS_REPUESTOS'
                                    FROM STD.EMPRESA
                                    WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 4
            BEGIN
INSERT INTO #TBL_OPERACION
                                            SELECT 'CASCARILLA',
                                                   SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO),
                                                   '221102',
                                                   '711101',
                                                   1
                                            FROM alm.REGISTRO_KARDEX
                                            WHERE operacion = 'venta'
                                              AND COD_EMPR = @COD_EMPR AND COD_CENTRO = @COD_CENTRO
                                              AND MONTH(FEC_EMISION) = CAST(@COD_MES AS INT)
                                              AND YEAR(FEC_EMISION) = CAST(@COD_ANIO AS INT)
                                              AND TIPO_KX = 'cascarilla'
                                            SELECT @TXT_MODELO_ASIENTO =
                                                   @TXT_MODELO_ASIENTO +
                                                   TXT_ABREVIATURA +
                                                   '_PRODUCCION'
                                            FROM STD.EMPRESA
                                            WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 5
            BEGIN
INSERT INTO #TBL_OPERACION
                                                    SELECT 'CASCARILLA',
                                                           SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO),
                                                           '221102',
                                                           '694113',
                                                           1
                                                    FROM alm.REGISTRO_KARDEX
                                                    WHERE operacion = 'venta'
                                    AND COD_EMPR = @COD_EMPR AND COD_CENTRO = @COD_CENTRO
                                                      AND MONTH(FEC_EMISION) = CAST(@COD_MES AS INT)
                                                      AND YEAR(FEC_EMISION) = CAST(@COD_ANIO AS INT)
                                                      AND TIPO_KX = 'cascarilla'
                                                    SELECT @TXT_MODELO_ASIENTO =
                                                           @TXT_MODELO_ASIENTO +
                                                           TXT_ABREVIATURA +
                                                           '_COSTO_VENTA_COMPACTADO'
                                                    FROM STD.EMPRESA
                                                    WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 6
            BEGIN
INSERT INTO #TBL_OPERACION
                                                            SELECT TIPO, SUMA, CTA_21, CTA_20, ROW_NUMBER() OVER (ORDER BY ORDEN)
                                                            FROM (SELECT 'TRANSFERENCIA_MERCADERIA_PRODUCCION' AS TIPO,
                                                                         SUM(X.SUMA)        AS SUMA,
                                                                         '211111'           AS CTA_21,
                                                                         '201111'           AS CTA_20,
                                                                         1                  AS ORDEN
                                                                  FROM (SELECT SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS SUMA
                                                                        FROM ALM.REGISTRO_KARDEX (NOLOCK)
                                                                        WHERE TIPO_KX IN ('COMERCIALIZACION', 'IMPORTACION')
                                                                          AND TIPO = 'S'
                                                                          AND OPERACION LIKE '%CONSUMO%'
                                                                          AND COD_EMPR = @COD_EMPR AND COD_CENTRO = @COD_CENTRO
                                                                          AND MONTH(FEC_EMISION) = CAST(@COD_MES AS INT)
                                                                          AND YEAR(FEC_EMISION) = CAST(@COD_ANIO AS INT)) AS X
                                                                  UNION ALL
                                                                  SELECT 'COMERCIALIZACION' AS TIPO,
                                                                         SUM(X.SUMA)        AS SUMA,
  '211118'           AS CTA_21,
      '211111'           AS CTA_20, --201111
                                  2                  AS ORDEN
                                                                  FROM (SELECT SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS SUMA
                                                                        FROM ALM.REGISTRO_KARDEX (NOLOCK)
                                                                        WHERE TIPO_KX IN ('COMERCIALIZACION', 'IMPORTACION')
                                                                          AND TIPO = 'S'
                                                                          AND OPERACION LIKE '%PRODUCTO%TERMINADO%'
                                                                          AND COD_EMPR = @COD_EMPR AND COD_CENTRO = @COD_CENTRO
                                                                          AND MONTH(FEC_EMISION) = CAST(@COD_MES AS INT)
                                                                          AND YEAR(FEC_EMISION) = CAST(@COD_ANIO AS INT)) AS X
                                                                  UNION ALL
                   SELECT 'COMERCIALIZACION'                   AS TIPO,
                                                              SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS SUMA,
                                                                         '691211'                             AS CTA_21,
                                                                         '201111'                             AS CTA_20,
                                                                         3                                    AS ORDEN
                                                                  FROM ALM.REGISTRO_KARDEX
                                                                  WHERE TIPO_KX IN ('COMERCIALIZACION', 'IMPORTACION')
                                                                    AND COD_EMPR = @COD_EMPR AND COD_CENTRO = @COD_CENTRO
                                                                    AND TIPO = 'S'
                                                                    AND MONTH(FEC_EMISION) = CAST(@COD_MES AS INT)
                                                                    AND YEAR(FEC_EMISION) = CAST(@COD_ANIO AS INT)
                                                                    AND OPERACION = 'VENTA'
                                                                  UNION ALL
                                                                  SELECT 'COMERCIALIZACION'                   AS TIPO,
                                                                         SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS SUMA,
                                                                         '659401'                             AS CTA_21,
                                                                         '201111'                             AS CTA_20,
                                                                         4                                    AS ORDEN
                                                                  FROM ALM.REGISTRO_KARDEX
                                                                  WHERE TIPO_KX IN ('COMERCIALIZACION', 'IMPORTACION')
                                                                    AND COD_EMPR = @COD_EMPR AND COD_CENTRO = @COD_CENTRO
                                                                    AND TIPO = 'S'
                                                                    AND MONTH(FEC_EMISION) = CAST(@COD_MES AS INT)
                                                                    AND YEAR(FEC_EMISION) = CAST(@COD_ANIO AS INT)
                                                                    AND (OPERACION LIKE '%AJUSTE%NOTA%' AND OPERACION LIKE '%REGULARIZACION%')) AS Z
                                   WHERE Z.SUMA > 0.00
                                                            SELECT @TXT_MODELO_ASIENTO =
   @TXT_MODELO_ASIENTO +
                                                                   TXT_ABREVIATURA +
                                                                   '_TRANSFERENCIAS'
                                                            FROM STD.EMPRESA
                                                            WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 7
            BEGIN
INSERT INTO #TBL_OPERACION
                                                                    SELECT 'NOTAS',
                                                                           SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO),
                                                                           '201111',
                                                                           '211111',
                                                                           1
                                                                    FROM ALM.REGISTRO_KARDEX RK
                                                                             INNER JOIN ALM.REGISTRO_INVENTARIO RI
                       ON RI.COD_REGISTRO_INVENTARIO = RK.COD_REGISTRO_INVENTARIO
                                                                             INNER JOIN CMP.ORDEN O ON RI.COD_ORDEN = O.COD_ORDEN
                                                                             INNER JOIN CMP.REFERENCIA_ASOC RA ON O.COD_ORDEN = RA.COD_TABLA
                                                                             INNER JOIN CMP.REFERENCIA_ASOC RAI ON RA.COD_TABLA_ASOC = RAI.COD_TABLA
                                                                             LEFT JOIN CMP.DOCUMENTO_CTBLE DOC ON RAI.COD_TABLA_ASOC = DOC.COD_DOCUMENTO_CTBLE
                                                                    WHERE OPERACION = 'SALIDA POR EXTORNO'
                                                                      AND RK.COD_EMPR = @COD_EMPR AND RK.COD_CENTRO = @COD_CENTRO
                                                                      AND MONTH(RK.FEC_EMISION) = CAST(@COD_MES AS INT)
                                                                      AND YEAR(RK.FEC_EMISION) = CAST(@COD_ANIO AS INT)
                                                                      AND DOC.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000007'
                                                                      AND RI.COD_ESTADO = 1
                                                                      AND RA.COD_ESTADO = 1
                                                                    SELECT @TXT_MODELO_ASIENTO =
                                                                           @TXT_MODELO_ASIENTO +
                                                                           TXT_ABREVIATURA +
                                                                           '_PRODUCCION'
                                                                    FROM STD.EMPRESA
                                                                    WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 8
            BEGIN
INSERT INTO #TBL_OPERACION
           SELECT 'ENVASES',
                                                                                   SUM(E.TOTAL),
                                                                                   E.C21,
                                                                                   E.C69,
                                                                                   ROW_NUMBER() OVER (ORDER BY E.C21, E.C69) AS FILA
                                                                            FROM (SELECT TIPO_KX,
                                                                                         SUM(CTK)                                 AS TOTAL,
                                                                                         '261111'                                 AS C21,
                                                                                         IIF(RELACIONADO = 1, '691222', '691212') AS C69
                                                                                  FROM (SELECT k.COD_EMPR,
                                                                                               k.COD_CENTRO,
                                                                                               k.TIPO_KX,
                                                                                               EMP.COD_EMPR                   AS     EMP_CLIENTE,
                                                                                               ISNULL(EMP.IND_RELACIONADO, 0) AS     RELACIONADO,
                                                                                               (k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO) CTK
                                                                                        FROM alm.REGISTRO_KARDEX k
           INNER JOIN STD.EMPRESA EMP ON EMP.NRO_DOCUMENTO = K.RUC AND EMP.COD_ESTADO = 1
                                  where k.fec_emision BETWEEN @FEC_INI AND @FEC_FIN
                                                                                          and k.COD_EMPR = @COD_EMPR
                                                                                          and k.COD_CENTRO = @COD_CENTRO
                                                                                          and k.OPERACION = 'venta'
                                                                                          and k.TIPO_KX in ('ENVASES')
                                                                                        union all
                                                                                        SELECT k.COD_EMPR,
                                                                                               k.COD_CENTRO,
                                                                                               k.TIPO_KX,
                                                                                               EMP.COD_EMPR                   AS          EMP_CLIENTE,
                                                                                               ISNULL(EMP.IND_RELACIONADO, 0) AS          RELACIONADO,
                                                                                               (k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO) * -1 CT
                                                                                        FROM alm.REGISTRO_KARDEX k
                                                                                                 INNER JOIN STD.EMPRESA EMP ON EMP.NRO_DOCUMENTO = K.RUC AND EMP.COD_ESTADO = 1
                                                                                        where k.fec_emision BETWEEN @FEC_INI AND @FEC_FIN
                                                                                          and k.COD_EMPR = @COD_EMPR
                                                                                          and k.COD_CENTRO = @COD_CENTRO
                                                                                          and k.OPERACION like '%nota%'
                                                                                          and k.TIPO_KX in ('ENVASES')
                                                                                          and k.TIPO = 'E') AS P
                                                                                  GROUP BY TIPO_KX,
                                                                                           COD_EMPR,
                                                                                           COD_CENTRO,
                                                                                           RELACIONADO) AS E
                                                                            WHERE E.TOTAL <> 0.0000
                                                                            GROUP BY E.C21, E.C69
                                                                            SELECT @TXT_MODELO_ASIENTO =
                                                                                   @TXT_MODELO_ASIENTO +
                                                                                   TXT_ABREVIATURA +
                                                                                   '_COSTO_VENTA_ENVASES_BOBINAS'
                                                                            FROM STD.EMPRESA
                                                                            WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 9
            BEGIN
INSERT INTO #TBL_OPERACION
                                                                                    SELECT 'BOBINAS',
                                                                                           SUM(E.TOTAL),
                                                          E.C21,
                                                                                           E.C69,
                                                                                           ROW_NUMBER() OVER (ORDER BY E.C21, E.C69) AS FILA
                                                                                    FROM (SELECT TIPO_KX,
                                                                                                 SUM(CTK)                                 AS TOTAL,
                                                                                                 '261112'                                 AS C21,
                                                                                                 IIF(RELACIONADO = 1, '691213', '691223') AS C69
                                                                                          FROM (SELECT k.COD_EMPR,
                                                                                                       k.COD_CENTRO,
                                                                                                       k.TIPO_KX,
                                                EMP.COD_EMPR                   AS     EMP_CLIENTE,
                       ISNULL(EMP.IND_RELACIONADO, 0) AS     RELACIONADO,
                                                                                                       (k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO) CTK
                                                                                                FROM alm.REGISTRO_KARDEX k
                                                                                                         INNER JOIN STD.EMPRESA EMP ON EMP.NRO_DOCUMENTO = K.RUC AND EMP.COD_ESTADO = 1
                                                                                                where k.fec_emision BETWEEN @FEC_INI AND @FEC_FIN
                                                                                                  and k.COD_EMPR = @COD_EMPR
                                                                                                  and k.COD_CENTRO = @COD_CENTRO
                                                                                                  and k.OPERACION = 'venta'
                                                                                                  and k.TIPO_KX in ('BOBINAS')
                                                                                                union all
                                                                                                SELECT k.COD_EMPR,
                                                                                                       k.COD_CENTRO,
                                                                                                       k.TIPO_KX,
                                                                                                       EMP.COD_EMPR                   AS          EMP_CLIENTE,
                                                                                                       ISNULL(EMP.IND_RELACIONADO, 0) AS          RELACIONADO,
                                                                                                       (k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO) * -1 CT
                                                                                                FROM alm.REGISTRO_KARDEX k
                                                                                                         INNER JOIN STD.EMPRESA EMP ON EMP.NRO_DOCUMENTO = K.RUC AND EMP.COD_ESTADO = 1
                                                                                                where k.fec_emision BETWEEN @FEC_INI AND @FEC_FIN
                                                                                                  and k.COD_EMPR = @COD_EMPR
                                                 and k.COD_CENTRO = @COD_CENTRO
                                                                                                  and k.OPERACION like '%nota%'
                                                                                                  and k.TIPO_KX in ('BOBINAS')
                                                                                                  and k.TIPO = 'E') AS P
                                                                                          GROUP BY TIPO_KX,
                                                                                                   COD_EMPR,
                                                                                                   COD_CENTRO,
                                                                                                   RELACIONADO) AS E
                                                                                    WHERE E.TOTAL <> 0.0000
                                                                                    GROUP BY E.C21, E.C69
                                                                                    SELECT @TXT_MODELO_ASIENTO =
                                          @TXT_MODELO_ASIENTO +
                                                                                           TXT_ABREVIATURA +
         '_COSTO_VENTA_ENVASES_BOBINAS'
                                                                                    FROM STD.EMPRESA
                                                                                    WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 10
            BEGIN
INSERT INTO #TBL_OPERACION
                                                                                            SELECT 'FERTILIZANTES',
                                                                                                   SUM(E.TOTAL),
                                                                                                   E.C21,
                                                                                                   E.C69,
                                                                                                   ROW_NUMBER() OVER (ORDER BY E.C21, E.C69) AS FILA
                                                                                            FROM (SELECT TIPO_KX,
                                                                                                         SUM(CTK) AS TOTAL,
                                                                                                         '201113' AS C21,
                                                                                                         '691215' AS C69
                                                                                                  FROM (SELECT k.COD_EMPR,
                                                                                                               k.COD_CENTRO,
                                                                                                               k.TIPO_KX,
                                                                                                               (k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO) CTK
                                                                                                        FROM alm.REGISTRO_KARDEX k
                                                                                                        where k.fec_emision BETWEEN @FEC_INI AND @FEC_FIN
                                                                                                          and k.COD_EMPR = @COD_EMPR
                                            and k.COD_CENTRO = @COD_CENTRO
                                                                                                          and k.OPERACION = 'venta'
                                                                               and k.TIPO_KX in ('FERTILIZANTES')
                                                                                                        union all
                                                                                                        SELECT k.COD_EMPR,
                                                  k.COD_CENTRO,
                                                                                                               k.TIPO_KX,
                                                         (k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO) * -1 CT
                                                                                                        FROM alm.REGISTRO_KARDEX k
                             where k.fec_emision BETWEEN @FEC_INI AND @FEC_FIN
                                                                                                          and k.COD_EMPR = @COD_EMPR
                                                                                                          and k.COD_CENTRO = @COD_CENTRO
                                                                                                          and k.OPERACION like '%nota%'
                                                                                                          and k.TIPO_KX in ('FERTILIZANTES')
                                                                                                          and k.TIPO = 'E') AS P
                                                                                                  GROUP BY TIPO_KX,
                                                                                                           COD_EMPR,
                                                                                                           COD_CENTRO) AS E
                                                                                            WHERE E.TOTAL <> 0.0000
                                                                                            GROUP BY E.C21, E.C69
                                                                                            SELECT @TXT_MODELO_ASIENTO =
                                                                                                   @TXT_MODELO_ASIENTO +
                                                                                                   TXT_ABREVIATURA +
                                                                                                   '_COSTO_VENTA_FERTILIZANTE'
                                                                                            FROM STD.EMPRESA
                                                                                            WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 11
            BEGIN
SELECT tipo_serv,
                                                                                                           sum(monto_descontado)                                      COSTO_SERVICIO,
                                                                                                           IIF(
                                                                                                                   tipo_serv =
                                                                                                                   'MANO_OBRA',
                                                                                                                   '902111',
                               IIF(tipo_serv = 'ENERGIA', '902211', '902234')) AS CTA_90,
                        IIF(
                                                                                                                   proceso =
                                                                                                                   N'PILADO',
                                                                   '913102',
                                                            IIF(
                                                                                                                           proceso =
                                                                                                                           N'AÑEJAMIENTO',
                                                                                                                           '913103',
                                                                                                                           IIF(
                                                                                                                                   proceso =
                                                                                                                                   N'REPROCESO',
                                                                                                                                   '913106',
                                                                                                                                   '913102')))                     AS CTA_91
                                                                                                    INTO #TBL_COSTO_VENTA_SERVICIO
                                                                                                    /*
                                                                                                                                                                                                        FROM DBO.SERVICIOSFACTURACION
                                                                                                                                                                                                        WHERE COD_EMPR = @COD_EMPR
                                                                                                                                                                                                          AND ANIO = CAST(@COD_ANIO AS INT)
                                                                                                                                                                                                          AND MES = CAST(@COD_MES AS INT)
                                                                                                                                                                                                          AND COD_CENTRO = @COD_CENTRO
                                                                                                                                                                                                        GROUP BY COD_EMPR, COD_CENTRO, ANIO, MES, NRO_CUENTA*/
                                                                                                    --select tipo_serv, sum(monto_descontado) COSTO_SERVICIO, IIF(tipo_serv = 'MANO_OBRA', '902111', IIF(tipo_serv = 'ENERGIA', '902211', '902234')) AS CTA_90, IIF(tipo_serv = 'MANO_OBRA', '912111', IIF(tipo_serv = 'ENERGIA', '912211', '912234')) AS CTA_91 INTO #TBL_COSTO_VENTA_SERVICIO
                                                                                                    from web.descuento_servicio_facturado
                                                                                                    where empresa_id = @COD_EMPR
   and fecha BETWEEN @FEC_INI and @FEC_FIN
                                               group by tipo_serv, proceso
                                                                                                    select *
                                                                                                    from #TBL_COSTO_VENTA_SERVICIO
                       INSERT INTO #TBL_OPERACION
                                                                                 SELECT 'SERVICIO',
                                                                                                           COSTO_SERVICIO,
                                                                                                           CTA_90                                     AS C21,
                                                                                                           CTA_91                                     AS C69,
                                                                                                           ROW_NUMBER() OVER (ORDER BY CTA_90,CTA_91) AS FILA
                                                                                                    FROM #TBL_COSTO_VENTA_SERVICIO
                                                                                                    SELECT
                                                                                                        @TXT_MODELO_ASIENTO =
                                                                                                        @TXT_MODELO_ASIENTO +
                                                                                                        TXT_ABREVIATURA +
                                                                                                        '_COSTO_VENTA_SERVICIO'
                                                                                                    FROM STD.EMPRESA
                                                                                                    WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 12
            BEGIN
SELECT tipo_serv,
                                                                                                                   sum(monto_descontado)                  COSTO_SERVICIO,
                                                                                                                   IIF(
                                                                                                                           proceso =
                                                                                                                           N'PILADO',
                                                                                                                           '215111',
                                                                                                                           IIF(
                                                                                            proceso =
                                                                                                                                   N'AÑEJAMIENTO',
                 '215117',
                                                                                                                                   IIF(
                                                                                                                                           proceso =
                                                                                                                                           N'REPROCESO',
                                                                                                                                '215113',
                                   '215111'))) AS CTA_90,
                                                                                                                   '715111'                            AS CTA_91
                                                                                                            INTO #TBL_COSTO_VENTA_SERVICIO_1
                                                                                                            /*
                                                                                                         FROM DBO.SERVICIOSFACTURACION
                                                                                                                                                                                                                        WHERE COD_EMPR = @COD_EMPR
                                                                                                                                                                                                                          AND ANIO = CAST(@COD_ANIO AS INT)
                                                                                                                                                                                                                          AND MES = CAST(@COD_MES AS INT)
                                                                                                                                                                                                                          AND COD_CENTRO = @COD_CENTRO
                                                                                                                                                                                                                        GROUP BY COD_EMPR, COD_CENTRO, ANIO, MES, NRO_CUENTA*/
                                                                                                            --select tipo_serv, sum(monto_descontado) COSTO_SERVICIO, '211111' AS CTA_90, '715111' AS CTA_91 INTO #TBL_COSTO_VENTA_SERVICIO_1
                                                                                                            from web.descuento_servicio_facturado
                                                                                                            where empresa_id = @COD_EMPR
                                                                                                              and fecha BETWEEN @FEC_INI and @FEC_FIN
                                                                                                            group by tipo_serv, proceso
                                                                                                            INSERT INTO #TBL_OPERACION
                                                                                                            SELECT 'PRODUCCION_SERVICIO',
                                                                                                                   COSTO_SERVICIO,
                        CTA_90                                     AS C21,
                                                                                                                   CTA_91                                     AS C69,
                                                                                                                   ROW_NUMBER() OVER (ORDER BY CTA_90,CTA_91) AS FILA
                                                                                                            FROM #TBL_COSTO_VENTA_SERVICIO_1
                                                                                         SELECT
                                                                                                                @TXT_MODELO_ASIENTO =
                                                                                 @TXT_MODELO_ASIENTO +
                                                                                                                TXT_ABREVIATURA +
                                                                                                                '_PRODUCCION'
                                                                                                            FROM STD.EMPRESA
                                                                     WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 13
            BEGIN
SELECT tipo_serv,
                                                                                                                           sum(monto_descontado)                  COSTO_SERVICIO,
                                                                                                                           IIF(
                                                                                                                                   proceso =
                                                                                                                                   N'PILADO',
                                                                                                                                   '215111',
                                                                                                                                   IIF(
                                                                                                                                           proceso =
                                                                                                                                           N'AÑEJAMIENTO',
                                                                                                                                           '215117',
                                                                                                                                           IIF(
                                                                                                                                                   proceso =
                                                                                                                                                   N'REPROCESO',
                                                                                                        '215113',
                                                                                                                                                   '215111'))) AS CTA_90,
                                                                                                                           IIF(
                                                                                                                                   proceso =
                                                                          N'PILADO',
                                                                                                                                   '693211',
                                                                                                                                   IIF(
                                                                                                                                           proceso =
                                                                                                                                           N'AÑEJAMIENTO',
                                                                                                                                           '693217',
                                                                                                                                           IIF(
                                                                                                                                                   proceso =
                                                                                                                                                   N'REPROCESO',
                                                                                                                                                   '693213',
                                                                                                   '693211'))) AS CTA_91
                                                            INTO #TBL_COSTO_VENTA_SERVICIO_2
                                                                                                                    /*
                                                                                                                                                                                                                                        FROM DBO.SERVICIOSFACTURACION
                                                                                                                                                                                                                                        WHERE COD_EMPR = @COD_EMPR
                                                                                                                                                                                                                                          AND ANIO = CAST(@COD_ANIO AS INT)
                                                                                                                                                                                                                                          AND MES = CAST(@COD_MES AS INT)
                                                                                                                                     AND COD_CENTRO = @COD_CENTRO
                                                                                                                                                                                                                                        GROUP BY COD_EMPR, COD_CENTRO, ANIO, MES, NRO_CUENTA*/
                                                                                                     --select tipo_serv, sum(monto_descontado) COSTO_SERVICIO, '211111' AS CTA_90, '692211' AS CTA_91 INTO #TBL_COSTO_VENTA_SERVICIO_2
                                                                                                                    from web.descuento_servicio_facturado
                                                                                                                    where empresa_id = @COD_EMPR
                       and fecha BETWEEN @FEC_INI and @FEC_FIN
                                                                                                                    group by proceso, tipo_serv
                                                                                                                    INSERT INTO #TBL_OPERACION
                                                                                                                    SELECT 'COSTO_SERVICIO',
                                                                                                                           COSTO_SERVICIO,
                                                                                                                           CTA_90                                     AS C21,
                                                                                                                           CTA_91                                     AS C69,
                                               ROW_NUMBER() OVER (ORDER BY CTA_90,CTA_91) AS FILA
                                                                                                                    FROM #TBL_COSTO_VENTA_SERVICIO_2
                                                                                                                    SELECT
                                                                                                                        @TXT_MODELO_ASIENTO =
                                 @TXT_MODELO_ASIENTO +
                                                                                                                        TXT_ABREVIATURA +
                                                 '_COSTO_VENTA'
                                                                                                                    FROM STD.EMPRESA
                                                                                                                    WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 14
            BEGIN
SELECT SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS SALDO
                                                                                                                            INTO #TBL_CASCARILLA
                                                                                                                            FROM alm.REGISTRO_KARDEX (NOLOCK)
                                                                            WHERE operacion = 'venta'
                                                                                                                              AND COD_EMPR = @COD_EMPR AND COD_CENTRO = @COD_CENTRO
                                                                                                                              AND MONTH(FEC_EMISION) = CAST(@COD_MES AS INT)
                                                                                                                              AND YEAR(FEC_EMISION) = CAST(@COD_ANIO AS INT)
                                                    AND TIPO_KX = 'cascarilla'
                                                                                                                            SELECT '715111'              AS GRUPO,
                                                                                                                                   SUM(MOV.CAN_DEBE_MN)  AS SUM_DEBE,
                                                                                                                                   SUM(MOV.CAN_HABER_MN) AS SUM_HABER
                                                                                                                            INTO #TBL_COSTO_SERVICIO_75
                                                                                                                            FROM WEB.asientos AS A (NOLOCK)
                                                                                                                                     INNER JOIN WEB.asientomovimientos AS MOV (NOLOCK)
                                                                                                                                                ON MOV.COD_ASIENTO =
                                                                                                                                                   A.COD_ASIENTO
                                                                                                                                                    AND
                                                                                                                                                   MOV.COD_ESTADO =
                                                                                                               1 AND
                                                                                                                                                   MOV.TXT_CUENTA_CONTABLE =
                                                                                                                                                   '715111'
                                                                                                                                     INNER JOIN CON.PERIODO (NOLOCK) AS PER
                                                                                                                               ON PER.COD_PERIODO = A.COD_PERIODO AND A.COD_ESTADO = 1
                          WHERE A.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                      AND A.COD_ESTADO = 1
                                                                                                                              AND A.TXT_TIPO_REFERENCIA = 'OPERACION'
                                                                                                                              AND A.TXT_REFERENCIA = 'PRODUCCION_SERVICIO'
                                                                                                                              AND A.COD_EMPR = @COD_EMPR AND A.COD_CENTRO = @COD_CENTRO
                                                                                           AND PER.COD_ANIO = @COD_ANIO
                                                                                                                              AND PER.COD_MES = @COD_MES
                                                                                                                            --AND CTA.nro_cuenta IN ('90', '91')
                                                                                                                            SELECT CTA.nro_cuenta        AS GRUPO,
                    CTA.nombre            AS NOMBRE,
                                                                                                                                   SUM(MOV.CAN_DEBE_MN)  AS SUM_DEBE,
                                                                                                                                   SUM(MOV.CAN_HABER_MN) AS SUM_HABER
                                                                                                                            INTO #TBL_COSTO_PRODUCCION
                                                                                                                            FROM WEB.asientos AS A (NOLOCK)
                                                                                                                                     INNER JOIN WEB.asientomovimientos AS MOV (NOLOCK)
                                                                                                                                                ON MOV.COD_ASIENTO =
                                                                                                                                                   A.COD_ASIENTO
                                                                                                                                                    AND
                                                                                                                                                   MOV.COD_ESTADO =
                                                                                                                                                   1
                                                                                                                                     INNER JOIN CON.PERIODO (NOLOCK) AS PER
                                                                                                                                                ON PER.COD_PERIODO = A.COD_PERIODO AND A.COD_ESTADO = 1
                                                                                                                                     INNER JOIN WEB.cuentacontables AS CC (NOLOCK)
                                                                                                                                                ON CC.nro_cuenta =
                                                                     MOV.TXT_CUENTA_CONTABLE
                                                                                                                                                    AND
                            CC.empresa_id =
                                                                                                                                                   per.COD_EMPR
                                                                                                                                                    AND
                            CC.anio =
                                                                                                                                                   per.COD_ANIO
                                                                                                                                                    AND
                                                                                                                                                   CC.activo =
                                                                                                                                                   1
                                                                                                                                     INNER JOIN WEB.cuentacontables AS CTA (NOLOCK)
                                                                                                                                                ON CTA.nro_cuenta =
                                                                                                                                                   SUBSTRING(MOV.TXT_CUENTA_CONTABLE, 1, 2)
                                                                                                                                                    AND
                                                                                                                                                   CTA.empresa_id =
                                                                                                                                                   CC.empresa_id
                                                                                                                                                    AND
                                                                                                                                                   CTA.anio =
                                                                                                                                                   CC.anio
                                                                                                                                                    AND
                                                                                                                                                   CTA.activo =
                                                                                                                                                   1
                                                                   WHERE A.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                                                                                                              AND A.COD_ESTADO = 1
                                                                                                                              AND A.COD_EMPR = @COD_EMPR
                                                                                                                              AND A.COD_CENTRO = @COD_CENTRO
                AND PER.COD_ANIO = @COD_ANIO
                                                                                                                              AND PER.COD_MES = @COD_MES
                                                                                                  --AND A.TXT_REFERENCIA <> IIF(CTA.nro_cuenta = '90', 'PRODUCCION_CASCARILLA', 'PRODUCCION_SERVICIO')
                                                      --AND CTA.nro_cuenta IN ('90', '91')
                                                                                                                              AND CTA.nro_cuenta IN ('90')
                        GROUP BY CTA.nro_cuenta, CTA.nombre
                                                                                                                            INSERT INTO #TBL_COSTO_PRODUCCION
                                                                                                                            SELECT CTA.nro_cuenta        AS GRUPO,
                                                                                                                                   CTA.nombre            AS NOMBRE,
                                                                                                                                   SUM(MOV.CAN_DEBE_MN)  AS SUM_DEBE,
                                                                                                                                   SUM(MOV.CAN_HABER_MN) AS SUM_HABER
                                                                          --INTO #TBL_COSTO_PRODUCCION
                                                                                                                            FROM WEB.asientos AS A (NOLOCK)
                                                                                                                                     INNER JOIN WEB.asientomovimientos AS MOV (NOLOCK)
                                                                                                                                                ON MOV.COD_ASIENTO =
                                                                                                                                                   A.COD_ASIENTO
                                                                                                                                                    AND
                                                                                                                                                   MOV.COD_ESTADO =
                                                                                                                                                   1
                                                                                                                                     INNER JOIN CON.PERIODO (NOLOCK) AS PER
                                                                                                                                                ON PER.COD_PERIODO = A.COD_PERIODO AND A.COD_ESTADO = 1
                      INNER JOIN WEB.cuentacontables AS CC (NOLOCK)
                                                                                                                                                ON CC.nro_cuenta =
                                                                                                                                                   MOV.TXT_CUENTA_CONTABLE
                                                                                                                                                    AND
                                                                                                                                                   CC.empresa_id =
                                      per.COD_EMPR
                                                                                                                                                    AND
                                                                                                                                                   CC.anio =
                                                                                                                                                   per.COD_ANIO
                                                                               AND
                                                                                                                                                   CC.activo =
                                                                                                                                                   1
                                                                                                                                     INNER JOIN WEB.cuentacontables AS CTA (NOLOCK)
                                                                                                                                                ON CTA.nro_cuenta =
                                                                                                                                                   SUBSTRING(MOV.TXT_CUENTA_CONTABLE, 1, 2)
                                                                                                                                                 AND
                                                                                                                                                   CTA.empresa_id =
                                                                                                                                                   CC.empresa_id
                                                                                                                                                    AND
                                                                                                                                                   CTA.anio =
                                                                                                                                                   CC.anio
                                                                                                                                                    AND
                                                                                                                                                   CTA.activo =
                                                                                                                                                   1
                                                                                                                            WHERE A.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                                                                                                              AND A.COD_ESTADO = 1
                                                                                                                              AND A.COD_EMPR = @COD_EMPR
                                                                                                                              AND PER.COD_ANIO = @COD_ANIO
                                                                                                                              AND PER.COD_MES = @COD_MES AND A.COD_CENTRO = @COD_CENTRO
                                                                                                                              AND A.TXT_REFERENCIA <> 'COSTO_SERVICIO'
                                                                                    --AND CTA.nro_cuenta IN ('90', '91')
                                                                                                                 AND CTA.nro_cuenta IN ('91')
                                                                                                                            GROUP BY CTA.nro_cuenta, CTA.nombre
                                                                                                                            SELECT *
           FROM #TBL_CASCARILLA
                       SELECT *
                                                                                                                            FROM #TBL_COSTO_PRODUCCION
                                                                                                                            INSERT INTO #TBL_OPERACION
                                                                                                                            SELECT 'PRODUCCION',
                                                                                                                                   IIF(
                                                                                                                                           GRUPO =
                                                                                                                                           '90',
                                                                                                         ((SUM_DEBE - SUM_HABER) -
                                                                                                                                            COALESCE((SELECT SALDO FROM #TBL_CASCARILLA), 0.00)),
                                                                                                                                           ((SUM_DEBE - SUM_HABER)-- - ABS(COALESCE((SELECT SUM_DEBE - SUM_HABER FROM #TBL_COSTO_SERVICIO_75), 0.00))
                                                                                                                                               )),
                                                                                                                                   IIF(GRUPO = '90', '211111', '215111') AS C21, -- CUENTA_PRODUCTO_TERMINADO
                                                                                                                                   IIF(GRUPO = '90', '711101', '715111') AS C69, -- CUENTA_VARIACION_PRODUCTO_TERMINADO
                                                                                                                                   IIF(GRUPO = '90', 1, 2)               AS FILA
                                                                                                                            FROM #TBL_COSTO_PRODUCCION
                                                                                                                            WHERE (SUM_DEBE - SUM_HABER) > 0
                           SELECT @TXT_MODELO_ASIENTO = @TXT_MODELO_ASIENTO + TXT_ABREVIATURA + '_PRODUCCION'
                                                                                                                            FROM STD.EMPRESA
                                                                                                                            WHERE COD_EMPR = @COD_EMPR
    select @TXT_MODELO_ASIENTO
            END

            ELSE IF @IND_TIPO = 15
            BEGIN
--INSERT INTO #TBL_COSTO_PRODUCCION
                                                                                                                                    SELECT CTA.nro_cuenta        AS GRUPO,
                                                                                                                                           CTA.nombre            AS NOMBRE,
                                                                                                                         SUM(MOV.CAN_DEBE_MN)  AS SUM_DEBE,
                                                                                                                                           SUM(MOV.CAN_HABER_MN) AS SUM_HABER
                                                                                                                                    INTO #TBL_COSTO_PRODUCCION_SERV
                                        FROM WEB.asientos AS A (NOLOCK)
                                      INNER JOIN WEB.asientomovimientos AS MOV (NOLOCK)
                                                                                                                                                        ON MOV.COD_ASIENTO =
                                                                                                                                                           A.COD_ASIENTO
                                                                                                                                                            AND
                                                                                                                                                           MOV.COD_ESTADO =
                                                                                                                                                           1
                                                                                                                                             INNER JOIN CON.PERIODO (NOLOCK) AS PER
                                                                                                                                                        ON PER.COD_PERIODO = A.COD_PERIODO AND A.COD_ESTADO = 1
                                                                                                                                             INNER JOIN WEB.cuentacontables AS CC (NOLOCK)
                                                                                                                                                        ON CC.nro_cuenta =
                                                                                                                                                           MOV.TXT_CUENTA_CONTABLE
                                                                                                                                                            AND
                                                                                                                                               CC.empresa_id =
                                                                                                                                                           per.COD_EMPR
                                             AND
                                                                                                                                                           CC.anio =
                                                                                                                                                           per.COD_ANIO
                                                                                                                                                            AND
                                                                                                                                                           CC.activo =
                                                                                                                                                           1
                                                                                                                                             INNER JOIN WEB.cuentacontables AS CTA (NOLOCK)
                                                                                                                                                        ON CTA.nro_cuenta =
                                                                                                                                                           SUBSTRING(MOV.TXT_CUENTA_CONTABLE, 1, 2)
                    AND
    CTA.empresa_id =
                                                                                                                                                           CC.empresa_id
                                                                                                                                                            AND
                                                                                                                                                           CTA.anio =
                                                                                                                                                           CC.anio
                                                                                                                                                            AND
                                                                                                                                                           CTA.activo =
                                                                                                                                                           1
                                                                                                                                    WHERE A.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                                                                                                                      AND A.COD_ESTADO = 1
                                                                                                                                      AND A.COD_EMPR = @COD_EMPR
                                                                                                                                      AND PER.COD_ANIO = @COD_ANIO
                                                                                                                                      AND PER.COD_MES = @COD_MES
                                                                                                                                      AND A.TXT_REFERENCIA <> 'COSTO_SERVICIO' AND A.COD_CENTRO = @COD_CENTRO
                                                                                                                                      --AND CTA.nro_cuenta IN ('90', '91')
                                                                                                      AND CTA.nro_cuenta IN ('91')
                                                                                                                                    GROUP BY CTA.nro_cuenta, CTA.nombre
                                                                                                                                    SELECT CTA.nro_cuenta        AS GRUPO,
                                                                                                                                           CTA.nombre            AS NOMBRE,
                                                                                                                                           SUM(MOV.CAN_DEBE_MN)  AS SUM_DEBE,
                                                                                                                                           SUM(MOV.CAN_HABER_MN) AS SUM_HABER
                                                                               INTO #TBL_COSTO_VENTA
                                                                                                                                    FROM WEB.asientos AS A (NOLOCK)
                                                                                                                                             INNER JOIN WEB.asientomovimientos AS MOV (NOLOCK)
                                                                                                                                                        ON MOV.COD_ASIENTO =
                                                                                                                                                 A.COD_ASIENTO
                                                                                                                                                            AND
                                                                                                                                                           MOV.COD_ESTADO =
                                                                                                                                                           1
                                                                                                                                             INNER JOIN CON.PERIODO (NOLOCK) AS PER
                                                                                                                                                        ON PER.COD_PERIODO = A.COD_PERIODO AND A.COD_ESTADO = 1
                                                                                                                                             INNER JOIN WEB.cuentacontables AS CC (NOLOCK)
                                                                                                                                                        ON CC.nro_cuenta =
                                                                                                                                                           MOV.TXT_CUENTA_CONTABLE
                                                                                                                                                            AND
                                                                                                                 CC.empresa_id =
                                                                                                                                                           per.COD_EMPR
                                                                                                                                                            AND
                           CC.anio =
                                                                                                                                                           per.COD_ANIO
                                                                                          AND
                                                                                                                                                           CC.activo =
                                                                                                                                                           1
                                                                                                                                             INNER JOIN WEB.cuentacontables AS CTA (NOLOCK)
                                                                                                                                                        ON CTA.nro_cuenta =
                                                                                                                                                           SUBSTRING(MOV.TXT_CUENTA_CONTABLE, 1, 2)
                                                                                                                                                            AND
                                         CTA.empresa_id =
                                                                                                                                                           CC.empresa_id
                                                                                                                                                            AND
                                                                       CTA.anio =
                                                                                                                                                           CC.anio
                                                                                                                                                            AND
                                                                                                                                                           CTA.activo =
                                                                                                                                                           1
                                                                                                                                    WHERE A.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                                                                                                                      AND A.COD_ESTADO = 1
                                                                                                                                      AND A.COD_EMPR = @COD_EMPR
                                                                                                                                      AND PER.COD_ANIO = @COD_ANIO
                                                                                                            AND PER.COD_MES = @COD_MES
                                                                                                                                      AND CTA.nro_cuenta IN ('91') AND A.COD_CENTRO = @COD_CENTRO
                                                                                                                                    GROUP BY CTA.nro_cuenta, CTA.nombre
                                                                                                                                    SELECT SUM_DEBE - SUM_HABER
                                                                                                                                    FROM #TBL_COSTO_VENTA
                              INSERT INTO #TBL_OPERACION
                                                                                                                                    SELECT '',
                                                                                                                                           SUM(E.TOTAL) -
                                                                                                                                           ABS(COALESCE((SELECT SUM_DEBE - SUM_HABER FROM #TBL_COSTO_VENTA), 0.0000)),
                                                                                                                                           E.C21,
                                                                                                                                           E.C69,
                                                                                                                                           ROW_NUMBER() OVER (ORDER BY E.C21, E.C69) AS FILA
                               FROM (SELECT TIPO_KX,
                                                                                                                                                 SUM(CTK) ---
                                                                                                                                                 --COALESCE((SELECT SUM_DEBE - SUM_HABER FROM #TBL_COSTO_VENTA), 0.0000)
                                                                                                                                                                                         AS TOTAL,
                            (SELECT TOP 1 CAT.COD_CTBLE
                                                                                                                                                  FROM CMP.CATEGORIA AS CAT
                                                                                                                                                  WHERE CAT.TXT_GRUPO = 'CUENTA_PRODUCTO_TERMINADO'
                                                                                                                                                    AND
                                                                                                                                                      CAT.NOM_CATEGORIA LIKE
                                                                                                                                                      '%' +
                                                                                                                                                          /*IIF(
 LTRIM(RTRIM(P.TIPO_KX)) IN
                                                                                                                                                                  ('TEMPORAL',
                                                                                                                                                                   'COMERCIALIZACION'),
                                                                                                                                                                  'PILADO',
                                                                                                                                                                  LTRIM(RTRIM(P.TIPO_KX)))*/
                                                                                                                                                      REPLACE(LTRIM(RTRIM(P.TIPO_KX)), 'TEMPORAL_', '') +
                               '%'
                                                                                                              AND CAT.TXT_REFERENCIA = P.COD_EMPR) AS C21,
                                                                                                                                                 (SELECT TOP 1 CAT.COD_CTBLE
                                                                                                                                                  FROM CMP.CATEGORIA AS CAT
                                                                                                                                                  WHERE CAT.TXT_GRUPO = 'CUENTA_COSTO_VENTA_PRODUCTO_TERMINADO'
                                                                                                                                                    AND
                                                                                                                                                      CAT.NOM_CATEGORIA LIKE
                                                                                                                                                      '%' +
                                                                                                                                      /*IIF(
                                                                                                                    LTRIM(RTRIM(P.TIPO_KX)) IN
                                                                                                                                                                  ('TEMPORAL',
                                                                                                                                                                   'COMERCIALIZACION'),
                                             'PILADO',
                                                                                                                                                                  LTRIM(RTRIM(P.TIPO_KX)))*/
                                                                                                                                                      REPLACE(LTRIM(RTRIM(P.TIPO_KX)), 'TEMPORAL_', '') +
                                                                                                                                                      '%'
                                                                                                                                                    AND CAT.TXT_REFERENCIA = P.COD_EMPR) AS C69
                                   FROM (SELECT k.COD_EMPR,
                                                                                                                                                       k.COD_CENTRO,
                                                                                                                                                       k.TIPO_KX,
                                                                                                                                                       (k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO) CTK
                                                                                                                                                FROM alm.REGISTRO_KARDEX k (NOLOCK)
                                                                                                                                                where k.fec_emision BETWEEN @FEC_INI AND @FEC_FIN
                                                                                                                                                  and k.COD_EMPR = @COD_EMPR
               and k.COD_CENTRO = @COD_CENTRO
                                                                                                                                                  and k.OPERACION = 'venta'
                                                                                                                                                  and
                                                                                                                                                    k.TIPO_KX not in
                                                                                                                                                    ('ENVASES',
                                                                                                                                                     'CASCARILLA',
                                                                                                                                                     'BOBINAS',
                                                                                                                                                     'FERTILIZANTES',
          'COMERCIALIZACION',
                                                                                                                              'IMPORTACION',
                                                                                                                                                     'TEMPORAL', 'TEMPORAL_COMERCIALIZACION', 'TEMPORAL_IMPORTACION')
                                                                                                                                                union all
                                                                                                                                                SELECT k.COD_EMPR,
                                                                                                                                                       k.COD_CENTRO,
                                                                                                                       k.TIPO_KX,
                                                                                                                                                       (k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO) * -1 CT
                                                                                                                                                FROM alm.REGISTRO_KARDEX k (NOLOCK)
                                                                                                 where k.fec_emision BETWEEN @FEC_INI AND @FEC_FIN
                                                                                                                                                  and k.COD_EMPR = @COD_EMPR
                                                                                                                                                  and k.COD_CENTRO = @COD_CENTRO
                                                                                                                                                  and k.OPERACION like '%nota%'
                                                                                                                                                  and
                                                                                                                                                    k.TIPO_KX not in
                                                                                                                                                    ('ENVASES',
                                                                                                          'CASCARILLA',
                                                                                                                                                'BOBINAS',
                                                                                                                                                     'FERTILIZANTES',
                                                                                                                                                     'COMERCIALIZACION',
                                                                                                                                                     'IMPORTACION',
                                                                                                                                                     'TEMPORAL', 'TEMPORAL_COMERCIALIZACION', 'TEMPORAL_IMPORTACION')
                                                                                                                                                  and k.TIPO = 'E') AS P
                                                                                                                                          GROUP BY TIPO_KX,
              COD_EMPR,
                                      COD_CENTRO) AS E
                                                                                                                                    WHERE E.C21 IS NOT NULL
                                                                                                                                      AND E.C69 IS NOT NULL
                                                                                                                                      AND E.TOTAL <> 0.0000
                                                                                                                                    GROUP BY E.C21, E.C69
                                                                                                                                    INSERT INTO #TBL_OPERACION
                                                                                                                                    SELECT '',
                                                                                                              SUM_DEBE - SUM_HABER,
   '215111',
                                                                                                                                           '693211',
                                                                                                                                           (SELECT COUNT(*) + 1 FROM #TBL_OPERACION)
                                                                                                                                    FROM #TBL_COSTO_PRODUCCION_SERV
                                                                                                                                    SELECT *
                                                                                                                                    FROM #TBL_OPERACION
                                                                                                                                    SELECT
                                                                                                                                        @TXT_MODELO_ASIENTO =
                                                                                                                                        @TXT_MODELO_ASIENTO +
                                                              TXT_ABREVIATURA +
                                                                                                                                        '_COSTO_VENTA'
                                                                                                            FROM STD.EMPRESA
                                                                                                                                    WHERE COD_EMPR = @COD_EMPR
            END

            ELSE IF @IND_TIPO = 16
            BEGIN
INSERT INTO #TBL_OPERACION
                                                                                                                                            SELECT TIPO, SUMA, CTA_21, CTA_20, ROW_NUMBER() OVER (ORDER BY ORDEN)
                                                                                                                                           FROM (SELECT 'TEMPORAL'  AS TIPO,
                                                                                                                                                         SUM(X.SUMA) AS SUMA,
                                                                                                                                                         '211111'    AS CTA_21,
                                                                                                                                                         '211118'    AS CTA_20,
                                                                                             1           AS ORDEN
                                                                                                                                                  FROM (SELECT SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS SUMA
                                                                                                                                                        FROM ALM.REGISTRO_KARDEX (NOLOCK)
                                                                                                                                                        WHERE TIPO_KX IN ('TEMPORAL')
                                                                                                                                                          AND TIPO = 'S'
                                                                                                                                                          AND OPERACION LIKE '%CONSUMO%'
                                                                                                      AND COD_EMPR = @COD_EMPR AND COD_CENTRO = @COD_CENTRO
                                                                                                                                                          AND MONTH(FEC_EMISION) = CAST(@COD_MES AS INT)
                                                                                                                                                          AND YEAR(FEC_EMISION) = CAST(@COD_ANIO AS INT)) AS X
                                                                                                                                         UNION ALL
                                                                                                                                                  SELECT 'TEMPORAL'                           AS TIPO,
                                                                                                                                                         SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS SUMA,
                                                                                                                                                         '691219'                             AS CTA_21,
                                                                                                                                                         '211118'                             AS CTA_20,
                                                                                                          2                                    AS ORDEN
                                                                                                                                                  FROM ALM.REGISTRO_KARDEX
                                                                                                                                                  WHERE TIPO_KX IN ('TEMPORAL')
                           AND COD_EMPR = @COD_EMPR
                                                                                                                                                    AND TIPO = 'S'
                                                                                                                                                    AND MONTH(FEC_EMISION) = CAST(@COD_MES AS INT)
                                                                                                                                                    AND YEAR(FEC_EMISION) = CAST(@COD_ANIO AS INT)
                                                                                                                                                    AND OPERACION = 'VENTA' AND COD_CENTRO = @COD_CENTRO
                                                      UNION ALL
                      SELECT 'TEMPORAL'                           AS TIPO,
                                                                                                                                                         SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS SUMA,
                                                                                                                                                         '659401'                             AS CTA_21,
                                                                                                                                                         '211118'                             AS CTA_20,
                                                                                                                                                         3                                    AS ORDEN
                                                                                                                                                  FROM ALM.REGISTRO_KARDEX
                                                                        WHERE TIPO_KX IN ('TEMPORAL') AND COD_EMPR = @COD_EMPR AND COD_CENTRO = @COD_CENTRO AND TIPO = 'S' AND MONTH(FEC_EMISION) = CAST(@COD_MES AS INT) AND YEAR(FEC_EMISION) = CAST(@COD_ANIO AS INT) AND (OPERACION LIKE '%AJUSTE%NOTA%' AND OPERACION LIKE '%REGULARIZACION%')) AS Z
                                                                                                                                            WHERE Z.SUMA > 0.00
                                                                                                                                            SELECT
                                                                                                                                                @TXT_MODELO_ASIENTO =
                                                                                                                                                @TXT_MODELO_ASIENTO +
                                                                                                                                                TXT_ABREVIATURA +
                                                                                                                                                '_TRANSFERENCIAS'
                              FROM STD.EMPRESA
                                                                                                                                            WHERE COD_EMPR = @COD_EMPR
            END

            -- Verificación de movimientos calculados para asentar
            IF (SELECT COUNT(*) FROM #TBL_OPERACION WHERE SUM_OPERACION > 0) > 0
            BEGIN
                SET @FEC_EMISION = @FEC_FIN;
                SET @TXT_GLOSA = 'ASIENTO INVENTARIO OPERACION: ' + @TXT_REFERENCIA +
                                 ' / PERIODO (' +
                                 CONVERT(varchar(10), @FEC_INI, 103) + ' - ' +
                                 CONVERT(varchar(10), @FEC_FIN, 103) + ')';

                SET @COD_CATEGORIA_MONEDA = 'MON0000000000001';
                SET @TXT_CATEGORIA_MONEDA = 'SOLES';

                SET @CAN_TIPO_CAMBIO = (SELECT TOP 1 CAN_VENTA
                                        FROM CMP.TIPO_CAMBIO (NOLOCK)
                                        WHERE FEC_CAMBIO <= @FEC_EMISION
                                          AND CAN_VENTA IS NOT NULL
                                          AND CAN_VENTA <> 0.0000
                                        ORDER BY FEC_CAMBIO DESC);

                IF @CAN_TIPO_CAMBIO IS NULL OR @CAN_TIPO_CAMBIO <= 0.0000
                    SET @CAN_TIPO_CAMBIO = 1.0000;

                SELECT TOP 1
                       @COD_ASIENTO_MODELO_ID = ASTMOD.id,
                       @COD_TIPO_ASIENTO = ASTMOD.tipo_asiento_id,
                       @TXT_CATEGORIA_ASIENTO = CAT.NOM_CATEGORIA
                FROM WEB.asientomodelos AS ASTMOD (NOLOCK)
                INNER JOIN CMP.CATEGORIA AS CAT (NOLOCK) ON CAT.COD_CATEGORIA = ASTMOD.tipo_asiento_id
                WHERE ASTMOD.empresa_id = @COD_EMPR
                  AND ASTMOD.nombre = @TXT_MODELO_ASIENTO
                  AND ASTMOD.activo = 1
                ORDER BY CASE WHEN ASTMOD.anio = @COD_ANIO THEN 1 ELSE 0 END DESC, ASTMOD.anio DESC;

                -- Generación del Asiento
                SET @IND_AFECTO = 0

    SET @FEC_VENCIMIENTO = @FEC_FIN

    SET @IND_TIPO_CLIENTE = (SELECT ISNULL(IND_RELACIONADO, 0) FROM STD.EMPRESA WHERE COD_EMPR = @COD_EMPR)

    SET @IND_MATERIAL_SERVICIO = 'M'

    SELECT @IND_MATERIAL_SERVICIO = ISNULL(@IND_MATERIAL_SERVICIO, 'M')

    SET @p2 = ''

    EXEC WEB.ASIENTOS_IUD_PREFIJO
         @IND_TIPO_OPERACION='I',
         @COD_ASIENTO=@p2 output,
         @COD_EMPR=@COD_EMPR,
         @COD_CENTRO=@COD_CENTRO,
         @COD_PERIODO=@COD_PERIODO,
         @COD_CATEGORIA_TIPO_ASIENTO=@cod_tipo_asiento,
         @TXT_CATEGORIA_TIPO_ASIENTO=@TXT_CATEGORIA_ASIENTO,
         @NRO_ASIENTO='',
         @FEC_ASIENTO=@FEC_EMISION,
         @TXT_GLOSA=@TXT_GLOSA,
         @COD_CATEGORIA_ESTADO_ASIENTO='IACHTE0000000025',
         @TXT_CATEGORIA_ESTADO_ASIENTO='CONFIRMADO',
         @COD_CATEGORIA_MONEDA=@COD_CATEGORIA_MONEDA,
         @TXT_CATEGORIA_MONEDA=@TXT_CATEGORIA_MONEDA,
         @CAN_TIPO_CAMBIO=@CAN_TIPO_CAMBIO,
         @CAN_TOTAL_DEBE=0,
         @CAN_TOTAL_HABER=0,
         @COD_ASIENTO_EXTORNO='',
         @COD_ASIENTO_EXTORNADO='',
         @IND_EXTORNO=0,
         @COD_ASIENTO_MODELO=@COD_ASIENTO_MODELO_ID,
         @TXT_TIPO_REFERENCIA='OPERACION',
         @TXT_REFERENCIA=@TXT_REFERENCIA,
         @COD_ESTADO=1,
         @COD_USUARIO_REGISTRO=@COD_USUARIO_CREACION_AUD,
         @COD_MOTIVO_EXTORNO=default,
         @GLOSA_EXTORNO=default,
         @COD_EMPR_CLI=@COD_EMPR_CLI,
         @TXT_EMPR_CLI=@TXT_EMPR_CLI,
         @COD_CATEGORIA_TIPO_DOCUMENTO=@COD_CATEGORIA_TIPO_DOCUMENTO,
         @TXT_CATEGORIA_TIPO_DOCUMENTO=@TXT_CATEGORIA_TIPO_DOCUMENTO,
         @NRO_SERIE=@NRO_SERIE,
         @NRO_DOC=@NRO_DOC,
         @FEC_DETRACCION=@FEC_DETRACCION,
         @NRO_DETRACCION=@NRO_DETRACCION,
         @CAN_DESCUENTO_DETRACCION=@CAN_DESCUENTO_DETRACCION,
         @CAN_TOTAL_DETRACCION=@CAN_TOTAL_DETRACCION,
         @COD_CATEGORIA_TIPO_DOCUMENTO_REF=@COD_CATEGORIA_TIPO_DOCUMENTO_REF,
         @TXT_CATEGORIA_TIPO_DOCUMENTO_REF=@TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
         @NRO_SERIE_REF=@NRO_SERIE_REF,
         @NRO_DOC_REF=@NRO_DOC_REF,
         @FEC_VENCIMIENTO=@FEC_VENCIMIENTO,
         @IND_AFECTO=@IND_AFECTO,
         @COD_CATEGORIA_MONEDA_CONVERSION=@COD_CATEGORIA_MONEDA_CONVERSION,
         @TXT_CATEGORIA_MONEDA_CONVERSION=@TXT_CATEGORIA_MONEDA_CONVERSION,
         @PREFIJO = 'ASCBIV'

    SELECT * FROM WEB.asientos WHERE COD_ASIENTO = @p2

    SELECT @COD_ASIENTO_MODELO_ID, @TXT_MODELO_ASIENTO

    IF OBJECT_ID('tempdb..#tamd') IS NOT NULL DROP TABLE #tamd;
    SELECT ROW_NUMBER() OVER (ORDER BY orden) AS fil, *
    INTO #tamd
    FROM WEB.asientomodelodetalles (NOLOCK)
    WHERE asiento_modelo_id = @COD_ASIENTO_MODELO_ID
      AND activo = 1
    ORDER BY partida_id

    SET @contador = 1
    SET @max = (SELECT COUNT(*) FROM #tamd)

    -- =========================================================================
    -- FIX PARA EVITAR DUPLICIDAD MASIVA SOLO EN TRANSFERENCIAS
    -- =========================================================================
    IF @TXT_MODELO_ASIENTO LIKE '%_TRANSFERENCIAS'
        BEGIN
            SET @contador01 = 1
            SET @max01 = (SELECT COUNT(*) FROM #TBL_OPERACION)

            WHILE @contador01 <= @max01
                BEGIN
                    DECLARE @CTA_DEBE VARCHAR(16), @CTA_HABER VARCHAR(16), @VAL_OPERACION DECIMAL(18, 4), @TIPO_OP_TRANSF VARCHAR(100)
                    -- Obtenemos directamente las cuentas pre-calculadas de la operacion
                    SELECT @CTA_DEBE = NRO_CUENTA_21_24,
                           @CTA_HABER = NRO_CUENTA_69_71_61,
                           @VAL_OPERACION = SUM_OPERACION,
                           @TIPO_OP_TRANSF = TIPO_OPERACION
                    FROM #TBL_OPERACION
                    WHERE FILA = @contador01

                    IF @VAL_OPERACION > 0
                        BEGIN
                            -- 1. INSERTAR MOVIMIENTO AL DEBE
                            SELECT TOP 1 @TXT_GLOSA_CUENTA = nombre, @COD_CUENTA_CONTABLE = id
                            FROM WEB.cuentacontables (NOLOCK)
                            WHERE nro_cuenta = @CTA_DEBE
                              AND empresa_id = @COD_EMPR
                              AND anio = @COD_ANIO
                            IF @IND_TIPO = 6 AND @TIPO_OP_TRANSF = 'TRANSFERENCIA_MERCADERIA_PRODUCCION'
                                BEGIN
                                    SET @TXT_GLOSA_CUENTA = 'TRANSFERENCIA MERCADERIA - PRODUCCION'
                                END
                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                BEGIN
                                    SET @CAN_DEBE_MN = @VAL_OPERACION
                                    SET @CAN_DEBE_ME = @VAL_OPERACION / @CAN_TIPO_CAMBIO
                                END
                            ELSE
                                BEGIN
      SET @CAN_DEBE_MN = @VAL_OPERACION * @CAN_TIPO_CAMBIO
                                    SET @CAN_DEBE_ME = @VAL_OPERACION
                                END

                            SET @p3 = ''
                            EXEC WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO @IND_TIPO_OPERACION='I',
                                 @COD_ASIENTO_MOVIMIENTO=@p3 output, @COD_EMPR=@COD_EMPR, @COD_CENTRO=@COD_CENTRO,
                                 @COD_ASIENTO=@p2,
                                 @COD_CUENTA_CONTABLE=@COD_CUENTA_CONTABLE, @TXT_CUENTA_CONTABLE=@CTA_DEBE,
                                 @TXT_GLOSA=@TXT_GLOSA_CUENTA, @CAN_DEBE_MN=@CAN_DEBE_MN, @CAN_HABER_MN=0,
                                 @CAN_DEBE_ME=@CAN_DEBE_ME, @CAN_HABER_ME=0,
                                 @NRO_LINEA=@contadorpro, @COD_CUO='', @IND_EXTORNO=0, @TXT_TIPO_REFERENCIA='',
                                 @TXT_REFERENCIA='', @COD_ESTADO=1, @COD_USUARIO_REGISTRO=@COD_USUARIO_CREACION_AUD,
                                 @COD_DOC_CTBLE_REF='', @COD_ORDEN_REF='', @PREFIJO = 'ASDTIV'
                            SET @contadorpro = @contadorpro + 1

                            -- 2. INSERTAR MOVIMIENTO AL HABER
                            SELECT TOP 1 @TXT_GLOSA_CUENTA = nombre, @COD_CUENTA_CONTABLE = id
                         FROM WEB.cuentacontables (NOLOCK)
                            WHERE nro_cuenta = @CTA_HABER
                              AND empresa_id = @COD_EMPR
                              AND anio = @COD_ANIO
                            IF @IND_TIPO = 6 AND @TIPO_OP_TRANSF = 'TRANSFERENCIA_MERCADERIA_PRODUCCION'
                                BEGIN
                                    SET @TXT_GLOSA_CUENTA = 'TRANSFERENCIA MERCADERIA - PRODUCCION'
                                END
                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                BEGIN
                                    SET @CAN_HABER_MN = @VAL_OPERACION
                                    SET @CAN_HABER_ME = @VAL_OPERACION / @CAN_TIPO_CAMBIO
                                END
                            ELSE
                                BEGIN
                                    SET @CAN_HABER_MN = @VAL_OPERACION * @CAN_TIPO_CAMBIO
                                    SET @CAN_HABER_ME = @VAL_OPERACION
                                END

                            SET @p3 = ''
                            EXEC WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO @IND_TIPO_OPERACION='I',
                                 @COD_ASIENTO_MOVIMIENTO=@p3 output, @COD_EMPR=@COD_EMPR, @COD_CENTRO=@COD_CENTRO,
                                 @COD_ASIENTO=@p2,
                                 @COD_CUENTA_CONTABLE=@COD_CUENTA_CONTABLE, @TXT_CUENTA_CONTABLE=@CTA_HABER,
                                 @TXT_GLOSA=@TXT_GLOSA_CUENTA, @CAN_DEBE_MN=0, @CAN_HABER_MN=@CAN_HABER_MN,
                                 @CAN_DEBE_ME=0, @CAN_HABER_ME=@CAN_HABER_ME,
                                 @NRO_LINEA=@contadorpro, @COD_CUO='', @IND_EXTORNO=0, @TXT_TIPO_REFERENCIA='',
                                 @TXT_REFERENCIA='', @COD_ESTADO=1, @COD_USUARIO_REGISTRO=@COD_USUARIO_CREACION_AUD,
                                 @COD_DOC_CTBLE_REF='', @COD_ORDEN_REF='', @PREFIJO = 'ASDTIV'
                            SET @contadorpro = @contadorpro + 1
                        END
                    SET @contador01 = @contador01 + 1
                END

            -- Vaciamos la tabla de la plantilla para que el SP ignore el bucle original defectuoso
            DELETE FROM #tamd;
            SET @max = 0;
        END;
        -- =========================================================================
    ELSE
        BEGIN

            -- SELECT * FROM #tamd

            DECLARE @cuenta_aux VARCHAR(MAX) = ''

            WHILE @contador <= @max
                BEGIN
                    SET @CAN_DEBE_MN = 0.000
                    SET @CAN_HABER_MN = 0.000
                    SET @CAN_DEBE_ME = 0.000
                    SET @CAN_HABER_ME = 0.000

                    SET @COD_CUENTA_CONTABLE = (SELECT cuenta_contable_id FROM #tamd WHERE fil = @contador)
                    SET @nro_cuenta = (SELECT nro_cuenta
         FROM WEB.cuentacontables (NOLOCK)
                                       WHERE id = @COD_CUENTA_CONTABLE)
                    SET @partida_id = (SELECT partida_id FROM #tamd WHERE fil = @contador)

                    SELECT @nro_cuenta

                    IF (SUBSTRING(@nro_cuenta, 1, 2) IN ('24', '22', '25', '26', '90', '20', '21'))
                        BEGIN

                            SET @contador01 = 1
                            SET @max01 = (SELECT COUNT(*) FROM #TBL_OPERACION)

                            WHILE @contador01 <= @max01
                                BEGIN

                                    DECLARE @TIPO_OP_MOV VARCHAR(100) = '';
                                    SELECT @nro_cuenta = NRO_CUENTA_21_24,
                                           @cuenta_aux = NRO_CUENTA_69_71_61,
                                           @CAN_VALOR = SUM_OPERACION,
                                           @TIPO_OP_MOV = TIPO_OPERACION
                                    FROM #TBL_OPERACION
                                    WHERE FILA = @contador01

                                    --IF SUBSTRING(@cuenta_aux, 1, 2) = '20'
                                    --    BEGIN
                                    --        SET @nro_cuenta = @cuenta_aux
                                    --    END;

                                    SELECT TOP 1 @TXT_GLOSA_CUENTA = nombre, @COD_CUENTA_CONTABLE = id
                     FROM WEB.cuentacontables (NOLOCK)
                                    WHERE nro_cuenta = @nro_cuenta
                                      and empresa_id = @COD_EMPR
                                      and anio = @COD_ANIO

                                    IF @IND_TIPO = 6 AND @TIPO_OP_MOV = 'TRANSFERENCIA_MERCADERIA_PRODUCCION'
                                        BEGIN
                                            SET @TXT_GLOSA_CUENTA = 'TRANSFERENCIA MERCADERIA - PRODUCCION'
                                        END;

                                    SET @partida_id = (SELECT partida_id FROM #tamd WHERE fil = @contador)

                                    /*IF @IND_TIPO = 4
                                        BEGIN
                                            IF (@partida_id = 'COP0000000000001')
                                                BEGIN
                                                    SET @partida_id = 'COP0000000000002'
                                                END;
                                            ELSE
                                                BEGIN
                                                    SET @partida_id = 'COP0000000000001'
                                                END;
                                        END;*/

 IF @CAN_VALOR < 0.0000
                                        BEGIN
                                            SET @CAN_VALOR = @CAN_VALOR * -1
                                            IF (@partida_id = 'COP0000000000001')
                                                BEGIN
                                                    SET @partida_id = 'COP0000000000002'
            END;
                                            ELSE
                                                BEGIN
                                                    SET @partida_id = 'COP0000000000001'
            END;
                                        END;

                                    SET @contador01 = @contador01 + 1;
                                    IF (@CAN_VALOR > 0.0)
                                        BEGIN
                                            IF (@partida_id = 'COP0000000000001')
                                                BEGIN
                                                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                        BEGIN
                                                            SET @CAN_DEBE_MN = @CAN_VALOR
                                                SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                            SET @CAN_DEBE_ME = @CAN_VALOR
                                                        END;
                                                END;
                                            ELSE
                                                BEGIN
                                                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                        BEGIN
                                                            SET @CAN_HABER_MN = @CAN_VALOR
                                                            SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                        END;
                                                    ELSE
                                    BEGIN
                                                            SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                            SET @CAN_HABER_ME = @CAN_VALOR
                                                        END;
                                                END;

                                            SET @p3 = ''

                                            EXEC WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO
     @IND_TIPO_OPERACION='I',
                                                 @COD_ASIENTO_MOVIMIENTO=@p3 output,
                                                 @COD_EMPR=@COD_EMPR,
                                                 @COD_CENTRO=@COD_CENTRO,
                                                 @COD_ASIENTO=@p2,
                                                 @COD_CUENTA_CONTABLE=@COD_CUENTA_CONTABLE,
                                                 @TXT_CUENTA_CONTABLE=@nro_cuenta,
                                                 @TXT_GLOSA=@TXT_GLOSA_CUENTA,
                                                 @CAN_DEBE_MN=@CAN_DEBE_MN,
                                                 @CAN_HABER_MN=@CAN_HABER_MN,
                                                 @CAN_DEBE_ME=@CAN_DEBE_ME,
                                                 @CAN_HABER_ME=@CAN_HABER_ME,
                                                 @NRO_LINEA=@contadorpro,
                                                 @COD_CUO='',
                                                 @IND_EXTORNO=0,
                                @TXT_TIPO_REFERENCIA='',
                                                 @TXT_REFERENCIA='',
                                                 @COD_ESTADO=1,
                                                 @COD_USUARIO_REGISTRO=@COD_USUARIO_CREACION_AUD,
         @COD_DOC_CTBLE_REF='',
                                                 @COD_ORDEN_REF='',
                                                 @PREFIJO = 'ASDTIV'

                                SET @contadorpro = @contadorpro + 1
                                        END;
                                END;
                        END;

                    IF (SUBSTRING(@nro_cuenta, 1, 2) IN ('71', '61', '91', '65', '69'))
                        BEGIN

                            SET @contador01 = 1
                            SET @max01 = (SELECT COUNT(*) FROM #TBL_OPERACION)

                            WHILE @contador01 <= @max01
                                BEGIN

                                    DECLARE @PROCESO VARCHAR(MAX) = ''
                                    DECLARE @NRO_90 VARCHAR(MAX) = ''
                                    DECLARE @NRO_79 VARCHAR(MAX) = '791101'

                                    SELECT @nro_cuenta = NRO_CUENTA_69_71_61,
                                           --@nro_cuenta = NRO_CUENTA_21_24,
                                           --@cuenta_aux = NRO_CUENTA_69_71_61,
                                           @CAN_VALOR = SUM_OPERACION,
                                           @PROCESO = TIPO_OPERACION
                                    FROM #TBL_OPERACION
                                    WHERE FILA = @contador01

                                    SELECT TOP 1 @TXT_GLOSA_CUENTA = nombre, @COD_CUENTA_CONTABLE = id
                                    FROM WEB.cuentacontables (NOLOCK)
                                    WHERE nro_cuenta = @nro_cuenta
                                      and empresa_id = @COD_EMPR
                                      and anio = @COD_ANIO

                                    IF @IND_TIPO = 6 AND @PROCESO = 'TRANSFERENCIA_MERCADERIA_PRODUCCION'
                                        BEGIN
                                            SET @TXT_GLOSA_CUENTA = 'TRANSFERENCIA MERCADERIA - PRODUCCION'
                                        END;

                                    SET @partida_id = (SELECT partida_id FROM #tamd WHERE fil = @contador)

                                    /*IF @IND_TIPO = 4
                                        BEGIN
                                            IF (@partida_id = 'COP0000000000001')
                                                BEGIN
                                                    SET @partida_id = 'COP0000000000002'
                                                END;
                                            ELSE
                                                BEGIN
                                                    SET @partida_id = 'COP0000000000001'
                                                END;
                                        END;*/

                                    IF @CAN_VALOR < 0.0000
                                        BEGIN
                                            SET @CAN_VALOR = @CAN_VALOR * -1
                                            IF (@partida_id = 'COP0000000000001')
                                                BEGIN
                                                    SET @partida_id = 'COP0000000000002'
                                                END;
                                            ELSE
                                                BEGIN
                                                    SET @partida_id = 'COP0000000000001'
                                                END;
                                        END;

                                    SET @contador01 = @contador01 + 1;
                                    IF (@CAN_VALOR > 0.0)
                                        BEGIN
                                            IF (@partida_id = 'COP0000000000001')
                                                BEGIN
                                                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                        BEGIN
                                                            SET @CAN_DEBE_MN = @CAN_VALOR
                                                            SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                           END;
                                                    ELSE
                                                        BEGIN
                                                SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                            SET @CAN_DEBE_ME = @CAN_VALOR
                                                        END;
                                                END;
                                            ELSE
                                                BEGIN
                                                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                        BEGIN
                                                            SET @CAN_HABER_MN = @CAN_VALOR
                                                            SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                            SET @CAN_HABER_ME = @CAN_VALOR
                                                        END;
                                                END;

                                            SET @p3 = ''

                                            EXEC WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO
                                                 @IND_TIPO_OPERACION='I',
                                                 @COD_ASIENTO_MOVIMIENTO=@p3 output,
                                                 @COD_EMPR=@COD_EMPR,
                                                 @COD_CENTRO=@COD_CENTRO,
                                                 @COD_ASIENTO=@p2,
                                                 @COD_CUENTA_CONTABLE=@COD_CUENTA_CONTABLE,
                                                 @TXT_CUENTA_CONTABLE=@nro_cuenta,
                                                 @TXT_GLOSA=@TXT_GLOSA_CUENTA,
                                                 @CAN_DEBE_MN=@CAN_DEBE_MN,
                                                 @CAN_HABER_MN=@CAN_HABER_MN,
                                                 @CAN_DEBE_ME=@CAN_DEBE_ME,
                                                 @CAN_HABER_ME=@CAN_HABER_ME,
                                                 @NRO_LINEA=@contadorpro,
                                                 @COD_CUO='',
                                       @IND_EXTORNO=0,
                                                 @TXT_TIPO_REFERENCIA='',
                                                 @TXT_REFERENCIA='',
                                                 @COD_ESTADO=1,
                                                 @COD_USUARIO_REGISTRO=@COD_USUARIO_CREACION_AUD,
                                                 @COD_DOC_CTBLE_REF='',
                                                 @COD_ORDEN_REF='',
                                                 @PREFIJO = 'ASDTIV'

                                            SET @contadorpro = @contadorpro + 1

                                            IF @NRO_CUENTA = '613101'
                                                BEGIN
                 DECLARE @P25 VARCHAR(16) = @P3
                                                    IF @PROCESO = 'GASTOSADMINISTRATIVOS'
                                                        BEGIN
                                                            SET @NRO_90 = '940001'
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            IF @PROCESO = 'GASTOSVENTAS'
                                                            BEGIN
                                                                    SET @NRO_90 = '950001'
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @NRO_90 = '901121'
                                                                END;
                                                        END;

                                                    SELECT TOP 1 @TXT_GLOSA_CUENTA = nombre, @COD_CUENTA_CONTABLE = id
                                   FROM WEB.cuentacontables (NOLOCK)
                                                    WHERE nro_cuenta = @NRO_90
                                                      and empresa_id = @COD_EMPR
                                                      and anio = @COD_ANIO

                                                    SET @p3 = ''

                                                    EXEC WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO
                                                         @IND_TIPO_OPERACION='I',
                                                         @COD_ASIENTO_MOVIMIENTO=@p3 output,
                                                         @COD_EMPR=@COD_EMPR,
                                                         @COD_CENTRO=@COD_CENTRO,
                                                         @COD_ASIENTO=@p2,
                                                         @COD_CUENTA_CONTABLE=@COD_CUENTA_CONTABLE,
                                                         @TXT_CUENTA_CONTABLE=@NRO_90,
                                                         @TXT_GLOSA=@TXT_GLOSA_CUENTA,
                                                         @CAN_DEBE_MN=@CAN_DEBE_MN,
                                                         @CAN_HABER_MN=@CAN_HABER_MN,
                                                         @CAN_DEBE_ME=@CAN_DEBE_ME,
                                                         @CAN_HABER_ME=@CAN_HABER_ME,
                                                         @NRO_LINEA=@contadorpro,
                                                         @COD_CUO='',
                                                         @IND_EXTORNO=0,
                                                         @TXT_TIPO_REFERENCIA='WEB.asientomovimientos',
                                                         @TXT_REFERENCIA=@P25,
                                  @COD_ESTADO=1,
                                                         @COD_USUARIO_REGISTRO=@COD_USUARIO_CREACION_AUD,
                                                         @COD_DOC_CTBLE_REF='',
                                                         @COD_ORDEN_REF='',
                                                         @PREFIJO = 'ASDTIV',
                                                         @IND_PRODUCTO = 2

                                                    SET @contadorpro = @contadorpro + 1

                                                    SELECT TOP 1 @TXT_GLOSA_CUENTA = nombre, @COD_CUENTA_CONTABLE = id
                                                    FROM WEB.cuentacontables (NOLOCK)
                                                    WHERE nro_cuenta = @NRO_79
                                                      and empresa_id = @COD_EMPR
                                                      and anio = @COD_ANIO

                                                    SET @p3 = ''

                                                    EXEC WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO
                                                         @IND_TIPO_OPERACION='I',
                                                         @COD_ASIENTO_MOVIMIENTO=@p3 output,
                         @COD_EMPR=@COD_EMPR,
                                                         @COD_CENTRO=@COD_CENTRO,
                                  @COD_ASIENTO=@p2,
                                                         @COD_CUENTA_CONTABLE=@COD_CUENTA_CONTABLE,
                                                         @TXT_CUENTA_CONTABLE=@NRO_79,
                                                         @TXT_GLOSA=@TXT_GLOSA_CUENTA,
                                                         @CAN_DEBE_MN=@CAN_HABER_MN,
                                                         @CAN_HABER_MN=@CAN_DEBE_MN,
                                                         @CAN_DEBE_ME=@CAN_HABER_ME,
                                                         @CAN_HABER_ME=@CAN_DEBE_ME,
                                                         @NRO_LINEA=@contadorpro,
                                                         @COD_CUO='',
                                                         @IND_EXTORNO=0,
                                                         @TXT_TIPO_REFERENCIA='WEB.asientomovimientos',
                                                         @TXT_REFERENCIA=@P25,
                                                         @COD_ESTADO=1,
                                                         @COD_USUARIO_REGISTRO=@COD_USUARIO_CREACION_AUD,
                                                         @COD_DOC_CTBLE_REF='',
                                                         @COD_ORDEN_REF='',
                                                         @PREFIJO = 'ASDTIV',
                                                         @IND_PRODUCTO = 2

                                                    SET @contadorpro = @contadorpro + 1
                                                END;
                                        END;
                                END;
                        END;

                    SET @contador = @contador + 1
                END;
        END;

    IF ((SELECT COUNT(*)
         FROM WEB.asientomovimientos (NOLOCK)
         WHERE COD_ASIENTO = @p2) > 0)
        BEGIN

            SET @SUM_CAN_DEBE_MN = 0.0000
            SET @SUM_CAN_HABER_MN = 0.0000
            SET @SUM_CAN_DEBE_ME = 0.0000
            SET @SUM_CAN_HABER_ME = 0.0000
            SET @COD_ASIENTO_MOVIMIENTO_CEN = ''

            SET @SUM_CAN_HABER_MN = (SELECT SUM(CAN_HABER_MN)
                                     FROM WEB.asientomovimientos (NOLOCK)
                                     WHERE COD_ASIENTO = @p2
                                       AND CAN_HABER_MN > 0)
            SET @SUM_CAN_DEBE_MN = (SELECT SUM(CAN_DEBE_MN)
                                    FROM WEB.asientomovimientos (NOLOCK)
                                    WHERE COD_ASIENTO = @p2
                                      AND CAN_DEBE_MN > 0)
            SET @SUM_CAN_HABER_ME = (SELECT SUM(CAN_HABER_ME)
                                     FROM WEB.asientomovimientos (NOLOCK)
                                     WHERE COD_ASIENTO = @p2
                                       AND CAN_HABER_ME > 0)
            SET @SUM_CAN_DEBE_ME = (SELECT SUM(CAN_DEBE_ME)
                                    FROM WEB.asientomovimientos (NOLOCK)
                                    WHERE COD_ASIENTO = @p2
                                      AND CAN_DEBE_ME > 0)

            IF (ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN) > 0 AND
                ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN) < 0.1)
                BEGIN
                    IF (@SUM_CAN_HABER_MN > @SUM_CAN_DEBE_MN)
                        BEGIN
                            SET @COD_ASIENTO_MOVIMIENTO_CEN =
                                    (SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                     FROM WEB.asientomovimientos (NOLOCK)
                                     WHERE COD_ASIENTO = @p2
                                       AND CAN_HABER_MN > 0)
                            UPDATE WEB.asientomovimientos
                            SET CAN_HABER_MN = CAN_HABER_MN - ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN)
                            WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                        END;
                    ELSE
                        BEGIN
                            SET @COD_ASIENTO_MOVIMIENTO_CEN =
                                    (SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                     FROM WEB.asientomovimientos (NOLOCK)
                                     WHERE COD_ASIENTO = @p2
                                       AND CAN_HABER_MN > 0)
                            UPDATE WEB.asientomovimientos
                            SET CAN_HABER_MN = CAN_HABER_MN + ABS(@SUM_CAN_DEBE_MN - @SUM_CAN_HABER_MN)
                            WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                        END;
                END;

            IF (ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME) > 0 AND
                ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME) < 0.1)
                BEGIN
                    IF (@SUM_CAN_HABER_ME > @SUM_CAN_DEBE_ME)
                        BEGIN
                            SET @COD_ASIENTO_MOVIMIENTO_CEN =
                                    (SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                     FROM WEB.asientomovimientos (NOLOCK)
                                     WHERE COD_ASIENTO = @p2
                                       AND CAN_HABER_ME > 0)
                            UPDATE WEB.asientomovimientos
                            SET CAN_HABER_ME = CAN_HABER_ME - ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                            WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                        END;
                    ELSE
                        BEGIN
                            SET @COD_ASIENTO_MOVIMIENTO_CEN =
                                    (SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
 FROM WEB.asientomovimientos (NOLOCK)
                                     WHERE COD_ASIENTO = @p2
                                       AND CAN_HABER_ME > 0)
                            UPDATE WEB.asientomovimientos
                            SET CAN_HABER_ME = CAN_HABER_ME + ABS(@SUM_CAN_DEBE_ME - @SUM_CAN_HABER_ME)
                            WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                        END;
                END;

            SET @CAN_DEBE = (select SUM(CAN_DEBE_MN)
                             from WEB.ASIENTOMOVIMIENTOS (NOLOCK)
                             WHERE COD_ASIENTO = @p2)
            SET @CAN_HABER = (select SUM(CAN_HABER_MN)
                         from WEB.ASIENTOMOVIMIENTOS (NOLOCK)
                              WHERE COD_ASIENTO = @p2)

            UPDATE WEB.ASIENTOS
            SET CAN_TOTAL_DEBE          = @CAN_DEBE,
                CAN_TOTAL_HABER         = @CAN_HABER,
                TOTAL_BASE_IMPONIBLE    = 0.0000,
                TOTAL_BASE_INAFECTA     = 0.0000,
                TOTAL_BASE_EXONERADA    = 0.0000,
                TOTAL_IGV               = 0.0000,
                TOTAL_AFECTO_IVAP       = 0.0000,
                TOTAL_IVAP              = 0.0000,
                TOTAL_OTROS_IMPUESTOS   = 0.0000,
                TOTAL_BASE_IMPONIBLE_10 = 0.0000
            WHERE COD_ASIENTO = @p2

            IF @IND_TIPO <= 10 AND @IND_TIPO <> 3
                BEGIN
                    EXEC WEB.APLICAR_ASIENTO_DESTINO_RECALCULAR_COMPRAS
                        @ANIO = @COD_ANIO,
                         @EMPRESA = @COD_EMPR,
                         @COD_ASIENTO_R = @p2,
                         @COD_ASIENTO_MOVIMIENTO_R = '',
                         @COD_USUARIO = @COD_USUARIO_CREACION_AUD
                END;
    END;


                SELECT @CAN_TOTAL_DEBE = ISNULL(CAN_TOTAL_DEBE, 0.0000)
                FROM WEB.asientos (NOLOCK)
                WHERE COD_ASIENTO = @p2;

                IF @CAN_TOTAL_DEBE > 0.0000
                BEGIN
                    INSERT INTO #TBL_RESULTADO_MAQUILA (IND_TIPO, OPERACION, ESTADO, COD_ASIENTO, TOTAL, MENSAJE)
                    VALUES (@curr_tipo, @curr_operacion, 'GENERADO', @p2, @CAN_TOTAL_DEBE, 
                            'Asiento ' + @p2 + ' generado exitosamente por S/ ' + CONVERT(VARCHAR, @CAN_TOTAL_DEBE));
                END
                ELSE
                BEGIN
                    INSERT INTO #TBL_RESULTADO_MAQUILA (IND_TIPO, OPERACION, ESTADO, COD_ASIENTO, TOTAL, MENSAJE)
                    VALUES (@curr_tipo, @curr_operacion, 'SIN_MOVIMIENTO', '', 0.0000, 
                            'Movimientos con saldo cero en el centro/período.');
                END
            END
            ELSE
            BEGIN
                INSERT INTO #TBL_RESULTADO_MAQUILA (IND_TIPO, OPERACION, ESTADO, COD_ASIENTO, TOTAL, MENSAJE)
                VALUES (@curr_tipo, @curr_operacion, 'SIN_MOVIMIENTO', '', 0.0000, 
                        'No hubieron movimientos valorizados para este concepto en el centro/período.');
            END

        END TRY
        BEGIN CATCH
            DECLARE @err_msg VARCHAR(500) = ERROR_MESSAGE();
            INSERT INTO #TBL_RESULTADO_MAQUILA (IND_TIPO, OPERACION, ESTADO, COD_ASIENTO, TOTAL, MENSAJE)
            VALUES (@curr_tipo, @curr_operacion, 'ERROR', '', 0.0000, 'Error: ' + @err_msg);
        END CATCH;

        FETCH NEXT FROM cur_maquila INTO @curr_tipo, @curr_operacion, @curr_ref;
    END;

    CLOSE cur_maquila;
    DEALLOCATE cur_maquila;

    -- Retornar tabla de resultados consolidada
    SELECT * FROM #TBL_RESULTADO_MAQUILA ORDER BY IND_TIPO ASC;

    DROP TABLE #TBL_RESULTADO_MAQUILA;
    DROP TABLE #CAT_TIPOS_MAQUILA;

END TRY
BEGIN CATCH
    DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
    DECLARE @ErrorSeverity INT = ERROR_SEVERITY();
    DECLARE @ErrorState INT = ERROR_STATE();
    RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState);
END CATCH;
