<form method="POST" action="{{ route('contacts.update', $contact) }}" data-contact-update-form="{{ $contact->id }}">
    @method('PUT')
    @include('contacts._form', ['contact' => $contact, 'categories' => $categories, 'users' => $users, 'contactStatuses' => $contactStatuses, 'acquisitionChannels' => $acquisitionChannels, 'contactTags' => $contactTags, 'modal' => true])
</form>
