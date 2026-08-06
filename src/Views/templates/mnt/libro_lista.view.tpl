<section class="depth-1 px-4 mb-4">
    <h2>Gestión de Libros</h2>
</section>
<section class="WWList px-4">
    <table>
        <thead>
            <tr>
                <th>Título</th>
                <th>Autor</th>
                <th>ISBN</th>
                <th>Categoría</th>
                <th>Precio</th>
                <th>Stock</th>
                <th>Estado</th>
                <th>
                    <a href="index.php?page=Mnt-LibroForm&mode=INS">Crear</a>
                </th>
            </tr>
        </thead>
        <tbody>
            {{foreach libros}}
            <tr>
                <td>{{productName}}</td>
                <td>{{productAuthor}}</td>
                <td>{{productISBN}}</td>
                <td>{{productCategory}}</td>
                <td>{{productPrice}}</td>
                <td>{{productStock}}</td>
                <td>{{estadoDsc}}</td>
                <td>
                    <a href="index.php?page=Mnt-LibroForm&mode=DSP&id={{productId}}">Ver</a> |
                    <a href="index.php?page=Mnt-LibroForm&mode=UPD&id={{productId}}">Editar</a> |
                    <a href="index.php?page=Mnt-LibroForm&mode=DEL&id={{productId}}">Inactivar</a>
                    <form method="POST" action="index.php?page=Mnt-LibroList" class="inline">
                        <input type="hidden" name="xssToken" value="{{~xssToken}}">
                        <input type="hidden" name="productId" value="{{productId}}">
                        <input type="hidden" name="accion" value="ACT">
                        <button type="submit">Reactivar</button>
                    </form>
                </td>
            </tr>
            {{endfor libros}}
        </tbody>
    </table>
</section>
