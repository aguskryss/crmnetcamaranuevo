@csrf
@php($editorId = 'emailTemplateEditor'.($template->id ?: 'new').uniqid())
@php($textareaId = 'emailTemplateVisual'.($template->id ?: 'new').uniqid())
@php($initialBody = old('html_body', $template->html_body))
<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Categoria de plantilla</label>
        <select name="email_template_category_id" class="form-select">
            <option value="">Sin categoria</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((int) old('email_template_category_id', $template->email_template_category_id) === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Nombre de la plantilla</label>
        <input name="name" value="{{ old('name', $template->name) }}" required class="form-control">
    </div>
    <div class="col-md-6">
        <label class="form-label">Asunto</label>
        <input name="subject" value="{{ old('subject', $template->subject) }}" required class="form-control">
    </div>
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <label class="form-label mb-0">Texto del email</label>
            <span class="small text-primary">Variables: @{{nombre}}, @{{empresa}}, @{{pais}}</span>
        </div>
        <input type="hidden" name="body_mode" value="visual" class="js-email-body-mode">
        <div class="btn-group btn-group-sm mb-2" role="group" aria-label="Modo de contenido">
            <button type="button" class="btn btn-primary js-email-mode-btn" data-mode="visual"><i class="bi bi-pencil-square me-1"></i>Editor</button>
            <button type="button" class="btn btn-outline-primary js-email-mode-btn" data-mode="html"><i class="bi bi-code-slash me-1"></i>HTML</button>
        </div>
        <div class="js-html-editor-wrap">
            <div class="html-editor-toolbar btn-group btn-group-sm w-100 justify-content-start">
                <button type="button" class="btn btn-light" data-command="formatBlock" onclick="document.execCommand('formatBlock', false, 'p')"><i class="bi bi-type"></i></button>
                <button type="button" class="btn btn-light" data-command="bold"><strong>N</strong></button>
                <button type="button" class="btn btn-light" data-command="italic"><em>I</em></button>
                <button type="button" class="btn btn-light" data-command="underline"><u>U</u></button>
                <button type="button" class="btn btn-light" data-command="insertUnorderedList"><i class="bi bi-list-ul"></i></button>
                <button type="button" class="btn btn-light" data-command="createLink"><i class="bi bi-link-45deg"></i></button>
                <button type="button" class="btn btn-light" data-command="insertImage" title="Insertar imagen"><i class="bi bi-image"></i></button>
            </div>
            <div id="{{ $editorId }}" class="html-editor js-html-editor" contenteditable="true" data-target="{{ $textareaId }}"></div>
            <textarea id="{{ $textareaId }}" name="visual_body" class="d-none">{{ $initialBody }}</textarea>
        </div>
        <div class="js-raw-html-wrap d-none">
            <textarea name="html_body" class="form-control font-monospace js-raw-html" rows="14" placeholder="<h1>Hola @{{nombre}}</h1>">{{ $initialBody }}</textarea>
            <div class="form-text">Pega aca el HTML completo o parcial de la plantilla.</div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_quote_email" value="1" id="emailTemplateQuote{{ $template->id ?: 'new' }}" @checked(old('is_quote_email', $template->is_quote_email))>
            <label class="form-check-label" for="emailTemplateQuote{{ $template->id ?: 'new' }}">Es un email de presupuesto</label>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="emailTemplateActive{{ $template->id ?: 'new' }}" @checked(old('is_active', $template->is_active ?? true))>
            <label class="form-check-label" for="emailTemplateActive{{ $template->id ?: 'new' }}">Plantilla activa</label>
        </div>
    </div>
</div>
<div class="mt-4 d-flex gap-2 justify-content-center">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
    <button class="btn btn-primary">Guardar plantilla</button>
</div>
