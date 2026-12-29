<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
    <table border="1">
        <tr>
            <td colspan="9" style="font-size: 14pt; font-weight: bold; text-align: center; color: #1d3a6d;">
                {{ $empresa }}
            </td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 11pt; font-weight: bold; text-align: center; color: #1e293b;">
                CATÁLOGO GENERAL DE MODELOS DE REGISTRO
            </td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt; text-align: right; color: #64748b; font-style: italic;">
                Fecha y Hora de Emisión: {{ date('d/m/Y H:i:s') }}
            </td>
        </tr>
        <tr><td colspan="9"></td></tr>
        <tr>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">#</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">ORIGEN</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">TIPO DOCUMENTO</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">TIPO OPERACIÓN</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">TIPO FLUJO</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">ÍTEM</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">ASIENTO MODELO</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">CUENTAS CONFIGURADAS</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">ESTADO</th>
        </tr>
        @foreach($listamodels as $index => $item)
            <tr>
                <td style="text-align: center; font-weight: bold;">{{ $index + 1 }}</td>
                <td>{{ $item['txt_origen'] }}</td>
                <td>{{ $item['txt_tipo_documento'] }}</td>
                <td>{{ $item['txt_tipo_operacion'] }}</td>
                <td>{{ $item['txt_tipo_flujo'] }}</td>
                <td>{{ $item['txt_item'] }}</td>
                <td style="font-weight: bold;">{{ $item['txt_asiento_modelo'] }}</td>
                <td>{{ $item['cuentas_resumen'] }}</td>
                <td style="text-align: center; font-weight: bold;">{{ strtoupper($item['estado_texto']) }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
