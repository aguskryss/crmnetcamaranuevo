<x-layouts.app heading="Presupuestos" subheading="Pipeline comercial y estados de cierre">
    <x-slot:actions><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quoteCreateModal"><i class="bi bi-plus-lg me-1"></i>Nuevo presupuesto</button></x-slot:actions>
    <form class="card border-0 shadow-sm mb-4"><div class="card-body row g-3 align-items-end">
        <div class="col-md-6">
            <label class="form-label small text-secondary">Buscar presupuesto</label>
            <div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-search"></i></span><input name="search" value="{{ request('search') }}" placeholder="Titulo, contacto o empresa" class="form-control"></div>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-secondary">Estado</label>
            <select name="status" class="form-select"><option value="">Todos los estados</option>@foreach ($statuses as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-secondary">Tipo</label>
            <select name="is_rental" class="form-select">
                <option value="">Ventas y rentas</option>
                <option value="0" @selected(request('is_rental') === '0')>Solo ventas</option>
                <option value="1" @selected(request('is_rental') === '1')>Solo rentas</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-secondary">Mes</label>
            <select name="month" class="form-select">
                <option value="">Todos los meses</option>
                @foreach ($months as $key => $label)
                    <option value="{{ $key }}" @selected((int) request('month') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-secondary">Año</label>
            <select name="year" class="form-select">
                <option value="">Todos los años</option>
                @foreach ($availableYears as $year)
                    <option value="{{ $year }}" @selected((int) request('year') === $year)>{{ $year }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><button class="btn btn-outline-secondary w-100">Filtrar</button></div>
    </div></form>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Pipeline</strong>
            <span class="badge rounded-pill text-bg-light">{{ $quotes->count() }} presupuestos</span>
        </div>
        <div class="table-responsive"><table class="table table-hover datatable mb-0" data-dt-columns='["title","contact.name","status","type_label","amount","probability","date","actions"]' data-dt-order='[[6,"desc"]]'>
        <thead class="table-light"><tr><th>Presupuesto</th><th>Contacto</th><th>Estado</th><th>Tipo</th><th>Monto</th><th>Prob.</th><th>Fecha</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
            @forelse ($quotes as $quote)
                <tr>
                    <td><a class="fw-semibold text-decoration-none" href="{{ route('quotes.show', $quote) }}">{{ $quote->title }}</a><div class="small text-secondary">{{ $quote->next_step ?: 'Sin proximo paso' }}</div></td>
                    <td>{{ $quote->contact?->full_name }}{{ $quote->contact?->company ? ' - '.$quote->contact->company : '' }}</td>
                    <td><span class="badge badge-stage rounded-pill">{{ $quote->status_label }}</span></td>
                    <td><span class="badge rounded-pill {{ $quote->is_rental ? 'text-bg-info' : 'text-bg-light' }}">{{ $quote->type_label }}</span></td>
                    <td class="fw-semibold">{{ $quote->amount_label }}</td>
                    <td><div class="progress" style="height: 8px; min-width: 90px;"><div class="progress-bar" style="width: {{ $quote->probability }}%"></div></div><div class="small text-secondary">{{ $quote->probability }}%</div></td>
                    <td class="text-nowrap" data-order="{{ ($quote->sent_at ?? $quote->created_at)->format('YmdHis') }}">{{ ($quote->sent_at ?? $quote->created_at)->format('d/m/Y') }}</td>
                    <td class="text-end"><div class="table-actions"><a class="table-action-btn view" title="Ver" href="{{ route('quotes.show', $quote) }}"><i class="bi bi-eye"></i></a><button type="button" class="table-action-btn edit js-open-quote-edit" title="Editar" data-url="{{ route('quotes.edit', $quote) }}" data-title="{{ $quote->title }}"><i class="bi bi-pencil"></i></button><form method="POST" action="{{ route('quotes.destroy', $quote) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara el presupuesto {{ $quote->title }}.">@csrf @method('DELETE')<button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button></form></div></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">No hay presupuestos cargados.</td></tr>
            @endforelse
        </tbody>
    </table></div></div>

    <div class="modal fade" id="quoteCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Nuevo presupuesto</h5><div class="small text-secondary">Crea una oportunidad para el pipeline</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('quotes.store') }}">@include('quotes._form', ['quote' => $newQuote, 'contacts' => $contacts, 'statuses' => $statuses, 'modal' => true])</form></div>
        </div></div>
    </div>

    {{-- Un unico modal de edicion: el formulario se pide al servidor al abrirlo. Antes se
    renderizaba un modal completo (todos los contactos + todos los productos) por cada fila,
    lo que hacia la pagina enorme y lentisima. --}}
    <div class="modal fade" id="quoteEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Editar presupuesto</h5><div class="small text-secondary js-quote-edit-title"></div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body js-quote-edit-body"></div>
        </div></div>
    </div>

    <script>
        (() => {
            const modalEl = document.getElementById('quoteEditModal');
            const body = modalEl.querySelector('.js-quote-edit-body');
            const titleEl = modalEl.querySelector('.js-quote-edit-title');
            const loading = '<div class="text-center text-secondary py-5"><div class="spinner-border spinner-border-sm me-2"></div>Cargando...</div>';
            let requestToken = 0;

            document.addEventListener('click', async (event) => {
                const btn = event.target.closest('.js-open-quote-edit');
                if (!btn) return;
                event.preventDefault();

                const token = ++requestToken;
                titleEl.textContent = btn.dataset.title || '';
                body.innerHTML = loading;
                bootstrap.Modal.getOrCreateInstance(modalEl).show();

                try {
                    const response = await fetch(btn.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!response.ok) throw new Error();
                    const html = await response.text();
                    if (token !== requestToken) return;
                    body.innerHTML = html;
                } catch (error) {
                    if (token !== requestToken) return;
                    body.innerHTML = '<div class="alert alert-danger mb-0">No se pudo cargar el presupuesto.</div>';
                }
            });

            modalEl.addEventListener('hidden.bs.modal', () => { body.innerHTML = ''; });
        })();
    </script>
</x-layouts.app>
