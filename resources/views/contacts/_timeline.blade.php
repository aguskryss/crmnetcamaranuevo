@php
    $events = collect();
    $eventDate = fn ($date) => $date ?: $contact->created_at;

    $events->push([
        'date' => $eventDate($contact->lead_entered_at),
        'type' => 'Ingreso de prospecto',
        'icon' => 'bi-person-plus-fill',
        'color' => '#2f9ca2',
        'lines' => [
            'Prospecto ingresado al CRM.',
            'Origen: '.($contact->source ?: $contact->acquisitionChannel?->name ?: 'Sin origen'),
        ],
    ]);

    if ($contact->acquisitionChannel) {
        $events->push([
            'date' => $eventDate($contact->lead_entered_at),
            'type' => 'Canal de adquisicion actualizado',
            'icon' => 'bi-check-square-fill',
            'color' => '#a77fd6',
            'lines' => [
                'Accion realizada por: Clienty (automatizacion de sistema)',
                'Canal de adquisicion actual: '.$contact->acquisitionChannel->name,
            ],
        ]);
    }

    if ($contact->assignedUser) {
        $events->push([
            'date' => $eventDate($contact->lead_entered_at),
            'type' => 'Usuario asignado',
            'icon' => 'bi-check-square-fill',
            'color' => '#a77fd6',
            'lines' => [
                'Accion realizada por: Clienty (automatizacion de sistema)',
                'Usuario actual: '.$contact->assignedUser->name,
            ],
        ]);
    }

    if ($contact->status) {
        $events->push([
            'date' => $contact->contact_status_changed_at ?: $eventDate($contact->lead_entered_at),
            'type' => 'Estado actualizado',
            'icon' => 'bi-check-square-fill',
            'color' => $contact->status->color ?: '#0f766e',
            'lines' => [
                'Estado actual: '.$contact->status->name,
                'Dias en estado: '.($contact->status_age ?? 0),
            ],
        ]);
    }

    foreach ($contact->contactTags as $tag) {
        $events->push([
            'date' => $tag->pivot?->created_at ?: $eventDate($contact->lead_entered_at),
            'type' => 'Etiqueta agregada',
            'icon' => 'bi-tag-fill',
            'color' => '#48c77d',
            'tag' => $tag,
            'lines' => [
                'Accion realizada por: Clienty (automatizacion de sistema).',
            ],
        ]);
    }

    foreach ($contact->activities as $activity) {
        $events->push([
            'date' => $eventDate($activity->activity_at),
            'type' => \App\Models\ContactActivity::TYPES[$activity->type] ?? 'Actividad',
            'icon' => match ($activity->type) {
                'call' => 'bi-telephone-fill',
                'email' => 'bi-envelope-fill',
                'meeting' => 'bi-calendar-event-fill',
                'whatsapp' => 'bi-whatsapp',
                'task' => 'bi-check2-square',
                default => 'bi-chat-left-text-fill',
            },
            'color' => '#0ea5b7',
            'lines' => array_filter([
                'Accion realizada por: '.($activity->assignedUser?->name ?: 'Sistema'),
                $activity->prospectContact ? 'Contacto asociado: '.($activity->prospectContact->full_name ?: $activity->prospectContact->email ?: '-') : null,
                $activity->subject,
                $activity->body,
                $activity->is_important ? 'Marcada como importante.' : null,
            ]),
        ]);
    }

    foreach ($contact->quotes as $quote) {
        $products = $quote->products->map(fn ($product) => $product->name.' x '.number_format((float) $product->pivot->quantity, 0))->implode(', ');

        $events->push([
            'date' => $quote->closed_at ?: $quote->sent_at ?: $quote->created_at,
            'type' => $quote->status === 'approved' ? 'Venta realizada' : 'Presupuesto',
            'icon' => 'bi-file-earmark-text-fill',
            'color' => $quote->status === 'approved' ? '#16a34a' : '#f59e0b',
            'lines' => array_filter([
                'Usuario: '.($quote->sentBy?->name ?: '-'),
                $quote->title,
                $quote->currency.' '.number_format($quote->amount, 2).' - '.($quote->status_label ?? $quote->status),
                $products ? 'Productos: '.$products : null,
                $quote->description,
                $quote->next_step ? 'Proximo paso: '.$quote->next_step : null,
            ]),
        ]);
    }

    foreach ($contact->individualEmails ?? [] as $email) {
        $attachments = collect($email->attachments ?? [])->pluck('filename')->filter()->implode(', ');
        $isErrorStatus = in_array($email->status, ['failed', 'bounced', 'complained'], true);
        $statusLabel = [
            'sending' => 'enviandose',
            'sent' => 'enviado',
            'delivered' => 'entregado',
            'opened' => 'abierto',
            'clicked' => 'con click',
            'bounced' => 'rebotado',
            'complained' => 'marcado como spam',
            'failed' => 'con error',
        ][$email->status] ?? $email->status;

        $events->push([
            'date' => $email->sent_at ?: $email->created_at,
            'type' => 'Email '.$statusLabel,
            'icon' => 'bi-envelope-fill',
            'color' => $isErrorStatus ? '#dc3545' : '#d05be3',
            'lines' => array_filter([
                'Accion realizada por: '.($email->user?->name ?: 'Sistema'),
                'Remitente: '.$email->from_name.' <'.$email->from_email.'>',
                'Destinatarios: '.implode(', ', $email->recipients ?? []),
                'Asunto: '.$email->subject,
                $email->is_quote_email ? 'Marcado como email de presupuesto.' : null,
                $attachments ? 'Adjuntos: '.$attachments : null,
                $email->open_count > 0 ? 'Abierto: '.$email->open_count.($email->open_count === 1 ? ' vez' : ' veces').' (ultima '.$email->last_opened_at?->format('d/m/Y H:i').')' : null,
                $email->click_count > 0 ? 'Clicks: '.$email->click_count.' (ultimo '.$email->last_clicked_at?->format('d/m/Y H:i').')' : null,
                $email->error_message ? 'Error: '.$email->error_message : null,
            ]),
            'link' => ['label' => 'Ver detalle y seguimiento', 'url' => route('individual-emails.show', $email)],
        ]);
    }

    foreach ($contact->attachments as $attachment) {
        $events->push([
            'date' => $attachment->created_at,
            'type' => 'Archivo adjunto agregado',
            'icon' => 'bi-paperclip',
            'color' => '#64748b',
            'lines' => [
                'Archivo: '.$attachment->original_name,
                'Tipo: '.($attachment->mime_type ?: '-'),
                'Tamano: '.number_format(($attachment->size ?: 0) / 1024, 1).' KB',
            ],
        ]);
    }

    foreach ($contact->prospectContacts as $person) {
        $events->push([
            'date' => $person->created_at ?: $eventDate($contact->lead_entered_at),
            'type' => $person->is_primary ? 'Contacto principal registrado' : 'Contacto adicional registrado',
            'icon' => 'bi-person-vcard-fill',
            'color' => '#2563eb',
            'lines' => array_filter([
                'Nombre: '.($person->full_name ?: 'Sin nombre'),
                $person->email ? 'Email: '.$person->email : null,
                $person->phone ? 'Telefono: '.$person->phone : null,
            ]),
        ]);
    }

    if ((int) ($contact->quality ?? 0) > 0) {
        $events->push([
            'date' => $contact->updated_at ?: $eventDate($contact->lead_entered_at),
            'type' => 'Calidad actualizada',
            'icon' => 'bi-star-fill',
            'color' => '#fbbf24',
            'lines' => [
                'Calidad actual: '.str_repeat('★', (int) $contact->quality),
            ],
        ]);
    }

    $formatTimelineDate = function ($date): string {
        if (! $date) {
            return '-';
        }

        return $date->format('d/m/Y H:i').' hs.';
    };

    $events = $events->sortByDesc(fn ($event) => optional($event['date'])->timestamp ?? 0)->values();
@endphp

<div class="timeline-modal">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0 text-uppercase fw-bold letter-spaced">Linea de tiempo/historial</h5>
        <button type="button" class="btn btn-sm btn-link text-secondary" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
    </div>

    @forelse ($events as $event)
        <div class="timeline-card">
            <div class="timeline-card-head" style="background: {{ $event['color'] }}">
                <div><i class="bi {{ $event['icon'] }} me-1"></i>{{ $event['type'] }}</div>
                <div>{{ $formatTimelineDate($event['date']) }}</div>
            </div>
            <div class="timeline-card-body">
                @foreach ($event['lines'] as $line)
                    <div class="timeline-line">{{ $line }}</div>
                @endforeach
                @if (isset($event['tag']))
                    <div class="timeline-line">Etiqueta agregada: <span class="status-pill" style="background: {{ $event['tag']->color }}">{{ $event['tag']->name }}</span></div>
                @endif
                @if (isset($event['link']))
                    <div class="timeline-line"><a href="{{ $event['link']['url'] }}">{{ $event['link']['label'] }}</a></div>
                @endif
            </div>
        </div>
    @empty
        <div class="text-secondary text-center py-4">Sin eventos historicos para este prospecto.</div>
    @endforelse
</div>
