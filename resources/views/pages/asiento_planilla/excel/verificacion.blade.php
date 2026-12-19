<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style type="text/css">
        table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 10pt; }
        .tablaho {
            border: 1px solid #000000;
            background: #1d3a6d;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
            padding: 6px;
        }
        .border {
            border: 1px solid #cccccc;
            padding: 4px 6px;
        }
        .num {
            border: 1px solid #cccccc;
            padding: 4px 6px;
            text-align: right;
            mso-number-format: "#,##0.00";
        }
    </style>
</head>
<body>
<table>
    <thead>
    <tr>
        <th class="tablaho">MES</th>
        <th class="tablaho">ESTADO</th>
        <th class="tablaho">APELLIDOS Y NOMBRES</th>
        <th class="tablaho">GRATIFICACION</th>
        <th class="tablaho">BONIFICACION</th>
        <th class="tablaho">TOTAL GRATIFICACION</th>
        <th class="tablaho">CTS</th>
        <th class="tablaho">CENTRO DE COSTOS</th>
        <th class="tablaho">NOTA</th>
        <th class="tablaho">SEDE</th>
        <th class="tablaho">GRUPO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($results as $item)
        <tr>
            <td class="border">{{ $item->TXT_PERIODO }}</td>
            <td class="border">{{ $item->ESTADO }}</td>
            <td class="border">{{ $item->TXT_TRABAJADOR }}</td>
            <td class="num">{{ $item->GRATIFICACION }}</td>
            <td class="num">{{ $item->BONIFICACION }}</td>
            <td class="num">{{ $item->TOTALGRATIFICACION }}</td>
            <td class="num">{{ $item->CTS }}</td>
            <td class="border">{{ $item->CENTROCOSTO }}</td>
            <td class="border">{{ $item->NOTA }}</td>
            <td class="border">{{ $item->SEDE }}</td>
            <td class="border">{{ $item->GRUPOCOSTO }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
