<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
<table>
    <thead>
        <tr><th colspan="6" style="text-align:center;font-weight:bold">{{ $titulo }}</th></tr>
        <tr><th colspan="6" style="text-align:center;font-weight:bold">Costo Servicio vs 70</th></tr>
        <tr><th colspan="6" style="text-align:center">{{ $subtitulo }}</th></tr>
        <tr><th colspan="6" style="text-align:center">(Expresado en Soles)</th></tr>
        <tr><td colspan="6"></td></tr>
        <tr>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Nro Cuenta</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Nombre</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Sumas Debe</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Sumas Haber</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Servicio Asignado</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Costo Servicio</th>
        </tr>
    </thead>
    <tbody>
        @foreach($filas as $f)
            @php
                $haber    = round((float)$f['sumas_haber'], 2);
                $asignado = round((float)$f['servicio_asignado'], 2);
                $iguales  = ($haber == $asignado);
                $okHaber  = $iguales || (!$iguales && $haber != 0 && $asignado == 0);
                $okAsig   = $iguales || (!$iguales && $asignado != 0 && $haber == 0);
            @endphp
            <tr>
                <td style="border:1px solid #000">{{ $f['nro_cuenta'] }}</td>
                <td style="border:1px solid #000">{{ $f['nombre'] }}</td>
                <td style="border:1px solid #000;text-align:right">{{ number_format((float)$f['sumas_debe'], 2, '.', '') }}</td>
                <td style="border:1px solid #000;text-align:right;{{ $okHaber ? 'background:#c3e6cb;color:#155724;' : '' }}">{{ number_format((float)$f['sumas_haber'], 2, '.', '') }}</td>
                <td style="border:1px solid #000;text-align:right;{{ $okAsig ? 'background:#c3e6cb;color:#155724;' : '' }}">{{ number_format((float)$f['servicio_asignado'], 2, '.', '') }}</td>
                <td style="border:1px solid #000;text-align:right">{{ number_format((float)$f['costo_servicio'], 2, '.', '') }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        @php
            $totHaber = round((float)$totales['sumas_haber'], 2);
            $totAsig  = round((float)$totales['servicio_asignado'], 2);
            $totEq    = ($totHaber == $totAsig);
            $okTH     = $totEq || (!$totEq && $totHaber != 0 && $totAsig == 0);
            $okTA     = $totEq || (!$totEq && $totAsig != 0 && $totHaber == 0);
        @endphp
        <tr style="background:#c8c9ca;font-weight:bold">
            <td colspan="2" style="border:1px solid #000">Total</td>
            <td style="border:1px solid #000;text-align:right">{{ number_format((float)$totales['sumas_debe'], 2, '.', '') }}</td>
            <td style="border:1px solid #000;text-align:right;{{ $okTH ? 'background:#c3e6cb;color:#155724;' : '' }}">{{ number_format((float)$totales['sumas_haber'], 2, '.', '') }}</td>
            <td style="border:1px solid #000;text-align:right;{{ $okTA ? 'background:#c3e6cb;color:#155724;' : '' }}">{{ number_format((float)$totales['servicio_asignado'], 2, '.', '') }}</td>
            <td style="border:1px solid #000;text-align:right">{{ number_format((float)$totales['costo_servicio'], 2, '.', '') }}</td>
        </tr>
    </tfoot>
</table>
</body>
</html>
