<x-layouts.app heading="{{ $quote->title }}" subheading="{{ $quote->contact?->name }}">
    <x-slot:actions>
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quoteEditModal"><i class="bi bi-pencil me-1"></i>Editar</button>
        <form method="POST" action="{{ route('quotes.destroy', $quote) }}" class="js-delete-form" data-confirm-text="Se eliminara el presupuesto {{ $quote->title }}.">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Eliminar</button>
        </form>
    </x-slot:actions>
    <div class="row g-4">
        <div class="col-xl-4"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold">Resumen</div><div class="card-body">
            <dl class="row small mb-0">
                <dt class="col-5 text-secondary">Estado</dt><dd class="col-7"><span class="badge badge-stage rounded-pill">{{ $quote->status_label }}</span></dd>
                <dt class="col-5 text-secondary">Tipo</dt><dd class="col-7"><span class="badge rounded-pill {{ $quote->is_rental ? 'text-bg-info' : 'text-bg-light' }}">{{ $quote->type_label }}</span></dd>
                <dt class="col-5 text-secondary">Monto</dt><dd class="col-7">{{ $quote->amount_label }}{{ $quote->is_rental && $quote->rental_installments > 1 ? ' (total '.$quote->currency.' '.number_format($quote->total_rental_amount, 2).')' : '' }}</dd>
                <dt class="col-5 text-secondary">Enviado por</dt><dd class="col-7">{{ $quote->sentBy?->name ?: '-' }}</dd>
                <dt class="col-5 text-secondary">Fecha envio</dt><dd class="col-7">{{ $quote->sent_at?->format('d/m/Y') ?: '-' }}</dd>
                <dt class="col-5 text-secondary">Fecha cierre</dt><dd class="col-7">{{ $quote->closed_at?->format('d/m/Y') ?: '-' }}</dd>
                <dt class="col-5 text-secondary">Probabilidad</dt><dd class="col-7">{{ $quote->probability }}%</dd>
                <dt class="col-5 text-secondary">Valido hasta</dt><dd class="col-7">{{ $quote->valid_until?->format('d/m/Y') ?: '-' }}</dd>
                <dt class="col-5 text-secondary">Contacto</dt><dd class="col-7"><a href="{{ route('contacts.show', $quote->contact) }}">{{ $quote->contact?->name }}</a></dd>
            </dl>
        </div></div></div>
        <div class="col-xl-8"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold">Detalle</div><div class="card-body">
            <p class="text-preline">{{ $quote->description ?: 'Sin descripcion.' }}</p>
            <h6>Productos incluidos</h6>
            <div class="mb-3">
                @forelse ($quote->products as $product)
                    <span class="badge text-bg-light border me-1 mb-1">
                        {{ $product->name }} x {{ rtrim(rtrim(number_format((float) $product->pivot->quantity, 2, '.', ''), '0'), '.') }}
                        @if ($product->pivot->notes) - {{ $product->pivot->notes }} @endif
                    </span>
                @empty
                    <span class="text-secondary">Sin productos detallados.</span>
                @endforelse
            </div>
            <h6>Proximo paso</h6><p class="text-preline mb-0">{{ $quote->next_step ?: 'Sin proximo paso.' }}</p>
        </div></div></div>
        @if ($quote->is_rental)
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                        <span>Cuotas</span>
                        <span class="small text-secondary fw-normal">{{ $quote->installments->whereNotNull('paid_at')->count() }} / {{ $quote->installments->count() }} cobradas</span>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse ($quote->installments as $installment)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>Cuota {{ $installment->number }}</strong>
                                    <span class="text-secondary">- {{ $quote->currency }} {{ number_format((float) $installment->amount, 2) }}</span>
                                    @if ($installment->due_date)
                                        <span class="small text-secondary"> - vence {{ $installment->due_date->format('d/m/Y') }}</span>
                                    @endif
                                </div>
                                <button type="button"
                                    class="btn btn-sm js-toggle-installment {{ $installment->paid_at ? 'btn-success' : 'btn-outline-secondary' }}"
                                    data-url="{{ route('quote-installments.toggle', $installment) }}">
                                    {{ $installment->paid_at ? 'Cobrada' : 'Marcar cobrada' }}
                                </button>
                            </div>
                        @empty
                            <div class="list-group-item text-secondary">Sin cuotas generadas.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="modal fade" id="quoteEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Editar presupuesto</h5><div class="small text-secondary">{{ $quote->title }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('quotes.update', $quote) }}">@method('PUT') @include('quotes._form', ['modal' => true])</form></div>
        </div></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.addEventListener('click', async (event) => {
                const btn = event.target.closest('.js-toggle-installment');
                if (!btn) return;
                event.preventDefault();
                btn.disabled = true;

                try {
                    const response = await fetch(btn.dataset.url, {
                        method: 'PATCH',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                    });
                    const payload = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        throw new Error(payload.message || 'No se pudo actualizar la cuota.');
                    }

                    btn.classList.toggle('btn-success', payload.is_paid);
                    btn.classList.toggle('btn-outline-secondary', !payload.is_paid);
                    btn.textContent = payload.is_paid ? 'Cobrada' : 'Marcar cobrada';
                } catch (error) {
                    alert(error.message);
                } finally {
                    btn.disabled = false;
                }
            });
        });
    </script>
</x-layouts.app>
