<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
    <table border="1">
        <tr>
            <td colspan="11" style="font-size: 14pt; font-weight: bold; text-align: center; color: #1d3a6d;">
                {{ $empresa }}
            </td>
        </tr>
        <tr>
            <td colspan="11" style="font-size: 11pt; font-weight: bold; text-align: center; color: #1e293b;">
                CONFIGURACIÓN DE PORCENTAJES DE DEPRECIACIÓN POR CATEGORÍA DE ACTIVO FIJO
            </td>
        </tr>
        <tr>
            <td colspan="11" style="font-size: 9pt; text-align: right; color: #64748b; font-style: italic;">
                Fecha y Hora de Emisión: {{ date('d/m/Y H:i:s') }}
            </td>
        </tr>
        <tr><td colspan="11"></td></tr>
        <tr>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">#</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">CÓDIGO</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: left;">CATEGORÍA ACTIVO FIJO</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: left;">DESCRIPCIÓN</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">CTA. ACTIVO</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">CTA. HABER (DEP.)</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">CTA. ADMI</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">CTA. VTAS</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">CTA. PROD</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">DEP. AUT.</th>
            <th style="background-color: #0f254a; color: #ffffff; font-weight: bold; text-align: right;">TASA DEPR. (%)</th>
        </tr>
        @foreach($listacategoria as $index => $item)
            <tr>
                <td style="text-align: center; font-weight: bold;">{{ $index + 1 }}</td>
                <td style="text-align: center;">{{ $item['id'] }}</td>
                <td style="font-weight: bold;">{{ $item['nombre'] }}</td>
                <td>{{ $item['descripcion'] }}</td>
                <td style="text-align: center;">{{ $item['cuenta_activo'] !== '' ? $item['cuenta_activo'] : '-' }}</td>
                <td style="text-align: center;">{{ $item['cuenta_haber'] !== '' ? $item['cuenta_haber'] : '-' }}</td>
                <td style="text-align: center;">{{ $item['cuenta_debe_admi'] !== '' ? $item['cuenta_debe_admi'] : '-' }}</td>
                <td style="text-align: center;">{{ $item['cuenta_debe_vtas'] !== '' ? $item['cuenta_debe_vtas'] : '-' }}</td>
                <td style="text-align: center;">{{ $item['cuenta_debe_prod'] !== '' ? $item['cuenta_debe_prod'] : '-' }}</td>
                <td style="text-align: center; font-weight: bold;">{{ $item['dep_aut_texto'] }}</td>
                <td style="text-align: right; font-weight: bold;">{{ $item['tasa_texto'] }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
