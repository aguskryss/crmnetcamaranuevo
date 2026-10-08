@php
    $empty = '<<Sin valor>>';
    $value = fn ($item) => filled($item) ? $item : $empty;
    $prospectId = $contact->external_prospect_id ?: $contact->id;
    $quality = max(0, min(3, (int) ($contact->quality ?? 0)));
    $phone = preg_replace('/\D+/', '', (string) ($contact->whatsapp ?: $contact->phone));
    $customFields = [
        ['label' => 'Direccion', 'field' => 'address', 'value' => $contact->address],
        ['label' => 'Pais', 'field' => 'country', 'value' => $contact->country],
        ['label' => 'Tipo', 'field' => 'type', 'value' => $contact->type],
        ['label' => 'URL', 'field' => 'url', 'value' => $contact->url],
        ['label' => 'Vertical', 'field' => 'vertical', 'value' => $contact->vertical],
        ['label' => 'Cargo', 'field' => 'position', 'value' => $contact->position],
        ['label' => 'FECHA FIN SOPORTE 1', 'field' => 'support_end_date_1', 'value' => $contact->support_end_date_1?->format('d/m/Y'), 'raw' => $contact->support_end_date_1?->format('Y-m-d')],
        ['label' => 'FECHA SIN SOPORTE 2', 'field' => 'support_end_date_2', 'value' => $contact->support_end_date_2?->format('d/m/Y'), 'raw' => $contact->support_end_date_2?->format('Y-m-d')],
        ['label' => 'FECHA SIN SOPORTE 3', 'field' => 'support_end_date_3', 'value' => $contact->support_end_date_3?->format('d/m/Y'), 'raw' => $contact->support_end_date_3?->format('Y-m-d')],
        ['label' => 'SI ES CANAL DE DISTRIBUCION VA SUS CLIENTES FINALES', 'field' => 'distribution_final_clients', 'value' => $contact->distribution_final_clients],
    ];
    $otherFields = collect(preg_split('/\r\n|\r|\n/', (string) $contact->other_fields))->map(fn ($item) => trim($item))->filter()->values();
    $tasks = ($contact->relationLoaded('activities') ? $contact->activities : collect())
        ->where('type', 'task')
        ->sortBy(fn ($task) => optional($task->activity_at)->timestamp ?? PHP_INT_MAX)
        ->values();
    $notes = ($contact->relationLoaded('activities') ? $contact->activities : collect())
        ->where('type', 'note')
        ->sortByDesc(fn ($note) => optional($note->activity_at)->timestamp ?? 0)
        ->values();
    $quotes = $contact->relationLoaded('quotes') ? $contact->quotes : collect();
    $openQuotes = $quotes->reject(fn ($quote) => $quote->status === 'approved')->values();
    $wonQuotes = $quotes->where('status', 'approved')->values();
    $attachments = $contact->relationLoaded('attachments') ? $contact->attachments->sortByDesc('created_at')->values() : collect();
    $taskTemplateOptions = ($taskTemplates ?? collect())->map(fn ($template) => [
        'id' => $template->id,
        'name' => $template->name,
        'title' => $template->title,
        'description' => $template->description,
        'due_days' => $template->due_days,
        'due_time' => $template->due_time ? substr($template->due_time, 0, 5) : '',
        'is_important' => $template->is_important,
    ])->values();
    $prospectContacts = $contact->relationLoaded('prospectContacts') ? $contact->prospectContacts : collect();
    if ($prospectContacts->isEmpty()) {
        $prospectContacts = collect([
            new \App\Models\ProspectContact([
                'name' => $contact->name,
                'last_name' => $contact->last_name,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'is_primary' => true,
            ]),
        ]);

        if (filled($contact->email_2) || filled($contact->phone_2)) {
            $prospectContacts->push(new \App\Models\ProspectContact([
                'email' => $contact->email_2,
                'phone' => $contact->phone_2,
                'is_primary' => false,
            ]));
        }
    }
@endphp

