{{--
    Pantalla de preparación (tarjetas por mesa) para los roles BAR y COCINA.
    Solo frontend: usa las mismas rutas de siempre (get_barra_1, get_cocina_1, barra/{id}/edit, ...).
    Uso: @include('pedidos.partials.kds', ['modo' => 'barra' | 'cocina'])
--}}
@php
    if ($modo === 'barra') {
        $kdsTitulo = 'Barra';
        $kdsIcono = 'fa-beer';
        $kdsMenu = 'submenu_barra';
        $kdsAccion = url('barra');
        $kdsEstaciones = [];
        foreach ([0 => 'Todas', 1 => 'Barra 1', 2 => 'Barra 2', 3 => 'Barra 3', 4 => 'Barra 4'] as $n => $nombre) {
            $kdsEstaciones[] = [
                'id' => 'b' . $n,
                'nombre' => $nombre,
                'pend' => [url('get_barra_1') . '?barra=' . $n],
                'listos' => [url('get_barra_1_2') . '?barra=' . $n],
                'resumen' => [url('agrupar_barra_1') . '?barra=' . $n],
            ];
        }
    } else {
        $kdsTitulo = 'Cocina';
        $kdsIcono = 'fa-utensils';
        $kdsMenu = 'submenu_cocina';
        $kdsAccion = url('cocina');
        $kdsEstaciones = [];
        foreach ([1, 2] as $n) {
            $kdsEstaciones[] = [
                'id' => 'c' . $n,
                'nombre' => 'Cocina ' . $n,
                'pend' => [url('get_cocina_' . $n)],
                'listos' => [url('get_cocina_' . $n . '_2')],
                'resumen' => [url('agrupar_cocina_' . $n)],
            ];
        }
        // Días tranquilos: una sola cocina atiende los pedidos de las dos.
        $kdsEstaciones[] = [
            'id' => 'c12',
            'nombre' => 'Ambas cocinas',
            'juntas' => true,
            'pend' => [url('get_cocina_1'), url('get_cocina_2')],
            'listos' => [url('get_cocina_1_2'), url('get_cocina_2_2')],
            'resumen' => [url('agrupar_cocina_1'), url('agrupar_cocina_2')],
        ];
    }
@endphp

