<x-layouts.app heading="Plantillas de tareas" subheading="Titulos, descripcion y vencimientos para tareas comerciales">
    <x-slot:actions>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#templateCreateModal"><i class="bi bi-plus-lg me-1"></i>Nueva plantilla</button>
    </x-slot:actions>

    <form class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label small text-secondary">Orden</label>
                <select name="sort" class="form-select">
                    <option value="name_asc" @selected($sort === 'name_asc')>Orden: Nombre asc.</option>
                    <option value="name_desc" @selected($sort === 'name_desc')>Orden: Nombre desc.</option>
                    <option value="due_asc" @selected($sort === 'due_asc')>Orden: Vencimiento asc.</option>
                    <option value="due_desc" @selected($sort === 'due_desc')>Orden: Vencimiento desc.</option>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small text-secondary">Buscar</label>
                <input name="search" value="{{ request('search') }}" class="form-control">
            </div>
            <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filtrar</button></div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Plantillas</strong>
            <span class="badge rounded-pill text-bg-light">{{ $templates->count() }} plantillas</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable mb-0" data-dt-columns='["name","title","description","due_label","status","actions"]'>
                <thead class="table-light">
                    <tr>
                        <th>Nombre de plantilla</th>
                        <th>Titulo</th>
                        <th>Descripcion</th>
                        <th>Vencimiento</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($templates as $template)
                        <tr>
                            <td class="fw-semibold">{{ $template->name }}</td>
                            <td>
                                {{ $template->title }}
                                @if ($template->is_important)<div class="mt-2"><span class="badge text-bg-danger">Importante</span></div>@endif
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($template->description, 90) ?: '-' }}</td>
                            <td>{{ $template->due_label }}</td>
                            <td><span class="badge rounded-pill {{ $template->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $template->is_active ? 'Activa' : 'Inactiva' }}</span></td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <button class="table-action-btn edit" title="Editar" data-bs-toggle="modal" data-bs-target="#templateEditModal{{ $template->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('task-templates.destroy', $template) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara la plantilla {{ $template->name }}.">
                                        @csrf @method('DELETE')
                                        <button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No hay plantillas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="templateCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Nueva plantilla</h5><div class="small text-secondary">Datos base para crear tareas</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('task-templates.store') }}">@include('task-templates._form', ['template' => $newTemplate])</form></div>
        </div></div>
    </div>

    @foreach ($templates as $template)
        <div class="modal fade" id="templateEditModal{{ $template->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg"><div class="modal-content">
                <div class="modal-header"><div><h5 class="modal-title">Editar plantilla</h5><div class="small text-secondary">{{ $template->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><form method="POST" action="{{ route('task-templates.update', $template) }}">@method('PUT') @include('task-templates._form', ['template' => $template])</form></div>
            </div></div>
        </div>
    @endforeach
</x-layouts.app>