<div class="prospect-sheet">
    {{-- Hidden form used only as a field/option source for the double-click inline editors above. --}}
    <form method="POST" action="{{ route('contacts.update', $contact) }}" data-contact-update-form="{{ $contact->id }}" class="d-none" aria-hidden="true">
        @method('PUT')
        @include('contacts._form', ['modal' => true])
    </form>

    <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
        <h5 class="mb-0 text-uppercase fw-bold letter-spaced">Ficha del prospecto (ID: {{ $prospectId }})</h5>
        <div class="d-flex align-items-center gap-1">
            @if ($contact->email)<a class="btn btn-sm btn-outline-secondary action-square text-purple" href="mailto:{{ $contact->email }}"><i class="bi bi-envelope-fill"></i></a>@endif
            @if ($phone)<a class="btn btn-sm btn-outline-success action-square" href="https://wa.me/{{ $phone }}" target="_blank"><i class="bi bi-whatsapp"></i></a>@endif
            <button class="btn btn-sm btn-outline-primary action-square js-open-contact-modal" type="button" data-contact-modal="edit" data-contact-id="{{ $contact->id }}" data-contact-name="{{ $contact->name }}"><i class="bi bi-pencil"></i></button>
            <button type="button" class="btn btn-sm btn-link text-secondary action-square" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
        </div>
    </div>

    <div class="border rounded-2 p-3 mb-3">
        <div class="row g-3">
            <div class="col-md-6">
                <div><strong>Estado:</strong>
                    <span class="js-inline-edit inline-editable ms-1" data-contact-id="{{ $contact->id }}" data-field="contact_status_id" data-type="select" data-value="{{ $contact->contact_status_id }}" data-empty="{{ $empty }}" title="Doble click para editar">
                        @if ($contact->status)
                            <span class="status-pill" style="background: {{ $contact->status->color }}">{{ $contact->status->name }}</span>
                        @else
                            {{ $empty }}
                        @endif
                    </span>
                    <span class="badge rounded-pill text-bg-primary ms-1">{{ $contact->status_age !== null ? $contact->status_age.' días' : '0 días' }}</span>
                </div>
                <div class="mt-2"><strong>Asignado a:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="user_id" data-type="select" data-value="{{ $contact->user_id }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->assignedUser?->name) }}</span></div>
                <div class="mt-2"><strong>Fecha de ingreso:</strong> {{ $contact->lead_entered_at?->format('d/m/Y H:i') ?: $contact->created_at?->format('d/m/Y H:i') }} hs.</div>
                <div class="mt-2"><strong>Canal de adquisicion:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="acquisition_channel_id" data-type="select" data-value="{{ $contact->acquisition_channel_id }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->acquisitionChannel?->name) }}</span></div>
                <div class="mt-2"><strong>Landing page:</strong> {{ $value($contact->landing_page) }}</div>
            </div>
            <div class="col-md-6">
                <div><strong>Calidad:</strong>
                    <span class="quality-stars js-quality-stars" data-url="{{ route('contacts.quality', $contact) }}" data-quality="{{ $quality }}">
                        @foreach ([1 => 'Calidad baja', 2 => 'Calidad media', 3 => 'Calidad alta'] as $score => $title)
                            <button type="button" class="quality-star {{ $score <= $quality ? 'active' : '' }}" data-score="{{ $score }}" title="{{ $title }}">★</button>
                        @endforeach
                    </span>
                </div>
                <div class="mt-2"><strong>Empresa:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="company" data-value="{{ $contact->company }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->company) }}</span></div>
                <div class="mt-2"><strong>Categoria:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="contact_category_id" data-type="select" data-value="{{ $contact->contact_category_id }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $contact->category_label }}</span></div>
                <div class="mt-2"><strong>Origen:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="source" data-value="{{ $contact->source }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->source) }}</span></div>
            </div>
        </div>
    </div>

    <div class="sheet-section-title">
        <span>Contactos ({{ $prospectContacts->count() }})</span>
        <button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#prospectContactCreate{{ $contact->id }}" title="Agregar nuevo contacto">Agregar</button>
    </div>
    <div class="collapse" id="prospectContactCreate{{ $contact->id }}">
        <form method="POST" action="{{ route('contacts.prospect-contacts.store', $contact) }}" class="prospect-contact-create border border-success rounded-2 p-3 mb-3">
            @csrf
            <div class="d-flex justify-content-between align-items-center border-bottom border-success pb-2 mb-2">
                <strong>Nuevo contacto</strong>
                <button type="button" class="btn btn-sm btn-link text-secondary p-0" data-bs-toggle="collapse" data-bs-target="#prospectContactCreate{{ $contact->id }}"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="mb-2">
                <label class="form-label fw-semibold">Nombre:</label>
                <input name="name" class="form-control" autocomplete="off">
            </div>
            <div class="mb-2">
                <label class="form-label fw-semibold">Apellido</label>
                <input name="last_name" class="form-control" autocomplete="off">
            </div>
            <div class="mb-2">
                <label class="form-label fw-semibold">Email:</label>
                <input type="email" name="email" class="form-control" autocomplete="off">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Telefono:</label>
                <input name="phone" class="form-control" autocomplete="off">
            </div>
            <div class="text-center">
                <button class="btn btn-success">Guardar contacto</button>
            </div>
        </form>
    </div>

    @foreach ($prospectContacts as $person)
        @php($personPhone = preg_replace('/\D+/', '', (string) $person->phone))
        <div class="border rounded-2 p-3 mb-3">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                <strong>Contacto {{ $loop->iteration }} @if ($person->is_primary)<span class="badge text-bg-primary ms-1">Principal</span>@endif</strong>
                @if ($person->exists)
                    <div class="dropdown">
                        <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-gear"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><button class="dropdown-item" type="button" data-bs-toggle="collapse" data-bs-target="#prospectContactEdit{{ $person->id }}"><i class="bi bi-pencil me-2"></i>Editar</button></li>
                            <li><button class="dropdown-item js-open-contact-modal" type="button" data-contact-modal="task" data-contact-id="{{ $contact->id }}" data-contact-name="{{ $contact->name }}"><i class="bi bi-check2-square me-2"></i>Asignar tarea</button></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('prospect-contacts.destroy', $person) }}" class="js-delete-form" data-confirm-text="Se eliminara este contacto del prospecto.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Eliminar</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <button class="btn btn-sm btn-secondary js-open-contact-modal" type="button" data-contact-modal="edit" data-contact-id="{{ $contact->id }}" data-contact-name="{{ $contact->name }}" title="Editar prospecto"><i class="bi bi-gear"></i></button>
                @endif
            </div>
            @if ($person->exists)
                <div><strong>Nombre:</strong> <span class="js-inline-edit inline-editable" data-form-selector='[data-prospect-contact-update-form="{{ $person->id }}"]' data-field="name" data-value="{{ $person->name }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($person->name) }}</span></div>
                <div class="mt-2"><strong>Apellido:</strong> <span class="js-inline-edit inline-editable" data-form-selector='[data-prospect-contact-update-form="{{ $person->id }}"]' data-field="last_name" data-value="{{ $person->last_name }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($person->last_name) }}</span></div>
                <div class="mt-2"><strong>Email 1:</strong> <span class="js-inline-edit inline-editable" data-form-selector='[data-prospect-contact-update-form="{{ $person->id }}"]' data-field="email" data-value="{{ $person->email }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($person->email) }}</span></div>
                <div class="mt-2"><strong>Telefono 1:</strong> <span class="js-inline-edit inline-editable" data-form-selector='[data-prospect-contact-update-form="{{ $person->id }}"]' data-field="phone" data-value="{{ $person->phone }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($person->phone) }}</span> @if ($personPhone)<a class="ms-1 text-success" href="https://wa.me/{{ $personPhone }}" target="_blank"><i class="bi bi-whatsapp"></i></a>@endif</div>
            @else
                <div><strong>Nombre:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="name" data-value="{{ $contact->name }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($person->name) }}</span></div>
                <div class="mt-2"><strong>Apellido:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="last_name" data-value="{{ $contact->last_name }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($person->last_name) }}</span></div>
                <div class="mt-2"><strong>Email 1:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="email" data-value="{{ $contact->email }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($person->email) }}</span></div>
                <div class="mt-2"><strong>Telefono 1:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="phone" data-value="{{ $contact->phone }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($person->phone) }}</span> @if ($personPhone)<a class="ms-1 text-success" href="https://wa.me/{{ $personPhone }}" target="_blank"><i class="bi bi-whatsapp"></i></a>@endif</div>
            @endif
            @if ($person->exists)
                <div class="collapse mt-3" id="prospectContactEdit{{ $person->id }}">
                    <form method="POST" action="{{ route('prospect-contacts.update', $person) }}" class="bg-light rounded-2 p-3" data-prospect-contact-update-form="{{ $person->id }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-2">
                            <div class="col-md-6"><label class="form-label">Nombre</label><input name="name" value="{{ $person->name }}" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Apellido</label><input name="last_name" value="{{ $person->last_name }}" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" value="{{ $person->email }}" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Telefono</label><input name="phone" value="{{ $person->phone }}" class="form-control"></div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="primaryPerson{{ $person->id }}" @checked($person->is_primary)>
                                    <label class="form-check-label" for="primaryPerson{{ $person->id }}">Usar como contacto principal de referencia</label>
                                </div>
                                <div class="form-check">
                                    <input type="hidden" name="is_subscribed" value="0">
                                    <input class="form-check-input" type="checkbox" name="is_subscribed" value="1" id="subscribedPerson{{ $person->id }}" @checked($person->is_subscribed)>
                                    <label class="form-check-label" for="subscribedPerson{{ $person->id }}">Recibe mailing</label>
                                    @unless ($person->is_subscribed)
                                        <span class="badge text-bg-secondary ms-1">Baja de mailing</span>
                                    @endunless
                                </div>
                            </div>
                            <div class="col-12"><button class="btn btn-primary btn-sm">Guardar contacto</button></div>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    @endforeach

    <div class="sheet-section-title">Campos personalizados ({{ count($customFields) }})</div>
    <div class="mb-3">
        @foreach ($customFields as $field)
