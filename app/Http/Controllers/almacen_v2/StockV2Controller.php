<?php

namespace App\Http\Controllers\almacen_v2;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/**
 * Inventario por ubicacion (reemplaza las 8 pantallas barra_uno, barra_dos...)
 * y Totales por area. Todo se calcula desde el libro de movimientos:
 * no hace falta "Recargar Inventarios" ni tarea programada.
 */
class StockV2Controller extends Controller
{
    use AlmacenV2Helpers;

    public function index()
    {
        return view('almacen_v2.stock', [
            'ubicaciones' => $this->ubicaciones(),
            'hoy'         => $this->hoy(),
            'hora_corte'  => DB::selectOne("SELECT almacen_v2.fn_cfg('hora_corte') AS h")->h,
        ]);
    }

    /** ?ubicacion=BARRA_1&fch=dd-mm-YYYY */
    public function tabla(Request $request)
    {
        $dia  = $this->dia($request['fch']);
        $ubic = $request['ubicacion'] ?: 'PRINCIPAL_BARRA';
        $hoy  = $this->hoy();

        $data = DB::select('SELECT * FROM almacen_v2.resumen_dia(?, ?)', [$dia, $ubic]);

        return DataTables::of($data)
            ->addIndexColumn()
            ->editColumn('inicial', function ($r) { return (float) $r->inicial; })
            ->editColumn('entradas', function ($r) { return (float) $r->entradas; })
            ->editColumn('salidas', function ($r) { return (float) $r->salidas; })
            ->editColumn('minimo', function ($r) { return (float) $r->minimo; })
            ->editColumn('stock_final', function ($r) {
                return '<b>' . (float) $r->stock_final . '</b>';
            })
            // color de la fila (lo pinta la vista): negativo | minimo | ''
            ->addColumn('alerta', function ($r) {
                return $this->alerta((float) $r->stock_final, (float) $r->minimo);
            })
            ->addColumn('action', function ($r) use ($dia, $hoy, $ubic) {
                if ($dia !== $hoy) {
                    return '';
                }
                $nombre = htmlspecialchars(json_encode($r->nombre), ENT_QUOTES);
                $stock  = (float) $r->stock_final;
                $min    = (float) $r->minimo;
                return "<button title='Conteo fisico / minimo' class='btn btn-sm btn-outline-primary'
                            onclick='abrir_conteo({$r->producto_id}, {$nombre}, {$stock}, {$min})'>Conteo</button>";
            })
            ->rawColumns(['stock_final', 'action'])
            ->make(true);
    }

    /** Conteo fisico: deja el stock en la cantidad real (crea un AJUSTE) y guarda el minimo. */
    public function contar(Request $request)
    {
        $codigos = $this->ubicaciones()->pluck('codigo')->all();
        $request->validate([
            'ubicacion'   => 'required|in:' . implode(',', $codigos),
            'producto_id' => 'required|integer',
            'real'        => 'required|integer|min:0',
            'minimo'      => 'nullable|integer|min:0',
            'motivo'      => 'nullable|max:250',
        ], [
            'real.required' => 'Indica la cantidad contada.',
        ]);

        try {
            $dif = DB::transaction(function () use ($request) {
                $dif = DB::selectOne('SELECT almacen_v2.contar(?, ?, ?, ?, ?) AS d', [
                    $request['ubicacion'], $request['producto_id'], $request['real'], Auth::id(),
                    $request['motivo'] ? mb_strtoupper($request['motivo']) : 'CONTEO FISICO',
                ])->d;

                if ($request['minimo'] !== null && $request['minimo'] !== '') {
                    DB::update('UPDATE almacen_v2.stock SET minimo = ?
                                 WHERE ubicacion_id = almacen_v2.fn_ubic(?) AND producto_id = ?',
                        [$request['minimo'], $request['ubicacion'], $request['producto_id']]);
                }
                return (float) $dif;
            });

            $txt = $dif == 0 ? 'Sin diferencia.' : 'Ajuste aplicado: ' . ($dif > 0 ? '+' : '') . $dif;
            return response()->json(['msg' => $txt], 200);
        } catch (\Throwable $e) {
            return response()->json(['msg' => $this->msgError($e)], 422);
        }
    }

    public function totales()
    {
        return view('almacen_v2.totales', ['hoy' => $this->hoy()]);
    }

    /** ?area=BARRA|COCINA&fch=dd-mm-YYYY */
    public function tabla_totales(Request $request)
    {
        $dia  = $this->dia($request['fch']);
        $area = $request['area'] === 'COCINA' ? 'COCINA' : 'BARRA';

        $data = DB::select('SELECT * FROM almacen_v2.totales(?, ?)', [$dia, $area]);

        // minimos por producto y columna (principal, ubic_1..ubic_4)
        $minimos = [];
        $rows = DB::select("
            SELECT s.producto_id, s.minimo,
                   CASE WHEN u.es_principal THEN 'principal'
                        WHEN u.codigo IN ('BARRA_1', 'COCINA_1') THEN 'ubic_1'
                        WHEN u.codigo IN ('BARRA_2', 'COCINA_2') THEN 'ubic_2'
                        WHEN u.codigo = 'BARRA_3' THEN 'ubic_3'
                        WHEN u.codigo = 'BARRA_4' THEN 'ubic_4' END AS col
              FROM almacen_v2.stock s
              JOIN almacen_v2.ubicaciones u ON u.id = s.ubicacion_id
             WHERE u.area = ? AND s.minimo > 0", [$area]);
        foreach ($rows as $m) {
            $minimos[$m->producto_id][$m->col] = (float) $m->minimo;
        }

        $cols = ['principal', 'ubic_1', 'ubic_2', 'ubic_3', 'ubic_4'];
        $dt = DataTables::of($data)->addIndexColumn();
        foreach (array_merge($cols, ['total']) as $col) {
            $dt->editColumn($col, function ($r) use ($col) { return (float) $r->$col; });
        }
        // la fila toma el peor estado de sus ubicaciones; 'celdas' marca cuales lo causan
        $dt->addColumn('alerta', function ($r) use ($cols, $minimos) {
            $peor = '';
            $celdas = [];
            foreach ($cols as $col) {
                $a = $this->alerta((float) $r->$col, $minimos[$r->producto_id][$col] ?? 0);
                if ($a === '') {
                    continue;
                }
                $celdas[] = $col;
                if ($a === 'negativo' || $peor === '') {
                    $peor = $a;
                }
            }
            return ['tipo' => $peor, 'celdas' => $celdas];
        });
        return $dt->make(true);
    }

    /** negativo: stock < 0 | minimo: tiene minimo y esta en o bajo el | '': normal */
    private function alerta(float $stock, float $minimo): string
    {
        if ($stock < 0) {
            return 'negativo';
        }
        if ($minimo > 0 && $stock <= $minimo) {
            return 'minimo';
        }
        return '';
    }
}
