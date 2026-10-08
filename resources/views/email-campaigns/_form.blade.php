@csrf
@php
    $defaultHtmlBody = '<p>Hola {{nombre}},</p><p>Te escribimos desde Netcamara.</p>';
    $htmlBody = old('html_body', $campaign->html_body ?: $defaultHtmlBody);
    $textareaId = 'html_body_'.uniqid();
    $selectedTagIds = collect(old('target_tag_ids', $campaign->target_tag_ids ?? []))->map(fn ($id) => (int) $id)->all();
    $hasRecipients = $campaign->exists && ($campaign->relationLoaded('recipients') ? $campaign->recipients->isNotEmpty() : $campaign->recipients()->exists());
    // Once a campaign has recipients it can never be (re)sent from here (see send()'s guard), so
    // its audience filters are inert - editing them would only mislead into thinking they still
    // control who it goes to. Lock them and explain instead of showing an empty, editable picker.
    $audienceLocked = $campaign->exists && ($campaign->status !== 'draft' || $hasRecipients);
@endphp
<div class="row g-3">
    <div class="col-12"><label class="form-label">Nombre interno</label><input name="name" value="{{ old('name', $campaign->name) }}" required class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Remitente</label><input name="from_name" value="{{ old('from_name', $campaign->from_name) }}" required class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Email remitente</label><input type="email" name="from_email" value="{{ old('from_email', $campaign->from_email) }}" required class="form-control"></div>
    @if ($audienceLocked)
        <input type="hidden" name="target_audience_locked" value="1">
        <div class="col-12">
            <div class="alert alert-secondary mb-0">
                <strong>Segmento bloqueado.</strong> Esta campana ya se envio (o esta enviando) a una lista de contactos ya definida - por eso el filtro de audiencia no se muestra editable, no controla nada en esta pantalla. No se puede reenviar ni reutilizar esta campana para otra tanda; si necesitas mandarle a otro segmento, crea una campana nueva.
            </div>
        </div>
    @else
        <div class="col-md-6"><label class="form-label">Categoria destino</label><select name="target_contact_category_id" class="form-select"><option value="">Todas</option>@foreach (($categories ?? collect()) as $category)<option value="{{ $category->id }}" @selected((string) old('target_contact_category_id', $campaign->target_contact_category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></div>
        <div class="col-md-6">
            <label class="form-label">Pais destino</label>
            @php($selectedTargetCountry = old('target_country', $campaign->target_country))
            <select name="target_country" class="form-select">
                <option value="">Todos los paises</option>
                @foreach (($countries ?? \App\Models\Contact::COUNTRIES) as $country)
                    <option value="{{ $country }}" @selected($selectedTargetCountry === $country)>{{ $country }}</option>
                @endforeach
                @if ($selectedTargetCountry && ! in_array($selectedTargetCountry, $countries ?? \App\Models\Contact::COUNTRIES, true))
                    <option value="{{ $selectedTargetCountry }}" selected>{{ $selectedTargetCountry }}</option>
                @endif
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Estado destino</label>
            <select name="target_contact_status_id" class="form-select">
                <option value="">Todos los estados</option>
                @foreach (($statuses ?? collect()) as $status)
                    <option value="{{ $status->id }}" @selected((int) old('target_contact_status_id', $campaign->target_contact_status_id) === (int) $status->id)>{{ $status->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Canal destino</label>
            <select name="target_acquisition_channel_id" class="form-select">
                <option value="">Todos los canales</option>
                @foreach (($channels ?? collect()) as $channel)
                    <option value="{{ $channel->id }}" @selected((int) old('target_acquisition_channel_id', $campaign->target_acquisition_channel_id) === (int) $channel->id)>{{ $channel->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <label class="form-label">Etiquetas destino</label>
            <select name="target_tag_ids[]" class="form-select" multiple size="6">
                @foreach (($tags ?? collect()) as $tag)
                    <option value="{{ $tag->id }}" @selected(in_array((int) $tag->id, $selectedTagIds, true))>
                        {{ $tag->name }}{{ $tag->category ? ' - '.$tag->category->name : '' }}
                    </option>
                @endforeach
            </select>
            <div class="form-text">Si elegis varias etiquetas, entran contactos que tengan al menos una de esas etiquetas.</div>
        </div>
    @endif
    <div class="col-12"><label class="form-label">Asunto</label><input name="subject" value="{{ old('subject', $campaign->subject) }}" required class="form-control"></div>
    <div class="col-12 js-html-editor-wrap">
        <label class="form-label">Contenido del email</label>
        <textarea id="{{ $textareaId }}" name="html_body" required class="d-none">{{ $htmlBody }}</textarea>
        <div class="html-editor-toolbar btn-toolbar gap-2">
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" data-command="bold"><i class="bi bi-type-bold"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-command="italic"><i class="bi bi-type-italic"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-command="underline"><i class="bi bi-type-underline"></i></button>
            </div>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" data-command="insertUnorderedList"><i class="bi bi-list-ul"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-command="insertOrderedList"><i class="bi bi-list-ol"></i></button>
            </div>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" data-command="createLink"><i class="bi bi-link-45deg"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-command="insertImage" title="Insertar imagen"><i class="bi bi-image"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-command="removeFormat"><i class="bi bi-eraser"></i></button>
            </div>
        </div>
        <div class="html-editor js-html-editor" contenteditable="true" data-target="{{ $textareaId }}"></div>
    </div>
    <div class="col-12"><label class="form-label">Texto plano opcional</label><textarea name="text_body" rows="5" class="form-control">{{ old('text_body', $campaign->text_body) }}</textarea></div>
</div>
<div class="form-text mt-2">Variables disponibles: @{{nombre}}, @{{empresa}}, @{{categoria}}, @{{pais}}, @{{desuscripcion}}. Si no agregas la baja, el sistema la suma al final del email.</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    @if ($modal ?? false)
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
    @else
        <a href="{{ route('email-campaigns.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    @endif
</div>
