<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
<table>
    <thead>
        <tr>
            @foreach(['EMPRESA','CENTRO','GRUPO','FECHA_DOC','CODIGO_DOC','NRO_DOC','ESTADO','PROVEEDOR','SERVICIO','IMPORTE','USUARIO','GLOSA'] as $col)
                <th style="background:#1d3a6d;border:1px solid #000;text-align:center;color:#fff">{{ $col }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($lista_reporte as $item)
            <tr>
                <td style="border:1px solid #000">{{ $item['EMPRESA'] }}</td>
                <td style="border:1px solid #000">{{ $item['CENTRO'] }}</td>
                <td style="border:1px solid #000">{{ $item['GRUPO'] }}</td>
                <td style="border:1px solid #000;text-align:center">{{ $item['FECHA_DOC'] }}</td>
                <td style="border:1px solid #000">{{ $item['CODIGO_DOC'] }}</td>
                <td style="border:1px solid #000">{{ $item['NRO_DOC'] }}</td>
                <td style="border:1px solid #000;text-align:center">{{ $item['ESTADO'] }}</td>
                <td style="border:1px solid #000">{{ $item['PROVEEDOR'] }}</td>
                <td style="border:1px solid #000">{{ $item['SERVICIO'] }}</td>
                <td style="border:1px solid #000;text-align:right">{{ number_format((float) $item['IMPORTE'], 2, '.', '') }}</td>
                <td style="border:1px solid #000">{{ $item['USUARIO'] }}</td>
                <td style="border:1px solid #000">{{ $item['GLOSA'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
