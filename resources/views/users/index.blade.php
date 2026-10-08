<x-layouts.app heading="Usuarios" subheading="Equipo comercial y asignaciones">
    <x-slot:actions>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userCreateModal"><i class="bi bi-plus-lg me-1"></i>Nuevo usuario</button>
    </x-slot:actions>

    <form class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-9">
                <label class="form-label small text-secondary">Buscar usuario</label>
                <input name="search" value="{{ request('search') }}" class="form-control" placeholder="Nombre o email">
            </div>
            <div class="col-md-3"><button class="btn btn-outline-secondary w-100">Filtrar</button></div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Usuarios</strong>
            <span class="badge rounded-pill text-bg-light">{{ $users->count() }} usuarios</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable mb-0" data-dt-columns='["name","role","contacts_count","status","actions"]'>
                <thead class="table-light"><tr><th>Usuario</th><th>Rol</th><th>Contactos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong><div class="small text-secondary">{{ $user->email }}</div></td>
            <td>{{ $user->role === 'admin' ? 'Administrador' : 'Usuario' }}</td>
                            <td>{{ $user->contacts_count }}</td>
                            <td>
                                <span class="badge rounded-pill {{ $user->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $user->is_active ? 'Activo' : 'Inactivo' }}</span>
                                @if ($user->receives_leads)
                                    <span class="badge rounded-pill text-bg-primary" title="Los prospectos de empresas nuevas se asignan a este usuario">Recibe leads</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <button class="table-action-btn edit" title="Editar" data-bs-toggle="modal" data-bs-target="#userEditModal{{ $user->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara el usuario {{ $user->name }}. Los contactos asignados quedaran sin usuario.">
                                        @csrf @method('DELETE')
                                        <button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">No hay usuarios.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="userCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Nuevo usuario</h5><div class="small text-secondary">Alta de vendedor o responsable</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('users.store') }}" enctype="multipart/form-data">@include('users._form', ['user' => $newUser])</form></div>
        </div></div>
    </div>

    @foreach ($users as $user)
        <div class="modal fade" id="userEditModal{{ $user->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg"><div class="modal-content">
                <div class="modal-header"><div><h5 class="modal-title">Editar usuario</h5><div class="small text-secondary">{{ $user->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><form method="POST" action="{{ route('users.update', $user) }}" enctype="multipart/form-data">@method('PUT') @include('users._form', ['user' => $user])</form></div>
            </div></div>
        </div>
    @endforeach
</x-layouts.app>
