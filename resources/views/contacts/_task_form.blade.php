@php
    $taskTemplateOptions = ($taskTemplates ?? collect())->map(fn ($template) => [
        'id' => $template->id,
        'name' => $template->name,
        'title' => $template->title,
        'description' => $template->description,
        'due_days' => $template->due_days,
        'due_time' => $template->due_time ? substr($template->due_time, 0, 5) : '',
        'is_important' => $template->is_important,
    ])->values();
    $taskPersonName = $person?->full_name ?: $contact->full_name ?: $contact->company ?: 'Prospecto';
@endphp

<form method="POST" action="{{ $action }}" class="js-template-task-form" data-templates='@json($taskTemplateOptions)'>
    @csrf
    @if (($method ?? 'POST') !== 'POST')
        @method($method)
    @endif
    @isset($type)
        <input type="hidden" name="type" value="{{ $type }}">
    @endisset

    <div class="row g-3">
        <div class="col-md-10">
            <label class="form-label">Usar plantilla <i class="bi bi-info-circle"></i></label>
            <select name="task_template_id" class="form-select js-task-template-select">
                <option value="">Sin plantilla</option>
                @foreach (($taskTemplates ?? collect()) as $template)
                    <option value="{{ $template->id }}">{{ $template->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <a class="btn btn-secondary w-100" href="{{ route('task-templates.index') }}" target="_blank" title="Configurar plantillas"><i class="bi bi-gear"></i></a>
        </div>
        <div class="col-12">
            <label class="form-label">Prospecto</label>
            <input class="form-control" value="{{ $taskPersonName }}" disabled>
        </div>
        <div class="col-12">
            <label class="form-label">Usuario</label>
            <select name="assigned_user_id" class="form-select">
                <option value="">Sin usuario</option>
                @foreach (($users ?? collect()) as $user)
                    <option value="{{ $user->id }}" @selected((string) $contact->user_id === (string) $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <label class="form-label">Titulo de tarea</label>
            <input name="subject" class="form-control js-task-title" required>
        </div>
        <div class="col-12">
            <label class="form-label">Fecha limite</label>
            <input type="datetime-local" name="activity_at" class="form-control">
        </div>
        <div class="col-12">
            <label class="form-label">Descripcion</label>
            <textarea name="body" rows="4" class="form-control js-task-description"></textarea>
        </div>
        <div class="col-12">
            <div class="form-check form-switch">
                <input class="form-check-input js-task-important" type="checkbox" name="is_important" value="1" id="importantTask{{ $contact->id }}{{ $person?->id ? '_'.$person->id : '' }}">
                <label class="form-check-label" for="importantTask{{ $contact->id }}{{ $person?->id ? '_'.$person->id : '' }}">Es tarea importante</label>
            </div>
        </div>
    </div>

    <div class="modal-footer px-0 pb-0 mt-3">
        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cancelar</button>
        <button class="btn btn-success">Crear tarea</button>
    </div>
</form>
