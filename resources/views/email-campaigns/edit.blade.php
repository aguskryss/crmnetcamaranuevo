<x-layouts.app heading="Editar campana" subheading="{{ $campaign->name }}">
    <div class="card border-0 shadow-sm"><div class="card-body"><form method="POST" action="{{ route('email-campaigns.update', $campaign) }}">@method('PUT') @include('email-campaigns._form')</form></div></div>
</x-layouts.app>
