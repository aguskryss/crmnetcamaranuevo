<x-layouts.app heading="Productos" subheading="Catalogo para detallar presupuestos y ventas">
    <x-slot:actions>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productCreateModal"><i class="bi bi-plus-lg me-1"></i>Nuevo producto</button>
    </x-slot:actions>

    <form class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-9">
                <label class="form-label small text-secondary">Buscar producto</label>
                <input name="search" value="{{ request('search') }}" class="form-control" placeholder="Nombre, SKU o categoria">
            </div>
            <div class="col-md-3"><button class="btn btn-outline-secondary w-100">Filtrar</button></div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Productos</strong>
            <span class="badge rounded-pill text-bg-light">{{ $products->count() }} productos</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable mb-0" data-dt-columns='["name","sku","category","quotes_count","status","actions"]'>
                <thead class="table-light"><tr><th>Producto</th><th>SKU</th><th>Categoria</th><th>Presupuestos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <strong>{{ $product->name }}</strong>
                                @if ($product->description)
                                    <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($product->description, 90) }}</div>
                                @endif
                            </td>
                            <td>{{ $product->sku ?: '-' }}</td>
                            <td>{{ $product->category ?: '-' }}</td>
                            <td>{{ $product->quotes_count }}</td>
                            <td><span class="badge rounded-pill {{ $product->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $product->is_active ? 'Activo' : 'Inactivo' }}</span></td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <button class="table-action-btn edit" title="Editar" data-bs-toggle="modal" data-bs-target="#productEditModal{{ $product->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('products.destroy', $product) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara el producto {{ $product->name }}.">
                                        @csrf @method('DELETE')
                                        <button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No hay productos cargados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="productCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Nuevo producto</h5><div class="small text-secondary">Producto para presupuestos</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('products.store') }}">@include('products._form', ['product' => $newProduct])</form></div>
        </div></div>
    </div>

    @foreach ($products as $product)
        <div class="modal fade" id="productEditModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <div class="modal-header"><div><h5 class="modal-title">Editar producto</h5><div class="small text-secondary">{{ $product->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><form method="POST" action="{{ route('products.update', $product) }}">@method('PUT') @include('products._form', ['product' => $product])</form></div>
            </div></div>
        </div>
    @endforeach
</x-layouts.app>
