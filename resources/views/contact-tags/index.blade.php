<x-layouts.app heading="Etiquetas" subheading="Clasificacion flexible de contactos">
    <x-slot:actions>
        <a class="btn btn-outline-secondary" href="{{ route('contact-tags.export', request()->query()) }}"><i class="bi bi-download me-1"></i>Exportar</a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tagCreateModal"><i class="bi bi-plus-lg me-1"></i>Nueva etiqueta</button>
    </x-slot:actions>

    <form class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-3 align-items-end">
            @php($selectedCategories = (array) request('categories', []))
            <div class="col-lg-3">
                <label class="form-label small text-secondary">Buscar etiqueta</label>
                <input name="search" value="{{ request('search') }}" class="form-control">
            </div>
            <div class="col-lg-3">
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
                    <div class="dropdown-menu p-3 shadow-sm" style="min-width: 280px;">
                        @foreach ($categories as $category)
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="categories[]" value="{{ $category->id }}" id="tagCategoryFilter{{ $category->id }}" @checked(in_array((string) $category->id, array_map('strval', $selectedCategories), true))>
                                <label class="form-check-label" for="tagCategoryFilter{{ $category->id }}">{{ $category->name }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <label class="form-label small text-secondary">Orden</label>
                <select name="order" class="form-select">
                    @foreach ($orders as $key => $label)
                        <option value="{{ $key }}" @selected(request('order', 'name_asc') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 d-flex gap-2">
                <button class="btn btn-outline-secondary flex-fill">Filtrar</button>
                @if (request()->hasAny(['search', 'categories', 'order']))
                    <a class="btn btn-outline-secondary" href="{{ route('contact-tags.index') }}" title="Limpiar filtros"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Etiquetas</strong>
            <span class="badge rounded-pill text-bg-light">{{ $tags->count() }} etiquetas</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable mb-0" data-dt-columns='["name","category.name","last_used_at","contacts_count","status","actions"]'>
                <thead class="table-light"><tr><th>Etiqueta</th><th>Categoria</th><th>Ultima fecha de uso</th><th>Contactos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($tags as $tag)
                        <tr>
                            <td><span class="status-pill" style="background: {{ $tag->color }}">{{ $tag->name }}</span></td>
                            <td>{{ $tag->category?->name ?: 'Sin categoria' }}</td>
                            <td>{{ $tag->last_used_at?->format('d/m/Y') ?: '-' }}</td>
                            <td>{{ $tag->contacts_count }}</td>
                            <td><span class="badge rounded-pill {{ $tag->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $tag->is_active ? 'Activa' : 'Inactiva' }}</span></td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <button class="table-action-btn edit" title="Editar" data-bs-toggle="modal" data-bs-target="#tagEditModal{{ $tag->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('contact-tags.destroy', $tag) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara la etiqueta {{ $tag->name }} de los contactos asociados.">
                                        @csrf @method('DELETE')
                                        <button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No hay etiquetas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="tagCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Nueva etiqueta</h5><div class="small text-secondary">Se usa para clasificar contactos</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('contact-tags.store') }}">@include('contact-tags._form', ['tag' => $newTag, 'categories' => $categories])</form></div>
        </div></div>
    </div>

    @foreach ($tags as $tag)
        <div class="modal fade" id="tagEditModal{{ $tag->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <div class="modal-header"><div><h5 class="modal-title">Editar etiqueta</h5><div class="small text-secondary">{{ $tag->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><form method="POST" action="{{ route('contact-tags.update', $tag) }}">@method('PUT') @include('contact-tags._form', ['tag' => $tag, 'categories' => $categories])</form></div>
            </div></div>
        </div>
    @endforeach
</x-layouts.app>
