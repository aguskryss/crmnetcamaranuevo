<x-layouts.app heading="{{ $email->subject }}" subheading="Email individual - {{ $email->contact?->full_name ?: implode(', ', $email->recipients ?? []) }}">
    <x-slot:actions>
        <a class="btn btn-outline-secondary" href="{{ route('individual-emails.index') }}"><i class="bi bi-arrow-left me-1"></i>Volver al listado</a>
        @if ($email->contact)
            <a class="btn btn-outline-primary js-open-contact-modal" href="{{ route('contacts.show', $email->contact) }}" data-contact-modal="sheet" data-contact-id="{{ $email->contact->id }}" data-contact-name="{{ $email->contact->full_name }}"><i class="bi bi-person-lines-fill me-1"></i>Ver contacto</a>
        @endif
    </x-slot:actions>
    @php
        $statusBadge = fn ($status) => match ($status) {
            'sent' => ['bg-info-subtle text-info-emphasis', 'Enviado'],
            'delivered' => ['bg-primary-subtle text-primary-emphasis', 'Entregado'],
            'opened' => ['bg-success-subtle text-success-emphasis', 'Abierto'],
            'clicked' => ['bg-success text-white', 'Click'],
            'bounced' => ['bg-warning-subtle text-warning-emphasis', 'Rebotado'],
            'complained' => ['bg-danger-subtle text-danger-emphasis', 'Spam'],
            'failed' => ['bg-danger text-white', 'Fallo'],
            'sending' => ['bg-secondary-subtle text-secondary-emphasis', 'Enviando'],
            default => ['bg-light text-dark', ucfirst($status)],
        };
        [$badgeClass, $badgeLabel] = $statusBadge($email->status);
        // Eloquent already hydrates these as app-timezone (Argentina) datetimes, so just format them -
        // reinterpreting as UTC here shifted every already-correct time 3 hours into the past.
        $mailingDate = fn ($date, $format = 'd/m/Y H:i:s') => $date?->format($format);
    @endphp

    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Resumen</div>
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary">Estado</dt><dd class="col-7"><span class="badge rounded-pill {{ $badgeClass }}">{{ $badgeLabel }}</span></dd>
                        <dt class="col-5 text-secondary">Destinatarios</dt><dd class="col-7">{{ implode(', ', $email->recipients ?? []) }}</dd>
                        <dt class="col-5 text-secondary">Remitente</dt><dd class="col-7">{{ $email->from_name }} &lt;{{ $email->from_email }}&gt;</dd>
                        <dt class="col-5 text-secondary">Usuario</dt><dd class="col-7">{{ $email->user?->name ?: '-' }}</dd>
                        <dt class="col-5 text-secondary">Contacto</dt><dd class="col-7">{{ $email->contact?->full_name ?: '-' }}</dd>
                        <dt class="col-5 text-secondary">Enviado</dt><dd class="col-7">{{ $mailingDate($email->sent_at) ?: '-' }}</dd>
                        <dt class="col-5 text-secondary">Entregado</dt><dd class="col-7">{{ $mailingDate($email->delivered_at) ?: '-' }}</dd>
                        @if ($email->error_message)
                            <dt class="col-5 text-secondary">Error</dt><dd class="col-7 text-danger">{{ $email->error_message }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Vista HTML</div>
                <div class="card-body"><div class="border rounded p-3 bg-white">{!! $email->html_body !!}</div></div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        @foreach ([
            ['Aperturas', $email->open_count, 'bi-envelope-open'],
            ['Primera apertura', $mailingDate($email->first_opened_at, 'd/m H:i') ?: '-', 'bi-eye'],
            ['Ultima apertura', $mailingDate($email->last_opened_at, 'd/m H:i') ?: '-', 'bi-eye'],
            ['Clicks', $email->click_count, 'bi-cursor'],
            ['Primer click', $mailingDate($email->first_clicked_at, 'd/m H:i') ?: '-', 'bi-mouse'],
            ['Ultimo click', $mailingDate($email->last_clicked_at, 'd/m H:i') ?: '-', 'bi-mouse'],
            ['Rebotes', $email->bounce_count, 'bi-exclamation-triangle'],
            ['Spam', $email->complaint_count, 'bi-shield-exclamation'],
        ] as [$label, $value, $icon])
            <div class="col-6 col-md-3 col-xl-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-secondary"><i class="bi {{ $icon }} me-1"></i>{{ $label }}</div>
                        <div class="fs-5 fw-semibold">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($email->attachments)
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white fw-semibold">Adjuntos</div>
            <div class="card-body small">{{ collect($email->attachments)->pluck('filename')->filter()->implode(', ') ?: '-' }}</div>
        </div>
    @endif

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white fw-semibold">Eventos registrados</div>
        <div class="list-group list-group-flush">
            @forelse ($email->events as $event)
                <div class="list-group-item">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <strong>{{ $event->event_type }}</strong>
                        <span class="small text-secondary">{{ $mailingDate($event->event_created_at ?: $event->created_at) }}</span>
                    </div>
                    <div class="small text-secondary">
                        {{ $event->email ?: 'Sin email' }}
                        {{ $event->url ? ' - '.$event->url : '' }}
                        {{ $event->ip ? ' - IP '.$event->ip : '' }}
                    </div>
                </div>
            @empty
                <div class="list-group-item text-secondary">Todavia no llegaron eventos de seguimiento para este email.</div>
            @endforelse
        </div>
    </div>
</x-layouts.app>
