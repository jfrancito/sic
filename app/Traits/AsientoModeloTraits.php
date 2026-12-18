<?php

namespace App\Traits;

use App\Facades\Hashids;
use App\Models\AsientoModelo;
use App\Models\AsientoModeloDetalle;
use App\Models\AsientoModeloReferencia;
use App\Models\PlanContable;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Asiento Modelo" (gestion-asiento-modelo).
 * Migrado de AsientoModeloTraits y PlanContableTraits de meta.
 */
trait AsientoModeloTraits
{
    /**
     * Lista los asientos modelo de la empresa/año/tipo con las 7 columnas exactas de meta
     * (ITEM, AÑO, DESCRIPCIÓN, MONEDA, TIPO OPERACIÓN, ESTADO, OPCIONES) + hash_id.
     */
    private function am_lista_asiento_modelo(string $empresaId, string $tipoAsientoId, int $anio): array
    {
        $query = AsientoModelo::leftJoin('CMP.CATEGORIA as mon', 'mon.COD_CATEGORIA', '=', 'WEB.asientomodelos.moneda_id')
            ->leftJoin('CMP.CATEGORIA as tas', 'tas.COD_CATEGORIA', '=', 'WEB.asientomodelos.tipo_asiento_id')
            ->where('WEB.asientomodelos.empresa_id', '=', $empresaId)
            ->where('WEB.asientomodelos.anio', '=', $anio);

        if (trim($tipoAsientoId) !== '' && trim($tipoAsientoId) !== 'TODO') {
            $query->where('WEB.asientomodelos.tipo_asiento_id', '=', trim($tipoAsientoId));
        }

        $rows = $query->select(
                'WEB.asientomodelos.id',
                'WEB.asientomodelos.anio',
                'WEB.asientomodelos.nombre',
                'WEB.asientomodelos.alias',
                'WEB.asientomodelos.activo',
                'mon.NOM_CATEGORIA as moneda_nombre',
                'tas.NOM_CATEGORIA as tipo_asiento_nombre'
            )
            ->orderBy('WEB.asientomodelos.id', 'asc')
            ->get();

        $out = [];
        foreach ($rows as $idx => $r) {
            $idTrim = trim((string) $r->id);
            $out[] = [
                'item'                => $idx + 1,
                'id'                  => $idTrim,
                'hash_id'             => Hashids::encode((int) substr($idTrim, -8)),
                'anio'                => (int) $r->anio,
                'nombre'              => trim((string) ($r->nombre ?? '')),
                'moneda_nombre'       => trim((string) ($r->moneda_nombre ?? '')),
                'tipo_asiento_nombre' => trim((string) ($r->tipo_asiento_nombre ?? '')),
                'activo'              => (int) $r->activo,
                'estado_texto'        => ((int) $r->activo === 1) ? 'Activo' : 'Inactivo',
            ];
        }
        return $out;
    }

