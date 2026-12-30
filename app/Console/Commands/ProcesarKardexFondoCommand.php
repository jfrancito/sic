<?php

namespace App\Console\Commands;

use App\Models\ProcesarKardex;
use App\Traits\ProcesarKardex\CostoCascaraTraits;
use App\Traits\ProcesarKardex\CostoMaquilaTraits;
use App\Traits\ProcesarKardex\CostoProduccionRecalculoCostoServTraits;
use App\Traits\ProcesarKardex\CostoProduccionRecalculoTraits;
use App\Traits\ProcesarKardex\GestionHistoricoKardexTrait;
use App\Traits\ProcesarKardex\KardexGastosVinculadosTraits;
use App\Traits\ProcesarKardex\KardexTransferenciaLocalTraits;
use App\Traits\ProcesarKardex\KardexTransitoTemporalTraits;
use App\Traits\ProcesarKardex\ProcesarKardexHelpersTrait;
use App\Traits\ProcesarKardex\ProcesarKardexMotorTrait;
use Carbon\Carbon;
use DateTime;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * ProcesarKardexFondoCommand
 * Ejecuta el procesamiento de Kardex (Cáscara y/o Maquilas) en segundo plano de forma desacoplada.
 * Migrado desde meta/app/Console/Commands/ProcesarKardexFondoCommand.php.
 */
class ProcesarKardexFondoCommand extends Command
{
    use ProcesarKardexHelpersTrait;
    use GestionHistoricoKardexTrait;
    use CostoCascaraTraits;
    use CostoMaquilaTraits;
    use CostoProduccionRecalculoTraits;
    use CostoProduccionRecalculoCostoServTraits;
    use KardexGastosVinculadosTraits;
    use KardexTransferenciaLocalTraits;
    use KardexTransitoTemporalTraits;
    use ProcesarKardexMotorTrait;

    protected $signature   = 'kardex:procesar-fondo {id}';
    protected $description = 'Procesa Kardex (Cáscara y Maquilas) en segundo plano para el histórico indicado';

    public $inicio;
    public $fin;
    public $anio;
    public $mes;
    public $dia;
    public $prefijomaestro;
    public $fechaActual;
    public $fechaactual;
    public $array_empresas;
    public $anio_inicio;
    public $historico_proceso_id = null;

    protected $progresoVentanaMin   = 0.0;
    protected $progresoVentanaMax   = 100.0;
    protected $progresoGlobalActual = 0.0;
    protected $progresoContexto     = '';
    protected $progresoEtapaActual  = 'INICIO';

    public function __construct()
    {
        parent::__construct();
        $fecha = new DateTime();
        $fecha->modify('first day of this month');

        $this->fechaactual    = date('d-m-Y H:i:s');
        $this->fechaActual    = date('d-m-Y H:i:s');
        $this->inicio         = date_format(date_create($fecha->format('Y-m-d')), 'd-m-Y');
        $this->fin            = date_format(date_create(date('Y-m-d')), 'd-m-Y');
        $this->anio           = date('Y');
        $this->mes            = date('n');
        $this->dia            = date('d');
        $this->prefijomaestro = $this->pk_prefijo_maestra();
        $this->array_empresas = ['IACHEM0000007086', 'IACHEM0000010394'];
        $this->anio_inicio    = 2022;
    }

