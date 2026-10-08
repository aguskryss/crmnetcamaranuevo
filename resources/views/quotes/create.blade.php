<x-layouts.app heading="Nuevo presupuesto" subheading="Oportunidad comercial">
    <div class="card border-0 shadow-sm"><div class="card-body"><form method="POST" action="{{ route('quotes.store') }}">@include('quotes._form')</form></div></div>
</x-layouts.app>
