<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
    <table border="1">
        <tr>
            <td colspan="5" style="font-weight: bold; font-size: 14px; text-align: center;">
                REPORTE RESUMEN DE SALDOS KARDEX POR PROCESOS A LA FECHA
            </td>
        </tr>
        <tr>
            <td colspan="5" style="font-weight: bold; text-align: center;">
                EMPRESA: {{ $empresa }} | FECHA HASTA: {{ $fechahasta }} | PROCESO: {{ $proceso }}
            </td>
        </tr>
        <tr><td colspan="5"></td></tr>
        <thead>
            <tr style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">
                <th>N°</th>
                <th>Proceso / Tipo Kardex</th>
                <th>N° Registros</th>
                <th>Saldo Cantidad Total</th>
                <th>Saldo Total (S/)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_prods = 0;
                $tot_cant  = 0.0;
                $tot_soles = 0.0;
            @endphp
            @foreach($listaresumen as $index => $item)
                @php
                    $prods = (int) $item['cant_productos'];
                    $cant  = (float) $item['total_cantidad'];
                    $soles = (float) $item['total_soles'];
                    $tot_prods += $prods;
                    $tot_cant  += $cant;
                    $tot_soles += $soles;
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td style="text-align: center;">{{ $item['proceso'] }}</td>
                    <td style="text-align: center;">{{ $prods }}</td>
                    <td style="text-align: right;">{{ number_format($cant, 4, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($soles, 2, '.', '') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background-color: #f1f5f9;">
                <td colspan="2" style="text-align: right;">TOTAL GENERAL:</td>
                <td style="text-align: center;">{{ $tot_prods }}</td>
                <td style="text-align: right;">{{ number_format($tot_cant, 4, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format($tot_soles, 2, '.', '') }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
