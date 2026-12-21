<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
<table>
    <thead>
        <tr><th colspan="7" style="text-align:center;font-weight:bold">{{ $titulo }}</th></tr>
        <tr><th colspan="7" style="text-align:center;font-weight:bold">Costo Producción vs 90</th></tr>
        <tr><th colspan="7" style="text-align:center">{{ $subtitulo }}</th></tr>
        <tr><th colspan="7" style="text-align:center">(Expresado en Soles)</th></tr>
        <tr><td colspan="7"></td></tr>
        <tr>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Nro Cuenta</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Nombre</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Saldo Contable</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Costo Calculado</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Costo Prorrateado</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Diferencia</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Diferencia (Calc. - Prorr.)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($filas as $f)
            <tr>
                <td style="border:1px solid #000">{{ $f['nro_cuenta'] }}</td>
                <td style="border:1px solid #000">{{ $f['nombre'] }}</td>
                <td style="border:1px solid #000;text-align:right">{{ number_format((float)$f['saldo_contable'], 2, '.', '') }}</td>
                <td style="border:1px solid #000;text-align:right">{{ number_format((float)$f['costo_calculado'], 2, '.', '') }}</td>
                <td style="border:1px solid #000;text-align:right">{{ number_format((float)$f['costo_prorrateado'], 2, '.', '') }}</td>
                <td style="border:1px solid #000;text-align:right;{{ (float)$f['diferencia'] != 0 ? 'background:#f6c163;' : '' }}">{{ number_format((float)$f['diferencia'], 2, '.', '') }}</td>
                <td style="border:1px solid #000;text-align:right;{{ (float)$f['diferencia_calc_prorr'] != 0 ? 'background:#f6c163;' : '' }}">{{ number_format((float)$f['diferencia_calc_prorr'], 2, '.', '') }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr style="background:#c8c9ca;font-weight:bold">
            <td colspan="2" style="border:1px solid #000">Total</td>
            <td style="border:1px solid #000;text-align:right">{{ number_format((float)$totales['saldo_contable'], 2, '.', '') }}</td>
            <td style="border:1px solid #000;text-align:right">{{ number_format((float)$totales['costo_calculado'], 2, '.', '') }}</td>
            <td style="border:1px solid #000;text-align:right">{{ number_format((float)$totales['costo_prorrateado'], 2, '.', '') }}</td>
            <td style="border:1px solid #000;text-align:right">{{ number_format((float)$totales['diferencia'], 2, '.', '') }}</td>
            <td style="border:1px solid #000;text-align:right">{{ number_format((float)$totales['diferencia_calc_prorr'], 2, '.', '') }}</td>
        </tr>
    </tfoot>
</table>
</body>
</html>
