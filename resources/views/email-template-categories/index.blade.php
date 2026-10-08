<x-layouts.app heading="Categorias de plantillas" subheading="Clasificacion de plantillas de email">
    <x-slot:actions>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#emailCategoryCreateModal"><i class="bi bi-plus-lg me-1"></i>Nueva categoria</button>
    </x-slot:actions>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between"><strong>Categorias de plantillas</strong><span class="badge rounded-pill text-bg-light">{{ $categories->count() }}</span></div>
        <div class="table-responsive"><table class="table table-hover datatable mb-0" data-dt-columns='["name","templates_count","status","actions"]'>
            <thead class="table-light"><tr><th>Categoria</th><th>Plantillas</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td><span class="status-pill" style="background: {{ $category->color }}">{{ $category->name }}</span></td>
                        <td>{{ $category->templates_count }}</td>
                        <td><span class="badge rounded-pill {{ $category->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $category->is_active ? 'Activa' : 'Inactiva' }}</span></td>
                        <td class="text-end"><div class="table-actions"><button class="table-action-btn edit" data-bs-toggle="modal" data-bs-target="#emailCategoryEditModal{{ $category->id }}"><i class="bi bi-pencil"></i></button><form method="POST" action="{{ route('email-template-categories.destroy', $category) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara la categoria {{ $category->name }}.">@csrf @method('DELETE')<button class="table-action-btn delete"><i class="bi bi-trash"></i></button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-4">No hay categorias.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="modal fade" id="emailCategoryCreateModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Nueva categoria</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><form method="POST" action="{{ route('email-template-categories.store') }}">@include('email-template-categories._form', ['category' => $newCategory])</form></div>
    </div></div></div>
    @foreach ($categories as $category)
        <div class="modal fade" id="emailCategoryEditModal{{ $category->id }}" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Editar categoria</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('email-template-categories.update', $category) }}">@method('PUT') @include('email-template-categories._form', ['category' => $category])</form></div>
        </div></div></div>
    @endforeach
</x-layouts.app>
