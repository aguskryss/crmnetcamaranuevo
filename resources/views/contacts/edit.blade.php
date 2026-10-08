<x-layouts.app heading="Editar contacto" subheading="{{ $contact->name }}">
    <div class="card border-0 shadow-sm"><div class="card-body">
        <form method="POST" action="{{ route('contacts.update', $contact) }}">@method('PUT') @include('contacts._form')</form>
    </div></div>
</x-layouts.app>