<div class="sheet-row"><strong>{{ $field['label'] }}:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="{{ $field['field'] }}" {{ in_array($field['field'], ['support_end_date_1', 'support_end_date_2', 'support_end_date_3'], true) ? 'data-type="date"' : '' }} data-value="{{ $field['raw'] ?? $field['value'] }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($field['value']) }}</span></div>
        @endforeach
    </div>

    <div class="sheet-section-title">Otros campos ({{ $otherFields->count() }})</div>
    <div class="mb-3">
        @forelse ($otherFields as $field)
            <div class="sheet-row">{{ $field }}</div>
        @empty
            <div class="sheet-row text-secondary">{{ $empty }}</div>
        @endforelse
    </div>

    <div class="sheet-section-title">Mensaje</div>
    <div class="border rounded-2 p-3 mb-3"><span class="js-inline-edit inline-editable text-preline w-100" data-contact-id="{{ $contact->id }}" data-field="message" data-type="textarea" data-value="{{ $contact->message }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->message) }}</span></div>

    <div class="sheet-section-title">Etiquetas ({{ $contact->contactTags->count() }})</div>
    <div class="border rounded-2 p-3 mb-3 js-sheet-tag-cell"
         data-contact-id="{{ $contact->id }}"
         data-empty="{{ $empty }}"
         data-tags='@json($contact->contactTags->pluck("name")->values())'
         data-tag-catalog='@json($contactTags->map(fn ($tag) => ["id" => $tag->id, "name" => $tag->name, "color" => $tag->color])->values())'
         title="Click para editar">
        @forelse ($contact->contactTags as $tag)
            <span class="status-pill me-1 mb-1" style="background: {{ $tag->color }}">{{ $tag->name }}</span>
        @empty
            <span class="text-secondary">{{ $empty }}</span>
        @endforelse
    </div>

    <div class="sheet-section-title"><span>Notas ({{ $notes->count() + (filled($contact->notes) ? 1 : 0) }})</span><button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#contactNoteCreate{{ $contact->id }}">Agregar</button></div>
    <div class="collapse" id="contactNoteCreate{{ $contact->id }}">
        <form method="POST" action="{{ route('contacts.activities.store', $contact) }}" class="border border-success rounded-2 p-3 mb-3">
            @csrf
            <input type="hidden" name="type" value="note">
            <label class="form-label fw-semibold">Nueva nota</label>
            <textarea name="body" rows="3" class="form-control mb-3" required></textarea>
            <div class="d-flex gap-2 justify-content-end">
                <button class="btn btn-success btn-sm" title="Guardar nota"><i class="bi bi-check-lg"></i></button>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#contactNoteCreate{{ $contact->id }}" title="Cancelar"><i class="bi bi-x-lg"></i></button>
            </div>
        </form>
    </div>
    <div class="mb-3">
        @if (filled($contact->notes))
            <div class="border rounded-2 p-3 mb-2">
                <div class="text-preline"><span class="js-inline-edit inline-editable w-100" data-contact-id="{{ $contact->id }}" data-field="notes" data-type="textarea" data-value="{{ $contact->notes }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $contact->notes }}</span></div>
                <div class="small text-secondary mt-2">Nota inicial del prospecto</div>
            </div>
        @endif
        @forelse ($notes as $note)
            <div class="border rounded-2 p-3 mb-2">
                <div class="text-preline">{{ $note->body }}</div>
                <div class="small text-secondary mt-2">{{ $note->activity_at?->format('d/m/Y H:i') ?: $note->created_at?->format('d/m/Y H:i') }} hs.</div>
            </div>
        @empty
            @unless (filled($contact->notes))
                <div class="border rounded-2 p-3 text-secondary">No hay notas cargadas.</div>
            @endunless
        @endforelse
    </div>

    <div class="sheet-section-title"><span>Tareas ({{ $tasks->count() }})</span><button class="btn btn-sm btn-success js-open-contact-modal" type="button" data-contact-modal="task" data-contact-id="{{ $contact->id }}" data-contact-name="{{ $contact->name }}">Agregar</button></div>
    <div class="mb-3">
        @forelse ($tasks as $task)
            <div class="border rounded-2 p-3 mb-2 @if($task->is_completed) bg-light text-muted @endif">
                <div class="d-flex justify-content-between gap-3 align-items-start">
                    <div>
                        <strong @if($task->is_completed) style="text-decoration: line-through;" @endif>{{ $task->subject }}</strong>
                        @if ($task->is_important)
                            <span class="badge text-bg-danger ms-1">Importante</span>
                        @endif
                        <span class="badge ms-1 {{ $task->is_completed ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $task->is_completed ? 'Completada' : 'Pendiente' }}</span>
                    </div>
                    <div class="text-end">
                        <span class="badge text-bg-light text-secondary">{{ $task->activity_at?->format('d/m/Y H:i') ?: 'Sin fecha' }}</span>
                        <form method="POST" action="{{ route('contact-activities.toggle-complete', $task) }}" class="d-inline ms-2">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-{{ $task->is_completed ? 'warning' : 'success' }} mt-2">{{ $task->is_completed ? 'Marcar pendiente' : 'Marcar completada' }}</button>
                        </form>
                        <form method="POST" action="{{ route('contact-activities.destroy', $task) }}" class="js-delete-form d-inline ms-1" data-confirm-text="Se eliminara la tarea {{ $task->subject }}.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger mt-2" title="Eliminar tarea"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </div>
                @if ($task->body)
                    <div class="text-preline mt-2" @if($task->is_completed) style="text-decoration: line-through;" @endif>{{ $task->body }}</div>
                @endif
                <div class="small text-secondary mt-2">
                    Contacto: {{ $task->prospectContact?->full_name ?: $task->prospectContact?->email ?: 'Prospecto' }}
                    · Usuario: {{ $task->assignedUser?->name ?: $contact->assignedUser?->name ?: 'Sin asignar' }}
                </div>
            </div>
        @empty
            <div class="border rounded-2 p-3 text-secondary mb-3">No hay tareas cargadas.</div>
        @endforelse
    </div>

    <div class="sheet-section-title">
        <span>Presupuestos enviados ({{ $openQuotes->count() }})</span>
        <button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#quoteCreate{{ $contact->id }}">Agregar</button>
    </div>
    <div class="collapse" id="quoteCreate{{ $contact->id }}">
        <form method="POST" action="{{ route('quotes.store') }}" class="border border-success rounded-2 p-3 mb-3 js-ajax-quote-form" data-skip-loading="true">
            @include('quotes._form', [
                'quote' => new \App\Models\Quote([
                    'contact_id' => $contact->id,
                    'sent_by_user_id' => $contact->user_id,
                    'status' => 'sent',
                    'currency' => 'USD',
                    'probability' => 25,
                ]),
                'contacts' => collect([$contact]),
                'users' => $users ?? collect(),
                'products' => $products ?? collect(),
                'statuses' => $statuses ?? \App\Models\Quote::STATUSES,
                'modal' => true,
            ])
        </form>
    </div>
    <div class="mb-3">
        @forelse ($openQuotes as $quote)
            @include('quotes._sheet_card', ['quote' => $quote])
        @empty
            <div class="border rounded-2 p-3 text-secondary">No hay presupuestos enviados.</div>
        @endforelse
    </div>

    <div class="sheet-section-title">
        <span>Ventas realizadas ({{ $wonQuotes->count() }})</span>
        <button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#saleCreate{{ $contact->id }}">Agregar</button>
    </div>
    <div class="collapse" id="saleCreate{{ $contact->id }}">
        <form method="POST" action="{{ route('quotes.store') }}" class="border border-success rounded-2 p-3 mb-3 js-ajax-quote-form" data-skip-loading="true">
            @include('quotes._form', [
                'quote' => new \App\Models\Quote([
                    'contact_id' => $contact->id,
                    'sent_by_user_id' => $contact->user_id,
                    'status' => 'approved',
                    'currency' => 'USD',
                    'probability' => 100,
                    'closed_at' => now(),
                ]),
                'contacts' => collect([$contact]),
                'users' => $users ?? collect(),
                'products' => $products ?? collect(),
                'statuses' => $statuses ?? \App\Models\Quote::STATUSES,
                'modal' => true,
            ])
        </form>
    </div>
    <div class="mb-3">
        @forelse ($wonQuotes as $quote)
            @include('quotes._sheet_card', ['quote' => $quote, 'sale' => true])
        @empty
            <div class="border rounded-2 p-3 text-secondary">No hay ventas realizadas.</div>
        @endforelse
    </div>

    <div class="sheet-section-title">
        <span>Archivos adjuntos ({{ $attachments->count() }})</span>
        <button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#attachmentCreate{{ $contact->id }}">Agregar</button>
    </div>
    <div class="collapse" id="attachmentCreate{{ $contact->id }}">
        <form method="POST" action="{{ route('contacts.attachments.store', $contact) }}" enctype="multipart/form-data" class="border border-success rounded-2 p-3 mb-3">
            @csrf
            <label class="form-label fw-semibold">Seleccionar archivo</label>
            <input type="file" name="attachment" class="form-control mb-3" required>
            <div class="d-flex gap-2 justify-content-end">
                <button class="btn btn-success btn-sm"><i class="bi bi-upload me-1"></i>Subir archivo</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#attachmentCreate{{ $contact->id }}">Cancelar</button>
            </div>
        </form>
    </div>
    <div class="mb-3">
        @forelse ($attachments as $attachment)
            <div class="border rounded-2 p-3 mb-2 d-flex justify-content-between gap-3 align-items-center">
                <div>
                    <a class="fw-semibold text-decoration-none" href="{{ route('contact-attachments.download', $attachment) }}">
                        <i class="bi bi-paperclip me-1"></i>{{ $attachment->original_name }}
                    </a>
                    <div class="small text-secondary">
                        {{ number_format($attachment->size / 1024, 1) }} KB - {{ $attachment->created_at?->format('d/m/Y H:i') }} hs.
                    </div>
                </div>
                <div class="table-actions">
                    <a class="table-action-btn view" title="Descargar" href="{{ route('contact-attachments.download', $attachment) }}"><i class="bi bi-download"></i></a>
                    <form method="POST" action="{{ route('contact-attachments.destroy', $attachment) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara el archivo {{ $attachment->original_name }}.">
                        @csrf
                        @method('DELETE')
                        <button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            </div>
        @empty
            <div class="border rounded-2 p-3 text-secondary">No hay archivos adjuntos.</div>
        @endforelse
    </div>
</div>
