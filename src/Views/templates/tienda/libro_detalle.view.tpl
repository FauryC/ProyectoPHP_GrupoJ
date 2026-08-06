<section class="row px-4 py-4">
    <div class="col-12 col-m-4">
        {{if productImgUrl}}
        <img src="{{~BASE_DIR}}/{{productImgUrl}}" alt="{{productName}}" style="max-width:100%">
        {{endif productImgUrl}}
    </div>
    <div class="col-12 col-m-8 depth-1 px-4 py-4">
        <h2>{{productName}}</h2>
        <p><strong>Autor:</strong> {{productAuthor}}</p>
        <p><strong>Editorial:</strong> {{productPublisher}}</p>
        <p><strong>ISBN:</strong> {{productISBN}}</p>
        <p><strong>Categoría:</strong> {{productCategory}}</p>
        <p>{{productDescription}}</p>
        <p><strong>${{productPrice}}</strong></p>

        {{if hayStock}}
        <p>Disponibles: {{stockDisponible}}</p>
        <form action="index.php?page=Checkout-Carrito" method="POST" class="row align-center">
            <input type="hidden" name="xssToken" value="{{xssToken}}">
            <input type="hidden" name="accion" value="add">
            <input type="hidden" name="productId" value="{{productId}}">
            <label class="px-2">Cantidad:</label>
            <input type="number" name="cantidad" value="1" min="1" max="{{stockDisponible}}" class="col-2">
            <button type="submit" name="btnAgregar" class="primary mx-2">Agregar al Carrito</button>
        </form>
        {{endif hayStock}}
        {{ifnot hayStock}}
        <p class="error">Sin existencias por el momento.</p>
        {{endifnot hayStock}}

        <a href="index.php?page=Tienda-Catalogo" class="mx-2">Volver al catálogo</a>
    </div>
</section>
