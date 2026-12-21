<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
    <table border="1">
        <tr>
            <td colspan="14" style="font-size: 14pt; font-weight: bold; text-align: center; color: #1d3a6d;">
                {{ $empresa }} (RUC: {{ $ruc_empresa }})
            </td>
        </tr>
        <tr>
            <td colspan="14" style="font-size: 11pt; font-weight: bold; text-align: center; color: #1e293b;">
                REPORTE DE ACTIVOS FIJOS Y DEPRECIACIÓN — {{ strtoupper($formato) }} — AÑO {{ $anio }}
            </td>
        </tr>
        <tr><td colspan="14"></td></tr>
        <tr>
            <th style="background-color: #1d3a6d; color: #fff;">ITEM PLE</th>
            <th style="background-color: #1d3a6d; color: #fff;">CUENTA</th>
            <th style="background-color: #1d3a6d; color: #fff;">CATEGORÍA</th>
            <th style="background-color: #1d3a6d; color: #fff;">NOMBRE DEL ACTIVO</th>
            <th style="background-color: #1d3a6d; color: #fff;">FACTURA</th>
            <th style="background-color: #1d3a6d; color: #fff;">PROVEEDOR</th>
            <th style="background-color: #1d3a6d; color: #fff;">FEC. INICIO DEP.</th>
            <th style="background-color: #1d3a6d; color: #fff;">TASA (%)</th>
            <th style="background-color: #1d3a6d; color: #fff;">BASE CÁLCULO</th>
            <th style="background-color: #1d3a6d; color: #fff;">SALDO INICIAL</th>
            <th style="background-color: #1d3a6d; color: #fff;">DEP. ACUM. ANTERIOR</th>
            <th style="background-color: #1d3a6d; color: #fff;">DEP. DEL AÑO</th>
            <th style="background-color: #1d3a6d; color: #fff;">DEP. ACUM. TOTAL</th>
            <th style="background-color: #1d3a6d; color: #fff;">SALDO A DEPRECIAR</th>
        </tr>
        @foreach($catalogo as $c)
            <tr>
                <td>{{ $c['item_ple'] }}</td>
                <td>{{ $c['cuenta_activo'] }}</td>
                <td>{{ $c['categoria'] }}</td>
                <td>{{ $c['nombre'] }}</td>
                <td>{{ $c['factura'] }}</td>
                <td>{{ $c['empresa'] }}</td>
                <td style="text-align: center;">{{ $c['fecha_inicio_depreciacion'] }}</td>
                <td style="text-align: right;">{{ number_format((float) $c['tasa_depreciacion'], 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float) $c['base_de_calculo'], 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float) $c['saldo_inicial'], 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float) $c['depreciacion_acumulada_anio_anterior'], 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float) $c['depreciacion_anio'], 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float) $c['depreciacion_acumulada_total'], 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float) $c['saldo_a_depreciar'], 2, '.', '') }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
