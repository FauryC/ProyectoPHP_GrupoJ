<section class="depth-1 px-4 mb-4">
    <h2>{{modeDsc}}</h2>
</section>
<section class="row my-4">
    {{if error_global}}
    <ul class="error">
        {{foreach error_global}}
            <li class="error">{{this}}</li>
        {{endfor error_global}}
    </ul>
    {{endif error_global}}
    {{with libro}}
    <form
        class="col-12 col-m-8 offset-m-2 depth-1 px-4 py-4"
        action="index.php?page=Mnt-LibroForm&mode={{~mode}}&id={{productId}}"
        method="POST"
        novalidate
        >
        <div class="row py-2 align-center">
            <label class="col-12 col-m-2 px-1">Título:</label>
            <input type="text" name="productName" required maxlength="255" class="col-12 col-m-8" value="{{productName}}" {{~readonly}}>
        </div>
        {{if ~error_productName}}
        <div class="row"><ul class="error col-12">
            {{foreach ~error_productName}}<li class="error">{{this}}</li>{{endfor ~error_productName}}
        </ul></div>
        {{endif ~error_productName}}

        <div class="row py-2 align-center">
            <label class="col-12 col-m-2 px-1">Autor:</label>
            <input type="text" name="productAuthor" required maxlength="150" class="col-12 col-m-8" value="{{productAuthor}}" {{~readonly}}>
        </div>
        {{if ~error_productAuthor}}
        <div class="row"><ul class="error col-12">
            {{foreach ~error_productAuthor}}<li class="error">{{this}}</li>{{endfor ~error_productAuthor}}
        </ul></div>
        {{endif ~error_productAuthor}}

        <div class="row py-2 align-center">
            <label class="col-12 col-m-2 px-1">ISBN:</label>
            <input type="text" name="productISBN" required maxlength="20" class="col-12 col-m-4" value="{{productISBN}}" {{~readonly}}>
            <label class="col-12 col-m-2 px-4">Editorial:</label>
            <input type="text" name="productPublisher" maxlength="150" class="col-12 col-m-4" value="{{productPublisher}}" {{~readonly}}>
        </div>
        {{if ~error_productISBN}}
        <div class="row"><ul class="error col-12">
            {{foreach ~error_productISBN}}<li class="error">{{this}}</li>{{endfor ~error_productISBN}}
        </ul></div>
        {{endif ~error_productISBN}}

        <div class="row py-2 align-center">
            <label class="col-12 col-m-2 px-1">Categoría:</label>
            <input type="text" name="productCategory" required maxlength="50" class="col-12 col-m-8" value="{{productCategory}}" {{~readonly}}>
        </div>
        {{if ~error_productCategory}}
        <div class="row"><ul class="error col-12">
            {{foreach ~error_productCategory}}<li class="error">{{this}}</li>{{endfor ~error_productCategory}}
        </ul></div>
        {{endif ~error_productCategory}}

        <div class="row py-2 align-center">
            <label class="col-12 col-m-2 px-1">Precio:</label>
            <input type="number" step="0.01" min="0.01" name="productPrice" required class="col-12 col-m-4" value="{{productPrice}}" {{~readonly}}>
            <label class="col-12 col-m-2 px-4">Stock:</label>
            <input type="number" min="0" name="productStock" required class="col-12 col-m-4" value="{{productStock}}" {{~readonly}}>
        </div>
        {{if ~error_productPrice}}
        <div class="row"><ul class="error col-12">
            {{foreach ~error_productPrice}}<li class="error">{{this}}</li>{{endfor ~error_productPrice}}
        </ul></div>
        {{endif ~error_productPrice}}
        {{if ~error_productStock}}
        <div class="row"><ul class="error col-12">
            {{foreach ~error_productStock}}<li class="error">{{this}}</li>{{endfor ~error_productStock}}
        </ul></div>
        {{endif ~error_productStock}}

        <div class="row py-2 align-center">
            <label class="col-12 col-m-2 px-1">Imagen (URL):</label>
            <input type="text" name="productImgUrl" maxlength="255" class="col-12 col-m-8" value="{{productImgUrl}}" {{~readonly}}>
        </div>

        <div class="row py-2 align-center">
            <label class="col-12 col-m-2 px-1">Descripción:</label>
            <textarea name="productDescription" class="col-12 col-m-8" rows="4" {{~readonly}}>{{productDescription}}</textarea>
        </div>

        <div class="row py-2 align-center my-2 flex-end">
            <input type="hidden" name="productId" value="{{productId}}">
            <input type="hidden" name="mode" value="{{~mode}}">
            <input type="hidden" name="xssToken" value="{{~xssToken}}">
            {{if ~editable}}
                <button type="submit" name="btnGuardar" class="primary">Guardar</button>
            {{endif ~editable}}
            <button type="button" id="returnBtn" class="mx-4">Cancelar</button>
        </div>
    </form>
    {{endwith libro}}
</section>
<script>
    document.addEventListener("DOMContentLoaded", ()=>{
        document.getElementById("returnBtn").addEventListener("click", (e)=>{
            e.preventDefault();
            e.stopPropagation();
            window.location.assign("index.php?page=Mnt-LibroList");
        });
    });
</script>
