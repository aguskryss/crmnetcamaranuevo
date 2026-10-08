<x-layouts.app heading="Nuevo contacto" subheading="Carga un contacto comercial">
    <div class="card border-0 shadow-sm"><div class="card-body">
        <form method="POST" action="{{ route('contacts.store') }}">@include('contacts._form')</form>
    </div></div>
</x-layouts.app>
