<x-layouts.app heading="Estados" subheading="Etapas comerciales para prospectos">
    <x-slot:actions>
        <a class="btn btn-outline-secondary" href="{{ route('contact-statuses.export', request()->query()) }}"><i class="bi bi-download me-1"></i>Exportar</a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#statusCreateModal"><i class="bi bi-plus-lg me-1"></i>Nuevo estado</button>
    </x-slot:actions>

    <form class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-3 align-items-end">
            @php($selectedCategories = (array) request('categories', []))
            <div class="col-lg-6">
                <label class="form-label small text-secondary">Buscar estado</label>
                <input name="search" value="{{ request('search') }}" class="form-control">
            </div>
            <div class="col-lg-4">
                <label class="form-label small text-secondary">Categorias</label>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary w-100 d-flex justify-content-between align-items-center" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <span>
                            @if (count($selectedCategories))
                                {{ count($selectedCategories) }} seleccionada{{ count($selectedCategories) > 1 ? 's' : '' }}
                            @else
                                Categorias: todas
                            @endif
                        </span>
                        <i class="bi bi-chevron-down small"></i>
                    </button>
                    <div class="dropdown-menu p-3 shadow-sm" style="min-width: 260px;">
                        @foreach ($categories as $key => $label)
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="categories[]" value="{{ $key }}" id="categoryFilter{{ md5($key) }}" @checked(in_array($key, $selectedCategories, true))>
                                <label class="form-check-label" for="categoryFilter{{ md5($key) }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-lg-2 d-flex gap-2">
                <button class="btn btn-outline-secondary flex-fill">Filtrar</button>
                @if (request()->hasAny(['search', 'categories']))
                    <a class="btn btn-outline-secondary" href="{{ route('contact-statuses.index') }}" title="Limpiar filtros"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Estados</strong><span class="badge rounded-pill text-bg-light">{{ $statuses->count() }} estados</span></div>
        <div class="table-responsive">
            <table class="table table-hover datatable mb-0" data-dt-columns='["name","category","sale_probability","contacts_count","status","actions"]'>
                <thead class="table-light"><tr><th>Estado</th><th>Categoria</th><th>Probabilidad</th><th>Contactos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($statuses as $status)
                        <tr>
                            <td><span class="status-pill" style="background: {{ $status->color }}">{{ $status->name }}</span></td>
                            <td>{{ $status->category ?: '-' }}</td>
                            <td>{{ $status->sale_probability }}%</td>
                            <td>{{ $status->contacts_count }}</td>
                            <td><span class="badge rounded-pill {{ $status->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $status->is_active ? 'Activo' : 'Inactivo' }}</span></td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <button class="table-action-btn edit" title="Editar" data-bs-toggle="modal" data-bs-target="#statusEditModal{{ $status->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('contact-statuses.destroy', $status) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara el estado {{ $status->name }}. Los contactos asociados quedaran sin estado.">
                                        @csrf @method('DELETE')
                                        <button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No hay estados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="statusCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Nuevo estado</h5><div class="small text-secondary">Etapa y probabilidad comercial</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('contact-statuses.store') }}">@include('contact-statuses._form', ['status' => $newStatus, 'categories' => $categories])</form></div>
        </div></div>
    </div>

    @foreach ($statuses as $status)
        <div class="modal fade" id="statusEditModal{{ $status->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg"><div class="modal-content">
                <div class="modal-header"><div><h5 class="modal-title">Editar estado</h5><div class="small text-secondary">{{ $status->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><form method="POST" action="{{ route('contact-statuses.update', $status) }}">@method('PUT') @include('contact-statuses._form', ['status' => $status, 'categories' => $categories])</form></div>
            </div></div>
        </div>
    @endforeach
</x-layouts.app>
