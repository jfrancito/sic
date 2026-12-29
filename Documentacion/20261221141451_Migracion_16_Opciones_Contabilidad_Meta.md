# Migración de 16 Opciones Contables desde `proyecto/meta` hacia SIC

**Fecha y hora:** 2026-12-21 14:14:51  
**Skill utilizado:** `.agents/skills/migrar-opcion-meta/SKILL.md`  
**Versión de assets (`$version`):** `01.44` → `01.45`

---

## Prompt del usuario

> `gestion-de-conciliar-cuentas`  
> `gestion-de-conciliar-bancas`  
> `gestion-de-conciliar-6090`  
> `gestion-de-cuadre-caje-banco`  
> `gestion-de-cuadre-debe-haber`  
> `gestion-de-le-nava`  
> `gestion-cuadre-modelo`  
> `gestion-situacion-financiera-cuenta-saldo`  
> `gestion-validar-bancos-cajas`  
> `reporte-sf-nava`  
> `gestion-de-terceros-titulares`  
> `gestion-de-nci-ndi`  
> `gestion-de-verificacion-compra-venta`  
> `gestion-de-compras-sin-cpe`  
> `gestion-saldos-cobrar-pagar`  
> `gestion-de-contrato-estiba-canje`  
>  
> estas opciones queremos migrar del proyecto `c:\laragon\www\sic\proyecto\meta` a este proyecto utilizando el skill `c:\laragon\www\sic\.agents\skills\migrar-opcion-meta`

---

## Resumen de cambios realizados

Se migraron las **16 opciones** solicitadas desde `proyecto/meta` hacia el proyecto SIC (Laravel 13 + Trezo/Bootstrap 5 + jQuery + Select2 + Tabulator + ExcelJS), manteniendo intacto `proyecto/meta` y respetando todas las convenciones del skill `migrar-opcion-meta`:

- **Arquitectura modular por opción:** 1 controlador, 1 trait, vistas Blade dedicadas en `resources/views/pages/<opcion>/` y 1 archivo JS dedicado en `public/js/app/<opcion>.js`.
- **Tablas en Tabulator:** todas las tablas se implementaron con `sicCrearTabla`, preservando el orden y las columnas visibles exactas de `proyecto/meta`.
- **Selects con `SELECCIONE OPCION`:** los combos simples `<x-form.select>` incluyen icono (`icon="ri-..."`) y primera opción vacía `'' => 'SELECCIONE OPCION'` para limpiar el filtro.
- **Excel real (`.xlsx`) e importación nativa:** todas las exportaciones generan archivos `.xlsx` reales mediante ExcelJS (sin HTML/XML `.xls` que dispare advertencias de formato). Las importaciones de Excel (`gestion-de-conciliar-cuentas` y `gestion-de-le-nava`) se implementaron con lectura nativa `.xlsx` (`ZipArchive` + `SimpleXMLElement`), sin depender de `Maatwebsite\Excel`.
- **Soporte tema claro y oscuro (`[data-theme="dark"]`):** estilos centralizados en `public/assets/css/sic-modulos.css`, sin `<style>` ni `<script>` inline en vistas Blade.

---

## Detalle de las 16 opciones migradas

