<x-layouts.app heading="Plantillas de email" subheading="Textos reutilizables para emails individuales">
    <x-slot:actions>
        <a class="btn btn-outline-secondary" href="{{ route('email-template-categories.index') }}"><i class="bi bi-collection me-1"></i>Categorias</a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#emailTemplateCreateModal"><i class="bi bi-plus-lg me-1"></i>Nueva plantilla</button>
    </x-slot:actions>

    <form class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-secondary">Categoria</label>
                <select name="category_id" class="form-select">
                    <option value="">Categoria de plantilla: todos</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5"><label class="form-label small text-secondary">Buscar</label><input name="search" value="{{ request('search') }}" class="form-control"></div>
            <div class="col-md-3"><button class="btn btn-outline-secondary w-100">Filtrar</button></div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between"><strong>Plantillas</strong><span class="badge rounded-pill text-bg-light">{{ $templates->count() }} plantillas</span></div>
        <div class="table-responsive"><table class="table table-hover datatable mb-0">
            <thead class="table-light"><tr><th>Nombre de plantilla</th><th>Asunto</th><th>Categoria</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
                @forelse ($templates as $template)
                    <tr>
                        <td>{{ $template->name }}</td>
                        <td>{{ $template->subject }}</td>
                        <td>@if ($template->category)<span class="status-pill" style="background: {{ $template->category->color }}">{{ $template->category->name }}</span>@else<span class="text-secondary">Sin categoria</span>@endif</td>
                        <td><span class="badge rounded-pill {{ $template->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $template->is_active ? 'Activa' : 'Inactiva' }}</span></td>
                        <td class="text-end"><div class="table-actions"><button class="table-action-btn edit" data-bs-toggle="modal" data-bs-target="#emailTemplateEditModal{{ $template->id }}"><i class="bi bi-pencil"></i></button><form method="POST" action="{{ route('email-templates.destroy', $template) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara la plantilla {{ $template->name }}.">@csrf @method('DELETE')<button class="table-action-btn delete"><i class="bi bi-trash"></i></button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-4">No hay plantillas.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="modal fade" id="emailTemplateCreateModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><div><h5 class="modal-title text-uppercase letter-spaced">Nueva plantilla de email</h5></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><form method="POST" action="{{ route('email-templates.store') }}" class="js-email-template-form">@include('email-templates._form', ['template' => $newTemplate])</form></div>
    </div></div></div>
    @foreach ($templates as $template)
        <div class="modal fade" id="emailTemplateEditModal{{ $template->id }}" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title text-uppercase letter-spaced">Editar plantilla de email</h5></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('email-templates.update', $template) }}" class="js-email-template-form">@method('PUT') @include('email-templates._form', ['template' => $template])</form></div>
        </div></div></div>
    @endforeach

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Mismo toggle Editor/HTML que el mailing individual desde contactos: permite pegar
            // HTML crudo en vez de usar el editor visual. body_mode le dice al backend cual de los
            // dos bodies (visual_body o html_body) usar como contenido final de la plantilla.
            function initEmailTemplateForm(form) {
                if (form.dataset.templateFormBound === '1') return;
                form.dataset.templateFormBound = '1';

                const editor = form.querySelector('.js-html-editor');
                const visualBody = form.querySelector('textarea[name="visual_body"]');
                const rawBody = form.querySelector('.js-raw-html');
                const modeInput = form.querySelector('.js-email-body-mode');
                const editorWrap = form.querySelector('.js-html-editor-wrap');
                const rawWrap = form.querySelector('.js-raw-html-wrap');

                if (!editor || !rawBody || !modeInput || !editorWrap || !rawWrap) return;

                function setMode(mode) {
                    modeInput.value = mode;
                    editorWrap.classList.toggle('d-none', mode === 'html');
                    rawWrap.classList.toggle('d-none', mode !== 'html');

                    form.querySelectorAll('.js-email-mode-btn').forEach((button) => {
                        const active = button.dataset.mode === mode;
                        button.classList.toggle('btn-primary', active);
                        button.classList.toggle('btn-outline-primary', !active);
                    });
                }

                form.querySelectorAll('.js-email-mode-btn').forEach((button) => {
                    button.addEventListener('click', () => {
                        if (button.dataset.mode === 'html') {
                            rawBody.value = rawBody.value.trim() || editor.innerHTML;
                        } else if (rawBody.value.trim()) {
                            editor.innerHTML = rawBody.value;
                            if (visualBody) visualBody.value = editor.innerHTML;
                        }

                        setMode(button.dataset.mode);
                    });
                });
            }

            document.querySelectorAll('.js-email-template-form').forEach(initEmailTemplateForm);
        });
    </script>
</x-layouts.app>
