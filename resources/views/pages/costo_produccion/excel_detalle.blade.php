<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
<h3>Determinación Costo Producción Detallado</h3>
<table>
    <thead>
        <tr>
            <th rowspan="2" style="background:#1d3a6d;color:#fff;border:1px solid #000">Detalle</th>
            @foreach($columnas as $col)
                <th style="background:#1d3a6d;color:#fff;border:1px solid #000">{{ $col['fecha_fmt'] }}</th>
            @endforeach
            <th rowspan="2" style="background:#0f172a;color:#fff;border:1px solid #000">TOTAL</th>
        </tr>
        <tr>
            @foreach($columnas as $col)
                <th style="background:#334155;color:#fff;border:1px solid #000">{{ $col['nro_produccion'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($filas_tabla as $row)
            @php
                $bg = match($row['_tipo'] ?? 'item') {
                    'subtotal_det' => 'background:#fff2cc;font-weight:bold;',
                    'total_det'    => 'background:#e2efda;font-weight:bold;',
                    default        => '',
                };
            @endphp
            <tr style="{{ $bg }}">
                <td style="border:1px solid #000">{{ $row['detalle'] }}</td>
                @foreach($columnas as $col)
                    <td style="border:1px solid #000;text-align:right">{{ number_format((float) ($row[$col['field']] ?? 0), 2, '.', '') }}</td>
                @endforeach
                <td style="border:1px solid #000;text-align:right;font-weight:bold">{{ number_format((float) ($row['total'] ?? 0), 2, '.', '') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
