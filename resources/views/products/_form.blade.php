@csrf
<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Nombre del producto</label>
        <input name="name" value="{{ old('name', $product->name) }}" required class="form-control" autocomplete="off">
    </div>
    <div class="col-md-6">
        <label class="form-label">SKU / codigo</label>
        <input name="sku" value="{{ old('sku', $product->sku) }}" class="form-control" autocomplete="off">
    </div>
    <div class="col-md-6">
        <label class="form-label">Categoria</label>
        <input name="category" value="{{ old('category', $product->category) }}" class="form-control" autocomplete="off">
    </div>
    <div class="col-12">
        <label class="form-label">Descripcion</label>
        <textarea name="description" rows="4" class="form-control">{{ old('description', $product->description) }}</textarea>
    </div>
    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="productActive{{ $product->id ?: 'new' }}" @checked(old('is_active', $product->is_active ?? true))>
            <label class="form-check-label" for="productActive{{ $product->id ?: 'new' }}">Producto activo</label>
        </div>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
</div>