@section('style_view')
    <style>
        .kds-kpi { border-radius: 6px; padding: .6rem 1rem; background: #fff; border: 1px solid #e9e9e9; min-width: 130px; }
        .kds-kpi .num { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }
        .kds-kpi small { color: #888; text-transform: uppercase; letter-spacing: .03em; }
        .kds-estaciones .btn { min-width: 90px; font-weight: 600; }

        .kds-card { border: 1px solid #e3e3e3; border-top: 5px solid #1dc9b7; border-radius: 6px; transition: box-shadow .2s; }
        .kds-card.kds-warn { border-top-color: #ffc241; }
        .kds-card.kds-late { border-top-color: #fd3995; }
        .kds-card.kds-late .card-header { background: #fff0f6; }
        .kds-card.kds-nuevo { animation: kdsPulso 1.2s ease-in-out 3; }
        @keyframes kdsPulso { 50% { box-shadow: 0 0 0 6px rgba(136, 106, 181, .35); } }

        .kds-mesa { font-size: 1.35rem; font-weight: 700; }
        .kds-tiempo { font-weight: 700; padding: .15rem .55rem; border-radius: 1rem; background: #e8faf8; color: #138a7e; white-space: nowrap; }
        .kds-warn .kds-tiempo { background: #fff6df; color: #a07400; }
        .kds-late .kds-tiempo { background: #fd3995; color: #fff; }

        .kds-item { padding: .6rem .75rem; }
        .kds-item + .kds-item { border-top: 1px dashed #e3e3e3; }
        .kds-cant { font-size: 1.5rem; font-weight: 800; min-width: 44px; text-align: center; color: #333; }
        .kds-prod { font-size: 1.05rem; font-weight: 600; line-height: 1.2; }
        .kds-coment { display: inline-block; margin-top: .25rem; padding: .1rem .45rem; border-radius: 4px; background: #fff6df; color: #7a5a00; font-weight: 600; }
        .kds-btn-listo { min-width: 84px; font-weight: 700; }
        .kds-vacio { padding: 3rem 1rem; text-align: center; color: #999; }
        .kds-vacio i { font-size: 3rem; display: block; margin-bottom: .5rem; color: #1dc9b7; }
        #kds_listos tr.kds-anulada > td { background: #fde2e2 !important; color: #a1001c; }
        #kds_listos tr.kds-anulada > td:nth-child(3) { text-decoration: line-through; }
        .kds-resumen-cant { font-size: 1.3rem; font-weight: 800; min-width: 50px; display: inline-block; }
    </style>
@endsection

@section('contenido')
    <div id="panel-kds">
        {{-- Encabezado --}}
        <div class="d-flex flex-wrap align-items-center mb-3">
            <h1 class="subheader-title mb-0 mr-3">
                <i class="fal {{ $kdsIcono }} mr-1"></i> {{ $kdsTitulo }}
                <small class="d-inline text-muted fs-sm" id="kds_actualizado"></small>
            </h1>

            @if (count($kdsEstaciones) > 1)
                <div class="btn-group kds-estaciones mr-auto my-1" role="group">
                    @foreach ($kdsEstaciones as $e)
                        <button type="button" class="btn btn-outline-primary" data-estacion="{{ $e['id'] }}"
                            @if (!empty($e['juntas'])) title="Para días tranquilos: una sola cocina atiende ambas" @endif>
                            @if (!empty($e['juntas']))<i class="fal fa-utensils mr-1"></i>@endif{{ $e['nombre'] }}
                        </button>
                    @endforeach
                </div>
            @else
                <div class="mr-auto"></div>
            @endif

            <div class="d-flex align-items-center my-1">
                <span id="kds_aviso_fecha" class="badge badge-warning mr-2 d-none">Viendo otra fecha</span>
                <input type="text" id="fchselect" class="form-control form-control-sm mr-2" style="width: 105px" title="Fecha"
                    value="{{ date('d-m-Y') }}" />
                <button type="button" class="btn btn-sm btn-outline-secondary mr-1" id="kds_sonido" title="Sonido de nuevas comandas"></button>
                <button type="button" class="btn btn-sm btn-outline-secondary mr-1" onclick="kdsPantallaCompleta();" title="Pantalla completa">
                    <i class="fal fa-expand"></i>
                </button>
                <button type="button" class="btn btn-sm btn-primary" onclick="kdsCargar();" title="Actualizar">
                    <i class="fal fa-sync"></i>
                </button>
            </div>
        </div>

        <div id="kds_aviso_juntas" class="alert alert-info py-2 d-none">
            <i class="fal fa-utensils mr-1"></i> Estás viendo <b>las dos cocinas juntas</b>. Cada producto indica de qué cocina es.
            Para volver a separarlas, elige <b>Cocina 1</b> o <b>Cocina 2</b>.
        </div>

        {{-- Indicadores --}}
        <div class="d-flex flex-wrap mb-3">
            <div class="kds-kpi mr-2 mb-2"><div class="num color-warning-700" id="kpi_items">0</div><small>Por preparar</small></div>
            <div class="kds-kpi mr-2 mb-2"><div class="num" id="kpi_mesas">0</div><small>Mesas esperando</small></div>
            <div class="kds-kpi mr-2 mb-2"><div class="num" id="kpi_espera">-</div><small>Espera más larga</small></div>
            <div class="kds-kpi mb-2"><div class="num color-success-700" id="kpi_listos">0</div><small>Listos del día</small></div>
        </div>

        {{-- Pestañas --}}
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-toggle="tab" href="#kds_tab_pend" role="tab">
                    <i class="fal fa-fire mr-1"></i> Por preparar <span class="badge badge-warning ml-1" id="tab_n_pend">0</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-toggle="tab" href="#kds_tab_listos" role="tab">
                    <i class="fal fa-check-circle mr-1"></i> Listos <span class="badge badge-success ml-1" id="tab_n_listos">0</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-toggle="tab" href="#kds_tab_resumen" role="tab">
                    <i class="fal fa-list-ul mr-1"></i> Resumen por producto
                </a>
            </li>
        </ul>

        <div class="tab-content pt-3">
            <div class="tab-pane fade show active" id="kds_tab_pend" role="tabpanel">
                <div class="row" id="kds_tarjetas">
                    <div class="col-12 kds-vacio"><i class="fal fa-spinner fa-spin"></i> Cargando...</div>
                </div>
            </div>

            <div class="tab-pane fade" id="kds_tab_listos" role="tabpanel">
                <div class="panel">
                    <div class="panel-container show">
                        <div class="panel-content">
                            <input type="text" id="kds_buscar_listos" class="form-control form-control-sm mb-2" style="max-width: 260px"
                                placeholder="Buscar mesa, producto o mozo...">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover m-0">
                                    <thead class="bg-primary-600">
                                        <tr>
                                            <th class="text-center">Mesa</th>
                                            <th class="text-center">Cant.</th>
                                            <th>Producto</th>
                                            <th>Mozo</th>
                                            <th class="text-center">Pedido</th>
                                            <th class="text-center">Salida</th>
                                        </tr>
                                    </thead>
                                    <tbody id="kds_listos"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="kds_tab_resumen" role="tabpanel">
                <div class="panel">
                    <div class="panel-container show">
                        <div class="panel-content">
                            <p class="text-muted mb-2">Total de cada producto que falta preparar (sirve para preparar en lote).</p>
                            <ul class="list-group" id="kds_resumen"></ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        var KDS = {
            modo: @json($modo),
            accion: @json($kdsAccion),
            estaciones: @json($kdsEstaciones),
            estacion: null,
            pendientes: [],
            conocidos: null,      // ids ya vistos, para resaltar lo nuevo
            ocupado: false,
            sonido: localStorage.getItem('kds_sonido') !== '0'
        };

        $(function() {
            $("#menu_pedidos").addClass("active open");
            $("#" + @json($kdsMenu)).addClass("active");

            $('#fchselect').datepicker({ todayHighlight: true, orientation: "bottom left", templates: controls, format: 'dd-mm-yyyy' })
                .on('changeDate', function() { KDS.conocidos = null; kdsCargar(); });

            // estación recordada en este equipo. "Ambas cocinas" vale solo para la jornada en que se eligió:
            // al día siguiente vuelve a la cocina separada que se usaba antes.
            var guardada = localStorage.getItem('kds_estacion_' + KDS.modo);
            if (localStorage.getItem('kds_juntas_' + KDS.modo) === kdsJornada()) {
                guardada = 'c12';
            }
            KDS.estacion = KDS.estaciones.filter(function(e) { return e.id === guardada; })[0] || KDS.estaciones[0];
            $('.kds-estaciones .btn').on('click', function() {
                var id = $(this).data('estacion');
                KDS.estacion = KDS.estaciones.filter(function(e) { return e.id === id; })[0];
                if (KDS.estacion.juntas) {
                    localStorage.setItem('kds_juntas_' + KDS.modo, kdsJornada());
                } else {
                    localStorage.removeItem('kds_juntas_' + KDS.modo);
                    localStorage.setItem('kds_estacion_' + KDS.modo, id);
                }
                KDS.conocidos = null;
                kdsCargar();
            });

            $('#kds_sonido').on('click', function() {
                KDS.sonido = !KDS.sonido;
                localStorage.setItem('kds_sonido', KDS.sonido ? '1' : '0');
                kdsPintarSonido();
            });
            kdsPintarSonido();

            $('#kds_buscar_listos').on('keyup', function() {
                var q = $(this).val().toLowerCase();
                $('#kds_listos tr').each(function() { $(this).toggle($(this).text().toLowerCase().indexOf(q) > -1); });
            });

            kdsCargar();

            // aviso inmediato de nuevas comandas + respaldo cada 30 s
            var comandasStream = new EventSource("{{ url('comandas-stream') }}");
            comandasStream.addEventListener('comanda', function() { kdsCargar(); });
            comandasStream.addEventListener('anulado', function() { kdsCargar(); }); // anulación: al instante
            comandasStream.onerror = function() {
                console.warn('La conexión de comandas se perdió; el navegador intentará reconectarla.');
            };
            setInterval(function() { if (!document.hidden) kdsCargar(); }, 30000);
            setInterval(kdsPintarPendientes, 30000); // refresca los minutos de espera
        });

        /* ---------- utilidades ---------- */
        function kdsEsc(s) { return $('<div>').text(s == null ? '' : String(s).trim()).html(); }

        function kdsUrl(base) {
            return base + (base.indexOf('?') > -1 ? '&' : '?') + 'fch=' + encodeURIComponent($('#fchselect').val()) +
                '&draw=1&start=0&length=-1';
        }

        function kdsHoy() {
            var d = new Date();
            return ('0' + d.getDate()).slice(-2) + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + d.getFullYear();
        }

        // "10:32pm", "10:32 pm" o "22:32pm" -> minutos de espera (solo si se ve el día de hoy)
        function kdsMinutos(txt) {
            if ($('#fchselect').val() !== kdsHoy()) return null;
            var m = /(\d{1,2}):(\d{2})\s*([ap]m)?/i.exec(txt || '');
            if (!m) return null;
            var h = +m[1], mi = +m[2], ap = (m[3] || '').toLowerCase();
            if (h <= 12 && ap === 'pm' && h < 12) h += 12;
            if (h <= 12 && ap === 'am' && h === 12) h = 0;
            var ahora = new Date(), d = ahora.getHours() * 60 + ahora.getMinutes() - (h * 60 + mi);
            return d < 0 ? d + 1440 : d;
        }

        // jornada del local: empieza a las 05:00 (lo de la madrugada cuenta como el día anterior)
        function kdsJornada() {
            var d = new Date(Date.now() - 5 * 3600 * 1000);
            return d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate();
        }

        // pide una o varias rutas (p. ej. Cocina 1 + Cocina 2) y devuelve todas las filas juntas
        function kdsTraer(urls) {
            return $.when.apply($, urls.map(function(u) { return $.getJSON(kdsUrl(u)); })).then(function() {
                var res = urls.length === 1 ? [arguments[0]] : Array.prototype.slice.call(arguments).map(function(a) { return a[0]; });
                var filas = [];
                res.forEach(function(r) { filas = filas.concat((r && r.data) || []); });
                return filas;
            });
        }

        function kdsOrigen(r) {
            if (!KDS.estacion.juntas || !r.cocina) return '';
            return ' <span class="badge ' + (r.cocina === 'COCINA_2' ? 'badge-info' : 'badge-primary') + ' align-middle">' +
                kdsEsc(r.cocina.replace('COCINA_', 'Cocina ')) + '</span>';
        }

        function kdsNivel(min) { return min === null ? '' : (min >= 15 ? 'kds-late' : (min >= 10 ? 'kds-warn' : '')); }

        function kdsPintarSonido() {
            $('#kds_sonido').html('<i class="fal ' + (KDS.sonido ? 'fa-volume-up' : 'fa-volume-mute') + '"></i>');
        }

        function kdsPantallaCompleta() {
            if (!document.fullscreenElement) { document.documentElement.requestFullscreen && document.documentElement.requestFullscreen(); }
            else { document.exitFullscreen && document.exitFullscreen(); }
        }

        /* ---------- carga ---------- */
        function kdsCargar() {
            var e = KDS.estacion;
            $('.kds-estaciones .btn').removeClass('btn-primary').addClass('btn-outline-primary');
            $('.kds-estaciones .btn[data-estacion="' + e.id + '"]').removeClass('btn-outline-primary').addClass('btn-primary');
            $('#kds_aviso_fecha').toggleClass('d-none', $('#fchselect').val() === kdsHoy());
            $('#kds_aviso_juntas').toggleClass('d-none', !e.juntas);

            $.when(kdsTraer(e.pend), kdsTraer(e.listos), kdsTraer(e.resumen))
                .done(function(pend, listos, resumen) {
                    if (e !== KDS.estacion) return; // cambiaron de estación mientras cargaba
                    // con varias cocinas: pendientes del más antiguo al más nuevo, listos al revés
                    pend.sort(function(a, b) { return a.id_detalle - b.id_detalle; });
                    listos.sort(function(a, b) { return b.id_detalle - a.id_detalle; });

                    // ¿llegó algo nuevo?
                    var nuevos = {};
                    if (KDS.conocidos) {
                        pend.forEach(function(r) { if (!KDS.conocidos[r.id_detalle]) nuevos[r.id_mesa] = true; });
                        if (Object.keys(nuevos).length && KDS.sonido) {
                            initApp.playSound(asset + 'smartadmin/dist/media/sound', 'bigbox');
                        }
                    }
                    KDS.conocidos = {};
                    pend.forEach(function(r) { KDS.conocidos[r.id_detalle] = true; });

                    KDS.pendientes = pend;
                    kdsPintarPendientes(nuevos);
                    kdsPintarListos(listos);
                    kdsPintarResumen(resumen);
                    $('#kds_actualizado').text('· ' + new Date().toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit' }));
                })
                .fail(function() {
                    maquinge.notificaciones('No se pudo actualizar. Revisa la conexión.', KDS.estacion.nombre, 'error');
                });
        }

        /* ---------- pintar ---------- */
        function kdsPintarPendientes(nuevos) {
            nuevos = nuevos || {};
            var mesas = {}, orden = [];
            KDS.pendientes.forEach(function(r) {
                if (!mesas[r.id_mesa]) { mesas[r.id_mesa] = { mesa: r.id_mesa, mozo: r.usuario, items: [] }; orden.push(r.id_mesa); }
                mesas[r.id_mesa].items.push(r);
            });

            var maxEspera = null, html = '';
            orden.forEach(function(k) {
                var m = mesas[k], espera = null, filas = '';
                m.items.forEach(function(it) {
                    var min = kdsMinutos(it.fechahora_detalle);
                    if (min !== null && (espera === null || min > espera)) espera = min;
                    var com = (it.comentario || '').trim();
                    filas += '<div class="kds-item d-flex align-items-center">' +
                        '<span class="kds-cant">' + kdsEsc(it.cant) + '</span>' +
                        '<div class="flex-1 px-2">' +
                            '<div class="kds-prod">' + kdsEsc(it.des_pro) + kdsOrigen(it) + '</div>' +
                            (com && com !== '-' ? '<span class="kds-coment"><i class="fal fa-comment-alt mr-1"></i>' + kdsEsc(com) + '</span><br>' : '') +
                            '<small class="text-muted">' + kdsEsc(it.fechahora_detalle) + (min !== null ? ' &middot; ' + min + ' min' : '') + '</small>' +
                        '</div>' +
                        '<button type="button" class="btn btn-success kds-btn-listo" onclick="kdsListo([' + (+it.id_detalle) + '], this)">' +
                            '<i class="fal fa-check mr-1"></i>Listo</button>' +
                        '</div>';
                });
                if (espera !== null && (maxEspera === null || espera > maxEspera)) maxEspera = espera;
                var ids = m.items.map(function(it) { return +it.id_detalle; });

                html += '<div class="col-sm-6 col-lg-4 col-xl-3 mb-3">' +
                    '<div class="card kds-card h-100 ' + kdsNivel(espera) + (nuevos[m.mesa] ? ' kds-nuevo' : '') + '">' +
                        '<div class="card-header d-flex align-items-center py-2 px-3">' +
                            '<span class="kds-mesa">Mesa ' + kdsEsc(m.mesa) + '</span>' +
                            (espera !== null ? '<span class="ml-auto kds-tiempo"><i class="fal fa-clock mr-1"></i>' + espera + ' min</span>' : '') +
                        '</div>' +
                        '<div class="px-3 pt-2 fs-sm text-muted"><i class="fal fa-user mr-1"></i>' + kdsEsc(m.mozo) + '</div>' +
                        '<div class="card-body p-0">' + filas + '</div>' +
                        (ids.length > 1 ?
                            '<div class="card-footer p-2"><button type="button" class="btn btn-outline-success btn-block fw-700" ' +
                            'onclick="kdsListo([' + ids.join(',') + '], this)">' +
                            '<i class="fal fa-check-circle mr-1"></i>Toda la mesa lista (' + ids.length + ')</button></div>' : '') +
                    '</div></div>';
            });

            if (!orden.length) {
                html = '<div class="col-12 kds-vacio"><i class="fal fa-check-circle"></i>No hay pedidos por preparar.</div>';
            }
            $('#kds_tarjetas').html(html);

            var totalItems = KDS.pendientes.length;
            $('#kpi_items, #tab_n_pend').text(totalItems);
            $('#kpi_mesas').text(orden.length);
            $('#kpi_espera').text(maxEspera === null ? '-' : maxEspera + ' min')
                .toggleClass('color-danger-700', maxEspera !== null && maxEspera >= 15);
        }

        function kdsPintarListos(rows) {
            var html = '';
            var nListos = 0;
            rows.forEach(function(r) {
                if (!r.anulado) nListos++;
                html += '<tr' + (r.anulado ? ' class="kds-anulada" title="Anulado: no se entrega ni se cobra"' : '') + '>' +
                    '<td class="text-center fw-700">' + kdsEsc(r.id_mesa) + '</td>' +
                    '<td class="text-center fw-700">' + kdsEsc(r.cant) + '</td>' +
                    '<td>' + kdsEsc(r.des_pro) + kdsOrigen(r) + (r.comentario && r.comentario.trim() && r.comentario.trim() !== '-' ?
                        '<br><small class="text-muted"><i>' + kdsEsc(r.comentario) + '</i></small>' : '') + '</td>' +
                    '<td>' + kdsEsc(r.usuario) + '</td>' +
                    '<td class="text-center">' + kdsEsc(r.fechahora_detalle) + '</td>' +
                    '<td class="text-center">' + (r.anulado
                        ? '<span class="badge badge-danger">ANULADO</span>'
                        : '<span class="badge badge-success">' + kdsEsc(r.tiempo_preparacion) + '</span>') + '</td>' +
                    '</tr>';
            });
            $('#kds_listos').html(html || '<tr><td colspan="6" class="text-center text-muted p-3">Aún no hay pedidos listos.</td></tr>');
            $('#kpi_listos, #tab_n_listos').text(nListos); // los anulados no cuentan como listos
            $('#kds_buscar_listos').trigger('keyup');
        }

        function kdsPintarResumen(filas) {
            // suma el mismo producto aunque venga de dos cocinas
            var g = {}, rows = [];
            filas.forEach(function(r) {
                var k = (r.des_pro || '').trim();
                if (!g[k]) { g[k] = { des_pro: k, cant: 0 }; rows.push(g[k]); }
                g[k].cant += +r.cant || 0;
            });
            rows.sort(function(a, b) { return b.cant - a.cant; });
            var html = '';
            rows.forEach(function(r) {
                html += '<li class="list-group-item d-flex align-items-center">' +
                    '<span class="kds-resumen-cant">' + kdsEsc(r.cant) + '</span>' +
                    '<span class="fs-md">' + kdsEsc(r.des_pro) + '</span></li>';
            });
            $('#kds_resumen').html(html || '<li class="list-group-item text-muted text-center">Nada pendiente.</li>');
        }

        /* ---------- marcar LISTO (misma ruta de siempre: {barra|cocina}/{id}/edit) ---------- */
        function kdsListo(ids, boton) {
            if (KDS.ocupado) return;
            var it = KDS.pendientes.filter(function(r) { return +r.id_detalle === ids[0]; })[0] || {};
            var texto = ids.length === 1
                ? '<b>' + kdsEsc(it.cant) + ' × ' + kdsEsc(it.des_pro) + '</b><br>Mesa ' + kdsEsc(it.id_mesa)
                : 'Se marcarán <b>' + ids.length + ' productos</b> de la <b>Mesa ' + kdsEsc(it.id_mesa) + '</b>.';

            Swal.fire({
                title: '¿Marcar como LISTO?',
                html: texto + '<br><small class="text-muted">Esta acción no se puede deshacer.</small>',
                type: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, listo',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.value) return;
                KDS.ocupado = true;
                var $b = $(boton).prop('disabled', true).html('<i class="fal fa-spinner fa-spin"></i>');
                var avisos = [];

                // uno por uno, en orden; si uno falla se detiene
                (function siguiente(i) {
                    if (i >= ids.length) { return fin(); }
                    $.ajax({ url: KDS.accion + '/' + ids[i] + '/edit', type: 'GET' })
                        .done(function(data) {
                            if (data && data.aviso_stock) avisos.push(data.aviso_stock);
                            siguiente(i + 1);
                        })
                        .fail(function(error) {
                            var msg = (error.responseJSON && error.responseJSON.msg) || 'No se pudo marcar como listo.';
                            maquinge.notificaciones(msg, 'Sistema', 'error');
                            fin();
                        });
                })(0);

                function fin() {
                    avisos.forEach(function(a) { maquinge.notificaciones(a, 'Stock', 'warning'); });
                    KDS.ocupado = false;
                    $b.prop('disabled', false);
                    kdsCargar();
                }
            });
        }
    </script>
@endpush
