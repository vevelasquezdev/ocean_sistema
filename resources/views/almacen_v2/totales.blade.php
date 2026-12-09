@extends('layouts.app')
@section('titulo')
    Almacen V2 - Totales
@endsection

@section('contenido')
    <div class="row">
        <div class="col-md-12 col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2>Almacen V2 - Totales por ubicación</h2>
                </div>
                <div class="panel-container show">
                    <div class="panel-content">
                        <div class="form-row align-items-end mb-3">
                            <div class="col-auto">
                                <label class="form-label" for="area">Área:</label>
                                <select id="area" class="form-control form-control-sm" onchange="cambiar_area();">
                                    <option value="BARRA">BARRA</option>
                                    <option value="COCINA">COCINA</option>
                                </select>
                            </div>
                            <div class="col-auto">
                                <label class="form-label" for="fch">Al cierre del día:</label>
                                <input style="width: 110px" type="text" id="fch" class="form-control form-control-sm" value="{{ date('d-m-Y', strtotime($hoy)) }}" />
                            </div>
                            <div class="col-auto">
                                <button onclick="actualizar();" type="button" class="btn btn-info btn-sm">Actualizar</button>
                            </div>
                            <div class="col-auto">
                                <span class="leyenda-v2"><span class="muestra" style="background:#fde2e2"></span>Stock negativo en alguna ubicación</span>
                                <span class="leyenda-v2"><span class="muestra" style="background:#fff3c4"></span>En el mínimo o por debajo</span>
                                <span class="leyenda-v2"><span class="muestra" style="background:#fff"></span>Normal o sin mínimo</span>
                            </div>
                            <div class="col">
                                <small class="text-muted">El número <b><u>subrayado</u></b> indica en qué ubicación está el problema.</small>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="tablaTotales" class="table table-bordered table-hover table-striped w-100">
                                <thead class="bg-primary-600">
                                    <tr>
                                        <th>CodProd</th>
                                        <th>Producto</th>
                                        <th>Principal</th>
                                        <th class="col-u1">Barra 1</th>
                                        <th class="col-u2">Barra 2</th>
                                        <th class="col-u3">Barra 3</th>
                                        <th class="col-u4">Barra 4</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('almacen_v2.partials.comun')
    <script>
        $(function() {
            $("#menu_almv2").addClass("active open");
            $("#submenu_almv2_totales").addClass("active");
            $('#fch').datepicker({ todayHighlight: true, orientation: "bottom left", templates: controls, format: 'dd-mm-yyyy' });

            $('#tablaTotales').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                ajax: { url: URL_V2 + "/totales/tabla", data: function(d) { d.area = $('#area').val(); d.fch = $('#fch').val(); } },
                columns: [
                    { data: 'producto_id', className: 'text-center' },
                    { data: 'nombre' },
                    { data: 'principal', className: 'text-center', searchable: false },
                    { data: 'ubic_1', className: 'text-center', searchable: false },
                    { data: 'ubic_2', className: 'text-center', searchable: false },
                    { data: 'ubic_3', className: 'text-center', searchable: false },
                    { data: 'ubic_4', className: 'text-center', searchable: false },
                    { data: 'total', className: 'text-center font-weight-bold', searchable: false },
                ],
                // pinta la fila y subraya las ubicaciones que causan la alerta
                createdRow: function(row, data) {
                    var a = data.alerta || {};
                    if (!a.tipo) return;
                    $(row).addClass('fila-' + a.tipo);
                    var api = this.api();
                    var COLS = { principal: 2, ubic_1: 3, ubic_2: 4, ubic_3: 5, ubic_4: 6 };
                    (a.celdas || []).forEach(function(col) {
                        var vis = api.column(COLS[col]).index('visible');
                        if (vis !== null) $('td', row).eq(vis).addClass('celda-alerta');
                    });
                },
                dom: dom_buttons_table,
                buttons: [{
                    extend: 'pdfHtml5', text: 'PDF', className: 'btn-outline-danger btn-sm mr-1',
                    title: function() { return 'Totales ' + $('#area').val() + ' ' + $('#fch').val(); },
                    exportOptions: { columns: ':visible' }
                }, {
                    extend: 'excelHtml5', text: 'Excel', className: 'btn-outline-success btn-sm mr-1',
                    title: function() { return 'Totales ' + $('#area').val() + ' ' + $('#fch').val(); },
                    exportOptions: { columns: ':visible' }
                }],
                lengthMenu: [[100, 200, -1], [100, 200, "All"]],
                language: espanol,
                ordering: false,
            });
        });

        // En COCINA solo hay Cocina 1 y Cocina 2
        function cambiar_area() {
            var t = $('#tablaTotales').DataTable();
            var cocina = $('#area').val() == 'COCINA';
            $(t.column(3).header()).text(cocina ? 'Cocina 1' : 'Barra 1');
            $(t.column(4).header()).text(cocina ? 'Cocina 2' : 'Barra 2');
            t.column(5).visible(!cocina);
            t.column(6).visible(!cocina);
            actualizar();
        }

        function actualizar() {
            $('#tablaTotales').DataTable().ajax.reload();
        }
    </script>
@endpush
