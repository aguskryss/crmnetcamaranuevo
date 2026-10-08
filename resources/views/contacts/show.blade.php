<x-layouts.app heading="Ficha del prospecto" subheading="{{ $contact->full_name ?: $contact->company }}">
    @php
        $empty = '<<Sin valor>>';
        $value = fn ($item) => filled($item) ? $item : $empty;
        $prospectId = $contact->external_prospect_id ?: $contact->id;
        $quality = max(0, min(3, (int) ($contact->quality ?? 0)));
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
        $utmFields = array_filter([
            'UTM Campaign' => $contact->utm_campaign,
            'UTM Medium' => $contact->utm_medium,
            'UTM Source' => $contact->utm_source,
            'UTM Content' => $contact->utm_content,
            'UTM Keywords' => $contact->utm_keywords,
            'Metodo' => $contact->acquisition_method,
            'Tiempo en estado actual' => $contact->state_age,
        ], fn ($item) => filled($item));
        $otherFields = collect(preg_split('/\r\n|\r|\n/', (string) $contact->other_fields))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->values();
    @endphp

    <div class="mx-auto" style="max-width: 760px;">
        <div class="card border-0 shadow-sm prospect-sheet">
            <div class="card-header bg-white d-flex align-items-center justify-content-between gap-3">
                <h5 class="mb-0 text-uppercase fw-bold letter-spaced">Ficha del prospecto (ID: {{ $prospectId }})</h5>
                <div class="d-flex align-items-center gap-1">
                    @if ($contact->email)
                        <a class="btn btn-sm btn-outline-secondary action-square text-purple" href="mailto:{{ $contact->email }}" title="Enviar email"><i class="bi bi-envelope-fill"></i></a>
                    @endif
                    @if ($contact->phone)
                        <a class="btn btn-sm btn-outline-success action-square" href="https://wa.me/{{ preg_replace('/\D+/', '', $contact->phone) }}" target="_blank" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    @endif
                    <button class="btn btn-sm btn-outline-info action-square" data-bs-toggle="modal" data-bs-target="#activityCreateModal" title="Nueva actividad"><i class="bi bi-calendar-plus"></i></button>
                    <button class="btn btn-sm btn-outline-warning action-square" data-bs-toggle="modal" data-bs-target="#quoteCreateModal" title="Nuevo presupuesto"><i class="bi bi-currency-dollar"></i></button>
                    <button class="btn btn-sm btn-outline-primary action-square" data-bs-toggle="modal" data-bs-target="#contactEditModal" title="Editar"><i class="bi bi-pencil"></i></button>
                    <a class="btn btn-sm btn-link text-secondary action-square" href="{{ route('contacts.index') }}" title="Cerrar"><i class="bi bi-x-lg"></i></a>
                </div>
            </div>

            <div class="card-body">
                <div class="border rounded-2 p-3 mb-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div><strong>Estado:</strong>
                                @if ($contact->status)
                                    <span class="status-pill ms-1" style="background: {{ $contact->status->color }}">{{ $contact->status->name }}</span>
                                    <span class="badge rounded-pill text-bg-primary ms-1">{{ $contact->status_age !== null ? $contact->status_age.' días' : '0 días' }}</span>
                                @else
                                    {{ $empty }}
                                @endif
                            </div>
                            <div class="mt-2"><strong>Asignado a:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="user_id" data-type="select" data-value="{{ $contact->user_id }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->assignedUser?->name) }}</span></div>
                            <div class="mt-2"><strong>Fecha de ingreso:</strong> {{ $contact->lead_entered_at?->format('d/m/Y H:i') ?: $contact->created_at?->format('d/m/Y H:i') }} hs.</div>
                            <div class="mt-2"><strong>Canal de adquisicion:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="acquisition_channel_id" data-type="select" data-value="{{ $contact->acquisition_channel_id }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->acquisitionChannel?->name) }}</span></div>
                            <div class="mt-2"><strong>Landing page:</strong> {{ $value($contact->landing_page) }}</div>
                        </div>
                        <div class="col-md-6">
                            <div><strong>Calidad:</strong>
                                <span class="quality-stars">
                                    @for ($i = 1; $i <= 3; $i++)
                                        <span class="{{ $i <= $quality ? 'text-warning' : 'text-secondary opacity-50' }}">★</span>
                                    @endfor
                                </span>
                            </div>
                            <div class="mt-2"><strong>Empresa:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="company" data-value="{{ $contact->company }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->company) }}</span></div>
                            <div class="mt-2"><strong>Categoria:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="contact_category_id" data-type="select" data-value="{{ $contact->contact_category_id }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $contact->category_label }}</span></div>
                            @if ($contact->source)
                                <div class="mt-2"><strong>Origen:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="source" data-value="{{ $contact->source }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $contact->source }}</span></div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="sheet-section-title">
                    <span>Contactos ({{ filled($contact->email_2) || filled($contact->phone_2) ? 2 : 1 }})</span>
                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#contactEditModal">Agregar</button>
                </div>

                <div class="border rounded-2 p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                        <strong>Contacto 1</strong>
                        <button class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#contactEditModal"><i class="bi bi-gear"></i></button>
                    </div>
                    <div><strong>Nombre:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="name" data-value="{{ $contact->name }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->name) }}</span></div>
                    <div class="mt-2"><strong>Apellido:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="last_name" data-value="{{ $contact->last_name }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->last_name) }}</span></div>
                    <div class="mt-2"><strong>Email 1:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="email" data-value="{{ $contact->email }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->email) }}</span></div>
                    @if ($contact->email_2)<div class="mt-2"><strong>Email 2:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="email_2" data-value="{{ $contact->email_2 }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $contact->email_2 }}</span></div>@endif
                    <div class="mt-2"><strong>Telefono 1:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="phone" data-value="{{ $contact->phone }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->phone) }}</span>
                        @if ($contact->phone)
                            <a class="ms-1 text-success" href="https://wa.me/{{ preg_replace('/\D+/', '', $contact->phone) }}" target="_blank"><i class="bi bi-whatsapp"></i></a>
                        @endif
                    </div>
                    @if ($contact->phone_2)<div class="mt-2"><strong>Telefono 2:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="phone_2" data-value="{{ $contact->phone_2 }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $contact->phone_2 }}</span></div>@endif
                </div>

                <div class="sheet-section-title">Campos personalizados ({{ count($customFields) }})</div>
                <div class="mb-3">
                    @foreach ($customFields as $field)
                        <div class="sheet-row"><strong>{{ $field['label'] }}:</strong> <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="{{ $field['field'] }}" {{ in_array($field['field'], ['support_end_date_1', 'support_end_date_2', 'support_end_date_3'], true) ? 'data-type="date"' : '' }} data-value="{{ $field['raw'] ?? $field['value'] }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($field['value']) }}</span></div>
                    @endforeach
                </div>

                <div class="sheet-section-title">Otros campos ({{ $otherFields->count() + count($utmFields) }})</div>
                <div class="mb-3">
                    @forelse ($otherFields as $field)
                        <div class="sheet-row">{{ $field }}</div>
                    @empty
                        @if (count($utmFields) === 0)
                            <div class="sheet-row text-secondary">{{ $empty }}</div>
                        @endif
                    @endforelse
                    @foreach ($utmFields as $label => $fieldValue)
                        <div class="sheet-row"><strong>{{ $label }}:</strong> {{ $fieldValue }}</div>
                    @endforeach
                </div>

                <div class="sheet-section-title">Mensaje</div>
                <div class="border rounded-2 p-3 mb-3 d-flex justify-content-between gap-3">
                    <div class="flex-grow-1"><span class="js-inline-edit inline-editable text-preline w-100" data-contact-id="{{ $contact->id }}" data-field="message" data-type="textarea" data-value="{{ $contact->message }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->message) }}</span></div>
                    <button class="btn btn-sm btn-primary align-self-start" data-bs-toggle="modal" data-bs-target="#contactEditModal"><i class="bi bi-pencil"></i></button>
                </div>

                <div class="sheet-section-title">Etiquetas ({{ $contact->contactTags->count() }})</div>
                <div class="border rounded-2 p-3 mb-3">
                    <span class="js-inline-edit inline-editable" data-contact-id="{{ $contact->id }}" data-field="tags" data-value="{{ $contact->tag_names }}" data-empty="{{ $empty }}" title="Doble click para editar">
                    @forelse ($contact->contactTags as $tag)
                        <span class="status-pill me-1 mb-1" style="background: {{ $tag->color }}">{{ $tag->name }}</span>
                    @empty
                        <span class="text-secondary">{{ $empty }}</span>
                    @endforelse
                    </span>
                </div>

                <div class="sheet-section-title">
                    <span>Notas</span>
                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#activityCreateModal">Agregar</button>
                </div>
                <div class="border rounded-2 p-3 mb-3"><span class="js-inline-edit inline-editable text-preline w-100" data-contact-id="{{ $contact->id }}" data-field="notes" data-type="textarea" data-value="{{ $contact->notes }}" data-empty="{{ $empty }}" title="Doble click para editar">{{ $value($contact->notes) }}</span></div>

                <div class="sheet-section-title">
                    <span>Tareas</span>
                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#activityCreateModal">Agregar</button>
                </div>
                <div class="border rounded-2 mb-3">
                    @forelse ($contact->activities->sortByDesc('activity_at') as $activity)
                        <div class="p-3 border-bottom">
                            <div class="d-flex justify-content-between gap-3">
                                <strong>{{ $activity->subject }}</strong>
                                <span class="small text-secondary">{{ $activity->activity_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            @if ($activity->body)<div class="mt-2">{{ $activity->body }}</div>@endif
                        </div>
                    @empty
                        <div class="p-3 text-secondary">Sin tareas cargadas.</div>
                    @endforelse
                </div>

                @php
                    $openQuotes = $contact->quotes->reject(fn ($q) => $q->status === 'approved')->values();
                    $wonQuotes = $contact->quotes->where('status', 'approved')->values();
                @endphp

                <div class="sheet-section-title">
                    <span>Presupuestos enviados</span>
                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#quoteCreateModal">Agregar</button>
                </div>
                <div class="border rounded-2 mb-3 js-quotes-list">
                    @forelse ($openQuotes as $quote)
                        @include('quotes._page_row', ['quote' => $quote])
                    @empty
                        <div class="p-3 text-secondary">Sin presupuestos enviados.</div>
                    @endforelse
                </div>

                <div class="sheet-section-title">
                    <span>Ventas realizadas</span>
                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#quoteCreateModal">Agregar</button>
                </div>
                <div class="border rounded-2 mb-3 js-sales-list">
                    @forelse ($wonQuotes as $quote)
                        @include('quotes._page_row', ['quote' => $quote])
                    @empty
                        <div class="p-3 text-secondary">No hay ventas realizadas.</div>
                    @endforelse
                </div>

                <div class="sheet-section-title">
                    <span>Archivos adjuntos ({{ $contact->attachments->count() }})</span>
                    <button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#attachmentCreatePage{{ $contact->id }}">Agregar</button>
                </div>
                <div class="collapse" id="attachmentCreatePage{{ $contact->id }}">
                    <form method="POST" action="{{ route('contacts.attachments.store', $contact) }}" enctype="multipart/form-data" class="border border-success rounded-2 p-3 mb-3">
                        @csrf
                        <label class="form-label fw-semibold">Seleccionar archivo</label>
                        <input type="file" name="attachment" class="form-control mb-3" required>
                        <button class="btn btn-success btn-sm"><i class="bi bi-upload me-1"></i>Subir archivo</button>
                    </form>
                </div>
                <div class="border rounded-2 mb-3">
                    @forelse ($contact->attachments->sortByDesc('created_at') as $attachment)
                        <div class="p-3 border-bottom d-flex justify-content-between align-items-center gap-3">
                            <div>
                                <a class="fw-semibold text-decoration-none" href="{{ route('contact-attachments.download', $attachment) }}"><i class="bi bi-paperclip me-1"></i>{{ $attachment->original_name }}</a>
                                <div class="small text-secondary">{{ number_format($attachment->size / 1024, 1) }} KB - {{ $attachment->created_at?->format('d/m/Y H:i') }} hs.</div>
                            </div>
                            <form method="POST" action="{{ route('contact-attachments.destroy', $attachment) }}" class="js-delete-form" data-confirm-text="Se eliminara el archivo {{ $attachment->original_name }}.">
                                @csrf
                                @method('DELETE')
                                <button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    @empty
                        <div class="p-3 text-secondary">No hay archivos adjuntos.</div>
                    @endforelse
                </div>
            </div>

            <div class="card-footer bg-white text-center">
                <a class="btn btn-secondary" href="{{ route('contacts.index') }}">Cerrar</a>
                <form method="POST" action="{{ route('contacts.destroy', $contact) }}" class="d-inline js-delete-form" data-confirm-text="Se eliminara el contacto {{ $contact->name }} y sus presupuestos asociados.">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Eliminar</button>
                </form>
            </div>
        </div>
    </div>

    <style>
        .letter-spaced { letter-spacing: .08em; font-size: .9rem; }
        .action-square { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; }
        .text-purple { color: #c14edc; border-color: #c14edc; }
        .sheet-section-title {
            background: #f0f0f0;
            border-radius: 4px;
            font-weight: 700;
            padding: .75rem 1rem;
            margin: 1rem 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .sheet-row {
            padding: .6rem .5rem;
            border-bottom: 1px solid #e7e7e7;
        }
        .quality-stars { font-size: 1.25rem; letter-spacing: 0; }
        .prospect-sheet .status-pill { vertical-align: middle; }
    </style>

    <div class="modal fade" id="contactEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Editar contacto</h5><div class="small text-secondary">{{ $contact->full_name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('contacts.update', $contact) }}" data-contact-update-form="{{ $contact->id }}">@method('PUT') @include('contacts._form', ['modal' => true])</form></div>
        </div></div>
    </div>

    <div class="modal fade" id="quoteCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Nuevo presupuesto</h5><div class="small text-secondary">{{ $contact->full_name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('quotes.store') }}" class="js-ajax-quote-form js-ajax-quote-create" data-skip-loading="true">@include('quotes._form', ['modal' => true])</form></div>
        </div></div>
    </div>

    @foreach ($contact->quotes as $quote)
        <div class="modal fade" id="quoteEditModal{{ $quote->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
                <div class="modal-header"><div><h5 class="modal-title">Editar presupuesto</h5><div class="small text-secondary js-quote-modal-subtitle">{{ $quote->title }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <div class="modal-body"><form method="POST" action="{{ route('quotes.update', $quote) }}" class="js-ajax-quote-form" data-skip-loading="true" data-quote-id="{{ $quote->id }}">@method('PUT') @include('quotes._form', ['quote' => $quote, 'contacts' => $contacts, 'statuses' => $statuses, 'modal' => true])</form></div>
            </div></div>
        </div>
    @endforeach

    <div class="modal fade" id="activityCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Registrar actividad</h5><div class="small text-secondary">Llamada, email, reunion o nota</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <form method="POST" action="{{ route('contacts.activities.store', $contact) }}">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Tipo</label><select name="type" class="form-select">@foreach ($activityTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
                        <div class="col-md-6"><label class="form-label">Fecha</label><input type="datetime-local" name="activity_at" class="form-control"></div>
                        <div class="col-12"><label class="form-label">Asunto</label><input name="subject" required class="form-control"></div>
                        <div class="col-12"><label class="form-label">Detalle</label><textarea name="body" rows="5" class="form-control"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar actividad</button></div>
            </form>
        </div></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            async function refreshQuoteLists() {
                const listResponse = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const html = await listResponse.text();
                const fresh = new DOMParser().parseFromString(html, 'text/html');

                ['.js-quotes-list', '.js-sales-list'].forEach((selector) => {
                    const freshList = fresh.querySelector(selector);
                    const currentList = document.querySelector(selector);
                    if (freshList && currentList) currentList.innerHTML = freshList.innerHTML;
                });
            }

            // Quote create/edit forms on the ficha: submit via AJAX so the page never reloads
            // and, for edits, the modal is left exactly as it is (open).
            document.addEventListener('submit', async (event) => {
                const form = event.target.closest('.js-ajax-quote-form');
                if (!form) return;
                event.preventDefault();

                const submitBtn = form.querySelector('button[type="submit"], .btn-primary');
                if (submitBtn) submitBtn.disabled = true;

                try {
                    const formData = new FormData(form);
                    const response = await fetch(form.getAttribute('action'), {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData,
                    });
                    const payload = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        const firstError = payload.errors ? Object.values(payload.errors).flat()[0] : null;
                        throw new Error(firstError || payload.message || 'No se pudo guardar el presupuesto.');
                    }

                    await refreshQuoteLists();

                    if (form.classList.contains('js-ajax-quote-create')) {
                        form.reset();
                        bootstrap.Modal.getInstance(form.closest('.modal'))?.hide();
                    } else {
                        const subtitleEl = form.closest('.modal')?.querySelector('.js-quote-modal-subtitle');
                        if (subtitleEl) subtitleEl.textContent = formData.get('title');
                    }
                } catch (error) {
                    alert(error.message);
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });

            // Delete a quote from the ficha: confirm, delete via AJAX, and just remove its row
            // (no page reload).
            document.addEventListener('click', async (event) => {
                const btn = event.target.closest('.js-ajax-quote-delete');
                if (!btn) return;
                event.preventDefault();

                const result = await Swal.fire({
                    title: 'Eliminar presupuesto',
                    text: 'Esta accion no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Eliminar',
                    cancelButtonText: 'Cancelar',
                });
                if (!result.isConfirmed) return;

                btn.disabled = true;

                try {
                    const response = await fetch(btn.dataset.url, {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                    });
                    const payload = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        throw new Error(payload.message || 'No se pudo eliminar el presupuesto.');
                    }

                    document.querySelector(`[data-quote-row="${btn.dataset.quoteId}"]`)?.remove();
                    document.getElementById(`quoteEditModal${btn.dataset.quoteId}`)?.remove();
                } catch (error) {
                    alert(error.message);
                    btn.disabled = false;
                }
            });
        });
    </script>
</x-layouts.app>
