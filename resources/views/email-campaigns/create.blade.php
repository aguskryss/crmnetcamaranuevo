<x-layouts.app heading="Nueva campana" subheading="Segmenta contactos y prepara el email">
    <div class="card border-0 shadow-sm"><div class="card-body"><form method="POST" action="{{ route('email-campaigns.store') }}">@include('email-campaigns._form')</form></div></div>
</x-layouts.app>
