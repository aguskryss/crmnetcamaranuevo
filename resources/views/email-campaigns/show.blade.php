<x-layouts.app heading="{{ $campaign->name }}" subheading="{{ $campaign->subject }}">
    <x-slot:actions>
        <a class="btn btn-outline-success" href="{{ route('email-campaigns.export', $campaign) }}"><i class="bi bi-download me-1"></i>Descargar Excel</a>
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#campaignEditModal"><i class="bi bi-pencil me-1"></i>Editar</button>
        @if($campaign->status === 'draft' && $campaign->recipients->isEmpty())
            <form method="POST" action="{{ route('email-campaigns.send', $campaign) }}" onsubmit="return confirm('Enviar esta campana a los contactos filtrados?')">
                @csrf
                <button class="btn btn-primary"><i class="bi bi-send me-1"></i>Enviar</button>
            </form>
        @endif
        <form method="POST" action="{{ route('email-campaigns.destroy', $campaign) }}" class="js-delete-form" data-confirm-text="Se eliminara la campana {{ $campaign->name }} y su historial de envios.">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Eliminar</button>
        </form>
    </x-slot:actions>
    @php
        $health = $tracking['health'];
        // Eloquent already hydrates these as app-timezone (Argentina) datetimes, so just format them -
        // reinterpreting as UTC here shifted every already-correct time 3 hours into the past.
        $mailingDate = fn ($date, $format = 'd/m/Y H:i') => $date?->format($format);
    @endphp

    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Resumen</div>
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary">Estado</dt><dd class="col-7"><span class="badge badge-stage rounded-pill">{{ $campaign->status_label }}</span></dd>
                        <dt class="col-5 text-secondary">Semaforo</dt><dd class="col-7"><span class="badge rounded-pill {{ $health['class'] }}"><i class="bi {{ $health['icon'] }} me-1"></i>{{ $health['label'] }}</span></dd>
                        <dt class="col-5 text-secondary">Destinatarios</dt><dd class="col-7">{{ $targetCount }}</dd>
                        <dt class="col-5 text-secondary">Remitente</dt><dd class="col-7">{{ $campaign->from_name }} &lt;{{ $campaign->from_email }}&gt;</dd>
                        <dt class="col-5 text-secondary">Audiencia</dt><dd class="col-7">{{ $campaign->audience_label }}</dd>
                        <dt class="col-5 text-secondary">Resultado</dt><dd class="col-7">{{ $campaign->sent_count }} enviados - {{ $campaign->failed_count }} errores</dd>
                        <dt class="col-5 text-secondary">Tasas</dt><dd class="col-7">{{ $tracking['open_rate'] }}% apertura - {{ $tracking['click_rate'] }}% clicks</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Vista HTML</div>
                <div class="card-body"><div class="border rounded p-3 bg-white">{!! str_replace(['{{', '}}'], ['&#123;&#123;', '&#125;&#125;'], $campaign->html_body) !!}</div></div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        @foreach ([
            ['Enviados', $tracking['sent'], 'bi-send-check'],
            ['Entregados', $tracking['delivered'], 'bi-check2-circle'],
            ['Tasa entrega', $tracking['delivery_rate'].'%', 'bi-truck'],
            ['Tasa apertura', $tracking['open_rate'].'%', 'bi-percent'],
            ['Aperturas unicas', $tracking['unique_opens'], 'bi-envelope-open'],
            ['Aperturas totales', $tracking['total_opens'], 'bi-eye'],
            ['Tasa clicks', $tracking['click_rate'].'%', 'bi-percent'],
            ['Clicks unicos', $tracking['unique_clicks'], 'bi-cursor'],
            ['Clicks totales', $tracking['total_clicks'], 'bi-mouse'],
            ['Rebotes', $tracking['bounced'], 'bi-exclamation-triangle'],
            ['Spam', $tracking['complained'], 'bi-shield-exclamation'],
            ['Riesgo', $tracking['risk_rate'].'%', 'bi-activity'],
            ['Bajas', $tracking['unsubscribed'], 'bi-person-dash'],
        ] as [$label, $value, $icon])
            <div class="col-6 col-md-3 col-xl-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-secondary"><i class="bi {{ $icon }} me-1"></i>{{ $label }}</div>
                        <div class="fs-4 fw-semibold">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Destinatarios procesados</span>
            <a class="btn btn-sm btn-outline-success" href="{{ route('email-campaigns.export', $campaign) }}"><i class="bi bi-download me-1"></i>Excel completo</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Destinatario</th>
                        <th>Estado</th>
                        <th>Entregado</th>
                        <th>Abierto</th>
                        <th>Aperturas</th>
                        <th>Clicks</th>
                        <th>Ultima apertura</th>
                        <th>Ultimo click</th>
                        <th>Eventos</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($campaign->recipients as $recipient)
                        <tr>
                            <td>
                                <strong>{{ $recipient->name ?: $recipient->email }}</strong>
                                <div class="small text-secondary">{{ $recipient->email }}{{ $recipient->resend_id ? ' - '.$recipient->resend_id : '' }}</div>
                                @if ($recipient->error_message)<div class="small text-danger">{{ $recipient->error_message }}</div>@endif
                            </td>
                            <td><span class="badge badge-stage rounded-pill">{{ $recipient->status }}</span></td>
                            <td>{{ $mailingDate($recipient->delivered_at) ?: '-' }}</td>
                            <td>
                                @if ($recipient->open_count > 0)
                                    <span class="badge rounded-pill text-bg-success">Si</span>
                                @else
                                    <span class="badge rounded-pill text-bg-secondary">No</span>
                                @endif
                            </td>
                            <td>{{ $recipient->open_count }}{{ $recipient->first_opened_at ? ' desde '.$mailingDate($recipient->first_opened_at, 'd/m H:i') : '' }}</td>
                            <td>{{ $recipient->click_count }}{{ $recipient->first_clicked_at ? ' desde '.$mailingDate($recipient->first_clicked_at, 'd/m H:i') : '' }}</td>
                            <td>{{ $mailingDate($recipient->last_opened_at) ?: '-' }}</td>
                            <td>{{ $mailingDate($recipient->last_clicked_at) ?: '-' }}</td>
                            <td>{{ $recipient->last_event ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-secondary py-4">Todavia no se envio esta campana.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="campaignEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Editar campana</h5><div class="small text-secondary">{{ $campaign->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('email-campaigns.update', $campaign) }}">@method('PUT') @include('email-campaigns._form', ['modal' => true])</form></div>
        </div></div>
    </div>
</x-layouts.app>
