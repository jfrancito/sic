@php
    $esc = function ($v) {
        return htmlspecialchars((string) ($v ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
    $num = function ($v) {
        return is_numeric($v) ? (float) $v : 0.0;
    };

    $colsPlame = [
        'PERIODO','APELLIDOS Y NOMBRES','DNI','FECHA INGRESO','FECHA CESE','CARGO','DIAS VACACIONES','REMUNERACIÓN BÁSICA',
        'REMUNERACIÓN PLAME','ASIGNACIÓN FAMILIAR','25%','35%','HORARIO NOCTURNO','REINTEGRO','LICENCIA CON GOCE','FERIADO',
        'SUBSIDIO MATERINIDAD','SUBSIDIO INCAPACIDAD','VACACIONES','MOVILIDAD / COND.TRAB','REFRIGERIO','BONIF INAFECTA',
        'OBSEQUIO','BONIF REGULAR','BONIF AFECTA','COMISIONES','PRÉSTAMOS','GRATIFICACIONES','BONIF GRATIFICACIÓN','CTS',
        'UTILIDADES','CANT GRACIOSA','REMUNERACIÓN','VACACIONES TRUNCAS','VACACIONES','CTS TRUNCAS','GRATIFICACIONES TRUNCAS',
        'BONIFICACIONES TRUNCAS','TOTAL REM. PERIODO','ONP','AFP','AFP A.O.','AFP C.V.','AFP P.S.','RENTA 5TA',
        'RETENCIÓN JUDICIAL','BAN BIF','ESSALUD VIDA','EPS','ONCOSALUD','OTROS DSCTOS','CONVENIO COMEDOR','SEGURO RIMAC',
        'PRÉSTAMOS','CANASTA','ADELANTOS','INASISTENCIAS','TOTAL DEDUCCIÓN','NETO','ESSALUD 9%','SENATI 0.75%','SALUD',
        'PENSIONES','VIDA LEY'
    ];

    $camposNum = [
        'I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z',
        'AA','AB','AC','AD','AD2','AE','AF','AG','AH','AI','AJ','AK','AL','AM',
        'AO','AP','AQ','AR','AS','AT','AU','AV','AW','AX','AY','AY2','AZ',
        'BA','BB','BC','BD','BE','BF','BG','BH','BI','BJ'
    ];

    $totalesPlanilla = array_fill(0, count($camposNum), 0.0);
    $totalesLiq      = array_fill(0, count($camposNum), 0.0);
@endphp
{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
{!! '<?mso-application progid="Excel.Sheet"?>' !!}
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
          xmlns:o="urn:schemas-microsoft-com:office:office"
          xmlns:x="urn:schemas-microsoft-com:office:excel"
          xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
    <Styles>
        <Style ss:ID="Default" ss:Name="Normal">
            <Font ss:FontName="Tahoma" ss:Size="8"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9D9D9"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9D9D9"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9D9D9"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9D9D9"/>
            </Borders>
        </Style>
        <Style ss:ID="Num" ss:Parent="Default">
            <NumberFormat ss:Format="#,##0.00"/>
        </Style>
        <Style ss:ID="HdrGray">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
            <Font ss:FontName="Tahoma" ss:Size="8" ss:Bold="1" ss:Color="#FFFFFF"/>
            <Interior ss:Color="#AFAFB5" ss:Pattern="Solid"/>
        </Style>
        <Style ss:ID="HdrNavy">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
            <Font ss:FontName="Tahoma" ss:Size="8" ss:Bold="1" ss:Color="#FFFFFF"/>
            <Interior ss:Color="#161574" ss:Pattern="Solid"/>
        </Style>
        <Style ss:ID="HdrCrimson">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
            <Font ss:FontName="Tahoma" ss:Size="8" ss:Bold="1" ss:Color="#FFFFFF"/>
            <Interior ss:Color="#C70039" ss:Pattern="Solid"/>
        </Style>
        <Style ss:ID="HdrOrange">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
            <Font ss:FontName="Tahoma" ss:Size="8" ss:Bold="1" ss:Color="#FFFFFF"/>
            <Interior ss:Color="#FF5733" ss:Pattern="Solid"/>
        </Style>
        <Style ss:ID="HdrTeal">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
            <Font ss:FontName="Tahoma" ss:Size="8" ss:Bold="1" ss:Color="#FFFFFF"/>
            <Interior ss:Color="#16A782" ss:Pattern="Solid"/>
        </Style>
        <Style ss:ID="TotDark">
            <Font ss:FontName="Tahoma" ss:Size="8" ss:Bold="1" ss:Color="#FFFFFF"/>
            <Interior ss:Color="#1D3A6D" ss:Pattern="Solid"/>
            <NumberFormat ss:Format="#,##0.00"/>
        </Style>
        <Style ss:ID="TotGray">
            <Font ss:FontName="Tahoma" ss:Size="8" ss:Bold="1" ss:Color="#000000"/>
            <Interior ss:Color="#D9DCE3" ss:Pattern="Solid"/>
            <NumberFormat ss:Format="#,##0.00"/>
        </Style>
        <Style ss:ID="LabelGray">
            <Font ss:FontName="Tahoma" ss:Size="8" ss:Bold="1" ss:Color="#FFFFFF"/>
            <Interior ss:Color="#64748B" ss:Pattern="Solid"/>
        </Style>
    </Styles>

    {{-- HOJA 1: Resumen Plame --}}
    <Worksheet ss:Name="Resumen Plame">
        <Table>
            <Row>
                <Cell ss:MergeAcross="63" ss:StyleID="HdrGray"><Data ss:Type="String">RESUMEN PLAME - {{ $esc($fecha) }}</Data></Cell>
            </Row>
            <Row>
                <Cell ss:MergeAcross="7" ss:StyleID="HdrGray"><Data ss:Type="String">DATOS DEL TRABAJADOR</Data></Cell>
                <Cell ss:MergeAcross="23" ss:StyleID="HdrNavy"><Data ss:Type="String">INGRESOS DE PERSONAL ACTIVO, DECLARADOS BAJO PLAME ( S/ )</Data></Cell>
                <Cell ss:MergeAcross="5" ss:StyleID="HdrCrimson"><Data ss:Type="String">INGRESOS DE PERSONAL LIQUIDADO, DECLARADO BAJO PLAME ( S/ )</Data></Cell>
                <Cell ss:StyleID="HdrGray"><Data ss:Type="String"></Data></Cell>
                <Cell ss:MergeAcross="17" ss:StyleID="HdrOrange"><Data ss:Type="String">DESCUENTOS DECLARADOS BAJO PLAME (- S/ )</Data></Cell>
                <Cell ss:MergeAcross="6" ss:StyleID="HdrGray"><Data ss:Type="String">APORTES</Data></Cell>
            </Row>
            <Row>
                @foreach($colsPlame as $colTitle)
                    <Cell ss:StyleID="HdrTeal"><Data ss:Type="String">{{ $esc($colTitle) }}</Data></Cell>
                @endforeach
            </Row>

            @foreach($datosplanilla as $item)
                @php
                    foreach ($camposNum as $idx => $campo) {
                        $totalesPlanilla[$idx] += $num($item->$campo ?? 0);
                    }
                @endphp
                <Row>
                    <Cell><Data ss:Type="String">{{ $esc($item->A ?? '') }}</Data></Cell>
                    <Cell><Data ss:Type="String">{{ $esc($item->B ?? '') }}</Data></Cell>
                    <Cell><Data ss:Type="String">{{ $esc($item->C ?? '') }}</Data></Cell>
                    <Cell><Data ss:Type="String">{{ $esc($item->D ?? '') }}</Data></Cell>
                    <Cell><Data ss:Type="String">{{ $esc($item->E ?? '') }}</Data></Cell>
                    <Cell><Data ss:Type="String">{{ $esc($item->F ?? '') }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($item->G ?? 0) }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($item->H ?? 0) }}</Data></Cell>
                    @foreach($camposNum as $idx => $campo)
                        <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($item->$campo ?? 0) }}</Data></Cell>
                        @if($campo === 'AM')
                            <Cell><Data ss:Type="String">{{ $esc($item->AN ?? '') }}</Data></Cell>
                        @endif
                    @endforeach
                </Row>
            @endforeach

            <Row>
                <Cell ss:MergeAcross="7" ss:StyleID="TotDark"><Data ss:Type="String">TOTALES PLANILLA</Data></Cell>
                @foreach($camposNum as $idx => $campo)
                    <Cell ss:StyleID="TotDark"><Data ss:Type="Number">{{ round($totalesPlanilla[$idx], 2) }}</Data></Cell>
                    @if($campo === 'AM')
                        <Cell ss:StyleID="TotDark"><Data ss:Type="String"></Data></Cell>
                    @endif
                @endforeach
            </Row>

            <Row>
                <Cell ss:MergeAcross="63" ss:StyleID="HdrCrimson"><Data ss:Type="String">LIQUIDACIONES</Data></Cell>
            </Row>

            @foreach($datosliquidaciones as $item)
                @php
                    foreach ($camposNum as $idx => $campo) {
                        $val = ($campo === 'AF') ? 0.0 : $num($item->$campo ?? 0);
                        $totalesLiq[$idx] += $val;
                    }
                @endphp
                <Row>
                    <Cell><Data ss:Type="String">{{ $esc($item->A ?? '') }}</Data></Cell>
                    <Cell><Data ss:Type="String">{{ $esc($item->B ?? '') }}</Data></Cell>
                    <Cell><Data ss:Type="String">{{ $esc($item->C ?? '') }}</Data></Cell>
                    <Cell><Data ss:Type="String">{{ $esc($item->D ?? '') }}</Data></Cell>
                    <Cell><Data ss:Type="String">{{ $esc($item->E ?? '') }}</Data></Cell>
                    <Cell><Data ss:Type="String">{{ $esc($item->F ?? '') }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($item->G ?? 0) }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($item->H ?? 0) }}</Data></Cell>
                    @foreach($camposNum as $idx => $campo)
                        @php $val = ($campo === 'AF') ? 0.0 : $num($item->$campo ?? 0); @endphp
                        <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $val }}</Data></Cell>
                        @if($campo === 'AM')
                            <Cell><Data ss:Type="String">{{ $esc($item->AN ?? '') }}</Data></Cell>
                        @endif
                    @endforeach
                </Row>
            @endforeach

            <Row>
                <Cell ss:MergeAcross="7" ss:StyleID="TotGray"><Data ss:Type="String">TOTALES LIQUIDACIONES</Data></Cell>
                @foreach($camposNum as $idx => $campo)
                    <Cell ss:StyleID="TotGray"><Data ss:Type="Number">{{ round($totalesLiq[$idx], 2) }}</Data></Cell>
                    @if($campo === 'AM')
                        <Cell ss:StyleID="TotGray"><Data ss:Type="String"></Data></Cell>
                    @endif
                @endforeach
            </Row>
        </Table>
    </Worksheet>

    {{-- HOJA 2: Consolidado Plame --}}
    @php
        $totPen = [
            $num($pensiones[0] ?? 0) + ($reintegros ? $num($reintegros->monto1) : 0) + ($ajustes ? $num($ajustes->monto1) : 0) + ($excesos ? $num($excesos->monto1) : 0),
            $num($pensiones[1] ?? 0) + ($reintegros ? $num($reintegros->monto2) : 0) + ($ajustes ? $num($ajustes->monto2) : 0) + ($excesos ? $num($excesos->monto2) : 0),
            $num($pensiones[2] ?? 0) + ($reintegros ? $num($reintegros->monto3) : 0) + ($ajustes ? $num($ajustes->monto3) : 0) + ($excesos ? $num($excesos->monto3) : 0),
            $num($pensiones[3] ?? 0) + ($reintegros ? $num($reintegros->monto4) : 0) + ($ajustes ? $num($ajustes->monto4) : 0) + ($excesos ? $num($excesos->monto4) : 0),
            $num($pensiones[4] ?? 0) + ($reintegros ? $num($reintegros->monto5) : 0) + ($ajustes ? $num($ajustes->monto5) : 0) + ($excesos ? $num($excesos->monto5) : 0),
            0.0,
        ];

        $renta4Val = $num($tributos[4] ?? 0) + ($rentacuarta ? $num($rentacuarta->monto5) : 0);
        $totTri = [
            $num($tributos[0] ?? 0) + ($epss ? $num($epss->monto1) : 0) + ($inafectos ? $num($inafectos->monto1) : 0),
            $num($tributos[1] ?? 0) + ($epss ? $num($epss->monto2) : 0) + ($inafectos ? $num($inafectos->monto2) : 0),
            $num($tributos[2] ?? 0) + ($epss ? $num($epss->monto3) : 0) + ($inafectos ? $num($inafectos->monto3) : 0),
            $num($tributos[3] ?? 0) + ($epss ? $num($epss->monto4) : 0) + ($inafectos ? $num($inafectos->monto4) : 0),
            $renta4Val + ($epss ? $num($epss->monto5) : 0) + ($inafectos ? $num($inafectos->monto5) : 0),
            $num($tributos[5] ?? 0) + ($epss ? $num($epss->monto5) : 0) + ($inafectos ? $num($inafectos->monto5) : 0),
            0.0,
        ];
    @endphp
    <Worksheet ss:Name="Consolidado Plame">
        <Table>
            <Column ss:Width="260"/>
            <Column ss:Width="95"/>
            <Column ss:Width="95"/>
            <Column ss:Width="95"/>
            <Column ss:Width="95"/>
            <Column ss:Width="95"/>
            <Column ss:Width="105"/>
            <Column ss:Width="105"/>

            <Row><Cell ss:MergeAcross="6" ss:StyleID="HdrGray"><Data ss:Type="String">CONSOLIDADO DE PENSIONES</Data></Cell></Row>
            <Row>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">CONCEPTOS</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">HABITAT</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">INTEGRA</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">PRIMA</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">PROFUTURO</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">SNP</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">BASE DE CÁLCULO</Data></Cell>
            </Row>
            <Row>
                <Cell ss:StyleID="LabelGray"><Data ss:Type="String">PLANILLA PROCESADA {{ $esc($fecha) }}</Data></Cell>
                @for($k = 0; $k < 5; $k++)
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($pensiones[$k] ?? 0) }}</Data></Cell>
                @endfor
                <Cell ss:StyleID="Num"><Data ss:Type="Number">0</Data></Cell>
            </Row>
            <Row>
                <Cell ss:StyleID="LabelGray"><Data ss:Type="String">REINTEGRO AFP</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $reintegros ? $num($reintegros->monto1) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $reintegros ? $num($reintegros->monto2) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $reintegros ? $num($reintegros->monto3) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $reintegros ? $num($reintegros->monto4) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $reintegros ? $num($reintegros->monto5) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">0</Data></Cell>
            </Row>
            <Row>
                <Cell ss:StyleID="LabelGray"><Data ss:Type="String">AJUSTE AFP - PLANILLA ERRADA</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $ajustes ? $num($ajustes->monto1) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $ajustes ? $num($ajustes->monto2) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $ajustes ? $num($ajustes->monto3) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $ajustes ? $num($ajustes->monto4) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $ajustes ? $num($ajustes->monto5) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">0</Data></Cell>
            </Row>
            <Row>
                <Cell ss:StyleID="LabelGray"><Data ss:Type="String">EXCESO DE DESCUENTOS DE APORTES</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $excesos ? $num($excesos->monto1) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $excesos ? $num($excesos->monto2) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $excesos ? $num($excesos->monto3) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $excesos ? $num($excesos->monto4) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $excesos ? $num($excesos->monto5) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">0</Data></Cell>
            </Row>
            <Row><Cell ss:MergeAcross="6" ss:StyleID="HdrNavy"><Data ss:Type="String">LIQUIDACIONES BBSS</Data></Cell></Row>

            @foreach($datosliquidaciones as $item)
                @php
                    $an  = (string) ($item->AN ?? '');
                    $afp = $num($item->AO ?? 0) + $num($item->AP ?? 0) + $num($item->AQ ?? 0);
                    $h   = $an === 'SPP HABITAT' ? $afp : 0.0;
                    $in  = $an === 'SPP INTEGRA' ? $afp : 0.0;
                    $pr  = $an === 'SPP PRIMA' ? $afp : 0.0;
                    $pf  = $an === 'SPP PROFUTURO' ? $afp : 0.0;
                    $snp = $an === 'DL 19990 - SIST NAC DE PENS - ONP' ? $num($item->AM ?? 0) : 0.0;
                    $bas = $num($item->AF ?? 0);
                    $totPen[0] += $h; $totPen[1] += $in; $totPen[2] += $pr; $totPen[3] += $pf; $totPen[4] += $snp; $totPen[5] += $bas;
                @endphp
                <Row>
                    <Cell ss:StyleID="LabelGray"><Data ss:Type="String">{{ $esc($item->B ?? '') }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $h }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $in }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $pr }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $pf }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $snp }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $bas }}</Data></Cell>
                </Row>
            @endforeach

            <Row>
                <Cell ss:StyleID="TotDark"><Data ss:Type="String">TOTALES</Data></Cell>
                @for($k = 0; $k < 6; $k++)
                    <Cell ss:StyleID="TotDark"><Data ss:Type="Number">{{ round($totPen[$k], 2) }}</Data></Cell>
                @endfor
            </Row>
            <Row/>
            <Row/>

            <Row><Cell ss:MergeAcross="7" ss:StyleID="HdrGray"><Data ss:Type="String">CONSOLIDADO DE TRIBUTOS PLAME</Data></Cell></Row>
            <Row>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">CONCEPTOS</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">SNP</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">ESSALUD</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">VIDA</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">RENTA 5TA</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">RENTA 4TA</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">SENATI</Data></Cell>
                <Cell ss:StyleID="HdrNavy"><Data ss:Type="String">BASE DE LBS</Data></Cell>
            </Row>
            <Row>
                <Cell ss:StyleID="LabelGray"><Data ss:Type="String">PLANILLA PROCESADA {{ $esc($fecha) }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($tributos[0] ?? 0) }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($tributos[1] ?? 0) }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($tributos[2] ?? 0) }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($tributos[3] ?? 0) }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $renta4Val }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $num($tributos[5] ?? 0) }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">0</Data></Cell>
            </Row>
            <Row>
                <Cell ss:StyleID="LabelGray"><Data ss:Type="String">CRÉDITO EPS</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $epss ? $num($epss->monto1) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $epss ? $num($epss->monto2) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $epss ? $num($epss->monto3) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $epss ? $num($epss->monto4) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $epss ? $num($epss->monto5) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $epss ? $num($epss->monto6) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">0</Data></Cell>
            </Row>
            <Row>
                <Cell ss:StyleID="LabelGray"><Data ss:Type="String">AJUSTE BONO INAFECTO</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $inafectos ? $num($inafectos->monto1) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $inafectos ? $num($inafectos->monto2) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $inafectos ? $num($inafectos->monto3) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $inafectos ? $num($inafectos->monto4) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $inafectos ? $num($inafectos->monto5) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $inafectos ? $num($inafectos->monto6) : 0 }}</Data></Cell>
                <Cell ss:StyleID="Num"><Data ss:Type="Number">0</Data></Cell>
            </Row>
            <Row><Cell ss:MergeAcross="7" ss:StyleID="HdrNavy"><Data ss:Type="String">LIQUIDACIONES BBSS</Data></Cell></Row>

            @foreach($datosliquidaciones as $item)
                @php
                    $snpT = ((string) ($item->AN ?? '') === 'DL 19990 - SIST NAC DE PENS - ONP') ? $num($item->AM ?? 0) : 0.0;
                    $essT = $num($item->BF ?? 0);
                    $vidT = $num($item->AU ?? 0);
                    $r5T  = $num($item->AR ?? 0);
                    $senT = $num($item->BG ?? 0);
                    $basT = $num($item->AF ?? 0);
                    $totTri[0] += $snpT; $totTri[1] += $essT; $totTri[2] += $vidT; $totTri[3] += $r5T; $totTri[5] += $senT; $totTri[6] += $basT;
                @endphp
                <Row>
                    <Cell ss:StyleID="LabelGray"><Data ss:Type="String">{{ $esc($item->B ?? '') }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $snpT }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $essT }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $vidT }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $r5T }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">0</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $senT }}</Data></Cell>
                    <Cell ss:StyleID="Num"><Data ss:Type="Number">{{ $basT }}</Data></Cell>
                </Row>
            @endforeach

            <Row>
                <Cell ss:StyleID="TotDark"><Data ss:Type="String">TOTAL PROVISIONADO</Data></Cell>
                @for($k = 0; $k < 7; $k++)
                    <Cell ss:StyleID="TotDark"><Data ss:Type="Number">{{ round($totTri[$k], 2) }}</Data></Cell>
                @endfor
            </Row>
        </Table>
    </Worksheet>
</Workbook>
