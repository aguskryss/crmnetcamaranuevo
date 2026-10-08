<div class="border rounded-2 p-3 mb-2">
    <div class="d-flex justify-content-between gap-3">
        <div>
            <strong>{{ $quote->title }}</strong>
            <span class="badge {{ ($sale ?? false) ? 'text-bg-success' : 'badge-stage' }} rounded-pill ms-1">{{ $quote->status_label }}</span>
            <span class="badge rounded-pill {{ $quote->is_rental ? 'text-bg-info' : 'text-bg-light' }} ms-1">{{ $quote->type_label }}</span>
        </div>
        <div class="text-end">
            <div class="fw-semibold">{{ $quote->amount_label }}</div>
            <div class="small text-secondary">{{ $quote->sent_at?->format('d/m/Y') ?: $quote->created_at?->format('d/m/Y') }}</div>
        </div>
    </div>
    @if ($quote->description)
        <div class="text-preline mt-2">{{ $quote->description }}</div>
    @endif
    <div class="small text-secondary mt-2">
        Usuario: {{ $quote->sentBy?->name ?: 'Sin usuario' }}
        @if ($quote->closed_at)
            - Cierre: {{ $quote->closed_at?->format('d/m/Y H:i') }} hs.
        @endif
    </div>
    <div class="mt-2">
        @forelse ($quote->products as $product)
            <span class="badge text-bg-light border me-1 mb-1">
                {{ $product->name }} x {{ rtrim(rtrim(number_format((float) $product->pivot->quantity, 2, '.', ''), '0'), '.') }}
                @if ($product->pivot->notes) - {{ $product->pivot->notes }} @endif
            </span>
        @empty
            <span class="small text-secondary">Sin productos detallados.</span>
        @endforelse
    </div>
    <div class="mt-2 text-end">
        <button class="btn btn-sm btn-outline-danger js-ajax-quote-delete" type="button" data-url="{{ route('quotes.destroy', $quote) }}" data-contact-id="{{ $contact->id }}">Eliminar</button>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#quoteEdit{{ $quote->id }}">Editar</button>
    </div>
    <div class="collapse mt-2" id="quoteEdit{{ $quote->id }}">
        <form method="POST" action="{{ route('quotes.update', $quote) }}" class="border rounded-2 p-3 js-ajax-quote-form" data-skip-loading="true">
            @method('PUT')
            @include('quotes._form', [
                'quote' => $quote,
                'contacts' => collect([$contact]),
                'modal' => true,
            ])
        </form>
    </div>
</div>
