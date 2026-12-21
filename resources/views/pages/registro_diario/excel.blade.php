<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Asiento Contable</title>
</head>
<body>
    <table border="1" cellspacing="0" cellpadding="4">
        <thead>
            <tr style="background-color: #1d3a6d; color: #ffffff; font-weight: bold;">
                <th>Línea</th>
                <th>Código Asiento</th>
                <th>N° Asiento</th>
                <th>Fecha</th>
                <th>Cuenta</th>
                <th>Nombre Cuenta</th>
                <th>Glosa</th>
                <th>Debe MN</th>
                <th>Haber MN</th>
                <th>Debe ME</th>
                <th>Haber ME</th>
            </tr>
        </thead>
        <tbody>
            @foreach($listaasiento as $item)
            <tr>
                <td>{{ $item->NRO_LINEA }}</td>
                <td>{{ $item->COD_ASIENTO }}</td>
                <td>{{ $item->NRO_ASIENTO }}</td>
                <td>{{ $item->FEC_ASIENTO ? date('d-m-Y', strtotime($item->FEC_ASIENTO)) : '' }}</td>
                <td>{{ $item->NRO_CUENTA }}</td>
                <td>{{ $item->TXT_CUENTA_CONTABLE }}</td>
                <td>{{ $item->GLOSA }}</td>
                <td style="text-align: right;">{{ number_format((float) $item->CAN_DEBE_MN, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float) $item->CAN_HABER_MN, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float) $item->CAN_DEBE_ME, 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float) $item->CAN_HABER_ME, 2, '.', '') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
