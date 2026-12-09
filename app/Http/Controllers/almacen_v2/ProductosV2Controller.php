<?php

namespace App\Http\Controllers\almacen_v2;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ProductosV2Controller extends Controller
{
    use AlmacenV2Helpers;

    public function index()
    {
        return view('almacen_v2.productos');
    }

    /** ?inactivos=1 incluye los desactivados (por defecto se ocultan). */
    public function tabla(Request $request)
    {
        $filtro = $request['inactivos'] == '1' ? '' : 'WHERE p.activo';
        $data = DB::select("
            SELECT p.id, p.nombre, p.unidad, p.area, p.id_carta, p.activo,
                   c.des_pro AS carta, c.cocina AS carta_lugar,
                   (SELECT coalesce(sum(s.cantidad), 0) FROM almacen_v2.stock s
                     WHERE s.producto_id = p.id) AS stock_total
              FROM almacen_v2.productos p
              LEFT JOIN carta c ON c.id = p.id_carta
             {$filtro}
             ORDER BY p.area, p.nombre");

        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('carta_txt', function ($row) {
                if (!$row->id_carta) {
                    return "<span class='badge badge-warning'>SIN VINCULAR</span>";
                }
                return e($row->carta) . " <small class='text-muted'>(#{$row->id_carta} - " . e($row->carta_lugar) . ")</small>";
            })
            ->addColumn('estado', function ($row) {
                return $row->activo
                    ? "<span class='badge badge-success'>ACTIVO</span>"
                    : "<span class='badge badge-secondary'>INACTIVO</span>";
            })
            ->addColumn('stock_total', function ($row) {
                return (float) $row->stock_total;
            })
            ->addColumn('action', function ($row) {
                $txt = $row->activo ? 'Desactivar' : 'Activar';
                $cls = $row->activo ? 'btn-outline-danger' : 'btn-outline-success';
                return "<button title='Editar' onclick='getdata({$row->id})' class='btn btn-primary btn-sm'><span class='fal fa-pencil'></span></button>
                        <button title='{$txt}' onclick='toggle_activo({$row->id})' class='btn btn-sm {$cls}'>{$txt}</button>";
            })
            ->rawColumns(['carta_txt', 'estado', 'stock_total', 'action'])
            ->make(true);
    }

    public function edit($id)
    {
        $p = DB::table('almacen_v2.productos as p')
            ->leftJoin('carta as c', 'c.id', '=', 'p.id_carta')
            ->select('p.*', 'c.des_pro as carta')
            ->where('p.id', $id)->first();

        return $p ? response()->json($p, 200) : response()->json(['msg' => 'Producto no encontrado'], 404);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'   => 'required|max:150',
            'unidad'   => 'required|max:20',
            'area'     => 'required|in:BARRA,COCINA',
            'id_carta' => 'nullable|integer',
        ], [
            'nombre.required' => 'El nombre es obligatorio.',
            'area.in'         => 'El area debe ser BARRA o COCINA.',
        ]);

        $datos = [
            'nombre'   => mb_strtoupper(trim($request['nombre'])),
            'unidad'   => $request['unidad'],
            'area'     => $request['area'],
            'id_carta' => $request['id_carta'] ?: null,
        ];

        try {
            if ($request->id != '') {
                $actual = DB::table('almacen_v2.productos')->where('id', $request->id)->first();
                if (!$actual) {
                    return response()->json(['msg' => 'Producto no encontrado'], 404);
                }
                // con movimientos no se puede cambiar de area (romperia el historial)
                if ($actual->area !== $datos['area']
                    && DB::table('almacen_v2.movimientos')->where('producto_id', $request->id)->exists()) {
                    return response()->json(['msg' => 'El producto ya tiene movimientos: no se puede cambiar de area.'], 422);
                }
                DB::table('almacen_v2.productos')->where('id', $request->id)->update($datos);
                return response()->json(['msg' => 'Producto actualizado.'], 200);
            }

            DB::table('almacen_v2.productos')->insert($datos);
            return response()->json(['msg' => 'Producto creado.'], 200);
        } catch (\Throwable $e) {
            return response()->json(['msg' => $this->msgError($e)], 422);
        }
    }

    public function activo($id)
    {
        $n = DB::update('UPDATE almacen_v2.productos SET activo = NOT activo WHERE id = ?', [$id]);
        return $n ? response()->json(['msg' => 'Estado cambiado.'], 200)
                  : response()->json(['msg' => 'Producto no encontrado'], 404);
    }

    public function importar_carta(Request $request)
    {
        $area = in_array($request['area'], ['BARRA', 'COCINA']) ? $request['area'] : null;
        try {
            $n = DB::selectOne('SELECT almacen_v2.importar_carta(?) AS n', [$area])->n;
            return response()->json(['msg' => "Productos creados o vinculados: {$n}"], 200);
        } catch (\Throwable $e) {
            return response()->json(['msg' => $this->msgError($e)], 500);
        }
    }

    /** Typeahead: items de carta (para vincular). */
    public function buscar_carta(Request $request)
    {
        $q = '%' . mb_strtoupper(trim($request['query'])) . '%';
        $rows = DB::select("
            SELECT c.id, c.des_pro, c.cocina, p.nombre AS vinculado
              FROM carta c
              LEFT JOIN almacen_v2.productos p ON p.id_carta = c.id
             WHERE upper(c.des_pro) LIKE ?
               AND upper(c.des_pro) NOT IN ('DESCUENTO', 'MISELANEO')
             ORDER BY c.des_pro LIMIT 20", [$q]);

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'          => $r->id,
                'label'       => trim($r->des_pro) . ' -- ' . $r->cocina . ($r->vinculado ? ' (ya vinculado)' : ''),
                'descripcion' => trim($r->des_pro),
                'lugar'       => $r->cocina,
            ];
        }
        return response()->json($out);
    }

    /**
     * Typeahead: productos activos. Con ?ubicacion=BARRA_1 filtra por el area
     * de esa ubicacion y trae el stock que hay ahi.
     */
    public function buscar_producto(Request $request)
    {
        $q    = '%' . mb_strtoupper(trim($request['query'])) . '%';
        $ubic = $request['ubicacion'];

        if ($ubic) {
            $rows = DB::select("
                SELECT p.id, p.nombre, p.unidad, p.area, coalesce(s.cantidad, 0) AS stock
                  FROM almacen_v2.productos p
                  JOIN almacen_v2.ubicaciones u ON u.codigo = ? AND u.area = p.area
                  LEFT JOIN almacen_v2.stock s ON s.producto_id = p.id AND s.ubicacion_id = u.id
                 WHERE p.activo AND upper(p.nombre) LIKE ?
                 ORDER BY p.nombre LIMIT 20", [$ubic, $q]);
        } else {
            $rows = DB::select("
                SELECT p.id, p.nombre, p.unidad, p.area, NULL AS stock
                  FROM almacen_v2.productos p
                 WHERE p.activo AND upper(p.nombre) LIKE ?
                 ORDER BY p.nombre LIMIT 20", [$q]);
        }

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'          => $r->id,
                'label'       => $r->nombre . ' -- ' . $r->area . ($r->stock !== null ? ' -- Stock: ' . (float) $r->stock : ''),
                'descripcion' => $r->nombre,
                'unidad'      => $r->unidad,
                'area'        => $r->area,
                'stock'       => $r->stock !== null ? (float) $r->stock : null,
            ];
        }
        return response()->json($out);
    }
}
