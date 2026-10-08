@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Nombre de plantilla</label>
        <input name="name" value="{{ old('name', $template->name) }}" class="form-control" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Titulo de tarea</label>
        <input name="title" value="{{ old('title', $template->title) }}" class="form-control" required>
    </div>
    <div class="col-12">
        <label class="form-label">Descripcion</label>
        <textarea name="description" rows="4" class="form-control">{{ old('description', $template->description) }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Vencimiento en dias</label>
        <input type="number" min="0" max="3650" name="due_days" value="{{ old('due_days', $template->due_days ?? 0) }}" class="form-control" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Hora de vencimiento</label>
        <input type="time" name="due_time" value="{{ old('due_time', $template->due_time ? substr($template->due_time, 0, 5) : '') }}" class="form-control">
    </div>
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_important" value="1" id="importantTemplate{{ $template->id ?? 'new' }}" @checked(old('is_important', $template->is_important))>
            <label class="form-check-label" for="importantTemplate{{ $template->id ?? 'new' }}">Es tarea importante</label>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeTemplate{{ $template->id ?? 'new' }}" @checked(old('is_active', $template->is_active ?? true))>
            <label class="form-check-label" for="activeTemplate{{ $template->id ?? 'new' }}">Plantilla activa</label>
        </div>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
</div>
