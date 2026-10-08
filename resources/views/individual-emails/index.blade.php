<x-layouts.app heading="Emails individuales" subheading="Seguimiento de envios uno a uno desde la ficha de contacto">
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
        // Eloquent already hydrates these as app-timezone (Argentina) datetimes, so just format them -
        // reinterpreting as UTC here shifted every already-correct time 3 hours into the past.
        $mailingDate = fn ($date, $format = 'd/m/Y H:i') => $date?->format($format);
    @endphp

    <div class="row g-3 mb-1">
        @foreach ([
            ['Enviados', $summary['total'], 'bi-send-check'],
            ['Entregados', $summary['delivered'], 'bi-check2-circle'],
            ['Abiertos', $summary['opened'], 'bi-envelope-open'],
            ['Con click', $summary['clicked'], 'bi-cursor'],
            ['Rebotados', $summary['bounced'], 'bi-exclamation-triangle'],
            ['Fallidos', $summary['failed'], 'bi-x-octagon'],
        ] as [$label, $value, $icon])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-secondary"><i class="bi {{ $icon }} me-1"></i>{{ $label }}</div>
                        <div class="fs-4 fw-semibold">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mt-3">
        <div class="card-header bg-white">
            <form method="GET" class="row gy-2 gx-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-0">Estado</label>
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Todos</option>
                        @foreach (['sending' => 'Enviando', 'sent' => 'Enviado', 'delivered' => 'Entregado', 'opened' => 'Abierto', 'clicked' => 'Con click', 'bounced' => 'Rebotado', 'complained' => 'Spam', 'failed' => 'Fallo'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($users->isNotEmpty())
                    <div class="col-auto">
                        <label class="form-label small text-secondary mb-0">Usuario</label>
                        <select name="user_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if (request('status') || request('user_id'))
                    <div class="col-auto">
                        <a href="{{ route('individual-emails.index') }}" class="btn btn-sm btn-outline-secondary">Limpiar filtros</a>
                    </div>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Contacto</th>
                        <th>Destinatarios</th>
                        <th>Asunto</th>
                        <th>Usuario</th>
                        <th>Estado</th>
                        <th>Abierto</th>
                        <th>Clicks</th>
                        <th>Ultima apertura</th>
                        <th>Ultimo click</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($emails as $email)
                        <tr>
                            <td>{{ $mailingDate($email->sent_at ?: $email->created_at) }}</td>
                            <td>
                                @if ($email->contact)
                                    <a class="js-open-contact-modal text-decoration-none fw-semibold" href="{{ route('contacts.show', $email->contact) }}" data-contact-modal="sheet" data-contact-id="{{ $email->contact->id }}" data-contact-name="{{ $email->contact->full_name }}">{{ $email->contact->full_name ?: $email->contact->company }}</a>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                            <td class="small">{{ implode(', ', $email->recipients ?? []) }}</td>
                            <td>
                                <a class="text-decoration-none" href="{{ route('individual-emails.show', $email) }}">{{ $email->subject }}</a>
                                @if ($email->is_quote_email)<span class="badge rounded-pill text-bg-light ms-1">Presupuesto</span>@endif
                            </td>
                            <td class="small">{{ $email->user?->name ?: '-' }}</td>
                            <td>
                                @php([$badgeClass, $badgeLabel] = $statusBadge($email->status))
                                <span class="badge rounded-pill {{ $badgeClass }}">{{ $badgeLabel }}</span>
                                @if ($email->error_message)<div class="small text-danger">{{ \Illuminate\Support\Str::limit($email->error_message, 60) }}</div>@endif
                            </td>
                            <td>
                                @if ($email->open_count > 0)
                                    <span class="badge rounded-pill text-bg-success">Si</span> {{ $email->open_count }}
                                @else
                                    <span class="badge rounded-pill text-bg-secondary">No</span>
                                @endif
                            </td>
                            <td>
                                @if ($email->click_count > 0)
                                    <span class="badge rounded-pill text-bg-success">Si</span> {{ $email->click_count }}
                                @else
                                    <span class="badge rounded-pill text-bg-secondary">No</span>
                                @endif
                            </td>
                            <td>{{ $mailingDate($email->last_opened_at) ?: '-' }}</td>
                            <td>{{ $mailingDate($email->last_clicked_at) ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-secondary py-4">Todavia no se enviaron emails individuales.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
