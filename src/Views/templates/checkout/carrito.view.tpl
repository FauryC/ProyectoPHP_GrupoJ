<section class="depth-1 px-4 mb-4">
    <h2>Tu Carrito de Compra</h2>
</section>

{{if error}}
<section class="px-4"><p class="error">{{error}}</p></section>
{{endif error}}

{{ifnot hayItems}}
<section class="px-4">
    <p>Tu carrito está vacío.</p>
    <a href="index.php?page=Tienda-Catalogo" class="primary">Ir al catálogo</a>
</section>
{{endifnot hayItems}}

{{if hayItems}}
<section class="WWList px-4">
    <table>
        <thead>
            <tr>
                <th>Libro</th>
                <th>Precio</th>
                <th>Cantidad</th>
                <th>Subtotal</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            {{foreach items}}
            <tr>
                <td>
                    {{productName}}<br>
                    <small>{{productAuthor}}</small>
                    {{if agotado}}<br><span class="error">Ya no disponible</span>{{endif agotado}}
                </td>
                <td>${{crrprc}}</td>
                <td>
                    <form action="index.php?page=Checkout-Carrito" method="POST" class="row align-center">
                        <input type="hidden" name="xssToken" value="{{~xssToken}}">
                        <input type="hidden" name="productId" value="{{productId}}">
                        <input type="hidden" name="accion" value="update">
                        <input type="number" name="cantidad" value="{{crrctd}}" min="1" class="col-6">
                        <button type="submit" class="mx-2">Actualizar</button>
                    </form>
                </td>
                <td>${{subtotal}}</td>
                <td>
                    <form action="index.php?page=Checkout-Carrito" method="POST">
                        <input type="hidden" name="xssToken" value="{{~xssToken}}">
                        <input type="hidden" name="productId" value="{{productId}}">
                        <input type="hidden" name="accion" value="remove">
                        <button type="submit">Eliminar</button>
                    </form>
                </td>
            </tr>
            {{endfor items}}
        </tbody>
    </table>
</section>
<section class="row px-4 flex-end align-center my-4">
    <h3 class="mx-4">Total: ${{total}}</h3>
    <a href="index.php?page=Checkout-Checkout" class="primary">Proceder al Pago</a>
</section>
{{endif hayItems}}
