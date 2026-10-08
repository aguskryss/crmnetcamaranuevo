@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Etiqueta</label>
        <input name="name" value="{{ old('name', $tag->name) }}" required class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label">Categoria</label>
        <select name="contact_tag_category_id" class="form-select">
            <option value="">Sin categoria</option>
            @foreach (($categories ?? collect()) as $category)
                <option value="{{ $category->id }}" @selected((string) old('contact_tag_category_id', $tag->contact_tag_category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Color</label>
        <input type="color" name="color" value="{{ old('color', $tag->color ?: '#0f766e') }}" class="form-control form-control-color">
    </div>
    <div class="col-12">
        <div class="form-check">
            @php($activeId = 'tag_active_'.($tag->id ?? 'new').'_'.uniqid())
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="{{ $activeId }}" @checked(old('is_active', $tag->is_active ?? true))>
            <label class="form-check-label" for="{{ $activeId }}">Etiqueta activa</label>
        </div>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
</div>
