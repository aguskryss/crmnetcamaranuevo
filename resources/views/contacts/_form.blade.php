@csrf
<div class="row g-3">
    <div class="col-12">
        <div class="form-section-title">Datos de prospecto</div>
    </div>
    <div class="col-md-4">
        <label class="form-label">Usuario a asignar</label>
        <select name="user_id" class="form-select">
            <option value="">Seleccionar usuario</option>
            @foreach (($users ?? collect()) as $user)
                <option value="{{ $user->id }}" @selected((string) old('user_id', $contact->user_id) === (string) $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Estado</label>
        <select name="contact_status_id" class="form-select">
            <option value="">Seleccionar estado</option>
            @foreach (($contactStatuses ?? collect()) as $status)
                <option value="{{ $status->id }}" @selected((string) old('contact_status_id', $contact->contact_status_id) === (string) $status->id)>{{ $status->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Canal de adquisicion</label>
        <select name="acquisition_channel_id" class="form-select">
            <option value="">Seleccionar canal</option>
            @foreach (($acquisitionChannels ?? collect()) as $channel)
                <option value="{{ $channel->id }}" @selected((string) old('acquisition_channel_id', $contact->acquisition_channel_id) === (string) $channel->id)>{{ $channel->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Categoria</label>
        <select name="contact_category_id" class="form-select">
            @foreach (($categories ?? collect()) as $category)
                <option value="{{ $category->id }}" @selected((string) old('contact_category_id', $contact->contact_category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Mensaje</label>
        <input name="message" value="{{ old('message', $contact->message) }}" class="form-control">
    </div>

    <div class="col-12">
        <div class="form-section-title">Campos personalizados</div>
    </div>
    <div class="col-md-6"><label class="form-label">Direccion</label><input name="address" value="{{ old('address', $contact->address) }}" class="form-control"></div>
    <div class="col-md-6">
        <label class="form-label">Pais</label>
        @php($selectedCountry = old('country', $contact->country))
        <select name="country" class="form-select">
            <option value="">Seleccionar pais</option>
            @foreach (($countries ?? \App\Models\Contact::COUNTRIES) as $country)
                <option value="{{ $country }}" @selected($selectedCountry === $country)>{{ $country }}</option>
            @endforeach
            @if ($selectedCountry && ! in_array($selectedCountry, $countries ?? \App\Models\Contact::COUNTRIES, true))
                <option value="{{ $selectedCountry }}" selected>{{ $selectedCountry }}</option>
            @endif
        </select>
    </div>
    <div class="col-md-6"><label class="form-label">Tipo</label><input name="type" value="{{ old('type', $contact->type) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">URL</label><input name="url" value="{{ old('url', $contact->url) }}" placeholder="https://..." class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Vertical</label><input name="vertical" value="{{ old('vertical', $contact->vertical) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Cargo</label><input name="position" value="{{ old('position', $contact->position) }}" class="form-control"></div>
    <div class="col-md-4">
        <label class="form-label">Fecha fin soporte 1</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-calendar-date"></i></span>
            <input type="date" name="support_end_date_1" value="{{ old('support_end_date_1', optional($contact->support_end_date_1)->format('Y-m-d')) }}" class="form-control" placeholder="Seleccionar fecha">
        </div>
    </div>
    <div class="col-md-4">
        <label class="form-label">Fecha fin soporte 2</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-calendar-date"></i></span>
            <input type="date" name="support_end_date_2" value="{{ old('support_end_date_2', optional($contact->support_end_date_2)->format('Y-m-d')) }}" class="form-control" placeholder="Seleccionar fecha">
        </div>
    </div>
    <div class="col-md-4">
        <label class="form-label">Fecha fin soporte 3</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-calendar-date"></i></span>
            <input type="date" name="support_end_date_3" value="{{ old('support_end_date_3', optional($contact->support_end_date_3)->format('Y-m-d')) }}" class="form-control" placeholder="Seleccionar fecha">
        </div>
    </div>
    <div class="col-12"><label class="form-label">Si es canal de distribucion, va sus clientes finales</label><input name="distribution_final_clients" value="{{ old('distribution_final_clients', $contact->distribution_final_clients) }}" class="form-control"></div>

    <div class="col-12">
        <div class="form-section-title">Datos de la empresa</div>
    </div>
    <div class="col-md-6"><label class="form-label">Empresa</label><input name="company" value="{{ old('company', $contact->company) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Origen libre</label><input name="source" value="{{ old('source', $contact->source) }}" class="form-control"></div>

    <div class="col-12">
        <div class="form-section-title">Contacto principal</div>
    </div>
    <div class="col-md-6"><label class="form-label">Nombre</label><input name="name" value="{{ old('name', $contact->name) }}" required class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Apellido</label><input name="last_name" value="{{ old('last_name', $contact->last_name) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email', $contact->email) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Email 2</label><input type="email" name="email_2" value="{{ old('email_2', $contact->email_2) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Telefono</label><input name="phone" value="{{ old('phone', $contact->phone) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Telefono 2</label><input name="phone_2" value="{{ old('phone_2', $contact->phone_2) }}" class="form-control"></div>
    <div class="col-12">
        <div class="form-section-title">Notas</div>
        <label class="form-label">Notas</label>
        <textarea name="notes" rows="4" class="form-control">{{ old('notes', $contact->notes) }}</textarea>
    </div>
    <div class="col-12">
        <div class="form-section-title">Etiquetas</div>
        <div class="tag-picker js-tag-picker" data-options='@json(($contactTags ?? collect())->map(fn ($tag) => ['name' => $tag->name, 'color' => $tag->color, 'category' => $tag->category?->name])->values())'>
            <input type="hidden" name="tags" value="{{ old('tags', $contact->tag_names) }}" class="js-tag-picker-hidden">
            <div class="tag-picker-pills js-tag-picker-pills"></div>
            <input type="text" class="tag-picker-input js-tag-picker-input" placeholder="Escribi para buscar o crear etiqueta">
            <div class="tag-picker-menu js-tag-picker-menu"></div>
        </div>
    </div>
    <div class="col-12">
        <div class="form-check">
            @php($subscribedId = 'is_subscribed_'.($contact->id ?? 'new').'_'.uniqid())
            <input class="form-check-input" type="checkbox" name="is_subscribed" value="1" id="{{ $subscribedId }}" @checked(old('is_subscribed', $contact->is_subscribed))>
            <label class="form-check-label" for="{{ $subscribedId }}">Recibe mailing</label>
        </div>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    @if ($modal ?? false)
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
    @else
        <a href="{{ route('contacts.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    @endif
</div>
