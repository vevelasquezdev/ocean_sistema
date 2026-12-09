# Notas del almacén — traspaso de contexto

Fecha: 2026-12-05. Origen: conversación en Claude (proyecto "Laravel", tema "mejorar almacen").
Este archivo es un resumen para que una sesión nueva (por ejemplo Claude Code en VS Code) arranque con contexto. No contiene credenciales; `.env` no fue leído.

## Contexto
- Sistema de restaurante en Laravel, base PostgreSQL `oc_sistema` (backup del 15/09/2026, servidor 11.17).
- Almacén en el esquema `almacen`: 8 tablas de stock (`principal_barra`, `barra_1` a `barra_4`, `principal_cocina`, `cocina_1`, `cocina_2`), más `entradas`, `salidas` y `productos`. Tiene 5 triggers y funciones `fn_*`.
- Estructura física: 1 barra principal + 4 barras; 1 cocina principal + 2 cocinas. Por ahora solo barras en prueba. Todo en unidades enteras.
- Horario: lunes a viernes 8am–10pm; sábado y domingo hasta la madrugada (último movimiento observado: 04:08).
- "POS" = la parte donde el mozo registra pedidos por mesa. Cada pedido crea una salida con destino `CONSUMO` (`mesa`, `id_detalle` que apunta a `pedido_detalle_temp`). Al anular un pedido, esa salida se borra. El código Laravel que hace esto NO ha sido ubicado todavía.

## Hallazgos en los datos reales
- Las tablas de stock solo tienen 2 días (23 y 24/04/2024); `salidas` llega hasta el 15/09/2026 (181,791 filas). Desde abril 2024 el trigger no actualizaba nada.
- 1,456 salidas duplicadas (mismo `id_detalle`, producto, cantidad y minuto): 2,742 unidades de más. En los 354 casos verificables contra `pedido_detalle_temp` todos eran copias exactas.
- 14 salidas con `cant` NULL (dejan NULL el stock del producto ese día).
- Con el código actual, 4 usuarios simultáneos registraron 1000 salidas y la tabla contó 293 (pérdida de movimientos).
- Anular una transferencia borraba otra fila (la compra) cuando coincidían producto, cantidad y día.

## Decisiones del usuario
- Empezar desde cero: sin migrar historial ni conteo inicial; el stock se llena con los registros nuevos.
- Bloquear salidas sin stock, activándolo por ubicación solo cuando esa barra ya tenga stock cargado (con stock 0 el POS rechazaría todas las ventas).
- Tareas programadas de Windows a las 23:00 y 05:00.
- Prefiere validar él mismo las soluciones y conservar el código que ya funciona (solo mejoras genuinas). Documentos con texto de 11pt como mínimo.

## Archivos relacionados (en el proyecto "Laravel" de claude.ai, aún no están en esta carpeta)
- `almacen_mejoras.sql`: arregla el esquema actual. Probado en PostgreSQL 16 local con una copia restaurada del backup.
- `inventario_v2_esquema.sql`: diseño nuevo en el esquema `inventario` (ubicaciones, productos, tipos_movimiento, movimientos, stock, stock_diario, config). Funciones: `registrar`, `transferir`, `anular`, `anular_por_ref`, `contar`, `cerrar_dia`, `auditar`. SIN EJECUTAR NI PROBAR.

## Pendiente
1. Buscar en `app/` y `routes/` dónde el POS inserta y borra en `almacen.salidas`.
2. Probar `inventario_v2_esquema.sql` en una copia local antes de tocar producción.
3. Cambiar el POS a `inventario.registrar(...)` / `inventario.anular_por_ref(...)` y capturar la excepción `STOCK_INSUFICIENTE`.
4. Decidir `hora_corte` (0 = medianoche, 5 = lo anterior a las 5am cuenta como el día previo).
5. Tareas de Windows: `SELECT inventario.cerrar_dia();`
6. Planear la actualización de PostgreSQL (la 11 ya no recibe parches desde nov. 2023).
