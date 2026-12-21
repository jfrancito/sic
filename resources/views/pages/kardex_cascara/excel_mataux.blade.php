<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
@php
    $meses = [1=>'ENERO',2=>'FEBRERO',3=>'MARZO',4=>'ABRIL',5=>'MAYO',6=>'JUNIO',7=>'JULIO',8=>'AGOSTO',9=>'SEPTIEMBRE',10=>'OCTUBRE',11=>'NOVIEMBRE',12=>'DICIEMBRE'];
@endphp
<h3>Hoja de Trabajo — Materiales Auxiliares ({{ $anio }})</h3>
<table>
    <thead>
        <tr>
            <th colspan="8" style="background:#1d3a6d;color:#fff;border:1px solid #000">DATOS</th>
            <th colspan="3" style="background:#166534;color:#fff;border:1px solid #000">Ingresos</th>
            @for($i = 1; $i <= 12; $i++)
                <th colspan="2" style="background:#166534;color:#fff;border:1px solid #000">{{ $meses[$i] }}</th>
            @endfor
        </tr>
        <tr>
            @foreach(['OBSERVACIÓN','CENTRO','FECHA','GLOSA','NRO DOCUMENTO','NOMBRE REF','RUC','DESCRIPCIÓN','Cantidad','Costo','Entrada'] as $h)
                <th style="background:#334155;color:#fff;border:1px solid #000">{{ $h }}</th>
            @endforeach
            @for($i = 1; $i <= 12; $i++)
                <th style="background:#334155;color:#fff;border:1px solid #000">Cantidad</th>
                <th style="background:#334155;color:#fff;border:1px solid #000">Costo</th>
            @endfor
        </tr>
    </thead>
    <tbody>
        @foreach($filas as $r)
            <tr>
                <td style="border:1px solid #000">{{ $r['OBSERVACION'] }}</td>
                <td style="border:1px solid #000">{{ $r['CENTRO'] }}</td>
                <td style="border:1px solid #000">{{ $r['FECHA'] }}</td>
                <td style="border:1px solid #000">{{ $r['GLOSA'] }}</td>
                <td style="border:1px solid #000">{{ $r['NRO_DOCUMENTO'] }}</td>
                <td style="border:1px solid #000">{{ $r['NOMBRE_REF'] }}</td>
                <td style="border:1px solid #000">{{ $r['RUC'] }}</td>
                <td style="border:1px solid #000">{{ $r['DESCRIPCION'] }}</td>
                <td style="border:1px solid #000;text-align:right">{{ $r['ING_CANT'] }}</td>
                <td style="border:1px solid #000;text-align:right">{{ $r['ING_COSTO'] }}</td>
                <td style="border:1px solid #000;text-align:right">{{ $r['ING_ENTRADA'] }}</td>
                @for($i = 1; $i <= 12; $i++)
                    <td style="border:1px solid #000;text-align:right">{{ $r['cant_'.$i] ?? '' }}</td>
                    <td style="border:1px solid #000;text-align:right">{{ $r['costo_'.$i] ?? '' }}</td>
                @endfor
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
