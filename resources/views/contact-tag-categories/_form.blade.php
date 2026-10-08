@csrf
<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Categoria</label>
        <input name="name" value="{{ old('name', $category->name) }}" required class="form-control">
    </div>
    <div class="col-12">
        <div class="form-check">
            @php($activeId = 'tag_category_active_'.($category->id ?? 'new').'_'.uniqid())
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="{{ $activeId }}" @checked(old('is_active', $category->is_active ?? true))>
            <label class="form-check-label" for="{{ $activeId }}">Categoria activa</label>
        </div>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
</div>
