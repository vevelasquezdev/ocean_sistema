<li id="menu_mesas">
    <a href="{!! route('vwmesas') !!}" title="Caja" data-filter-tags="caja">
        <i class="fa fa-window-maximize"></i>
        <span class="nav-link-text">Mesas</span>
    </a>
</li>
<li id="menu_pedidos">
    <a href="#" title="Pedidos General" data-filter-tags="pedidos">
        <i class="fal fa-table"></i>
        <span class="nav-link-text">Pedidos</span>
    </a>
    <ul>
        <li id="submenu_cocina">
            <a href="{!! route('cocina.index') !!}" title="Cocina" data-filter-tags="cocina">
                <span class="nav-link-text">Cocina</span>
            </a>
        </li>
        <li id="submenu_barra">
            <a href="{!! route('barra.index') !!}" title="Barra" data-filter-tags="barra">
                <span class="nav-link-text">Barra</span>
            </a>
        </li>
        <li id="submenu_eliminados">
            <a href="{!! route('eliminados.index') !!}" title="Eliminados" data-filter-tags="eliminados">
                <span class="nav-link-text">Eliminados</span>
            </a>
        </li>
    </ul>
</li>
<li id="menu_caja">
    <a href="#" title="Caja" data-filter-tags="caja">
        <i class="fal fa-chart-line"></i>
        <span class="nav-link-text" data-i18n="nav.datatables">Caja</span>
    </a>
    <ul>
        <li id="submenu_apertura_cierre">
            <a href="{!! route('apecierrecaja.index') !!}" title="Apertura y Cierre de Caja" data-filter-tags="apertura cierre">
                <span class="nav-link-text">Apertura-Cierre</span>
            </a>
        </li>
        <li id="submenu_caja_ingresos">
            <a href="{!! route('movimientosctrl.index') !!}" title="Movimientos" data-filter-tags="movimientos">
                <span class="nav-link-text">Movimientos</span>
            </a>
        </li>
    </ul>
</li>

<li class="nav-title">Reportes</li>
<li id="menu_reportes_pedidos">
    <a href="#" title="Reporte de pedidos" data-filter-tags="pedidos">
        <i class="fa fa-clipboard"></i>
        <span class="nav-link-text">Reportes Pedidos</span>
    </a>
    <ul>
        <li id="submenu_report_cocina">
            <a href="{{ url('vwreportcocina') }}" title="Cocina" data-filter-tags="cocina">
                <span class="nav-link-text">Cocina</span>
            </a>
        </li>
        <li id="submenu_report_barra">
            <a href="{{ url('vwreportbarra') }}" title="Barra" data-filter-tags="barra">
                <span class="nav-link-text">Barra</span>
            </a>
        </li>
    </ul>
</li>
<li id="menu_reportes_caja">
    <a href="#" title="Caja" data-filter-tags="caja">
        <i class="fa fa-clipboard"></i>
        <span class="nav-link-text">Reportes Caja</span>
    </a>
    <ul>
        <li id="submenu_report_movimientos">
            <a href="{{ url('vwreportmovimientos') }}" title="Movimientos" data-filter-tags="movimientos">
                <span class="nav-link-text">Movimientos</span>
            </a>
        </li>
    </ul>
</li>
@if(optional(Auth::user())->rol == 'ADMINISTRADOR') {{-- almacen: solo ADMINISTRADOR y ALMACEN --}}
<li class="nav-title">Almacen</li>
@include('layouts.menu.almacen_v2')
@endif

<li class="nav-title">Configuraciones</li>
<li id="menu_administracion"> {{-- active open --}}
    <a href="#" title="Application Intel" data-filter-tags="administracion">
        <i class="fal fa-cog"></i>
        <span class="nav-link-text" data-i18n="nav.application_intel">Administracion</span>
    </a>
    <ul>
        <li id="submenu_usuarios">
            <a href="{!! route('vwuser') !!}" title="Usuarios" data-filter-tags="usuarios">
                <span class="nav-link-text">Usuarios</span>
            </a>
        </li>
        <li id="submenu_carta"> {{-- active --}}
            <a href="{!! route('vwcarta') !!}" title="Carta" data-filter-tags="carta">
                <span class="nav-link-text">Carta</span>
            </a>
        </li>
        <li id="submenu_mesas">
            <a href="{!! route('admin-mesas.index') !!}" title="Ver Mesas" data-filter-tags="mesas">
                <span class="nav-link-text">Mesas</span>
            </a>
        </li>
    </ul>
</li>