| # | URL / Opción | Controlador | Trait | Vista principal | JS |
|---|---|---|---|---|---|
| 1 | `gestion-de-conciliar-cuentas` | `app/Http/Controllers/GestionConciliarCuentasController.php` | `app/Traits/ConciliarCuentasTraits.php` | `resources/views/pages/conciliar_cuentas/lista.blade.php` | `public/js/app/conciliar_cuentas.js` |
| 2 | `gestion-de-conciliar-bancas` | `app/Http/Controllers/GestionConciliarBancasController.php` | `app/Traits/ConciliarBancasTraits.php` | `resources/views/pages/conciliar_bancas/lista.blade.php` | `public/js/app/conciliar_bancas.js` |
| 3 | `gestion-de-conciliar-6090` | `app/Http/Controllers/GestionConciliar6090Controller.php` | `app/Traits/Conciliar6090Traits.php` | `resources/views/pages/conciliar_6090/lista.blade.php` | `public/js/app/conciliar_6090.js` |
| 4 | `gestion-de-cuadre-caje-banco` | `app/Http/Controllers/CuadreCajaBancoController.php` | `app/Traits/CuadreCajaBancoTraits.php` | `resources/views/pages/cuadre_caja_banco/lista.blade.php` | `public/js/app/cuadre_caja_banco.js` |
| 5 | `gestion-de-cuadre-debe-haber` | `app/Http/Controllers/CuadreDebeHaberController.php` | `app/Traits/CuadreDebeHaberTraits.php` | `resources/views/pages/cuadre_debe_haber/lista.blade.php` | `public/js/app/cuadre_debe_haber.js` |
| 6 | `gestion-de-le-nava` | `app/Http/Controllers/GestionConciliacionNavaController.php` | `app/Traits/GestionConciliacionNavaTraits.php` | `resources/views/pages/gestion_conciliacion_nava/lista.blade.php` | `public/js/app/gestion_conciliacion_nava.js` |
| 7 | `gestion-cuadre-modelo` | `app/Http/Controllers/CuadreModeloController.php` | `app/Traits/CuadreModeloTraits.php` | `resources/views/pages/cuadre_modelo/lista.blade.php` | `public/js/app/cuadre_modelo.js` |
| 8 | `gestion-situacion-financiera-cuenta-saldo` | `app/Http/Controllers/SituacionFinancieraCuentaSaldoController.php` | `app/Traits/SituacionFinancieraCuentaSaldoTraits.php` | `resources/views/pages/situacion_financiera_cuenta_saldo/lista.blade.php` | `public/js/app/situacion_financiera_cuenta_saldo.js` |
| 9 | `gestion-validar-bancos-cajas` | `app/Http/Controllers/ValidarBancosCajasController.php` | `app/Traits/ValidarBancosCajasTraits.php` | `resources/views/pages/validar_bancos_cajas/lista.blade.php` | `public/js/app/validar_bancos_cajas.js` |
| 10 | `reporte-sf-nava` | `app/Http/Controllers/SituacionFinancieraNavaController.php` | `app/Traits/SituacionFinancieraNavaTraits.php` | `resources/views/pages/situacion_financiera_nava/lista.blade.php` | `public/js/app/situacion_financiera_nava.js` |
| 11 | `gestion-de-terceros-titulares` | `app/Http/Controllers/TercerosTitularesController.php` | `app/Traits/TercerosTitularesTraits.php` | `resources/views/pages/terceros_titulares/lista.blade.php` | `public/js/app/terceros_titulares.js` |
| 12 | `gestion-de-nci-ndi` | `app/Http/Controllers/NciNdiController.php` | `app/Traits/NciNdiTraits.php` | `resources/views/pages/nci_ndi/lista.blade.php` | `public/js/app/nci_ndi.js` |
| 13 | `gestion-de-verificacion-compra-venta` | `app/Http/Controllers/VerificacionCompraVentaController.php` | `app/Traits/VerificacionCompraVentaTraits.php` | `resources/views/pages/verificacion_compra_venta/lista.blade.php` | `public/js/app/verificacion_compra_venta.js` |
| 14 | `gestion-de-compras-sin-cpe` | `app/Http/Controllers/ComprasSinCpeController.php` | `app/Traits/ComprasSinCpeTraits.php` | `resources/views/pages/compras_sin_cpe/lista.blade.php` | `public/js/app/compras_sin_cpe.js` |
| 15 | `gestion-saldos-cobrar-pagar` | `app/Http/Controllers/ReporteCuentaSaldoController.php` | `app/Traits/ReporteCuentaSaldoTraits.php` | `resources/views/pages/saldos_cobrar_pagar/lista.blade.php` | `public/js/app/saldos_cobrar_pagar.js` |
| 16 | `gestion-de-contrato-estiba-canje` | `app/Http/Controllers/ReporteContratoEstibaCanjeController.php` | `app/Traits/ReporteContratoEstibaCanjeTraits.php` | `resources/views/pages/contrato_estiba_canje/lista.blade.php` | `public/js/app/contrato_estiba_canje.js` |

### Modelo y vistas auxiliares adicionales creados
- `app/Models/GvyConciliacionCuenta.php`
- `resources/views/pages/conciliar_6090/excel.blade.php`
- `resources/views/pages/cuadre_modelo/excel.blade.php`
- `resources/views/pages/cuadre_caja_banco/partials/detalle_asiento.blade.php`
- `resources/views/pages/cuadre_caja_banco/detalle_asiento_page.blade.php`
- `resources/views/pages/validar_bancos_cajas/partials/modal_detalle_asiento.blade.php`
- `resources/views/pages/validar_bancos_cajas/partials/modal_lista_asientos.blade.php`
- `resources/views/pages/validar_bancos_cajas/listado_asientos.blade.php`

### Archivos compartidos actualizados
- `routes/web.php`: registro de las rutas protegidas (`middleware(['authaw'])`) para las 16 opciones.
- `public/assets/css/sic-modulos.css`: estilos compartidos para píldoras de filtro, KPIs, filas jerárquicas y estados de conciliación en modo claro y `[data-theme="dark"]`.
- `app/Providers/AppServiceProvider.php`: incremento de `$version` de `'01.44'` a `'01.45'`.

---

## Observación sobre `WEB.opciones` (Base de Datos)

Las 16 opciones existen activas en `WEB.opciones`:
- **14 opciones** ya tienen `ind_sic = 1`.
- **2 opciones** tienen `ind_sic` vacío (`NULL`):
  - `1CIX00000141` (`gestion-saldos-cobrar-pagar`)
  - `1CIX00000227` (`gestion-de-contrato-estiba-canje`)

*(No se ejecutó ningún `UPDATE` en la base de datos por regla de seguridad; queda a criterio del usuario habilitar `ind_sic = 1` para que aparezcan en el menú lateral de SIC).*

---

## Verificaciones ejecutadas

- `php -l` sobre los 35 archivos PHP (16 controladores, 16 traits, 1 modelo, `routes/web.php`, `AppServiceProvider.php`): **0 errores**.
- `node --check` sobre los 16 archivos JS en `public/js/app/`: **0 errores**.
- Revisión de vistas Blade (0 etiquetas `<style>` o `<script>` inline): **OK**.
- `php artisan route:list` + verificación por reflexión de 115 rutas registradas: **0 controladores/métodos faltantes**.
- `php artisan view:cache` y `php artisan view:clear`: **compilación Blade OK**.
