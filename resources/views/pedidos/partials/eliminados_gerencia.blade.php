{{--
    Eliminados para ADMINISTRADOR / ENCARGADO: resumen + detalle.
    Solo frontend: usa la misma ruta de siempre (tabla-eliminados?fch=&fch_fin=).
--}}
@section('style_view')
    <style>
        .el-kpi { border-radius: 6px; padding: .7rem 1rem; background: #fff; border: 1px solid #e9e9e9; min-width: 150px; }
        .el-kpi .num { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }
        .el-kpi small { color: #888; text-transform: uppercase; letter-spacing: .03em; }
        .el-rangos .btn { font-weight: 600; }
        .el-rank { cursor: pointer; padding: .35rem .5rem; border-radius: 4px; }
        .el-rank:hover { background: #f6f3fb; }
        .el-rank.activo { background: #ece6f5; }
        .el-rank .barra { height: 6px; border-radius: 3px; background: #ece6f5; margin-top: 3px; }
        .el-rank .barra > div { height: 100%; border-radius: 3px; background: #886ab5; }
        .el-rank .val { white-space: nowrap; font-weight: 700; }
        .el-vacio { color: #999; text-align: center; padding: 1.5rem 0; }
        #tablaElim td { vertical-align: middle; }
    </style>
@endsection

@section('contenido')
    <div id="panel-elim">
        {{-- Encabezado y filtros --}}
        <div class="d-flex flex-wrap align-items-center mb-3">
            <h1 class="subheader-title mb-0 mr-3"><i class="fal fa-trash-alt mr-1"></i> Pedidos eliminados</h1>
            <div class="btn-group btn-group-sm el-rangos mr-auto my-1">
                <button type="button" class="btn btn-outline-primary" data-rango="hoy">Hoy</button>
                <button type="button" class="btn btn-outline-primary" data-rango="ayer">Ayer</button>
                <button type="button" class="btn btn-outline-primary" data-rango="7">Últimos 7 días</button>
                <button type="button" class="btn btn-outline-primary" data-rango="mes">Este mes</button>
            </div>
            <div class="d-flex align-items-center my-1">
                <span class="mr-1 text-muted">Desde</span>
                <input type="text" id="fch" class="form-control form-control-sm mr-2" style="width: 105px" value="{{ date('d-m-Y') }}" />
                <span class="mr-1 text-muted">Hasta</span>
                <input type="text" id="fch_fin" class="form-control form-control-sm mr-2" style="width: 105px" value="{{ date('d-m-Y') }}" />
                <button type="button" class="btn btn-sm btn-primary" onclick="elCargar();" title="Actualizar"><i class="fal fa-sync"></i></button>
            </div>
        </div>

        {{-- Indicadores --}}
        <div class="d-flex flex-wrap mb-3">
            <div class="el-kpi mr-2 mb-2"><div class="num color-danger-700" id="kpi_monto">S/ 0.00</div><small>Monto eliminado</small></div>
            <div class="el-kpi mr-2 mb-2"><div class="num" id="kpi_cant">0</div><small>Productos</small></div>
            <div class="el-kpi mr-2 mb-2"><div class="num" id="kpi_reg">0</div><small>Eliminaciones</small></div>
            <div class="el-kpi mr-2 mb-2"><div class="num" id="kpi_mesas">0</div><small>Mesas afectadas</small></div>
            <div class="el-kpi mb-2" title="Eliminaciones hechas por el mismo mozo que tomó el pedido">
                <div class="num color-warning-700" id="kpi_propios">0</div><small>Hechas por el mismo mozo</small>
            </div>
        </div>

        {{-- Resúmenes --}}
        <div class="row">
            @foreach ([
                ['id' => 'rk_mozo', 'titulo' => 'Por mozo (tomó el pedido)', 'icono' => 'fa-user'],
                ['id' => 'rk_user', 'titulo' => 'Por quién eliminó', 'icono' => 'fa-trash-alt'],
                ['id' => 'rk_prod', 'titulo' => 'Productos más eliminados', 'icono' => 'fa-list-ul'],
                ['id' => 'rk_razon', 'titulo' => 'Razones más frecuentes', 'icono' => 'fa-comment-alt'],
            ] as $p)
                <div class="col-md-6 col-xl-3">
                    <div class="panel">
                        <div class="panel-hdr"><h2><i class="fal {{ $p['icono'] }} mr-1"></i> {{ $p['titulo'] }}</h2></div>
                        <div class="panel-container show">
                            <div class="panel-content p-2" id="{{ $p['id'] }}"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Detalle --}}
        <div class="panel">
            <div class="panel-hdr">
                <h2><i class="fal fa-list mr-1"></i> Detalle <span id="el_filtro" class="ml-2"></span></h2>
            </div>
            <div class="panel-container show">
                <div class="panel-content">
                    <div class="table-responsive">
                        <table id="tablaElim" class="table table-sm table-bordered table-hover w-100">
                            <thead class="bg-primary-600">
                                <tr>
                                    <th>Fecha y hora</th>
                                    <th class="text-center">Mesa</th>
                                    <th class="text-center">Cant.</th>
                                    <th>Producto</th>
                                    <th class="text-right">P. Unit.</th>
                                    <th class="text-right">Total</th>
                                    <th>Mozo</th>
                                    <th>Eliminó</th>
                                    <th>Razón</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        var EL = { filas: [], tabla: null, filtro: null };
        var EL_MESES = { january: '01', february: '02', march: '03', april: '04', may: '05', june: '06', july: '07',
            august: '08', september: '09', october: '10', november: '11', december: '12' };

        $(function() {
            $("#menu_pedidos").addClass("active open");
            $("#submenu_eliminados").addClass("active");
            $('#fch, #fch_fin').datepicker({ todayHighlight: true, orientation: "bottom left", templates: controls, format: 'dd-mm-yyyy' });

            $('.el-rangos .btn').on('click', function() {
                var hoy = new Date(), desde = new Date(), hasta = new Date(), r = $(this).data('rango');
                if (r === 'ayer') { desde.setDate(hoy.getDate() - 1); hasta.setDate(hoy.getDate() - 1); }
                if (r === 7) { desde.setDate(hoy.getDate() - 6); }
                if (r === 'mes') { desde = new Date(hoy.getFullYear(), hoy.getMonth(), 1); }
                $('#fch').datepicker('update', elFecha(desde));
                $('#fch_fin').datepicker('update', elFecha(hasta));
                $('.el-rangos .btn').removeClass('btn-primary').addClass('btn-outline-primary');
                $(this).removeClass('btn-outline-primary').addClass('btn-primary');
                elCargar();
            });
            $('#fch, #fch_fin').on('changeDate', function() {
                $('.el-rangos .btn').removeClass('btn-primary').addClass('btn-outline-primary');
            });

            EL.tabla = $('#tablaElim').DataTable({
                data: [],
                columns: [
                    { data: 'fecha_txt' },
                    { data: 'id_mesa', className: 'text-center fw-700' },
                    { data: 'cant', className: 'text-center fw-700' },
                    { data: 'des_pro' },
                    { data: 'pre_pro', className: 'text-right' },
                    { data: 'pre_tot', className: 'text-right fw-700' },
                    { data: 'mozo' },
                    { data: 'user_elim', render: function(d, t, r) {
                        return t === 'display' && r.propio ? elEsc(d) + ' <span class="badge badge-warning" title="Lo eliminó el mismo mozo">mismo mozo</span>' : elEsc(d);
                    } },
                    { data: 'razon' }
                ],
                columnDefs: [{ targets: [0, 3, 6, 8], render: function(d, t) { return t === 'display' ? elEsc(d) : d; } }],
                dom: dom_buttons_table,
                buttons: [
                    { extend: 'pdfHtml5', text: 'PDF', className: 'btn-outline-danger btn-sm mr-1', title: 'Pedidos eliminados' },
                    { extend: 'excelHtml5', text: 'Excel', className: 'btn-outline-success btn-sm mr-1', title: 'Pedidos eliminados' }
                ],
                lengthMenu: [[50, 100, -1], [50, 100, "Todos"]],
                language: espanol,
                ordering: false
            });

            $('.el-rangos .btn[data-rango="hoy"]').removeClass('btn-outline-primary').addClass('btn-primary');
            elCargar();
        });

        /* ---------- utilidades ---------- */
        function elEsc(s) { return $('<div>').text(s == null ? '' : String(s).trim()).html().replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
        function elFecha(d) { return ('0' + d.getDate()).slice(-2) + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + d.getFullYear(); }
        function elSoles(n) { return 'S/ ' + n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); }

        // "6 December 2026 - 19:41pm" -> "06/12/2026 19:41"
        function elFechaTxt(txt) {
            var m = /(\d{1,2}) (\w+) (\d{4}) - (\d{1,2}):(\d{2})/.exec(txt || '');
            if (!m) return (txt || '').trim();
            return ('0' + m[1]).slice(-2) + '/' + (EL_MESES[m[2].toLowerCase()] || m[2]) + '/' + m[3] + ' ' + ('0' + m[4]).slice(-2) + ':' + m[5];
        }

        /* ---------- carga ---------- */
        function elCargar() {
            var url = "{{ url('tabla-eliminados') }}?fch=" + encodeURIComponent($('#fch').val()) +
                '&fch_fin=' + encodeURIComponent($('#fch_fin').val()) + '&draw=1&start=0&length=-1';
            $.getJSON(url).done(function(r) {
                EL.filas = (r.data || []).map(function(x) {
                    var mozo = (x.mozo || '').trim(), user = (x.user_elim || '').trim();
                    return {
                        fecha_txt: elFechaTxt(x.fch_elim),
                        id_mesa: x.id_mesa,
                        cant: +x.cant || 0,
                        des_pro: (x.des_pro || '').trim(),
                        pre_pro: x.pre_pro,
                        pre_tot: x.pre_tot,
                        total: parseFloat(x.pre_tot) || 0,
                        mozo: mozo,
                        user_elim: user,
                        razon: (x.razon || '').trim(),
                        propio: mozo !== '' && mozo.toUpperCase() === user.toUpperCase()
                    };
                }).reverse(); // lo más reciente primero
                EL.filtro = null;
                elPintar();
            }).fail(function() {
                maquinge.notificaciones('No se pudo cargar la información.', 'Eliminados', 'error');
            });
        }

        /* ---------- pintar ---------- */
        function elPintar() {
            var f = EL.filas, monto = 0, cant = 0, mesas = {}, propios = 0;
            f.forEach(function(x) { monto += x.total; cant += x.cant; mesas[x.id_mesa] = 1; if (x.propio) propios++; });
            $('#kpi_monto').text(elSoles(monto));
            $('#kpi_cant').text(cant);
            $('#kpi_reg').text(f.length);
            $('#kpi_mesas').text(Object.keys(mesas).length);
            $('#kpi_propios').text(propios);

            elRanking('#rk_mozo', 'mozo');
            elRanking('#rk_user', 'user_elim');
            elRanking('#rk_prod', 'des_pro', 8);
            elRanking('#rk_razon', 'razon', 8, true);
            elAplicarFiltro();
        }

        // agrupa por un campo y muestra barras (monto y cantidad); clic = filtra el detalle
        function elRanking(sel, campo, max, mayus) {
            var g = {};
            EL.filas.forEach(function(x) {
                var k = x[campo] || '(sin dato)';
                if (mayus) k = k.toUpperCase().replace(/[.\s]+$/, '');
                if (!g[k]) g[k] = { nombre: k, total: 0, veces: 0, cant: 0 };
                g[k].total += x.total; g[k].veces++; g[k].cant += x.cant;
            });
            var lista = Object.keys(g).map(function(k) { return g[k]; })
                .sort(function(a, b) { return b.total - a.total || b.veces - a.veces; })
                .slice(0, max || 10);
            var tope = lista.length ? lista[0].total || 1 : 1, html = '';
            lista.forEach(function(r) {
                html += '<div class="el-rank" data-campo="' + campo + '" data-valor="' + elEsc(r.nombre) + '">' +
                    '<div class="d-flex"><span class="text-truncate mr-2" title="' + elEsc(r.nombre) + '">' + elEsc(r.nombre) + '</span>' +
                    '<span class="ml-auto val">' + elSoles(r.total) + '</span></div>' +
                    '<div class="d-flex align-items-center"><div class="barra flex-1 mr-2"><div style="width:' + Math.max(3, r.total / tope * 100) + '%"></div></div>' +
                    '<small class="text-muted">' + r.cant + ' prod. · ' + r.veces + ' vez' + (r.veces > 1 ? 'es' : '') + '</small></div>' +
                    '</div>';
            });
            $(sel).html(html || '<div class="el-vacio">Sin eliminaciones</div>');
        }

        $(document).on('click', '.el-rank', function() {
            var campo = $(this).data('campo'), valor = String($(this).data('valor'));
            EL.filtro = (EL.filtro && EL.filtro.campo === campo && EL.filtro.valor === valor) ? null : { campo: campo, valor: valor };
            elAplicarFiltro();
        });

        function elAplicarFiltro() {
            var fl = EL.filtro;
            var filas = !fl ? EL.filas : EL.filas.filter(function(x) {
                var v = x[fl.campo] || '(sin dato)';
                if (fl.campo === 'razon') v = v.toUpperCase().replace(/[.\s]+$/, '');
                return v === fl.valor;
            });
            $('.el-rank').removeClass('activo');
            if (fl) {
                $('.el-rank').filter(function() { return $(this).data('campo') === fl.campo && String($(this).data('valor')) === fl.valor; }).addClass('activo');
                $('#el_filtro').html('<span class="badge badge-primary">' + elEsc(fl.valor) +
                    ' <a href="javascript:void(0)" class="text-white ml-1" onclick="EL.filtro=null;elAplicarFiltro();">&times;</a></span>');
            } else {
                $('#el_filtro').html('');
            }
            EL.tabla.clear().rows.add(filas).draw();
        }
    </script>
@endpush
