<?php

namespace App\Http\Controllers\almacen_v2;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/**
 * Entradas (compras/devoluciones al principal) y Salidas (transferencias,
 * consumo manual, merma). Mismo flujo que el almacen antiguo, pero:
 *  - una transferencia se guarda como dos movimientos unidos (grupo_id);
 *  - nada se borra: se ANULA con motivo, y el stock se revierte exacto.
 */
class MovimientosV2Controller extends Controller
{
    use AlmacenV2Helpers;

    public function entradas()
    {
        return view('almacen_v2.entradas', ['hoy' => $this->hoy()]);
    }

    public function salidas()
    {
        return view('almacen_v2.salidas', ['ubicaciones' => $this->ubicaciones(), 'hoy' => $this->hoy()]);
    }

    /** ?lado=entradas|salidas&fch=dd-mm-YYYY */
    public function tabla(Request $request)
    {
        $lado = $request['lado'] === 'salidas' ? 'salidas' : 'entradas';
        $dia  = $this->dia($request['fch']);
        $hoy  = $this->hoy();

        $data = DB::table('almacen_v2.v_movimientos')
            ->where('dia', $dia)
            ->where('delta', $lado === 'entradas' ? '>' : '<', 0)
            ->orderByDesc('id')
            ->get();

        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('origen', function ($r) use ($lado) {
                if ($lado === 'salidas') {
                    return $r->ubicacion;
                }
                return $r->contraparte ?: $r->tipo;            // COMPRA, DEVOLUCION, AJUSTE_MAS
            })
            ->addColumn('destino', function ($r) use ($lado) {
                if ($lado === 'entradas') {
                    return $r->ubicacion;
                }
                if ($r->contraparte) {
                    return $r->contraparte;
                }
                return $r->tipo . ($r->mesa ? ' (mesa ' . $r->mesa . ')' : '');
            })
            ->addColumn('fecha_hora', function ($r) {
                return date('d-m-Y H:i', strtotime($r->fecha));
            })
            ->editColumn('cantidad', function ($r) {
                return (float) $r->cantidad;
            })
            ->addColumn('estado_txt', function ($r) {
                return $this->badgeEstado($r->estado, $r->motivo_anulacion . ($r->anulado_por_nombre ? ' - ' . $r->anulado_por_nombre : ''));
            })
            ->addColumn('action', function ($r) use ($lado, $hoy) {
                // Se anula: del dia operativo de hoy, activo, que no venga del POS.
                // Las transferencias se anulan desde Salidas (anula las dos partes).
                $puede = $r->estado === 'ACTIVO' && $r->ref_id === null && $r->dia === $hoy
                      && !($lado === 'entradas' && $r->tipo === 'TRANSFER_IN');
                if (!$puede) {
                    return '';
                }
                return "<button title='Anular' onclick='anular({$r->id})' class='btn btn-sm btn-danger'>
                            <span class='fa fa-window-close'></span></button>";
            })
            ->rawColumns(['estado_txt', 'action'])
            ->make(true);
    }

