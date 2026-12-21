<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
<h2>RESUMEN COSTO DE PRODUCCIÓN</h2>
<table>
    <thead>
        <tr>
            <th style="background:#b4c6e7;border:1px solid #000">Descripción</th>
            @foreach($procesos as $p)
                <th style="background:#b4c6e7;border:1px solid #000">{{ $p }}</th>
            @endforeach
            <th style="background:#b4c6e7;border:1px solid #000">Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach($filas as $r)
            @php
                $isTot  = ($r['_tipo'] ?? '') === 'total_general';
                $isBold = ($r['_tipo'] ?? '') === 'item_bold' || $isTot;
                $bgRow  = $isTot ? 'background:#b4c6e7;' : '';
            @endphp
            <tr style="{{ $bgRow }}">
                <td style="border:1px solid #000;{{ $isBold ? 'font-weight:bold;' : '' }}">{{ $r['descripcion'] }}</td>
                @foreach($procesos as $p)
                    <td style="border:1px solid #000;text-align:right;{{ $isTot ? 'font-weight:bold;' : '' }}">{{ number_format((float)($r[$p] ?? 0), 2, '.', '') }}</td>
                @endforeach
                <td style="border:1px solid #000;text-align:right;background:#b4c6e7;font-weight:bold">{{ number_format((float)($r['Total'] ?? 0), 2, '.', '') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
