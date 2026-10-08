<x-layouts.app heading="Editar presupuesto" subheading="{{ $quote->title }}">
    <div class="card border-0 shadow-sm"><div class="card-body"><form method="POST" action="{{ route('quotes.update', $quote) }}">@method('PUT') @include('quotes._form')</form></div></div>
</x-layouts.app>
