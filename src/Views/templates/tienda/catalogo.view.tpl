<section class="depth-1 px-4 mb-4">
    <h2>Catálogo de Libros</h2>
</section>
<section class="row px-4 mb-4">
    <form action="index.php?page=Tienda-Catalogo" method="GET" class="row col-12 align-center">
        <input type="text" name="q" placeholder="Buscar por título o autor..." class="col-12 col-m-6" value="{{q}}">
        <select name="cat" class="col-12 col-m-4">
            <option value="">Todas las categorías</option>
            {{foreach categorias}}
            <option value="{{valor}}" {{seleccionada}}>{{valor}}</option>
            {{endfor categorias}}
        </select>
        <button type="submit" class="primary col-12 col-m-2">Buscar</button>
    </form>
</section>
{{if hayResultados}}
<section class="row px-4">
    {{foreach libros}}
    <div class="col-12 col-m-4 depth-1 px-2 py-2 mb-2">
        {{if productImgUrl}}
        <img src="{{~BASE_DIR}}/{{productImgUrl}}" alt="{{productName}}" style="max-width:100%">
        {{endif productImgUrl}}
        <h3>{{productName}}</h3>
        <p>{{productAuthor}}</p>
        <p>{{productCategory}}</p>
        <p><strong>${{productPrice}}</strong></p>
        {{ifnot disponible}}
        <p class="error">Agotado</p>
        {{endifnot disponible}}
        <a href="index.php?page=Tienda-Libro&id={{productId}}" class="primary">Ver detalle</a>
    </div>
    {{endfor libros}}
</section>
{{endif hayResultados}}
{{ifnot hayResultados}}
<section class="px-4">
    <p>No se encontraron libros con esos criterios.</p>
</section>
{{endifnot hayResultados}}
<section class="px-4">
    {{paginacion}}
</section>
