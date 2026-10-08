@php
    $idSuffix = $idSuffix ?? ($contact->id ?? 'bulk');
    $isBulk = $isBulk ?? false;
    $signaturePath = auth()->user()?->email_signature_path;
    $signatureData = null;

    if (auth()->user()?->email_signature_enabled && $signaturePath && \Illuminate\Support\Facades\Storage::exists($signaturePath)) {
        $signatureMime = \Illuminate\Support\Facades\Storage::mimeType($signaturePath) ?: 'image/png';
        $signatureData = 'data:'.$signatureMime.';base64,'.base64_encode(\Illuminate\Support\Facades\Storage::get($signaturePath));
    }
@endphp

<input type="hidden" name="body_mode" value="visual" class="js-email-body-mode">

<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Usar plantilla</label>
        <div class="input-group">
            <select name="template_id" class="form-select js-email-template-select">
                <option value="">Sin plantilla</option>
                @foreach ($emailTemplates as $template)
                    <option value="{{ $template->id }}">{{ $template->name }}</option>
                @endforeach
            </select>
            @if (auth()->user()?->isAdmin())
                <a class="btn btn-secondary" href="{{ route('email-templates.index') }}" title="Configurar plantillas"><i class="bi bi-gear-fill"></i></a>
            @endif
        </div>
    </div>

    @unless($isBulk)
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label mb-0">Destinatarios</label>
            <button type="button" class="btn btn-link btn-sm p-0 js-toggle-copy">Enviar email con copia</button>
        </div>
        <div class="vstack gap-2 js-recipient-list">
            @foreach ($emails ?? collect() as $email)
                <div class="input-group">
                    <span class="input-group-text"><input class="form-check-input mt-0" type="checkbox" checked></span>
                    <input type="email" name="recipients[]" value="{{ $email }}" class="form-control js-recipient-input" readonly>
                    <button class="btn btn-outline-danger js-remove-recipient" type="button"><i class="bi bi-trash"></i></button>
                </div>
            @endforeach
        </div>
    </div>
    @endunless

    <div class="col-12 d-flex justify-content-between align-items-center">
        <div style="flex:1">
            <label class="form-label">Asunto</label>
            <input type="text" name="subject" class="form-control js-email-subject" required>
        </div>
        <div class="ms-3" style="flex:0 0 auto">
            <button type="button" class="btn btn-sm btn-outline-secondary js-list-recipients" title="Listar destinatarios">Listar destinatarios</button>
        </div>
    </div>

    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <label class="form-label">Mensaje</label>
            <span class="small text-primary">Variables: @{{nombre}}, @{{apellido}}, @{{empresa}}, @{{categoria}}, @{{pais}}</span>
        </div>
        <div class="btn-group btn-group-sm mb-2" role="group" aria-label="Modo de mensaje">
            <button type="button" class="btn btn-primary js-email-mode-btn" data-mode="visual"><i class="bi bi-pencil-square me-1"></i>Editor</button>
            <button type="button" class="btn btn-outline-primary js-email-mode-btn" data-mode="html"><i class="bi bi-code-slash me-1"></i>HTML</button>
        </div>
        <div class="js-html-editor-wrap">
            <div class="html-editor-toolbar">
                <button type="button" class="btn btn-sm btn-light" data-command="bold"><i class="bi bi-type-bold"></i></button>
                <button type="button" class="btn btn-sm btn-light" data-command="italic"><i class="bi bi-type-italic"></i></button>
                <button type="button" class="btn btn-sm btn-light" data-command="underline"><i class="bi bi-type-underline"></i></button>
                <button type="button" class="btn btn-sm btn-light" data-command="insertUnorderedList"><i class="bi bi-list-ul"></i></button>
                <button type="button" class="btn btn-sm btn-light" data-command="createLink"><i class="bi bi-link-45deg"></i></button>
                <button type="button" class="btn btn-sm btn-light" data-command="insertImage" title="Insertar imagen"><i class="bi bi-image"></i></button>
            </div>
            <div class="html-editor js-html-editor" contenteditable="true" data-target="emailBody{{ $idSuffix }}">
                <p>Hola @{{nombre}} @{{apellido}},</p><p></p>
            </div>
            <textarea name="visual_body" id="emailBody{{ $idSuffix }}" class="d-none"></textarea>
        </div>
        <div class="js-raw-html-wrap d-none">
            <textarea name="html_body" class="form-control font-monospace js-raw-html" rows="14" placeholder="<h1>Hola @{{nombre}}</h1>"></textarea>
            <div class="form-text">Pega aca el HTML completo o parcial del email. La firma se agrega igual al enviar.</div>
        </div>
        @if ($signatureData)
            <div class="border border-top-0 bg-white p-3">
                <div class="small text-secondary mb-2">Firma que se agrega al enviar</div>
                <img src="{{ $signatureData }}" alt="Firma de email" style="max-width:520px;height:auto;">
            </div>
        @endif
        <div class="d-flex justify-content-between align-items-center bg-light p-3 border border-top-0 rounded-bottom">
            <div>
                <button type="button" class="btn btn-sm btn-primary js-email-attach-trigger" title="Adjuntar fotos"><i class="bi bi-paperclip"></i></button>
                <input type="file" name="attachments[]" class="d-none js-email-attachments" accept="image/*" multiple>
                <span class="small text-secondary ms-2 js-email-attachments-label">Sin fotos adjuntas</span>
            </div>
            <button type="button" class="btn btn-sm btn-danger js-preview-email" title="Vista previa"><i class="bi bi-eye"></i></button>
        </div>
    </div>

    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="is_quote_email" value="0">
            <input class="form-check-input" type="checkbox" name="is_quote_email" value="1" id="quoteEmail{{ $idSuffix }}">
            <label class="form-check-label" for="quoteEmail{{ $idSuffix }}">Es un email de presupuesto</label>
        </div>
    </div>
</div>

<div class="modal-footer px-0 pb-0">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
    <button type="button" class="btn btn-outline-primary" disabled>Programar envio</button>
    <button class="btn btn-success">Enviar email</button>
</div>
