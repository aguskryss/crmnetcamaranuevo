@php
    $people = $contact->prospectContacts->sortByDesc('is_primary')->values();
    $emails = collect([$contact->email, $contact->email_2])
        ->merge($people->pluck('email'))
        ->filter()
        ->map(fn ($email) => trim($email))
        ->unique(fn ($email) => mb_strtolower($email))
        ->values();
    $signaturePath = auth()->user()?->email_signature_path;
    $signatureData = null;

    if (auth()->user()?->email_signature_enabled && $signaturePath && \Illuminate\Support\Facades\Storage::exists($signaturePath)) {
        $signatureMime = \Illuminate\Support\Facades\Storage::mimeType($signaturePath) ?: 'image/png';
        $signatureData = 'data:'.$signatureMime.';base64,'.base64_encode(\Illuminate\Support\Facades\Storage::get($signaturePath));
    }
@endphp
<form method="POST" action="{{ route('contacts.individual-emails.store', $contact) }}" class="js-individual-email-form" enctype="multipart/form-data">
    @csrf
    @include('contacts._email_fields', ['contact' => $contact, 'emailTemplates' => $emailTemplates, 'idSuffix' => $contact->id])
</form>
