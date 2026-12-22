# Separación de CSS de la rama `NEIL20261221` a `sic-conciliacion-cuadres.css` para merge limpio con `master`

**Fecha y hora:** 2026-12-22 06:32:11  
**Versión de assets (`$version`):** `01.49` → `01.50`

---

## Prompt del usuario

> CUANDO ESTOY INTENTANDO HACER UN MERGE ME SALTA ESTE CONFLICTO EN EL ARCHIVO CSS [public/assets/css/sic-modulos.css] ... PODRIAS IDENTIFICAR LOS ESTILOS DE MI RAMA NEIL Y REVISAR DONDE SE HEMOS USADO ESOS ESTILOS QUE SE REPITEN Y CREAR UN NUEVO ARCHIVO CSS Y REFERENCIARLO EN LOS ARCHIVOS QUE HEMOS CREADO APARTIR DEL 21-12-2026 EN ADELANTE DURANTE LA MIGRACION DEL LISTADO DE OPCIONES

---

## Análisis de colisiones detectadas

En el conflicto de `public/assets/css/sic-modulos.css` entre `NEIL20261221` y `master`, las siguientes clases de nuestra rama colisionaban con definiciones existentes en `master`:

- `.sic-kpi-card` (definida en `master` para tarjetas KPI con gradiente y texto blanco del módulo de Compensaciones).
- `.sic-kpi-total` (definida en `master` con gradiente azul).
- `.sic-kpi-val` (definida en `master` al final del bloque de Validación Liquidaciones).

Usos encontrados en nuestras 16 opciones migradas desde el 21/12/2026:
- `resources/views/pages/cuadre_caja_banco/lista.blade.php`
- `resources/views/pages/cuadre_debe_haber/lista.blade.php`
- `resources/views/pages/gestion_conciliacion_nava/lista.blade.php`

---

## Cambios realizados

1. **Nuevo archivo CSS independiente (`public/assets/css/sic-conciliacion-cuadres.css`):**
   - Se trasladaron todos los estilos propios de la rama `NEIL20261221` (modo claro y `[data-theme="dark"]`).
   - Se renombraron todas las clases KPI repetidas con prefijo propio `.sic-cc-kpi-*` (`.sic-cc-kpi-grid`, `.sic-cc-kpi-card`, `.sic-cc-kpi-label`, `.sic-cc-kpi-val`, `.sic-cc-kpi-value`, `.sic-cc-kpi-total`, `.sic-cc-kpi-ok`, `.sic-cc-kpi-error`, `.sic-cc-kpi-success`, `.sic-cc-kpi-warning`, `.sic-cc-kpi-danger`, `.sic-cc-kpi-info`) para eliminar cualquier colisión con `master`.
2. **Limpieza de `public/assets/css/sic-modulos.css`:**
   - Se removió el bloque agregado por la rama `NEIL20261221` al final de `sic-modulos.css`, dejándolo limpio para realizar el merge con `master` sin conflictos.
3. **Actualización de clases KPI en las 3 vistas afectadas:**
   - `resources/views/pages/cuadre_caja_banco/lista.blade.php`
   - `resources/views/pages/cuadre_debe_haber/lista.blade.php`
   - `resources/views/pages/gestion_conciliacion_nava/lista.blade.php`
4. **Referencia `@push('styles')` en las 18 vistas Blade completas de las 16 opciones migradas desde el 21/12/2026:**
   - `conciliar_cuentas/lista.blade.php`, `conciliar_bancas/lista.blade.php`, `conciliar_6090/lista.blade.php`, `cuadre_caja_banco/lista.blade.php`, `cuadre_caja_banco/detalle_asiento_page.blade.php`, `cuadre_debe_haber/lista.blade.php`, `gestion_conciliacion_nava/lista.blade.php`, `cuadre_modelo/lista.blade.php`, `situacion_financiera_cuenta_saldo/lista.blade.php`, `validar_bancos_cajas/lista.blade.php`, `validar_bancos_cajas/listado_asientos.blade.php`, `situacion_financiera_nava/lista.blade.php`, `terceros_titulares/lista.blade.php`, `nci_ndi/lista.blade.php`, `verificacion_compra_venta/lista.blade.php`, `compras_sin_cpe/lista.blade.php`, `saldos_cobrar_pagar/lista.blade.php`, `contrato_estiba_canje/lista.blade.php`.
5. **Versionado de assets (`app/Providers/AppServiceProvider.php`):**
   - Se incrementó `$version` de `'01.49'` a `'01.50'`.

---

## Verificaciones ejecutadas

- `php artisan view:cache` y `php artisan view:clear`: **0 errores**.
