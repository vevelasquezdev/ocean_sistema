# Almacén / inventario — referencia detallada

## Estructura física y tablas

- 1 barra principal y 4 barras; 1 cocina principal y 2 cocinas. Por ahora solo las barras están en prueba. Todo se maneja en unidades enteras.
- Esquema PostgreSQL `almacen`:
  - Stock diario por ubicación (8 tablas): `principal_barra`, `barra_1`…`barra_4`, `principal_cocina`, `cocina_1`, `cocina_2`.
  - Movimientos: `entradas` (compras y transferencias que entran), `salidas` (transferencias y consumo).
  - Catálogo: `productos` (`des_pro`, `lugar` = `BARRA` | `COCINA`).
  - Vistas: `vw_entradas`, `vw_salidas`, `vw_principal_barra`, `vw_principal_cocina`, etc.
  - 5 triggers y funciones `fn_*` que actualizan el stock al insertar o borrar movimientos.
- Columnas de `salidas`: `id_prod`, `cant`, `unidad`, `destino`, `origen`, `fecha`, `comentario`, `mesa`, `id_detalle` (→ `pedido_detalle_temp.id`). Si es consumo del POS, `destino = 'CONSUMO'`.

## Flujo POS → stock (ubicado)

1. El mozo agrega productos: `TemporalPedidosController::create` inserta en `pedido_detalle_temp`. **No toca el almacén.**
2. Barra/Cocina marca el ítem como preparado: el front llama `GET barra/{id_detalle}/edit` → `pedidos/BarraController::edit` (o `pedidos/CocinaController::edit`):
   - Pone `pedido_detalle_temp.estado = 1` (LISTO).
   - Busca el producto en `almacen.productos` **por nombre** (`des_pro`) y `lugar`.
   - Según el rango de mesa, inserta en `almacen.salidas` con `destino='CONSUMO'`, `origen='BARRA_n'`, `mesa` e `id_detalle`.
3. Anulación: `TemporalPedidosController::destroy` (cuando no es `tipo=ELIMINAR`) guarda el ítem en `eliminados`, lo borra de `pedido_detalle_temp` y, si estaba LISTO, borra `almacen.salidas where id_detalle = $id`.
4. Salidas manuales y transferencias: `almacen/SalidasController::store`. Solo se pueden eliminar si son del día y no tienen `mesa`.

## Bugs conocidos y causa probable

| Síntoma (visto en datos reales) | Causa en el código |
|---|---|
| 1,456 salidas duplicadas (mismo `id_detalle`) | `BarraController::edit` inserta sin comprobar si ya existe una salida para ese `id_detalle`. Un doble clic o un reintento duplica la salida. Corregir con un chequeo previo o un índice único parcial `(id_detalle) WHERE destino='CONSUMO'`, dentro de una transacción. |
| 14 salidas con `cant` NULL | La inserción no valida `cant`. |
| Con concurrencia (4 usuarios / 1000 salidas) la tabla de stock contó 293 | Los triggers leen y escriben el stock sin bloqueo (*read-modify-write*). Hay que usar `UPDATE ... SET stock = stock - x` atómico o `SELECT ... FOR UPDATE`. |
| Anular una transferencia borraba la compra | Borrado por coincidencia de producto, cantidad y día, en vez de por id o referencia. |
| Stock sin actualizarse desde 04/2024 | Las tablas de stock solo tienen el 23 y 24/04/2024; el trigger dejó de actualizar. |
| Producto no descontado | La búsqueda es por `des_pro` (texto): si el nombre de `carta` y el de `almacen.productos` difieren, no se registra ninguna salida y no hay aviso. |
| `check_recarga_inventarios` falla | En `InventarioBarraController` (cambio sin commit) se comentó `$count_barra`, pero se sigue usando en el `if` → *Undefined variable*, que da error 500 con `APP_DEBUG`. |
| Mesa fuera de rango | Si la mesa no cae en ningún rango, `edit` no devuelve respuesta. |

## Decisiones ya tomadas por el usuario (actualizado 2026-12-05)

- Empezar desde cero: sin migrar el historial ni hacer un conteo inicial. El stock se llena con los movimientos nuevos.
- Todo en **unidades** (también cocina: plato = 1 unidad). 1 item de carta = 1 producto de almacén (vínculo por `id_carta`, no por nombre).
- POS sin stock: **dejar pasar con aviso** (stock negativo + toast `aviso_stock`), no bloquear. `ubicaciones.bloquea_sin_stock` existe pero queda en false.
- Rangos de mesa: BARRA_2 101–150, BARRA_3 151–200, BARRA_4 201–300, BARRA_1 el resto (tabla `almacen_v2.rangos_mesa`). El código antiguo (`BarraController`) sigue con sus rangos viejos para `almacen.salidas`.
- `hora_corte = 5`: lo vendido antes de las 5 am cuenta como el día anterior (solo afecta reportes, no el stock).
- Cocina: aún no se usa (`config pos_cocina = 'NO'`).
- **El almacén antiguo no se toca**: la versión nueva vive aparte (esquema `almacen_v2`, carpetas `almacen_v2/`). El POS escribe en ambos en paralelo.
- No hace falta CRON ni Tarea de Windows: stock vivo por trigger y reportes calculados desde el libro.

## Almacén V2 (implementado, pendiente de que el usuario ejecute el SQL)

- SQL: `database/almacen_v2/01_almacen_v2_esquema.sql` (probado en PG 18 local con base temporal: 41/41 pruebas). Funciones: `registrar`, `transferir`, `anular`, `anular_por_ref`, `contar`, `registrar_pos`, `importar_carta`, `resumen_dia`, `totales`, `auditar`; vistas `v_movimientos`, `v_stock`.
- Laravel: `app/Http/Controllers/almacen_v2/` (Productos, Movimientos, Stock + trait `AlmacenV2Helpers`), vistas `resources/views/almacen_v2/`, menú `layouts/menu/almacen_v2.blade.php`, rutas con prefijo `almacen-v2`.
- Puente POS: `app/Services/AlmacenV2/PosStock.php` (`consumo`, `anular`), llamado desde `BarraController::edit`, `CocinaController::edit` y `TemporalPedidosController::destroy`. Captura todo error y solo lo registra en el log: nunca interrumpe la venta.

## Plan pendiente

1. ~~Ubicar dónde el POS inserta y borra en `almacen.salidas`~~ → hecho (ver flujo arriba).
2. Probar `inventario_v2_esquema.sql` (esquema nuevo `inventario`: ubicaciones, productos, tipos_movimiento, movimientos, stock, stock_diario, config; funciones `registrar`, `transferir`, `anular`, `anular_por_ref`, `contar`, `cerrar_dia`, `auditar`) **en una copia local**, nunca directo en producción. El archivo aún no está en el repo: está en el proyecto "Laravel" de claude.ai junto con `almacen_mejoras.sql`.
3. Cambiar `BarraController::edit` / `CocinaController::edit` a `inventario.registrar(...)` y `TemporalPedidosController::destroy` a `inventario.anular_por_ref(...)`. Capturar la excepción `STOCK_INSUFICIENTE` y devolverla como `response()->json(['msg'=>...], 422)` para que el front la muestre.
4. Tarea de Windows: `SELECT inventario.cerrar_dia();`. El comando `inventario:refresh-inventarios` (`app/Console/Commands/RecargarInventarios.php`) hoy es solo un esqueleto.
5. Planear la actualización de PostgreSQL 11, que no recibe parches desde noviembre de 2023.
