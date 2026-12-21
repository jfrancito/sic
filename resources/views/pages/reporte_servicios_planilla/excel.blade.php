<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
<table>
    <thead>
        <tr>
            @foreach(['#', 'EMPRESA', 'CÓDIGO PRODUCTO', 'SERVICIO', 'CATEGORÍA SERVICIO', 'NRO CUENTA GASTO', 'ESTADO'] as $col)
                <th style="background:#1d3a6d;border:1px solid #000;text-align:center;color:#fff">{{ $col }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($listaservicios as $index => $item)
            @php
                $tieneCuenta = !empty($item['TIENE_CUENTA']);
            @endphp
            <tr>
                <td style="border:1px solid #000;text-align:center">{{ $index + 1 }}</td>
                <td style="border:1px solid #000">{{ $item['EMPRESA'] }}</td>
                <td style="border:1px solid #000;text-align:center">{{ $item['COD_PRODUCTO'] }}</td>
                <td style="border:1px solid #000">{{ $item['SERVICIO'] }}</td>
                <td style="border:1px solid #000">{{ $item['CATEGORIA_SERVICIO'] }}</td>
                <td style="border:1px solid #000;text-align:center;color:{{ $tieneCuenta ? '#0f172a' : '#b41414' }};font-weight:{{ $tieneCuenta ? 'normal' : 'bold' }}">
                    {{ $tieneCuenta ? $item['NRO_CUENTA'] : 'SIN CUENTA' }}
                </td>
                <td style="border:1px solid #000;text-align:center;color:{{ $tieneCuenta ? '#147828' : '#b41414' }};font-weight:bold">
                    {{ $tieneCuenta ? 'CONFIGURADO' : 'SIN CONFIGURAR' }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
