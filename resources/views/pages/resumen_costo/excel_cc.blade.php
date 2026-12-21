<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
<h2>COMPARACIÓN DE COSTOS ({{ $fecha_ini }} AL {{ $fecha_fin }})</h2>
<table>
    <thead>
        <tr>
            <th colspan="3" style="background:#9bc2e6;border:1px solid #000"></th>
            <th colspan="2" style="background:#d6dce4;border:1px solid #000">COMPARATIVO</th>
            <th colspan="4" style="background:#9bc2e6;border:1px solid #000">DETERMINACIÓN DE MARGEN</th>
        </tr>
        <tr>
            <th style="background:#9bc2e6;border:1px solid #000">Periodo</th>
            <th style="background:#9bc2e6;border:1px solid #000">Sede</th>
            <th style="background:#9bc2e6;border:1px solid #000">Proceso</th>
            <th style="background:#d6dce4;border:1px solid #000">Descripción de Productos</th>
            <th style="background:#d6dce4;border:1px solid #000">Costo Unitario por producción Segun SIC - Kg (CU)</th>
            <th style="background:#9bc2e6;border:1px solid #000">Costo Unitario operativo (Kg)</th>
            <th style="background:#9bc2e6;border:1px solid #000">Precio de Venta (PV)</th>
            <th style="background:#9bc2e6;border:1px solid #000">Costo de Venta por Producto - Kg (CV)</th>
            <th style="background:#9bc2e6;border:1px solid #000">Margen Bruto Unitario (PV-CV)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($filas as $item)
            <tr>
                <td style="border:1px solid #000">{{ $item['PERIODO'] ?? '' }}</td>
                <td style="border:1px solid #000">{{ $item['SEDE'] ?? '' }}</td>
                <td style="border:1px solid #000">{{ $item['OPERACION'] ?? '' }}</td>
                <td style="border:1px solid #000">{{ $item['NOM_PRODUCTO'] ?? '' }}</td>
                <td style="border:1px solid #000;text-align:right">{{ $item['CAN_PRECIO_KX'] ?? '' }}</td>
                <td style="border:1px solid #000;text-align:right">{{ $item['COSTO_OPE'] ?? '' }}</td>
                <td style="border:1px solid #000;text-align:right">{{ $item['CAN_PRECIO_FAC'] ?? '' }}</td>
                <td style="border:1px solid #000;text-align:right">{{ $item['COSTO_SAL_KX'] ?? '' }}</td>
                <td style="border:1px solid #000;text-align:right">{{ $item['CAN_MARGEN'] ?? '' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
