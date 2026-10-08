@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Nombre</label>
        <input name="name" value="{{ old('name', $user->name) }}" required class="form-control">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="form-control">
    </div>
    <div class="col-md-6">
        <label class="form-label">Rol</label>
        <select name="role" class="form-select">
            <option value="usuario" @selected(old('role', $user->role ?: 'usuario') === 'usuario')>Usuario</option>
            <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrador</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Password {{ $user->exists ? '(dejar vacio para no cambiar)' : '' }}</label>
        <input type="password" name="password" {{ $user->exists ? '' : 'required' }} class="form-control">
    </div>
    <div class="col-12">
        <div class="form-check">
            @php($activeId = 'user_active_'.($user->id ?? 'new').'_'.uniqid())
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="{{ $activeId }}" @checked(old('is_active', $user->is_active ?? true))>
            <label class="form-check-label" for="{{ $activeId }}">Usuario activo</label>
        </div>
    </div>
    <div class="col-12">
        <div class="form-check">
            @php($receivesLeadsId = 'user_receives_leads_'.($user->id ?? 'new').'_'.uniqid())
            <input class="form-check-input" type="checkbox" name="receives_leads" value="1" id="{{ $receivesLeadsId }}" @checked(old('receives_leads', $user->receives_leads ?? false))>
            <label class="form-check-label" for="{{ $receivesLeadsId }}">Recibe los leads</label>
        </div>
        <div class="small text-secondary">Los prospectos de empresas nuevas que lleguen por el formulario web se asignan automáticamente a este usuario. Sólo puede haber uno seleccionado; al marcar este se desmarca cualquier otro.</div>
    </div>
    <div class="col-12">
        <div class="form-section-title">Firma de email</div>
    </div>
    <div class="col-md-8">
        <label class="form-label">Imagen de firma</label>
        <input type="file" name="email_signature" accept="image/*" class="form-control">
        @if ($user->email_signature_path)
            <div class="small text-secondary mt-1">Ya tiene firma cargada. Si subis otra, se reemplaza.</div>
        @endif
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check mb-2">
            @php($signatureId = 'user_signature_'.($user->id ?? 'new').'_'.uniqid())
            <input class="form-check-input" type="checkbox" name="email_signature_enabled" value="1" id="{{ $signatureId }}" @checked(old('email_signature_enabled', $user->email_signature_enabled ?? true))>
            <label class="form-check-label" for="{{ $signatureId }}">Usar firma en emails</label>
        </div>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
</div>
