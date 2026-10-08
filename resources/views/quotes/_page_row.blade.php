<div class="d-flex align-items-stretch border-bottom" data-quote-row="{{ $quote->id }}">
    <a class="d-block p-3 text-decoration-none text-body flex-grow-1" href="{{ route('quotes.show', $quote) }}">
        <div class="d-flex justify-content-between"><strong class="js-quote-title">{{ $quote->title }}</strong><span class="js-quote-amount">{{ $quote->amount_label }}</span></div>
        <div class="small text-secondary js-quote-meta">{{ $quote->status_label }} - {{ $quote->type_label }} - {{ $quote->probability }}%</div>
    </a>
    <button type="button" class="btn btn-sm btn-link text-secondary px-2" data-bs-toggle="modal" data-bs-target="#quoteEditModal{{ $quote->id }}" title="Editar presupuesto"><i class="bi bi-pencil"></i></button>
    <button type="button" class="btn btn-sm btn-link text-danger px-2 js-ajax-quote-delete" data-url="{{ route('quotes.destroy', $quote) }}" data-quote-id="{{ $quote->id }}" title="Eliminar presupuesto"><i class="bi bi-trash"></i></button>
</div>