    /** Compra o devolucion: entra al almacen PRINCIPAL del area del producto. */
    public function store_entrada(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|integer',
            'cant'        => 'required|integer|min:1',
            'tipo'        => 'required|in:COMPRA,DEVOLUCION',
            'comentario'  => 'nullable|max:250',
        ], [
            'producto_id.required' => 'El producto es obligatorio.',
            'cant.min'             => 'Cantidad debe ser mayor a 0',
        ]);

        $prod = DB::table('almacen_v2.productos')->where('id', $request['producto_id'])->first();
        if (!$prod) {
            return response()->json(['msg' => 'Producto no encontrado'], 422);
        }
        $destino = $prod->area === 'BARRA' ? 'PRINCIPAL_BARRA' : 'PRINCIPAL_COCINA';

        try {
            DB::transaction(function () use ($request, $destino) {
                DB::select('SELECT almacen_v2.registrar(?, ?, ?, ?, ?, NULL, NULL, ?)', [
                    $destino, $request['producto_id'], $request['tipo'], $request['cant'],
                    Auth::id(), $request['comentario'] ? mb_strtoupper($request['comentario']) : null,
                ]);
            });
            return response()->json(['msg' => "Entrada registrada en {$destino}."], 200);
        } catch (\Throwable $e) {
            return response()->json(['msg' => $this->msgError($e)], 422);
        }
    }

    /**
     * Salida desde una ubicacion:
     *  - destino = otra ubicacion  -> transferencia
     *  - destino = CONSUMO / MERMA -> descuento
     * Como en el almacen antiguo, la cantidad no puede superar el stock del
     * origen (validado aqui contra la base, no contra lo que manda el navegador).
     */
    public function store_salida(Request $request)
    {
        $codigos = $this->ubicaciones()->pluck('codigo')->all();

        $request->validate([
            'origen'      => 'required|in:' . implode(',', $codigos),
            'destino'     => 'required|in:' . implode(',', array_merge($codigos, ['CONSUMO', 'MERMA'])),
            'producto_id' => 'required|integer',
            'cant'        => 'required|integer|min:1',
            'comentario'  => 'nullable|max:250',
        ], [
            'producto_id.required' => 'El producto es obligatorio.',
            'cant.min'             => 'Cantidad debe ser mayor a 0',
        ]);

        if ($request['origen'] === $request['destino']) {
            return response()->json(['errors' => ['destino' => ['Origen y destino no pueden ser iguales.']]], 422);
        }

        $stock = DB::selectOne("
            SELECT coalesce(s.cantidad, 0) AS c
              FROM almacen_v2.ubicaciones u
              LEFT JOIN almacen_v2.stock s ON s.ubicacion_id = u.id AND s.producto_id = ?
             WHERE u.codigo = ?", [$request['producto_id'], $request['origen']]);
        if ((float) $request['cant'] > (float) $stock->c) {
            return response()->json(['errors' => ['cant' => ['La cantidad supera el stock de ' . $request['origen'] . ' (' . (float) $stock->c . ').']]], 422);
        }

        $coment = $request['comentario'] ? mb_strtoupper($request['comentario']) : null;

        try {
            DB::transaction(function () use ($request, $codigos, $coment) {
                if (in_array($request['destino'], $codigos)) {
                    DB::select('SELECT almacen_v2.transferir(?, ?, ?, ?, ?, ?)', [
                        $request['origen'], $request['destino'], $request['producto_id'],
                        $request['cant'], Auth::id(), $coment,
                    ]);
                } else {
                    DB::select('SELECT almacen_v2.registrar(?, ?, ?, ?, ?, NULL, NULL, ?)', [
                        $request['origen'], $request['producto_id'], $request['destino'],
                        $request['cant'], Auth::id(), $coment,
                    ]);
                }
            });
            return response()->json(['msg' => 'Salida registrada.'], 200);
        } catch (\Throwable $e) {
            return response()->json(['msg' => $this->msgError($e)], 422);
        }
    }

    public function anular(Request $request, $id)
    {
        $request->validate(['motivo' => 'required|max:250'], ['motivo.required' => 'Indica el motivo de la anulacion.']);

        $m = DB::table('almacen_v2.movimientos')->where('id', $id)->first();
        if (!$m) {
            return response()->json(['msg' => 'Movimiento no encontrado'], 404);
        }
        if ($m->estado !== 'ACTIVO') {
            return response()->json(['msg' => 'El movimiento ya esta anulado.'], 422);
        }
        if ($m->ref_id !== null) {
            return response()->json(['msg' => 'Es un consumo del POS: se anula anulando el pedido.'], 422);
        }
        if ($m->dia !== $this->hoy()) {
            return response()->json(['msg' => 'Solo se anulan movimientos del dia de hoy.'], 422);
        }

        try {
            $n = DB::transaction(function () use ($id, $request) {
                return DB::selectOne('SELECT almacen_v2.anular(?, ?, ?) AS n',
                    [$id, Auth::id(), mb_strtoupper($request['motivo'])])->n;
            });
            return response()->json(['msg' => "Anulado ({$n} movimiento(s))."], 200);
        } catch (\Throwable $e) {
            return response()->json(['msg' => $this->msgError($e)], 422);
        }
    }
}
