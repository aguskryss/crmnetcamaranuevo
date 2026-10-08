<x-layouts.app heading="Categorias de etiquetas" subheading="Agrupadores para clasificar etiquetas">
    <x-slot:actions>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryCreateModal"><i class="bi bi-plus-lg me-1"></i>Nueva categoria</button>
    </x-slot:actions>

    <form class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-9">
                <label class="form-label small text-secondary">Buscar categoria</label>
                <input name="search" value="{{ request('search') }}" class="form-control">
            </div>
            <div class="col-md-3"><button class="btn btn-outline-secondary w-100">Filtrar</button></div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Categorias</strong>
            <span class="badge rounded-pill text-bg-light">{{ $categories->count() }} categorias</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable mb-0" data-dt-columns='["name","tags_count","status","actions"]'>
                <thead class="table-light"><tr><th>Categoria</th><th>Etiquetas</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="fw-semibold">{{ $category->name }}</td>
                            <td>{{ $category->tags_count }}</td>
                            <td><span class="badge rounded-pill {{ $category->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $category->is_active ? 'Activa' : 'Inactiva' }}</span></td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <button class="table-action-btn edit" title="Editar" data-bs-toggle="modal" data-bs-target="#categoryEditModal{{ $category->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('contact-tag-categories.destroy', $category) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara la categoria {{ $category->name }}. Las etiquetas asociadas quedaran sin categoria.">
                                        @csrf @method('DELETE')
                                        <button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-4">No hay categorias.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="categoryCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Nueva categoria</h5><div class="small text-secondary">Agrupador de etiquetas</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('contact-tag-categories.store') }}">@include('contact-tag-categories._form', ['category' => $newCategory])</form></div>
        </div></div>
    </div>

    @foreach ($categories as $category)
        <div class="modal fade" id="categoryEditModal{{ $category->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <div class="modal-header"><div><h5 class="modal-title">Editar categoria</h5><div class="small text-secondary">{{ $category->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><form method="POST" action="{{ route('contact-tag-categories.update', $category) }}">@method('PUT') @include('contact-tag-categories._form', ['category' => $category])</form></div>
            </div></div>
        </div>
    @endforeach
</x-layouts.app>
