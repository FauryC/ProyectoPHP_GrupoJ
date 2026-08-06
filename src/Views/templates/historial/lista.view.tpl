<section class="depth-1 px-4 mb-4">
    <h2>Mis Compras</h2>
</section>

{{ifnot hayTransacciones}}
<section class="px-4">
    <p>Todavía no tienes compras registradas.</p>
    <a href="index.php?page=Tienda-Catalogo" class="primary">Ir al catálogo</a>
</section>
{{endifnot hayTransacciones}}

{{if hayTransacciones}}
<section class="WWList px-4">
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Total</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            {{foreach transacciones}}
            <tr>
                <td>{{trxfecha}}</td>
                <td>${{trxtotal}}</td>
                <td>{{trxestado}}</td>
                <td><a href="index.php?page=Historial-Transacciones&ver={{trxcod}}">Ver detalle</a></td>
            </tr>
            {{endfor transacciones}}
        </tbody>
    </table>
</section>
{{endif hayTransacciones}}

{{if ~hayDetalle}}
<section class="px-4 py-4 depth-1">
    <h3>Detalle de la compra</h3>
    <table>
        <thead>
            <tr>
                <th>Libro</th>
                <th>Cantidad</th>
                <th>Precio Unitario</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            {{foreach ~detalle}}
            <tr>
                <td>{{productName}} <small>({{productAuthor}})</small></td>
                <td>{{detctd}}</td>
                <td>${{detprc}}</td>
                <td>${{detsub}}</td>
            </tr>
            {{endfor ~detalle}}
        </tbody>
    </table>
</section>
{{endif ~hayDetalle}}
