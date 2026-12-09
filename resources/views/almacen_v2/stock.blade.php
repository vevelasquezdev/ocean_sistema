@extends('layouts.app')
@section('titulo')
    Almacen V2 - Stock
@endsection

@section('contenido')
    <div class="row">
        <div class="col-md-12 col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2>Almacen V2 - Inventario por ubicación</h2>
                </div>
                <div class="panel-container show">
                    <div class="panel-content">
                        <div class="form-row align-items-end mb-3">
                            <div class="col-auto">
                                <label class="form-label" for="ubicacion">Ubicación:</label>
                                <select id="ubicacion" class="form-control form-control-sm" onchange="actualizar();">
                                    @foreach ($ubicaciones as $u)
                                        <option value="{{ $u->codigo }}">{{ $u->nombre }} ({{ $u->codigo }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-auto">
                                <label class="form-label" for="fch">Día:</label>
                                <input style="width: 110px" type="text" id="fch" class="form-control form-control-sm" value="{{ date('d-m-Y', strtotime($hoy)) }}" />
                            </div>
                            <div class="col-auto">
                                <button onclick="actualizar();" type="button" class="btn btn-info btn-sm">Actualizar</button>
                            </div>
                            <div class="col-auto">
                                <span class="leyenda-v2"><span class="muestra" style="background:#fde2e2"></span>Stock negativo (revisar)</span>
                                <span class="leyenda-v2"><span class="muestra" style="background:#fff3c4"></span>En el mínimo o por debajo</span>
                                <span class="leyenda-v2"><span class="muestra" style="background:#fff"></span>Normal o sin mínimo</span>
                            </div>
                            <div class="col">
                                <small class="text-muted">
                                    Inicial = stock al empezar el día. El día cambia a las {{ $hora_corte }}:00
                                    (lo vendido de madrugada cuenta para el día anterior). El botón <b>Conteo</b> solo aparece en el día de hoy.
                                </small>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="tablaStock" class="table table-bordered table-hover table-striped w-100">
                                <thead class="bg-primary-600">
                                    <tr>
                                        <th>CodProd</th>
                                        <th>Producto</th>
                                        <th>Unidad</th>
                                        <th>Inicial</th>
                                        <th>Entradas</th>
                                        <th>Salidas</th>
                                        <th>Stock</th>
                                        <th>Mínimo</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="DlgConteo" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="dlg_form" onsubmit="return false;">
                    <div class="modal-header">
                        <h5 class="modal-title h4">.: CONTEO FÍSICO :.</h5>
                        <button onclick="close_modal();" type="button" class="close" aria-label="Close">
                            <span aria-hidden="true"><i class="fal fa-times"></i></span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="Dlg_producto_id">
                        <p class="mb-2"><b id="Dlg_producto"></b> en <b id="Dlg_ubic"></b></p>
                        <p class="mb-3">Stock en sistema: <b id="Dlg_sistema"></b></p>
                        <div class="form-row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="Dlg_real">Cantidad contada:<span class="text-danger">*</span></label>
                                <input id="Dlg_real" type="number" min="0" step="1" class="form-control">
                                <div id="error_Dlg_real" class="error_msg text-danger d-none"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="Dlg_minimo">Stock mínimo (alerta):</label>
                                <input id="Dlg_minimo" type="number" min="0" step="1" class="form-control">
                                <div id="error_Dlg_minimo" class="error_msg text-danger d-none"></div>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label" for="Dlg_motivo">Motivo:</label>
                                <input id="Dlg_motivo" type="text" maxlength="250" class="form-control text-uppercase" placeholder="CONTEO FISICO">
                            </div>
                        </div>
                        <small class="text-muted">Si hay diferencia se crea un movimiento AJUSTE visible en Entradas/Salidas.</small>
                    </div>
                    <div class="modal-footer">
                        <button onclick="close_modal();" type="button" class="btn btn-secondary">Cerrar</button>
                        <button onclick="guardar_conteo();" type="button" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('almacen_v2.partials.comun')
    <script>
        $(function() {
            $("#menu_almv2").addClass("active open");
            $("#submenu_almv2_stock").addClass("active");
            $('#fch').datepicker({ todayHighlight: true, orientation: "bottom left", templates: controls, format: 'dd-mm-yyyy' });

            $('#tablaStock').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                ajax: { url: URL_V2 + "/stock/tabla", data: function(d) { d.ubicacion = $('#ubicacion').val(); d.fch = $('#fch').val(); } },
                columns: [
                    { data: 'producto_id', className: 'text-center' },
                    { data: 'nombre' },
                    { data: 'unidad', searchable: false },
                    { data: 'inicial', className: 'text-center', searchable: false },
                    { data: 'entradas', className: 'text-center', searchable: false },
                    { data: 'salidas', className: 'text-center', searchable: false },
                    { data: 'stock_final', className: 'text-center', searchable: false },
                    { data: 'minimo', className: 'text-center', searchable: false },
                    { data: 'action', searchable: false },
                ],
                createdRow: function(row, data) {
                    if (data.alerta) $(row).addClass('fila-' + data.alerta);
                },
                dom: dom_buttons_table,
                buttons: [{
                    extend: 'pdfHtml5', text: 'PDF', className: 'btn-outline-danger btn-sm mr-1',
                    title: function() { return 'Inventario ' + $('#ubicacion').val() + ' ' + $('#fch').val(); },
                    exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6] }
                }, {
                    extend: 'excelHtml5', text: 'Excel', className: 'btn-outline-success btn-sm mr-1',
                    title: function() { return 'Inventario ' + $('#ubicacion').val() + ' ' + $('#fch').val(); },
                    exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6] }
                }],
                lengthMenu: [[100, 200, -1], [100, 200, "All"]],
                language: espanol,
                ordering: false,
            });
        });

        function actualizar() {
            $('#tablaStock').DataTable().ajax.reload();
        }

        function abrir_conteo(id, nombre, stock, minimo) {
            close_modal();
            $('#Dlg_producto_id').val(id);
            $('#Dlg_producto').text(nombre);
            $('#Dlg_ubic').text($('#ubicacion').val());
            $('#Dlg_sistema').text(stock);
            $('#Dlg_minimo').val(minimo);
            $("#DlgConteo").modal('show');
        }

        function close_modal() {
            $("#DlgConteo").modal('hide');
            $('.error_msg').addClass('d-none').text('');
            $("#dlg_form")[0].reset();
        }

        function guardar_conteo() {
            $('.error_msg').addClass('d-none').text('');
            MsgDlgLoadAjaxForm("dlg_form");
            $.ajax({
                url: URL_V2 + '/stock/contar',
                type: 'POST',
                data: {
                    "_token": CSRF,
                    ubicacion: $('#ubicacion').val(),
                    producto_id: $('#Dlg_producto_id').val(),
                    real: $('#Dlg_real').val(),
                    minimo: $('#Dlg_minimo').val(),
                    motivo: $('#Dlg_motivo').val()
                }
            }).done(function(data) {
                maquinge.notificaciones(data.msg, 'Almacen V2', 'success');
                actualizar();
                MsgDlgLoadAjaxFinish("dlg_form");
                close_modal();
            }).fail(function(xhr) {
                mostrar_errores(xhr, 'Dlg_');
                MsgDlgLoadAjaxFinish("dlg_form");
            });
        }
    </script>
@endpush
