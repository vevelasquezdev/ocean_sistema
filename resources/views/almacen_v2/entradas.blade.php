@extends('layouts.app')
@section('titulo')
    Almacen V2 - Entradas
@endsection

@section('contenido')
    <div class="row">
        <div class="col-md-12 col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2>Almacen V2 - Entradas</h2>
                </div>
                <div class="panel-container show">
                    <div class="panel-content">
                        <div class="form-row">
                            <div class="col-md-2 mb-4">
                                <button onclick="OpenModal();" type="button" class="btn btn-primary">Nueva entrada</button>
                            </div>
                            <div class="col-md-3 mb-4">
                                <div class="form-group row">
                                    <label class="col-form-label col-auto form-label">Día:</label>
                                    <div class="col-auto">
                                        <input style="width: 110px" type="text" id="fch" class="form-control form-control-sm" value="{{ date('d-m-Y', strtotime($hoy)) }}" />
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2 mb-4">
                                <button onclick="actualizar();" type="button" class="btn btn-info btn-sm">Actualizar</button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="tablaEntradas" class="table table-bordered table-hover table-striped w-100">
                                <thead class="bg-primary-600">
                                    <tr>
                                        <th>ID</th>
                                        <th>Producto</th>
                                        <th>Unidad</th>
                                        <th>Cant</th>
                                        <th>Destino (a)</th>
                                        <th>Origen (de)</th>
                                        <th>Fecha y Hora</th>
                                        <th>Usuario</th>
                                        <th>Comentario</th>
                                        <th>Estado</th>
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

    <div class="modal fade" id="DlgEntrada" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="dlg_form" onsubmit="return false;">
                    <div class="modal-header">
                        <h5 class="modal-title h4">.: ENTRADA :.</h5>
                        <button onclick="close_modal();" type="button" class="close" aria-label="Close">
                            <span aria-hidden="true"><i class="fal fa-times"></i></span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-row">
                            <div class="col-md-12 mb-3">
                                <input type="hidden" id="Dlg_producto_id">
                                <label class="form-label" for="Dlg_producto">Producto:<span class="text-danger">*</span></label>
                                <input id="Dlg_producto" type="text" class="form-control text-uppercase" autocomplete="off">
                                <div id="error_Dlg_producto_id" class="error_msg text-danger d-none"></div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="Dlg_cant">Cantidad:<span class="text-danger">*</span></label>
                                <input id="Dlg_cant" type="number" min="1" step="1" class="form-control">
                                <div id="error_Dlg_cant" class="error_msg text-danger d-none"></div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="Dlg_tipo">Origen (de):<span class="text-danger">*</span></label>
                                <select id="Dlg_tipo" class="form-control">
                                    <option value="COMPRA">COMPRA</option>
                                    <option value="DEVOLUCION">DEVOLUCION</option>
                                </select>
                                <div id="error_Dlg_tipo" class="error_msg text-danger d-none"></div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="Dlg_destino">Destino (a):</label>
                                <input id="Dlg_destino" type="text" class="form-control" readonly>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label" for="Dlg_comentario">Comentario:</label>
                                <input id="Dlg_comentario" type="text" maxlength="250" class="form-control text-uppercase" placeholder="Proveedor, factura, etc.">
                                <div id="error_Dlg_comentario" class="error_msg text-danger d-none"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button onclick="close_modal();" type="button" class="btn btn-secondary">Cerrar</button>
                        <button onclick="guardar();" type="button" class="btn btn-primary">Guardar</button>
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
            $("#submenu_almv2_entradas").addClass("active");
            $('#fch').datepicker({ todayHighlight: true, orientation: "bottom left", templates: controls, format: 'dd-mm-yyyy' });

            $('#tablaEntradas').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                ajax: { url: URL_V2 + "/movimientos/tabla", data: function(d) { d.lado = 'entradas'; d.fch = $('#fch').val(); } },
                columns: [
                    { data: 'id', className: 'text-center' },
                    { data: 'producto' },
                    { data: 'unidad' },
                    { data: 'cantidad', className: 'text-center' },
                    { data: 'destino', searchable: false },
                    { data: 'origen', searchable: false },
                    { data: 'fecha_hora', searchable: false },
                    { data: 'usuario' },
                    { data: 'comentario' },
                    { data: 'estado_txt', searchable: false },
                    { data: 'action', searchable: false },
                ],
                dom: dom_buttons_table,
                buttons: [{
                    extend: 'pdfHtml5', text: 'PDF', className: 'btn-outline-danger btn-sm mr-1',
                    exportOptions: { columns: [1, 2, 3, 4, 5, 6, 7, 8] }
                }, {
                    extend: 'excelHtml5', text: 'Excel', className: 'btn-outline-success btn-sm mr-1',
                    exportOptions: { columns: [1, 2, 3, 4, 5, 6, 7, 8] }
                }],
                lengthMenu: [[50, 100, -1], [50, 100, "All"]],
                language: espanol,
                ordering: false,
            });
        });

        function actualizar() {
            $('#tablaEntradas').DataTable().ajax.reload();
        }

        function OpenModal() {
            close_modal();
            $("#DlgEntrada").modal('show');
        }

        function close_modal() {
            $("#DlgEntrada").modal('hide');
            $('.error_msg').addClass('d-none').text('');
            $("#dlg_form")[0].reset();
            $("#Dlg_producto_id").val('');
        }

        function guardar() {
            $('.error_msg').addClass('d-none').text('');
            MsgDlgLoadAjaxForm("dlg_form");
            $.ajax({
                url: URL_V2 + '/entradas',
                type: 'POST',
                data: {
                    "_token": CSRF,
                    producto_id: $("#Dlg_producto_id").val(),
                    cant: $("#Dlg_cant").val(),
                    tipo: $("#Dlg_tipo").val(),
                    comentario: $("#Dlg_comentario").val()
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

        function anular(id) {
            anular_movimiento(id, actualizar);
        }

        buscador_productos('#Dlg_producto', function() { return ''; }, function(o) {
            $('#Dlg_producto_id').val(o.id);
            $('#Dlg_destino').val(o.area == 'BARRA' ? 'PRINCIPAL_BARRA' : 'PRINCIPAL_COCINA');
        });
    </script>
@endpush
