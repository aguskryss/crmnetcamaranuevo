<form method="POST" action="{{ route('quotes.update', $quote) }}">@method('PUT') @include('quotes._form', ['modal' => true])</form>
