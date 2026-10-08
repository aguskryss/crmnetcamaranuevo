@csrf
@php
    $selectedProducts = old('products')
        ? collect(old('products'))->filter(fn ($item) => isset($item['selected']))
        : ($quote->relationLoaded('products') ? $quote->products->keyBy('id') : collect());
    $formId = $quote->id ?: 'new'.uniqid();
    $isRental = (bool) old('is_rental', $quote->is_rental ?? false);
@endphp
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Contacto</label>
        <select name="contact_id" required class="form-select">
            @foreach ($contacts as $contact)
                <option value="{{ $contact->id }}" @selected((int) old('contact_id', $quote->contact_id) === $contact->id)>{{ $contact->name }}{{ $contact->company ? ' - '.$contact->company : '' }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Usuario que envio el presupuesto</label>
        <select name="sent_by_user_id" class="form-select">
            <option value="">Sin usuario</option>
            @foreach ($users ?? [] as $user)
                <option value="{{ $user->id }}" @selected((int) old('sent_by_user_id', $quote->sent_by_user_id) === $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Estado</label>
        <select name="status" class="form-select">
            @foreach ($statuses as $key => $label)
                <option value="{{ $key }}" @selected(old('status', $quote->status) === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Fecha de envio</label>
        <input type="date" name="sent_at" value="{{ old('sent_at', optional($quote->sent_at)->format('Y-m-d') ?: now()->format('Y-m-d')) }}" class="form-control">
    </div>
    <div class="col-md-6">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_rental" value="1" id="quoteIsRental{{ $formId }}" @checked($isRental) onchange="document.getElementById('quoteRentalFields{{ $formId }}').classList.toggle('d-none', !this.checked); document.getElementById('quoteAmountLabel{{ $formId }}').textContent = this.checked ? 'Valor por cuota' : 'Monto presupuestado';">
            <label class="form-check-label" for="quoteIsRental{{ $formId }}">Es una renta (no una venta)</label>
        </div>
    </div>
    <div class="col-md-6 {{ $isRental ? '' : 'd-none' }}" id="quoteRentalFields{{ $formId }}">
        <label class="form-label">Cantidad de cuotas</label>
        <input type="number" min="1" step="1" name="rental_installments" value="{{ old('rental_installments', $quote->rental_installments ?? 1) }}" class="form-control">
        <div class="form-text">El monto de abajo es el valor de cada cuota (no el total del contrato).</div>
        @if ($quote->exists && $quote->installments()->whereNotNull('paid_at')->exists())
            <div class="form-text text-warning">Las cuotas ya cobradas no se modifican. Cambiar el monto solo afecta a las cuotas pendientes; si reducís la cantidad, las que sobren se cancelan.</div>
        @endif
    </div>
    <div class="col-md-8">
        <label class="form-label">Titulo</label>
        <input name="title" value="{{ old('title', $quote->title) }}" required class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label" id="quoteAmountLabel{{ $formId }}">{{ $isRental ? 'Valor por cuota' : 'Monto presupuestado' }}</label>
        <div class="input-group">
            <span class="input-group-text">$</span>
            <input type="number" step="0.01" min="0" name="amount" value="{{ old('amount', $quote->amount ?? 0) }}" required class="form-control">
        </div>
    </div>
    <div class="col-md-4">
        <label class="form-label">Moneda</label>
        <input name="currency" maxlength="3" value="{{ old('currency', $quote->currency ?? 'USD') }}" required class="form-control text-uppercase">
    </div>
    <div class="col-md-4">
        <label class="form-label">Probabilidad %</label>
        <input type="number" min="0" max="100" name="probability" value="{{ old('probability', $quote->probability ?? 25) }}" required class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label">Valido hasta</label>
        <input type="date" name="valid_until" value="{{ old('valid_until', optional($quote->valid_until)->format('Y-m-d')) }}" class="form-control">
    </div>
    <div class="col-12">
        <label class="form-label">Descripcion</label>
        <textarea name="description" rows="4" class="form-control">{{ old('description', $quote->description) }}</textarea>
    </div>
    <div class="col-12">
        <div class="form-section-title d-flex justify-content-between align-items-center">
            <span>Productos incluidos</span>
            <span class="small text-secondary fw-normal">Se usan para estadisticas cuando el presupuesto queda vendido</span>
        </div>
        <div class="border rounded-2 p-2 mt-2" style="max-height: 260px; overflow: auto;">
            @forelse ($products ?? [] as $product)
                @php
                    $selected = $selectedProducts->has($product->id);
                    $pivot = $selectedProducts->get($product->id);
                    $quantity = old("products.{$product->id}.quantity", is_array($pivot) ? ($pivot['quantity'] ?? 1) : ($pivot?->pivot?->quantity ?? 1));
                    $notes = old("products.{$product->id}.notes", is_array($pivot) ? ($pivot['notes'] ?? '') : ($pivot?->pivot?->notes ?? ''));
                @endphp
                <div class="row g-2 align-items-center py-2 border-bottom">
                    <div class="col-md-5">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="products[{{ $product->id }}][selected]" value="1" id="quoteProduct{{ $quote->id ?: 'new' }}{{ $product->id }}" @checked($selected)>
                            <label class="form-check-label" for="quoteProduct{{ $quote->id ?: 'new' }}{{ $product->id }}">
                                <strong>{{ $product->name }}</strong>
                                @if ($product->sku)<span class="small text-secondary">({{ $product->sku }})</span>@endif
                            </label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <input type="number" min="1" step="1" name="products[{{ $product->id }}][quantity]" value="{{ $quantity }}" class="form-control form-control-sm" placeholder="Cant.">
                    </div>
                    <div class="col-md-5">
                        <input name="products[{{ $product->id }}][notes]" value="{{ $notes }}" class="form-control form-control-sm" placeholder="Detalle opcional">
                    </div>
                </div>
            @empty
                <div class="text-secondary p-2">Todavia no hay productos cargados. Crealos desde Productos.</div>
            @endforelse
        </div>
    </div>
    <div class="col-12">
        <label class="form-label">Proximo paso</label>
        <textarea name="next_step" rows="3" class="form-control">{{ old('next_step', $quote->next_step) }}</textarea>
    </div>
</div>
<input type="hidden" name="closed_at" value="{{ old('closed_at', optional($quote->closed_at)->format('Y-m-d H:i:s')) }}">
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    @if ($modal ?? false)
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
    @else
        <a href="{{ route('quotes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    @endif
</div>
