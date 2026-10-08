@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Estado</label>
        <input name="name" value="{{ old('name', $status->name) }}" required class="form-control">
    </div>
    <div class="col-md-6">
        <label class="form-label">Categoria</label>
        <select name="category" required class="form-select">
            @foreach (($categories ?? \App\Models\ContactStatus::CATEGORIES) as $key => $label)
                <option value="{{ $key }}" @selected(old('category', $status->category) === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Probabilidad de venta</label>
        <div class="input-group"><input type="number" min="0" max="100" name="sale_probability" value="{{ old('sale_probability', $status->sale_probability ?? 0) }}" required class="form-control"><span class="input-group-text">%</span></div>
    </div>
    <div class="col-md-6">
        <label class="form-label">Color</label>
        <input type="color" name="color" value="{{ old('color', $status->color ?: '#0f766e') }}" class="form-control form-control-color">
    </div>
    <div class="col-12">
        <div class="form-check">
            @php($activeId = 'status_active_'.($status->id ?? 'new').'_'.uniqid())
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="{{ $activeId }}" @checked(old('is_active', $status->is_active ?? true))>
            <label class="form-check-label" for="{{ $activeId }}">Estado activo</label>
        </div>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
</div>
