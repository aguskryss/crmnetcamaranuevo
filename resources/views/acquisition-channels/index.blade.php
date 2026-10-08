<x-layouts.app heading="Canales" subheading="Origen comercial de los prospectos">
    <x-slot:actions>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#channelCreateModal"><i class="bi bi-plus-lg me-1"></i>Nuevo canal</button>
    </x-slot:actions>

    <form class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-9"><label class="form-label small text-secondary">Buscar canal</label><input name="search" value="{{ request('search') }}" class="form-control"></div>
            <div class="col-md-3"><button class="btn btn-outline-secondary w-100">Filtrar</button></div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Canales de adquisicion</strong><span class="badge rounded-pill text-bg-light">{{ $channels->count() }} canales</span></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 datatable" data-dt-columns='["name","contacts_count","status","actions"]'>
                <thead class="table-light"><tr><th>Canal</th><th>Contactos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($channels as $channel)
                        <tr>
                            <td>{{ $channel->name }}</td>
                            <td>{{ $channel->contacts_count }}</td>
                            <td><span class="badge rounded-pill {{ $channel->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $channel->is_active ? 'Activo' : 'Inactivo' }}</span></td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <button class="table-action-btn edit" title="Editar" data-bs-toggle="modal" data-bs-target="#channelEditModal{{ $channel->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('acquisition-channels.destroy', $channel) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara el canal {{ $channel->name }}. Los contactos asociados quedaran sin canal.">
                                        @csrf @method('DELETE')
                                        <button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-4">No hay canales.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="channelCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Nuevo canal</h5><div class="small text-secondary">Fuente comercial del prospecto</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('acquisition-channels.store') }}">@include('acquisition-channels._form', ['channel' => $newChannel])</form></div>
        </div></div>
    </div>

    @foreach ($channels as $channel)
        <div class="modal fade" id="channelEditModal{{ $channel->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <div class="modal-header"><div><h5 class="modal-title">Editar canal</h5><div class="small text-secondary">{{ $channel->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><form method="POST" action="{{ route('acquisition-channels.update', $channel) }}">@method('PUT') @include('acquisition-channels._form', ['channel' => $channel])</form></div>
            </div></div>
        </div>
    @endforeach
</x-layouts.app>
