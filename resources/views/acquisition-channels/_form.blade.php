@csrf
<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Canal de adquisicion</label>
        <input name="name" value="{{ old('name', $channel->name) }}" required class="form-control">
    </div>
    <div class="col-12">
        <div class="form-check">
            @php($activeId = 'channel_active_'.($channel->id ?? 'new').'_'.uniqid())
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="{{ $activeId }}" @checked(old('is_active', $channel->is_active ?? true))>
            <label class="form-check-label" for="{{ $activeId }}">Canal activo</label>
        </div>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
</div>