    /**
     * Lista el detalle de cuentas de un asiento modelo con las 6 columnas exactas de meta:
     * Orden, Cuenta contable, Nombre, Debe, Haber, Opciones.
     */
    private function am_lista_asiento_modelo_detalle(string $asientoModeloId): array
    {
        $rows = AsientoModeloDetalle::leftJoin('WEB.cuentacontables as cc', 'cc.id', '=', 'WEB.asientomodelodetalles.cuenta_contable_id')
            ->where('WEB.asientomodelodetalles.asiento_modelo_id', '=', $asientoModeloId)
            ->where('WEB.asientomodelodetalles.activo', '=', 1)
            ->select(
                'WEB.asientomodelodetalles.id',
                'WEB.asientomodelodetalles.asiento_modelo_id',
                'WEB.asientomodelodetalles.orden',
                'WEB.asientomodelodetalles.partida_id',
                'WEB.asientomodelodetalles.activo',
                'cc.nro_cuenta',
                'cc.nombre as cuenta_nombre'
            )
            ->orderBy('WEB.asientomodelodetalles.orden', 'asc')
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $nro     = trim((string) ($r->nro_cuenta ?? ''));
            $partida = trim((string) ($r->partida_id ?? ''));
            $out[] = [
                'id'                => trim((string) $r->id),
                'asiento_modelo_id' => trim((string) $r->asiento_modelo_id),
                'orden'             => (int) $r->orden,
                'nro_cuenta'        => $nro,
                'cuenta_nombre'     => trim((string) ($r->cuenta_nombre ?? '')),
                'debe'              => ($partida === 'COP0000000000001') ? $nro : '',
                'haber'             => ($partida === 'COP0000000000002') ? $nro : '',
                'partida_id'        => $partida,
                'activo'            => (int) $r->activo,
            ];
        }
        return $out;
    }

    /** Años disponibles con plan contable en la empresa [anio => anio]. */
    private function am_array_anios(string $empresaId): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->groupBy('anio')
            ->orderBy('anio', 'desc')
            ->pluck('anio', 'anio')
            ->toArray();
    }

    /** Niveles disponibles en el plan contable de la empresa/año [nivel => nivel]. */
    private function am_array_niveles_cuenta(string $empresaId, int $anio): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->groupBy('nivel')
            ->orderBy('nivel', 'asc')
            ->pluck('nivel', 'nivel')
            ->toArray();
    }

    /** Cuentas activas por nivel [id => "nro - nombre"] para combos del modal de detalle. */
    private function am_cuentas_por_nivel(string $empresaId, $nivel, int $anio): array
    {
        $rows = PlanContable::where('empresa_id', '=', $empresaId)
            ->where('anio', '=', $anio)
            ->where('nivel', '=', $nivel)
            ->where('activo', '=', 1)
            ->orderBy('nro_cuenta', 'asc')
            ->get(['id', 'nro_cuenta', 'nombre']);

        $out = [];
        foreach ($rows as $r) {
            $out[trim((string) $r->id)] = trim((string) $r->nro_cuenta) . ' - ' . trim((string) $r->nombre);
        }
        return $out;
    }

    /** Obtiene array de documento_id activos asociados a un asiento modelo. */
    private function am_obtener_referencias(string $referencia, string $asientoModeloId): array
    {
        $docs = AsientoModeloReferencia::where('activo', '=', 1)
            ->where('referencia', '=', $referencia)
            ->where('asiento_modelo_id', '=', $asientoModeloId)
            ->pluck('documento_id')
            ->toArray();

        return array_values(array_map(fn($d) => trim((string) $d), $docs));
    }

    /** Sincroniza las referencias TIPO_DOCUMENTO de un asiento modelo. */
    private function am_guardar_referencias(array $documentos, string $referencia, string $asientoModeloId, string $empresaId, string $usuarioId, string $ahora): void
    {
        AsientoModeloReferencia::where('referencia', '=', $referencia)
            ->where('asiento_modelo_id', '=', $asientoModeloId)
            ->update([
                'activo'      => 0,
                'fecha_mod'   => $ahora,
                'usuario_mod' => $usuarioId,
            ]);

        foreach ($documentos as $docId) {
            $docId = trim((string) $docId);
            if ($docId === '') {
                continue;
            }

            $ref = AsientoModeloReferencia::where('referencia', '=', $referencia)
                ->where('asiento_modelo_id', '=', $asientoModeloId)
                ->whereRaw('RTRIM(documento_id) = ?', [$docId])
                ->first();

            if (!$ref) {
                $ref                    = new AsientoModeloReferencia();
                $ref->id                = $this->gn_crear_id_maestra('WEB.asientomodeloreferencias', 'id');
                $ref->asiento_modelo_id = $asientoModeloId;
                $ref->documento_id      = $docId;
                $ref->referencia        = $referencia;
                $ref->empresa_id        = $empresaId;
                $ref->activo            = 1;
                $ref->fecha_crea        = $ahora;
                $ref->usuario_crea      = $usuarioId;
                $ref->save();
            } else {
                $ref->activo      = 1;
                $ref->fecha_mod   = $ahora;
                $ref->usuario_mod = $usuarioId;
                $ref->save();
            }
        }
    }

    /** Quita prefijo IS_ o II_ inicial para homogeneizar el nombre base entre empresas espejo. */
    private function am_nombre_base(string $nombreInput): string
    {
        $base = trim($nombreInput);
        if (str_starts_with($base, 'IS_') || str_starts_with($base, 'II_')) {
            return substr($base, 3);
        }
        return $base;
    }

    /** Aplica prefijo IS_ (Comercial) o II_ (Internacional) según empresa. */
    private function am_prefijo_empresa(string $empresaId): string
    {
        if ($empresaId === 'IACHEM0000007086') {
            return 'IS_';
        }
        if ($empresaId === 'IACHEM0000010394') {
            return 'II_';
        }
        return '';
    }
}
