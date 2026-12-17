<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Crea el esquema KIPU (si no existe), la tabla KIPU.cuentas_contables optimizada,
     * e inserta la opción de menú "Plan de Cuentas" con permisos automáticos de administrador.
     */
    public function up(): void
    {
        // 1. Crear el esquema KIPU si no existe
        DB::statement("IF NOT EXISTS (SELECT * FROM sys.schemas WHERE name = 'KIPU') EXEC('CREATE SCHEMA KIPU')");

        // 2. Limpieza preventiva de la tabla
        DB::statement("IF OBJECT_ID('KIPU.cuentas_contables', 'U') IS NOT NULL DROP TABLE KIPU.cuentas_contables");

        // 3. Crear la tabla KIPU.cuentas_contables con el diseño optimizado y limpio
        DB::statement("
            CREATE TABLE KIPU.cuentas_contables (
                id CHAR(12) NOT NULL,
                empresa_id CHAR(16) NOT NULL,
                empresa_nombre VARCHAR(255) NULL,
                anio INT NOT NULL,
                nro_cuenta VARCHAR(20) NOT NULL,
                nombre VARCHAR(255) NOT NULL,
                nivel INT NOT NULL,
                orden FLOAT NULL DEFAULT 1.0,
                acepta_movimiento TINYINT NOT NULL DEFAULT 0,
                cuenta_contable_superior_id CHAR(12) NULL,
                moneda_id CHAR(16) NULL,
                
                -- Clasificaciones Financieras Críticas (FKs lógicas a CMP.CATEGORIA)
                tipo_cuenta_categoria_id CHAR(16) NULL,     -- Activo, Pasivo, Patrimonio, Ingresos, Egresos
                tipo_cuenta_categoria_nombre VARCHAR(100) NULL,
                tipo_saldo_categoria_id CHAR(16) NULL,      -- Deudor, Acreedor
                tipo_saldo_categoria_nombre VARCHAR(100) NULL,
                tipo_cuenta_balance_id CHAR(16) NULL,       -- Activo Corriente, Pasivo No Corriente, etc.
                tipo_cuenta_balance_nombre VARCHAR(100) NULL,
                tipo_flujo_efectivo_id CHAR(16) NULL,       -- Operación, Inversión, Financiamiento
                tipo_flujo_efectivo_nombre VARCHAR(100) NULL,
                
                -- Mapeo de Destinos / Transferencias PCGE (Lógica 1-a-1 limpia)
                cuenta_contable_transferencia_debe CHAR(12) NULL,
                cuenta_contable_transferencia_haber CHAR(12) NULL,
                transferencia_porcentaje FLOAT NULL DEFAULT 100,
                
                -- Auditoría Estándar
                fecha_crea DATETIME NOT NULL,
                usuario_crea CHAR(16) NOT NULL,
                fecha_mod DATETIME NULL,
                usuario_mod CHAR(16) NULL,
                activo TINYINT NOT NULL DEFAULT 1,

                -- Restricciones
                CONSTRAINT PK_cuentas_contables PRIMARY KEY (id),
                CONSTRAINT UQ_cuentas_contables UNIQUE (empresa_id, anio, nro_cuenta)
            )
        ");

        // 4. Crear índices para optimizar la búsqueda jerárquica y multiempresa
        DB::statement("CREATE INDEX IX_cuentas_contables_busqueda ON KIPU.cuentas_contables (empresa_id, anio, activo)");
        DB::statement("CREATE INDEX IX_cuentas_contables_nro ON KIPU.cuentas_contables (nro_cuenta)");

        // 5. Inserción del menú de Plan de Cuentas en WEB.opciones
        
        $columnasOpciones = array_column(DB::select("
            SELECT column_name FROM information_schema.columns
            WHERE table_schema = 'WEB' AND table_name = 'opciones'
        "), 'column_name');

        $columnasRolOpc = array_column(DB::select("
            SELECT column_name FROM information_schema.columns
            WHERE table_schema = 'WEB' AND table_name = 'rolopciones'
        "), 'column_name');

        // Buscar el Grupo "Configuración"
        $grupoId = DB::table('WEB.grupoopciones')
            ->where('nombre', 'Configuración')
            ->value('id');

        if ($grupoId) {
            $pagina = 'gestion-de-plan-cuentas';
            $nombre = 'Plan de Cuentas';

            // Verificar si ya existe por página
            $opcionId = DB::table('WEB.opciones')
                ->where('pagina', $pagina)
                ->value('id');

            if (!$opcionId) {
                $opcionId = $this->generarIdMaestro('WEB.opciones', '1CIX');

                $campos  = ['id', 'nombre', 'pagina', 'grupoopcion_id', 'ind_sic', 'activo'];
                $valores = [$opcionId, $nombre, $pagina, $grupoId, 1, 1];

                if (in_array('descripcion', $columnasOpciones)) {
                    $campos[]  = 'descripcion';
                    $valores[] = $nombre;
                }

                $colsStr = implode(', ', array_map(fn($c) => "[$c]", $campos));
                $valsStr = implode(', ', array_fill(0, count($valores), '?'));

                DB::statement("INSERT INTO [WEB].[opciones] ({$colsStr}) VALUES ({$valsStr})", $valores);
            }

            // Asignar permisos en WEB.rolopciones para el rol administrador 1CIX00000001
            $rolId = '1CIX00000001';
            $existePermiso = DB::table('WEB.rolopciones')
                ->where('rol_id', $rolId)
                ->where('opcion_id', $opcionId)
                ->exists();

            if (!$existePermiso) {
                $rolOpcionId = $this->generarIdMaestro('WEB.rolopciones', '1CIX');

                $camposRolOpc = ['id', 'orden', 'ver', 'anadir', 'modificar', 'eliminar', 'todas', 'rol_id', 'opcion_id', 'fecha_crea'];
                
                $colsStr = implode(', ', array_map(fn($c) => "[$c]", $camposRolOpc));
                $placeholders = array_fill(0, count($valores = [$rolOpcionId, 1, 1, 1, 1, 1, 1, $rolId, $opcionId]), '?');
                $placeholders[] = 'GETDATE()';
                $valsStr = implode(', ', $placeholders);

                DB::statement("INSERT INTO [WEB].[rolopciones] ({$colsStr}) VALUES ({$valsStr})", $valores);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Eliminar opción de menú y rolopciones
        $opcionId = DB::table('WEB.opciones')
            ->where('pagina', 'gestion-de-plan-cuentas')
            ->value('id');

        if ($opcionId) {
            DB::table('WEB.rolopciones')->where('opcion_id', $opcionId)->delete();
            DB::table('WEB.opciones')->where('id', $opcionId)->delete();
        }

        // 2. Eliminar la tabla KIPU.cuentas_contables
        DB::statement("IF OBJECT_ID('KIPU.cuentas_contables', 'U') IS NOT NULL DROP TABLE KIPU.cuentas_contables");
    }

    /**
     * Genera un nuevo ID Maestro consecutivo con el prefijo dado.
     */
    private function generarIdMaestro(string $tabla, string $prefijo, int $longitud = 12): string
    {
        $ultimo = DB::table($tabla)
            ->where('id', 'LIKE', $prefijo . '%')
            ->orderByRaw("CAST(SUBSTRING(id, 5, 8) AS INT) DESC")
            ->value('id');

        if ($ultimo) {
            $numero = (int) substr($ultimo, 4) + 1;
        } else {
            $numero = 1;
        }

        $longitudNumero = $longitud - strlen($prefijo);
        return $prefijo . str_pad($numero, $longitudNumero, '0', STR_PAD_LEFT);
    }
};