    public function handle(): int
    {
        ignore_user_abort(true);
        set_time_limit(0);

        $id                         = $this->argument('id');
        $this->historico_proceso_id = $id;
        $historico                  = ProcesarKardex::find($id);

        if (!$historico) {
            $this->error("No se encontró el registro histórico con ID: {$id}");
            return 1;
        }

        if ($historico->estado === 'EXITOSO' || $historico->estado === 'FALLIDO') {
            $this->info("El proceso #{$id} ya se encuentra en estado: {$historico->estado}");
            return 0;
        }

        $cod_empr     = (string) $historico->cod_empr;
        $anio         = (int) $historico->anio;
        $mes          = (int) $historico->mes;
        $fecha_ini    = $historico->fecha_ini ? date('Y-m-d', strtotime((string) $historico->fecha_ini)) : date('Y-m-01', strtotime("{$anio}-{$mes}-01"));
        $fecha_fin    = $historico->fecha_fin ? date('Y-m-d', strtotime((string) $historico->fecha_fin)) : date('Y-m-t', strtotime("{$anio}-{$mes}-01"));
        $tipo_proceso = $historico->tipo_proceso ?: 'COMPLETO';

        $aEmpresa = ($cod_empr === 'TOD')
            ? ['IACHEM0000007086', 'IACHEM0000010394']
            : [$cod_empr];

        $cod_centro = $historico->cod_centro ?: 'TOD';
        $aCentro    = ($cod_centro !== 'TOD')
            ? [$cod_centro]
            : ['CEN0000000000001', 'CEN0000000000004', 'CEN0000000000006', 'CEN0000000000002'];

        $startTime        = microtime(true);
        $totalProcCascara = (int) ($historico->registros_cascara ?? 0);
        $totalProcMaquila = (int) ($historico->registros_maquila ?? 0);

        $ejecutarCascara  = ($tipo_proceso === 'COMPLETO' || $tipo_proceso === 'CASCARA');
        $ejecutarMaquilas = ($tipo_proceso === 'COMPLETO' || $tipo_proceso === 'MAQUILAS');
        $nomCentroTexto   = ($cod_centro !== 'TOD' && !empty($historico->nom_centro)) ? " | Centro: {$historico->nom_centro}" : '';
        $descTipo         = (($tipo_proceso === 'COMPLETO') ? 'Completo (Cáscara y Maquilas)' : (($tipo_proceso === 'CASCARA') ? 'Solo Cáscara' : 'Solo Maquilas')) . $nomCentroTexto;

        $nomCentroMapa = [
            'CEN0000000000001' => 'Chiclayo',
            'CEN0000000000002' => 'Lima',
            'CEN0000000000004' => 'Rioja',
            'CEN0000000000006' => 'Bellavista',
        ];
        $nomEmprMapa = [
            'IACHEM0000007086' => 'Comercial',
            'IACHEM0000010394' => 'Internacional',
        ];

        $totalCombos = max(1, count($aEmpresa) * count($aCentro));
        if ($tipo_proceso === 'CASCARA') {
            $totalPasos = 3;
            $rangoPrep  = [0.0, 5.0];
            $rangoCasc  = [5.0, 85.0];
            $rangoCascC = [85.0, 96.0];
            $rangoFin   = [96.0, 100.0];
        } elseif ($tipo_proceso === 'MAQUILAS') {
            $totalPasos = 5;
            $rangoPrep  = [0.0, 4.0];
            $rangoMaq1  = [4.0, 48.0];
            $rangoMaq2  = [48.0, 84.0];
            $rangoCier  = [84.0, 90.0];
            $rangoAsie  = [90.0, 98.0];
            $rangoFin   = [98.0, 100.0];
        } else {
            $totalPasos = 6;
            $rangoPrep  = [0.0, 3.0];
            $rangoCasc  = [3.0, 18.0];
            $rangoCascC = [18.0, 22.0];
            $rangoMaq1  = [22.0, 56.0];
            $rangoMaq2  = [56.0, 84.0];
            $rangoCier  = [84.0, 90.0];
            $rangoAsie  = [90.0, 98.0];
            $rangoFin   = [98.0, 100.0];
        }
        $pasoActual = 1;

        ob_start();

        try {
            // PASO PREVIO: Gestión de histórico de saldos y limpieza de tablas del periodo
            $this->configurarVentanaProgreso($rangoPrep[0], $rangoPrep[1], "Paso {$pasoActual}/{$totalPasos} · Preparación de Saldos", 'PREPARACION_SALDOS');
            $historico->update([
                'estado'      => 'EN_PROCESO',
                'etapa_fallo' => 'PREPARACION_SALDOS',
            ]);
            $this->actualizarAvanceFondo(10, 'Preparando saldos iniciales y limpiando tablas del período...', 'PREPARACION_SALDOS');

            $accionSaldos = $this->prepararPeriodoKardexConHistorico($mes, $anio, $fecha_ini, $fecha_fin, $aEmpresa, $aCentro, $tipo_proceso);
            $msgSaldos    = ($accionSaldos === 'RESPALDO_CREADO')
                ? 'Saldos iniciales respaldados en tablas históricas.'
                : 'Saldos restaurados desde el respaldo histórico previo (reproceso).';

            $this->actualizarAvanceFondo(100, "{$msgSaldos} Tablas del período preparadas.", 'PREPARACION_SALDOS');

            // FASE 1: PROCESAR CÁSCARA (Materia Prima)
            if ($ejecutarCascara) {
                $pasoActual++;
                $stepCasc = ($rangoCasc[1] - $rangoCasc[0]) / $totalCombos;
                $comboIdx = 0;

                foreach ($aEmpresa as $empActual) {
                    foreach ($aCentro as $cenActual) {
                        $nomSedeTxt = $nomCentroMapa[$cenActual] ?? $cenActual;
                        $nomEmpTxt  = (count($aEmpresa) > 1) ? (' · ' . ($nomEmprMapa[$empActual] ?? $empActual)) : '';
                        $sedeNum    = $comboIdx + 1;
                        $winMin     = $rangoCasc[0] + ($comboIdx * $stepCasc);
                        $winMax     = $rangoCasc[0] + (($comboIdx + 1) * $stepCasc);
                        $comboIdx++;

                        $this->configurarVentanaProgreso(
                            $winMin,
                            $winMax,
                            "Paso {$pasoActual}/{$totalPasos} · Arroz Cáscara{$nomEmpTxt} · Sede {$sedeNum}/{$totalCombos}: {$nomSedeTxt}",
                            'CASCARA'
                        );
                        $this->actualizarAvanceFondo(0, "Iniciando costeo de Arroz Cáscara en sede {$nomSedeTxt}...", 'CASCARA');

                        if (method_exists($this, 'LlenarMateriaPrimaKardexCascaraProceso')) {
                            $cant = $this->LlenarMateriaPrimaKardexCascaraProceso($empActual, $cenActual, $fecha_ini, $fecha_fin, '1');
                            $totalProcCascara += (int) $cant;
                        }
                        $this->actualizarAvanceFondo(100, "Arroz Cáscara completado en sede {$nomSedeTxt}.", 'CASCARA');
                    }
                }

                if ($tipo_proceso === 'CASCARA') {
                    $pasoActual++;
                }
                $this->configurarVentanaProgreso($rangoCascC[0], $rangoCascC[1], "Paso {$pasoActual}/{$totalPasos} · Cierre y Conciliación Cáscara", 'CASCARA');
                $this->actualizarAvanceFondo(15, 'Sincronizando saldos de cierre de Arroz Cáscara...', 'CASCARA');

                foreach ($aEmpresa as $empActual) {
                    foreach ($aCentro as $cenActual) {
                        if (method_exists($this, 'SincronizarCierreMesKardexCascara')) {
                            $this->SincronizarCierreMesKardexCascara($empActual, $cenActual, $fecha_ini, $fecha_fin);
                        }
                    }
                }

                $this->actualizarAvanceFondo(70, 'Conciliando compras Cuenta 241111 vs Kardex...', 'CASCARA');
                $resumenValidacion = [];
                foreach ($aEmpresa as $empActual) {
                    if (method_exists($this, 'ConciliarComprasCuenta201111')) {
                        $resCta              = $this->ConciliarComprasCuenta201111($empActual, $fecha_ini, $fecha_fin);
                        $resumenValidacion[] = "Empresa {$empActual}: Coinciden {$resCta['cant_coinciden']}, Solo Kardex {$resCta['cant_solo_kardex']}, Solo Cta 241111 {$resCta['cant_solo_contable']}";
                    }
                }
                $textoValidacion = !empty($resumenValidacion) ? ' | Cruce Compras: ' . implode('; ', $resumenValidacion) : '';

                $historico->update(['registros_cascara' => $totalProcCascara]);
                $this->actualizarAvanceFondo(100, "Cáscara finalizada ({$totalProcCascara} registros).{$textoValidacion}", 'CASCARA');
            }

            // FASE 2: PROCESAR MAQUILAS (Productos Terminados y Procesos)
            if ($ejecutarMaquilas) {
                $pasoActual++;
                $stepMaq1 = ($rangoMaq1[1] - $rangoMaq1[0]) / $totalCombos;
                $comboIdx = 0;

                // 1) Pasada 1: Costeo Base PT
                foreach ($aEmpresa as $empActual) {
                    foreach ($aCentro as $cenActual) {
                        $nomSedeTxt = $nomCentroMapa[$cenActual] ?? $cenActual;
                        $nomEmpTxt  = (count($aEmpresa) > 1) ? (' · ' . ($nomEmprMapa[$empActual] ?? $empActual)) : '';
                        $sedeNum    = $comboIdx + 1;
                        $winMin     = $rangoMaq1[0] + ($comboIdx * $stepMaq1);
                        $winMax     = $rangoMaq1[0] + (($comboIdx + 1) * $stepMaq1);
                        $comboIdx++;

                        $this->configurarVentanaProgreso(
                            $winMin,
                            $winMax,
                            "Paso {$pasoActual}/{$totalPasos} · Costeo Base PT (Pasada 1){$nomEmpTxt} · Sede {$sedeNum}/{$totalCombos}: {$nomSedeTxt}",
                            'MAQUILAS'
                        );
                        $this->actualizarAvanceFondo(0, "Iniciando Costeo Base PT (Pasada 1) en sede {$nomSedeTxt}...", 'MAQUILAS');

                        if (method_exists($this, 'ValidarYReasignarDepreciacionSinProduccion')) {
                            $this->ValidarYReasignarDepreciacionSinProduccion($empActual, $cenActual, $fecha_ini, $fecha_fin);
                        }

                        if (method_exists($this, 'LlenarMateriaPrimaKardexMaquilaProceso')) {
                            $cant = $this->LlenarMateriaPrimaKardexMaquilaProceso($empActual, $cenActual, $fecha_ini, $fecha_fin, '1');
                            $totalProcMaquila += (int) $cant;
                        } elseif (method_exists($this, 'LlenarMateriaPrimaKardex')) {
                            $this->LlenarMateriaPrimaKardex($empActual, $cenActual, $fecha_ini, $fecha_fin, '1');
                        }

                        if (method_exists($this, 'GuardarCostoProduccion')) {
                            $this->actualizarAvanceFondo(97, "Guardando costo de producción en sede {$nomSedeTxt}...", 'MAQUILAS');
                            $this->GuardarCostoProduccion($empActual, $cenActual, $mes, $anio);
                        }
                        $this->actualizarAvanceFondo(100, "Costeo Base PT completado en sede {$nomSedeTxt}.", 'MAQUILAS');
                    }
                }

                // 2) Pasada 2: Recálculo con Servicios Facturados
                $pasoActual++;
                $sedesValidas = [];
                $stmtFact     = $this->ServiciosFacturacionEmpresaSede($fecha_ini);
                $emprSede     = $stmtFact ? $stmtFact->fetchAll(PDO::FETCH_ASSOC) : [];
                foreach ($emprSede as $row) {
                    $codEmprFact   = trim((string) $row['COD_EMPR']);
                    $codCentroFact = trim((string) $row['COD_CENTRO']);
                    if (in_array($codEmprFact, $aEmpresa, true) && in_array($codCentroFact, $aCentro, true)) {
                        $sedesValidas[] = $row;
                    }
                }

                $totalFact = count($sedesValidas);
                if ($totalFact > 0) {
                    $stepMaq2 = ($rangoMaq2[1] - $rangoMaq2[0]) / $totalFact;
                    foreach ($sedesValidas as $idxFact => $row) {
                        $codEmprFact   = trim((string) $row['COD_EMPR']);
                        $codCentroFact = trim((string) $row['COD_CENTRO']);
                        $nomSedeTxt    = $nomCentroMapa[$codCentroFact] ?? $codCentroFact;
                        $nomEmpTxt     = (count($aEmpresa) > 1) ? (' · ' . ($nomEmprMapa[$codEmprFact] ?? $codEmprFact)) : '';
                        $sedeNum       = $idxFact + 1;
                        $winMin        = $rangoMaq2[0] + ($idxFact * $stepMaq2);
                        $winMax        = $rangoMaq2[0] + (($idxFact + 1) * $stepMaq2);

                        $this->configurarVentanaProgreso(
                            $winMin,
                            $winMax,
                            "Paso {$pasoActual}/{$totalPasos} · Recálculo Servicios Facturados (Pasada 2){$nomEmpTxt} · Sede {$sedeNum}/{$totalFact}: {$nomSedeTxt}",
                            'MAQUILAS'
                        );
                        $this->actualizarAvanceFondo(0, "Restaurando saldos base e iniciando Pasada 2 (Servicios Facturados) en sede {$nomSedeTxt}...", 'MAQUILAS');

                        $this->restaurarHistoricoSaldos($mes, $anio, [$codEmprFact], [$codCentroFact], $tipo_proceso);

                        if (method_exists($this, 'LlenarMateriaPrimaKardexMaquilaProceso')) {
                            $this->LlenarMateriaPrimaKardexMaquilaProceso($codEmprFact, $codCentroFact, $fecha_ini, $fecha_fin, '2');
                        } elseif (method_exists($this, 'LlenarMateriaPrimaKardex')) {
                            $this->LlenarMateriaPrimaKardex($codEmprFact, $codCentroFact, $fecha_ini, $fecha_fin, '2');
                        }
                        $this->actualizarAvanceFondo(100, "Pasada 2 (Servicios Facturados) completada en sede {$nomSedeTxt}.", 'MAQUILAS');
                    }
                } else {
                    $this->configurarVentanaProgreso($rangoMaq2[0], $rangoMaq2[1], "Paso {$pasoActual}/{$totalPasos} · Recálculo Servicios Facturados (Pasada 2)", 'MAQUILAS');
                    $this->actualizarAvanceFondo(100, 'Sin sedes con servicios facturados pendientes para Pasada 2.', 'MAQUILAS');
                }

                // 3) Sincronizar saldos de cierre para Maquilas
                $pasoActual++;
                $stepCier = ($rangoCier[1] - $rangoCier[0]) / $totalCombos;
                $comboIdx = 0;
                foreach ($aEmpresa as $empActual) {
                    foreach ($aCentro as $cenActual) {
                        $nomSedeTxt = $nomCentroMapa[$cenActual] ?? $cenActual;
                        $nomEmpTxt  = (count($aEmpresa) > 1) ? (' · ' . ($nomEmprMapa[$empActual] ?? $empActual)) : '';
                        $sedeNum    = $comboIdx + 1;
                        $winMin     = $rangoCier[0] + ($comboIdx * $stepCier);
                        $winMax     = $rangoCier[0] + (($comboIdx + 1) * $stepCier);
                        $comboIdx++;

                        $this->configurarVentanaProgreso(
                            $winMin,
                            $winMax,
                            "Paso {$pasoActual}/{$totalPasos} · Sincronización de Cierre{$nomEmpTxt} · Sede {$sedeNum}/{$totalCombos}: {$nomSedeTxt}",
                            'CIERRE_MES'
                        );
                        $this->actualizarAvanceFondo(10, "Sincronizando saldos de cierre en sede {$nomSedeTxt}...", 'CIERRE_MES');

                        if (method_exists($this, 'SincronizarCierreMesKardex')) {
                            $this->SincronizarCierreMesKardex($empActual, $cenActual, $fecha_ini, $fecha_fin);
                        }
                        $this->actualizarAvanceFondo(100, "Cierre sincronizado en sede {$nomSedeTxt}.", 'CIERRE_MES');
                    }
                }

                // 4) Generar Asientos Contables para PT y Maquilas
                $pasoActual++;
                $stepAsie = ($rangoAsie[1] - $rangoAsie[0]) / $totalCombos;
                $comboIdx = 0;
                foreach ($aEmpresa as $empActual) {
                    foreach ($aCentro as $cenActual) {
                        $nomSedeTxt = $nomCentroMapa[$cenActual] ?? $cenActual;
                        $nomEmpTxt  = (count($aEmpresa) > 1) ? (' · ' . ($nomEmprMapa[$empActual] ?? $empActual)) : '';
                        $sedeNum    = $comboIdx + 1;
                        $winMin     = $rangoAsie[0] + ($comboIdx * $stepAsie);
                        $winMax     = $rangoAsie[0] + (($comboIdx + 1) * $stepAsie);
                        $comboIdx++;

                        $this->configurarVentanaProgreso(
                            $winMin,
                            $winMax,
                            "Paso {$pasoActual}/{$totalPasos} · Asientos Contables{$nomEmpTxt} · Sede {$sedeNum}/{$totalCombos}: {$nomSedeTxt}",
                            'ASIENTOS_CONTABLES'
                        );
                        $this->actualizarAvanceFondo(10, "Generando asientos contables automáticos en sede {$nomSedeTxt}...", 'ASIENTOS_CONTABLES');

                        if (method_exists($this, 'GenerarAsientosKardexMaquila')) {
                            $this->GenerarAsientosKardexMaquila($empActual, $cenActual, $fecha_ini, $fecha_fin);
                        }
                        $this->actualizarAvanceFondo(100, "Asientos contables finalizados en sede {$nomSedeTxt}.", 'ASIENTOS_CONTABLES');
                    }
                }
            }

            if (ob_get_level() > 0) {
                ob_end_clean();
            }

            $this->configurarVentanaProgreso($rangoFin[0], $rangoFin[1], "Paso {$totalPasos}/{$totalPasos} · Respaldo de Cierre", 'CIERRE_MES');
            $this->actualizarAvanceFondo(30, 'Guardando respaldo de saldos para el mes siguiente...', 'CIERRE_MES');
            if (method_exists($this, 'actualizarHistoricoMesSiguiente')) {
                $this->actualizarHistoricoMesSiguiente($mes, $anio, $aEmpresa, $aCentro, $tipo_proceso);
            }
            $this->actualizarAvanceFondo(100, 'Respaldo completado.', 'CIERRE_MES');

            $elapsed  = round(microtime(true) - $startTime, 2);
            $msgFinal = "Procesamiento [{$descTipo}] finalizado exitosamente en {$elapsed} seg.";
            if ($ejecutarCascara) {
                $msgFinal .= " (Cáscara: {$totalProcCascara} regs).";
            }
            if ($ejecutarMaquilas) {
                $msgFinal .= " (Maquilas: {$totalProcMaquila} regs).";
            }

            $historico->update([
                'estado'            => 'EXITOSO',
                'etapa_fallo'       => null,
                'mensaje'           => $msgFinal,
                'motivo_error'      => null,
                'registros_cascara' => $totalProcCascara,
                'registros_maquila' => $totalProcMaquila,
                'tiempo_segundos'   => $elapsed,
                'fecha_termino'     => Carbon::now(),
            ]);

            $this->info("Proceso #{$id} completado con éxito.");
            return 0;
        } catch (\Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }

            if (method_exists($this, 'actualizarHistoricoMesSiguiente')) {
                try {
                    $this->actualizarHistoricoMesSiguiente($mes, $anio, $aEmpresa, $aCentro, $tipo_proceso);
                } catch (\Throwable $ignore) {
                    \Illuminate\Support\Facades\Log::warning('No se pudo actualizar histórico del mes siguiente tras fallo de ProcesarKardexFondoCommand', [
                        'historico_id' => $id,
                        'error'        => $ignore->getMessage(),
                    ]);
                }
            }

            $elapsed    = round(microtime(true) - $startTime, 2);
            $etapaFallo = (!empty($this->progresoEtapaActual) && $this->progresoEtapaActual !== 'INICIO')
                ? $this->progresoEtapaActual
                : ($historico->etapa_fallo ?? 'PROCESAMIENTO');
            $motivo = 'Error: ' . $e->getMessage() . ' [Archivo: ' . $e->getFile() . ' en línea: ' . $e->getLine() . ']';

            $historico->update([
                'estado'            => 'FALLIDO',
                'etapa_fallo'       => $etapaFallo,
                'mensaje'           => "El proceso se cayó durante la etapa '{$etapaFallo}': " . $e->getMessage(),
                'motivo_error'      => $motivo,
                'registros_cascara' => $totalProcCascara,
                'registros_maquila' => $totalProcMaquila,
                'tiempo_segundos'   => $elapsed,
                'fecha_termino'     => Carbon::now(),
            ]);

            $this->error("Proceso #{$id} cayó en la etapa {$etapaFallo}: " . $e->getMessage());
            return 1;
        }
    }

    /** Consulta auxiliar para sedes con servicios facturados. */
    public function ServiciosFacturacionEmpresaSede($fec_ini)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.SERVICIOS_FACTURADO_EMPR_SEDE @FEC_INI = ?');
        $stmt->bindValue(1, (string) $fec_ini, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt;
    }

    /** Configura la ventana [min%, max%] del progreso global monotónico. */
    protected function configurarVentanaProgreso(float $minPct, float $maxPct, string $contexto, ?string $etapa = null): void
    {
        $this->progresoVentanaMin = max(0.0, min(100.0, $minPct));
        $this->progresoVentanaMax = max($this->progresoVentanaMin, min(100.0, $maxPct));
        $this->progresoContexto   = trim($contexto);
        if (!empty($etapa)) {
            $this->progresoEtapaActual = $etapa;
        }
    }

    /** Actualiza el porcentaje global monotónico (0% -> 100%) en tiempo real en BD. */
    public function actualizarAvanceFondo($porcentaje, $mensaje, $etapa = null): void
    {
        if (empty($this->historico_proceso_id)) {
            return;
        }
        try {
            $pctLocal                   = max(0.0, min(100.0, (float) $porcentaje));
            $pctGlobal                  = $this->progresoVentanaMin + (($this->progresoVentanaMax - $this->progresoVentanaMin) * ($pctLocal / 100.0));
            $pctGlobal                  = round(max($this->progresoGlobalActual, min(99.9, $pctGlobal)), 1);
            $this->progresoGlobalActual = $pctGlobal;

            $etapaFinal        = !empty($etapa) ? $etapa : $this->progresoEtapaActual;
            $prefijo           = '[GLOBAL ' . number_format($pctGlobal, 1, '.', '') . '%] ';
            $mensajeFormateado = $this->progresoContexto !== ''
                ? ($prefijo . $this->progresoContexto . ' — ' . trim((string) $mensaje))
                : ($prefijo . trim((string) $mensaje));

            $datosUpdate = [
                'mensaje'    => $mensajeFormateado,
                'updated_at' => DB::raw('GETDATE()'),
            ];
            if (!empty($etapaFinal)) {
                $datosUpdate['etapa_fallo'] = $etapaFinal;
            }
            DB::connection('sqlsrv')->table('WEB.historico_proceso_kardex')
                ->where('id', $this->historico_proceso_id)
                ->update($datosUpdate);
        } catch (\Throwable $th) {
            \Illuminate\Support\Facades\Log::debug('Contención temporal al actualizar avance de ProcesarKardexFondoCommand', [
                'historico_id' => $this->historico_proceso_id,
                'error'        => $th->getMessage(),
            ]);
        }
    }
}
