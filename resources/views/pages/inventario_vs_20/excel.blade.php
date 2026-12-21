<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
    <table border="1">
        <thead>
            <tr>
                <td colspan="16" style="font-weight: bold; text-align: center;">{{ $empresa }}</td>
            </tr>
            <tr>
                <td colspan="16" style="font-weight: bold; text-align: center;">Reporte Comparativo: Inventario vs 20</td>
            </tr>
            <tr>
                <td colspan="16" style="font-weight: bold; font-style: italic; text-align: center;">Periodo: {{ $fechainicio }} al {{ $fechafin }}</td>
            </tr>
            <tr>
                <td colspan="16" style="font-style: italic; text-align: center;">(Expresado en Soles y Unidades Físicas)</td>
            </tr>
            <tr><td colspan="16"></td></tr>
            <tr style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">
                <th rowspan="3">Nro Cuenta</th>
                <th rowspan="3">Nombre Cuenta</th>
                <th colspan="8">Operativo</th>
                <th colspan="5">Contable</th>
                <th rowspan="3">Operativo vs BC</th>
            </tr>
            <tr style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">
                <th rowspan="2">Saldo Inicial</th>
                <th colspan="3">Ingresos</th>
                <th colspan="3">Salidas</th>
                <th rowspan="2">Saldo</th>
                <th rowspan="2">Saldo Inicial</th>
                <th rowspan="2">Compras</th>
                <th colspan="2">Salidas</th>
                <th rowspan="2">Saldo BC</th>
            </tr>
            <tr style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">
                <th>Compras</th>
                <th>Internos</th>
                <th>Total Ing.</th>
                <th>Sal. Kardex</th>
                <th>Internas</th>
                <th>Tot. Sal</th>
                <th>Salida Kx</th>
                <th>Salida Otros</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_ini = 0; $tot_compras = 0; $tot_internos = 0; $tot_ing = 0;
                $tot_ventas = 0; $tot_internas = 0; $tot_sal = 0; $tot_ht = 0;
                $tot_ini_c = 0; $tot_debe_c = 0; $tot_kx_c = 0; $tot_otros_c = 0;
                $tot_bc = 0; $tot_diff = 0;
            @endphp
            @foreach($comparativa as $item)
                @php
                    $diffBc = round((float) $item['diferencia_bc'], 2);
                    $tot_ini      += (float) $item['soles_ini'];
                    $tot_compras  += (float) $item['soles_compras'];
                    $tot_internos += (float) $item['soles_internos'];
                    $tot_ing      += (float) $item['soles_ingresos'];
                    $tot_ventas   += (float) $item['soles_ventas'];
                    $tot_internas += (float) $item['soles_internas'];
                    $tot_sal      += (float) $item['soles_salidas'];
                    $tot_ht       += (float) $item['soles_ht'];
                    $tot_ini_c    += (float) $item['soles_ini_contable'];
                    $tot_debe_c   += (float) $item['soles_contable_debe'];
                    $tot_kx_c     += (float) $item['soles_contable_salida_kx'];
                    $tot_otros_c  += (float) $item['soles_contable_salida_otros'];
                    $tot_bc       += (float) $item['soles_bc'];
                    $tot_diff     += (float) $item['diferencia_bc'];
                    $bgDiff = ($diffBc == 0.0)
                        ? 'background-color: #c3e6cb; color: #155724;'
                        : 'background-color: #f6c163; color: #856404;';
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $item['nro_cuenta'] }}</td>
                    <td>{{ $item['nombre'] }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_ini'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_compras'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_internos'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_ingresos'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_ventas'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_internas'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_salidas'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_ht'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_ini_contable'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_contable_debe'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_contable_salida_kx'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_contable_salida_otros'], 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($item['soles_bc'], 2, '.', '') }}</td>
                    <td style="text-align: right; font-weight: bold; {{ $bgDiff }}">{{ number_format($item['diferencia_bc'], 2, '.', '') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            @php
                $bgTotDiff = (round($tot_diff, 2) == 0.0)
                    ? 'background-color: #c3e6cb; color: #155724;'
                    : 'background-color: #f6c163; color: #856404;';
            @endphp
            <tr style="font-weight: bold; background-color: #c8c9ca;">
                <td colspan="2">Total</td>
                <td style="text-align: right;">{{ number_format($tot_ini, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_compras, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_internos, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_ing, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_ventas, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_internas, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_sal, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_ht, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_ini_c, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_debe_c, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_kx_c, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_otros_c, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_bc, 2, '.', '') }}</td>
                <td style="text-align: right; {{ $bgTotDiff }}">{{ number_format($tot_diff, 2, '.', '') }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
