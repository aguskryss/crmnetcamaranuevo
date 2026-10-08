@csrf
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label">Categoria de plantilla</label>
        <input name="name" value="{{ old('name', $category->name) }}" required class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label">Color</label>
        <input type="color" name="color" value="{{ old('color', $category->color ?? '#999999') }}" required class="form-control form-control-color">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="emailCatActive{{ $category->id ?: 'new' }}" @checked(old('is_active', $category->is_active ?? true))>
            <label class="form-check-label" for="emailCatActive{{ $category->id ?: 'new' }}">Categoria activa</label>
        </div>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
</div>
