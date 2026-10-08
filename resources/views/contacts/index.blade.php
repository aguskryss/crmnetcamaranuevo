<x-layouts.app heading="Prospectos" subheading="{{ $contactsTotal }} resultados">
    <x-slot:actions>
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#contactImportModal"><i class="bi bi-upload me-1"></i>Importar Excel</button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#contactCreateModal"><i class="bi bi-plus-lg me-1"></i>Nuevo contacto</button>
    </x-slot:actions>

    @php
    $selectedCategories = collect((array) request('contact_category_id', []))->map(fn ($value) => (string) $value)->all();
    $selectedUsers = collect((array) request('user_id', []))->map(fn ($value) => (string) $value)->all();
    $selectedChannels = collect((array) request('acquisition_channel_id', []))->map(fn ($value) => (string) $value)->all();
    $selectedQualities = collect((array) request('quality', []))->map(fn ($value) => (string) $value)->all();
    $selectedLandings = collect((array) request('landing_page', []))->map(fn ($value) => (string) $value)->all();
    $selectedStatuses = collect((array) request('contact_status_id', []))->map(fn ($value) => (string) $value)->all();
    $selectedTags = collect((array) request('tag_id', []))->map(fn ($value) => (string) $value)->all();
    $filterLabel = fn (string $label, array $selected) => $label.': '.(count($selected) ? count($selected).' seleccionados' : 'todos');
    @endphp

    <form class="prospect-filter-panel mb-4" data-skip-loading="true">
        <div class="d-flex align-items-start gap-2 mb-2 prospect-filter-toolbar">
            <button type="button" class="btn btn-success btn-square" data-bs-toggle="modal" data-bs-target="#contactCreateModal" title="Nuevo prospecto"><i class="bi bi-plus-lg"></i></button>
            <a class="btn btn-danger btn-square js-clear-filters" href="{{ route('contacts.index', ['clear_filters' => 1]) }}" title="Limpiar filtros"><i class="bi bi-funnel-fill"></i></a>
            <div class="dropdown filter-multiselect ms-lg-auto prospect-filter-toolbar-item" data-filter-label="Categorias">
                <button class="btn btn-light border dropdown-toggle w-100 text-start js-filter-summary" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    {{ $filterLabel('Categorias', $selectedCategories) }}
                </button>
                <div class="dropdown-menu filter-multiselect-menu shadow">
                    @foreach ($categories as $category)
                    <label class="dropdown-item filter-option">
                        <input class="form-check-input me-2 js-filter-check" type="checkbox" name="contact_category_id[]" value="{{ $category->id }}" @checked(in_array((string) $category->id, $selectedCategories, true))>
                        <span>{{ $category->name }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
            <button class="btn btn-primary btn-square" title="Filtrar"><i class="bi bi-funnel-fill"></i></button>
            <div class="d-flex gap-2 align-items-center prospect-filter-toolbar-item">
                <select name="sort" class="form-select">
                    <option value="activity_desc" @selected($sort==='activity_desc' )>Orden: Ultima accion reciente</option>
                    <option value="activity_asc" @selected($sort==='activity_asc' )>Orden: Ultima accion antigua</option>
                    <option value="lead_desc" @selected($sort==='lead_desc' )>Orden: Fecha ingreso descendente</option>
                    <option value="lead_asc" @selected($sort==='lead_asc' )>Orden: Fecha ingreso ascendente</option>
                    <option value="created_desc" @selected($sort==='created_desc' )>Orden: Fecha creacion descendente</option>
                    <option value="created_asc" @selected($sort==='created_asc' )>Orden: Fecha creacion ascendente</option>
                    <option value="name_asc" @selected($sort==='name_asc' )>Orden: Contacto ascendente</option>
                    <option value="name_desc" @selected($sort==='name_desc' )>Orden: Contacto descendente</option>
                    <option value="quality_desc" @selected($sort==='quality_desc' )>Orden: Calidad descendente</option>
                    <option value="quality_asc" @selected($sort==='quality_asc' )>Orden: Calidad ascendente</option>
                </select>
            </div>
            <div class="dropdown prospect-filter-toolbar-item">
                <button class="btn btn-warning dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    Acciones
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow">
                    <button class="dropdown-item js-bulk-open" type="button" data-bs-target="#bulkStatusModal">Cambiar estado</button>
                    @if (auth()->user()?->isAdmin())
                    <button class="dropdown-item js-bulk-open" type="button" data-bs-target="#bulkUserModal">Cambiar usuario</button>
                    @endif
                    <button class="dropdown-item js-bulk-open" type="button" data-bs-target="#bulkChannelModal">Cambiar canal de adquisicion</button>
                    <button class="dropdown-item js-bulk-open" type="button" data-bs-target="#bulkTagsModal">Editar etiquetas</button>
                    <button class="dropdown-item js-bulk-open" type="button" data-bs-target="#bulkTaskModal">Crear tarea</button>
                    <button class="dropdown-item js-bulk-open" type="button" data-bs-target="#bulkNoteModal">Crear nota</button>
                    <button class="dropdown-item js-bulk-open" type="button" data-bs-target="#bulkEmailModal">Enviar email masivo</button>
                    <button class="dropdown-item js-bulk-submit" type="button" data-action="export">Exportar</button>
                    <div class="dropdown-divider"></div>
                    <button class="dropdown-item text-danger js-bulk-submit" type="button" data-action="delete">Eliminar prospectos</button>
                </div>
            </div>
        </div>

        <div class="row g-2">
            <div class="col-md-3">
                <div class="dropdown filter-multiselect" data-filter-label="Usuarios">
                    <button class="btn btn-light border dropdown-toggle w-100 text-start js-filter-summary" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        {{ $filterLabel('Usuarios', $selectedUsers) }}
                    </button>
                    <div class="dropdown-menu filter-multiselect-menu shadow">
                        @foreach ($users as $user)
                        <label class="dropdown-item filter-option">
                            <input class="form-check-input me-2 js-filter-check" type="checkbox" name="user_id[]" value="{{ $user->id }}" @checked(in_array((string) $user->id, $selectedUsers, true))>
                            <span>{{ $user->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dropdown filter-multiselect" data-filter-label="Canales">
                    <button class="btn btn-light border dropdown-toggle w-100 text-start js-filter-summary" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        {{ $filterLabel('Canales', $selectedChannels) }}
                    </button>
                    <div class="dropdown-menu filter-multiselect-menu shadow">
                        @foreach ($acquisitionChannels as $channel)
                        <label class="dropdown-item filter-option">
                            <input class="form-check-input me-2 js-filter-check" type="checkbox" name="acquisition_channel_id[]" value="{{ $channel->id }}" @checked(in_array((string) $channel->id, $selectedChannels, true))>
                            <span>{{ $channel->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dropdown filter-multiselect" data-filter-label="Calidad">
                    <button class="btn btn-light border dropdown-toggle w-100 text-start js-filter-summary" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        {{ $filterLabel('Calidad', $selectedQualities) }}
                    </button>
                    <div class="dropdown-menu filter-multiselect-menu shadow">
                        @foreach ($qualityOptions as $quality)
                        <label class="dropdown-item filter-option">
                            <input class="form-check-input me-2 js-filter-check" type="checkbox" name="quality[]" value="{{ $quality }}" @checked(in_array((string) $quality, $selectedQualities, true))>
                            <span>Calidad: {{ $quality }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dropdown filter-multiselect" data-filter-label="Landing">
                    <button class="btn btn-light border dropdown-toggle w-100 text-start js-filter-summary" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        {{ $filterLabel('Landing', $selectedLandings) }}
                    </button>
                    <div class="dropdown-menu filter-multiselect-menu shadow">
                        @foreach ($landingPages as $landing)
                        <label class="dropdown-item filter-option">
                            <input class="form-check-input me-2 js-filter-check" type="checkbox" name="landing_page[]" value="{{ $landing }}" @checked(in_array((string) $landing, $selectedLandings, true))>
                            <span>{{ $landing }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="input-group">
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control" placeholder="Fecha desde">
                    <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="input-group">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control" placeholder="Fecha hasta">
                    <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dropdown filter-multiselect" data-filter-label="Estados">
                    <button class="btn btn-light border dropdown-toggle w-100 text-start js-filter-summary" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        {{ $filterLabel('Estados', $selectedStatuses) }}
                    </button>
                    <div class="dropdown-menu filter-multiselect-menu shadow">
                        @foreach ($contactStatuses as $status)
                        <label class="dropdown-item filter-option">
                            <input class="form-check-input me-2 js-filter-check" type="checkbox" name="contact_status_id[]" value="{{ $status->id }}" @checked(in_array((string) $status->id, $selectedStatuses, true))>
                            <span>{{ $status->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dropdown filter-multiselect" data-filter-label="Etiquetas">
                    <button class="btn btn-light border dropdown-toggle w-100 text-start js-filter-summary" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        {{ $filterLabel('Etiquetas', $selectedTags) }}
                    </button>
                    <div class="dropdown-menu filter-multiselect-menu shadow">
                        <label class="dropdown-item filter-option">
                            <input class="form-check-input me-2 js-filter-check" type="checkbox" name="tag_id[]" value="none" @checked(in_array('none', $selectedTags, true))>
                            <span class="fst-italic">Sin etiquetas</span>
                        </label>
                        @foreach ($contactTags as $tag)
                        <label class="dropdown-item filter-option">
                            <input class="form-check-input me-2 js-filter-check" type="checkbox" name="tag_id[]" value="{{ $tag->id }}" @checked(in_array((string) $tag->id, $selectedTags, true))>
                            <span>{{ $tag->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <select name="search_field" class="form-select text-center">
                    <option value="all" @selected($searchField==='all' )>Sin busqueda avanzada</option>
                    <option value="id" @selected($searchField==='id' )>Buscar por ID</option>
                    <option value="name" @selected($searchField==='name' )>Buscar por contacto</option>
                    <option value="company" @selected($searchField==='company' )>Buscar por empresa</option>
                    <option value="email" @selected($searchField==='email' )>Buscar por email</option>
                    <option value="phone" @selected($searchField==='phone' )>Buscar por telefono</option>
                    <option value="notes" @selected($searchField==='notes' )>Buscar por notas/mensaje</option>
                </select>
            </div>
            <div class="col-md-9">
                <div class="input-group">
                    <input name="search" value="{{ request('search') }}" placeholder="Buscar" class="form-control">
                    <button class="btn btn-info text-white"><i class="bi bi-search"></i></button>
                </div>
            </div>
        </div>
    </form>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="text-primary fw-semibold"><span class="js-selected-count">0</span> prospectos seleccionados</div>
        <button class="btn btn-sm btn-outline-secondary js-clear-selection" type="button">Limpiar seleccion</button>
    </div>

    <div class="prospect-table-wrap">
        <div class="table-responsive">
            <table
                class="table prospect-table mb-0 datatable"
                data-ajax-url="{{ route('contacts.index') }}"
                data-dt-columns='["checkbox","date","contact","status","tags","notes","actions"]'
                data-filter-form="form.prospect-filter-panel"
                data-dt-searchable="false"
                data-dt-orderable="false"
                data-dt-state-save="true"
            >
                <thead>
                    <tr>
                        <th style="width: 52px;"><input class="form-check-input js-select-all-contacts" type="checkbox" title="Seleccionar"></th>
                        <th style="width: 126px;">Fecha</th>
                        <th style="width: 340px;">Contacto</th>
                        <th style="width: 140px;">Estado <i class="bi bi-funnel-fill small"></i></th>
                        <th style="width: 170px;">Etiquetas <i class="bi bi-funnel-fill small"></i></th>
                        <th style="width: 200px;">Notas</th>
                        <th class="text-end" style="width: 108px;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    <form id="bulkQuickForm" method="POST" action="{{ route('contacts.bulk') }}" class="d-none">
        @csrf
        <input type="hidden" name="action" class="js-bulk-action">
        <div class="js-bulk-ids"></div>
    </form>

    <div class="modal fade" id="bulkStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cambiar estado</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('contacts.bulk') }}" class="js-bulk-form">
                    @csrf
                    <input type="hidden" name="action" value="status">
                    <div class="js-bulk-ids"></div>
                    <div class="modal-body">
                        <label class="form-label">Estado</label>
                        <select name="contact_status_id" class="form-select" required>
                            <option value="">Seleccionar estado</option>
                            @foreach ($contactStatuses as $status)
                            <option value="{{ $status->id }}">{{ $status->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Aplicar</button></div>
                </form>
            </div>
        </div>
    </div>

    @if (auth()->user()?->isAdmin())
    <div class="modal fade" id="bulkUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cambiar usuario</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('contacts.bulk') }}" class="js-bulk-form">
                    @csrf
                    <input type="hidden" name="action" value="user">
                    <div class="js-bulk-ids"></div>
                    <div class="modal-body">
                        <label class="form-label">Usuario asignado</label>
                        <select name="user_id" class="form-select" required>
                            <option value="">Seleccionar usuario</option>
                            @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Aplicar</button></div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <div class="modal fade" id="bulkChannelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cambiar canal de adquisicion</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('contacts.bulk') }}" class="js-bulk-form">
                    @csrf
                    <input type="hidden" name="action" value="channel">
                    <div class="js-bulk-ids"></div>
                    <div class="modal-body">
                        <label class="form-label">Canal</label>
                        <select name="acquisition_channel_id" class="form-select" required>
                            <option value="">Seleccionar canal</option>
                            @foreach ($acquisitionChannels as $channel)
                            <option value="{{ $channel->id }}">{{ $channel->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Aplicar</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="bulkTagsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar etiquetas</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('contacts.bulk') }}" class="js-bulk-form">
                    @csrf
                    <input type="hidden" name="action" value="tags">
                    <div class="js-bulk-ids"></div>
                    <div class="modal-body">
                        <label class="form-label">Modo</label>
                        <select name="tag_mode" class="form-select mb-3">
                            <option value="add">Agregar etiquetas</option>
                            <option value="replace">Reemplazar etiquetas</option>
                            <option value="remove">Quitar etiquetas</option>
                        </select>
                        <label class="form-label">Etiquetas</label>
                        <select name="tag_ids[]" class="form-select" multiple size="9">
                            @foreach ($contactTags as $tag)
                            <option value="{{ $tag->id }}">{{ $tag->name }}{{ $tag->category ? ' - '.$tag->category->name : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Aplicar</button></div>
                </form>
            </div>
        </div>
    </div>

    @php
    $bulkTaskTemplatePayload = $taskTemplates->map(fn ($template) => [
    'id' => $template->id,
    'title' => $template->title,
    'description' => $template->description,
    'due_days' => $template->due_days,
    'due_time' => $template->due_time ? substr($template->due_time, 0, 5) : '',
    'is_important' => $template->is_important,
    ])->values();
    @endphp

    <div class="modal fade" id="bulkTaskModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Crear tarea masiva</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('contacts.bulk') }}" class="js-bulk-form js-template-task-form" data-templates='@json($bulkTaskTemplatePayload)'>
                    @csrf
                    <input type="hidden" name="action" value="task">
                    <div class="js-bulk-ids"></div>
                    <div class="modal-body row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Usar plantilla</label>
                            <select name="task_template_id" class="form-select js-task-template-select">
                                <option value="">Sin plantilla</option>
                                @foreach ($taskTemplates as $template)
                                <option value="{{ $template->id }}">{{ $template->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Usuario</label>
                            <select name="user_id" class="form-select">
                                @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(auth()->id() === $user->id)>{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12"><label class="form-label">Titulo</label><input name="subject" class="form-control js-task-title"></div>
                        <div class="col-md-6"><label class="form-label">Fecha limite</label><input type="datetime-local" name="activity_at" class="form-control"></div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check"><input class="form-check-input js-task-important" type="checkbox" name="is_important" value="1" id="bulkTaskImportant"><label class="form-check-label" for="bulkTaskImportant">Importante</label></div>
                        </div>
                        <div class="col-12"><label class="form-label">Descripcion</label><textarea name="body" rows="4" class="form-control js-task-description"></textarea></div>
                    </div>
                    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Crear tareas</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="bulkNoteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Crear nota masiva</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('contacts.bulk') }}" class="js-bulk-form">
                    @csrf
                    <input type="hidden" name="action" value="note">
                    <div class="js-bulk-ids"></div>
                    <div class="modal-body">
                        <label class="form-label">Titulo</label>
                        <input name="subject" class="form-control mb-3" value="Nota">
                        <label class="form-label">Nota</label>
                        <textarea name="body" rows="5" class="form-control" required></textarea>
                    </div>
                    <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Crear notas</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="bulkEmailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Enviar email masivo</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('contacts.bulk') }}" class="js-bulk-form js-individual-email-form" enctype="multipart/form-data" data-skip-loading="true">
                    @csrf
                    <input type="hidden" name="action" value="email">
                    <div class="js-bulk-ids"></div>
                    <div class="modal-body">
                        <div class="alert alert-info">Se enviara un email a todos los correos conocidos de cada prospecto seleccionado (principal, secundario y personas de contacto cargadas). Los prospectos dados de baja del mailing se omiten automaticamente. Variables: @{{nombre}}, @{{apellido}}, @{{empresa}}, @{{categoria}}, @{{pais}}</div>
                        @include('contacts._email_fields', ['isBulk' => true, 'emailTemplates' => $emailTemplates, 'idSuffix' => 'bulk'])
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .js-import-stat {
            cursor: pointer;
            transition: background-color .15s ease;
        }

        .js-import-stat:hover {
            background: #e2e8f0 !important;
        }

        .js-import-detail-list .js-import-detail-row {
            display: flex;
            justify-content: space-between;
            gap: .5rem;
            padding: .35rem .6rem;
            border-bottom: 1px solid #eef1f5;
        }

        .js-import-detail-list .js-import-detail-row:last-child {
            border-bottom: none;
        }

        .js-import-detail-list .js-import-detail-row span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            flex: 1 1 0;
        }

        .prospect-filter-panel {
            background: #fff;
            padding: 1.25rem;
            border-radius: 2px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, .08);
        }

        .prospect-filter-panel .form-select,
        .prospect-filter-panel .form-control,
        .prospect-filter-panel .filter-multiselect>.btn,
        .prospect-filter-panel .input-group-text {
            border-color: #d9dee5;
            min-height: 38px;
        }

        .filter-multiselect {
            width: 100%;
        }

        .filter-multiselect-menu {
            max-height: 280px;
            min-width: 100%;
            overflow: auto;
            padding: .35rem;
            width: max-content;
        }

        .filter-option {
            align-items: center;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            max-width: 360px;
            white-space: normal;
        }

        .filter-option:hover {
            background: #f1f5f9;
        }

        .filter-option .form-check-input {
            flex: 0 0 auto;
        }

        .btn-square {
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            flex: 0 0 auto;
        }

        .prospect-table-wrap {
            background: #fff;
            border: 1px solid #e7eaf0;
        }

        .prospect-table {
            border-color: #e7eaf0;
            table-layout: fixed;
            width: 100%;
            min-width: 1150px;
        }

        .prospect-table thead th,
        .prospect-table tbody td {
            white-space: normal;
            overflow-wrap: break-word;
        }

        /* Etiquetas: apilar cada pill en su propia linea en vez de fluir en horizontal,
           asi la columna puede achicarse sin que las etiquetas se corten. */
        .prospect-table td:nth-child(5) > .status-pill {
            display: flex;
            width: fit-content;
        }

        .prospect-table thead th {
            background: #fff;
            color: #31445f;
            font-size: .78rem;
            letter-spacing: .08em;
            text-transform: uppercase;
            font-weight: 700;
            padding: 1rem .8rem;
            border-bottom: 1px solid #dfe4ec;
        }

        .prospect-table tbody td {
            padding: .9rem .8rem;
            border-color: #e7eaf0;
            vertical-align: top;
        }

        .prospect-actions {
            display: grid;
            grid-template-columns: repeat(2, 32px);
            gap: 5px;
            justify-content: end;
        }

        .prospect-action {
            width: 32px;
            height: 32px;
            border: 0;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            text-decoration: none;
        }

        .prospect-action.mail {
            background: #d05be3;
        }

        .prospect-action.whatsapp {
            background: #00d66f;
        }

        .prospect-action.task {
            background: #20b8bc;
        }

        .prospect-action.view {
            background: #0aa5bc;
        }

        .prospect-action.disabled {
            background: #cbd5e1;
        }

        .prospect-table .status-pill {
            font-size: .72rem;
            border-radius: 4px;
            padding: .28rem .45rem;
        }

        .prospect-sheet .letter-spaced {
            letter-spacing: .08em;
            font-size: .9rem;
        }

        .prospect-sheet .action-square {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .prospect-sheet .text-purple {
            color: #c14edc;
            border-color: #c14edc;
        }

        .prospect-sheet .sheet-section-title {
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

        .prospect-sheet .sheet-row {
            padding: .6rem .5rem;
            border-bottom: 1px solid #e7e7e7;
        }

        .prospect-sheet .quality-stars {
            font-size: 1.25rem;
            letter-spacing: 0;
        }

        .timeline-modal .letter-spaced {
            letter-spacing: .08em;
            font-size: .9rem;
        }

        .timeline-card {
            border: 1px solid #e7eaf0;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 1rem;
            background: #fff;
        }

        .timeline-card-head {
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: .7rem 1rem;
            font-weight: 800;
            letter-spacing: .05em;
            text-transform: uppercase;
            font-size: .84rem;
        }

        .timeline-card-body {
            padding: .7rem 1.25rem;
        }

        .timeline-line {
            padding: .55rem 0;
            border-bottom: 1px solid #edf0f4;
        }

        .timeline-line:last-child {
            border-bottom: 0;
        }

        .quality-star {
            border: 0;
            background: transparent;
            color: #adb5bd;
            padding: 0 .03rem;
            line-height: 1;
            font-size: 1.35rem;
        }

        .quality-star.active,
        .quality-star:hover {
            color: #ffc107;
        }

        /* --- Mobile layout (< 768px): filter toolbar wraps, table becomes stacked cards --- */
        @media (max-width: 767.98px) {
            .prospect-filter-panel {
                padding: 1rem;
            }

            .prospect-filter-toolbar {
                flex-wrap: wrap;
            }

            .prospect-filter-toolbar-item {
                flex: 1 1 100%;
                margin-left: 0 !important;
            }

            .prospect-filter-toolbar-item .dropdown-toggle,
            .prospect-filter-toolbar-item .form-select {
                width: 100%;
            }

            .btn-square {
                width: 40px;
                height: 40px;
            }

            .prospect-table-wrap .table-responsive {
                overflow-x: visible;
            }

            .prospect-table {
                table-layout: auto;
                min-width: 0;
            }

            .prospect-table thead th {
                display: none;
            }

            .prospect-table thead tr {
                display: block;
            }

            /* Keep the "select all" checkbox reachable on mobile instead of hiding the whole thead. */
            .prospect-table thead th:first-child {
                display: flex;
                align-items: center;
                gap: .5rem;
                width: 100% !important;
                padding: .65rem .9rem;
                background: #fff;
            }

            .prospect-table thead th:first-child::after {
                content: "Seleccionar todos";
                font-size: .78rem;
                font-weight: 600;
                text-transform: none;
                letter-spacing: normal;
                color: #31445f;
            }

            .prospect-table,
            .prospect-table tbody,
            .prospect-table tr,
            .prospect-table td {
                display: block;
                width: 100% !important;
            }

            .prospect-table tbody tr {
                margin-bottom: 1rem;
                border: 1px solid #e7eaf0;
                border-radius: 8px;
                overflow: hidden;
                box-shadow: 0 1px 3px rgba(15, 23, 42, .08);
            }

            .prospect-table tbody tr:last-child {
                margin-bottom: 0;
            }

            .prospect-table td {
                border: 0;
                border-bottom: 1px solid #f1f3f6;
                padding: .65rem .9rem;
            }

            .prospect-table td:last-child {
                border-bottom: 0;
            }

            .prospect-table td::before {
                display: block;
                font-size: .68rem;
                font-weight: 700;
                letter-spacing: .06em;
                text-transform: uppercase;
                color: #94a3b8;
                margin-bottom: .3rem;
            }

            .prospect-table td:nth-child(2)::before { content: "Fecha"; }
            .prospect-table td:nth-child(3)::before { content: "Contacto"; }
            .prospect-table td:nth-child(4)::before { content: "Estado"; }
            .prospect-table td:nth-child(5)::before { content: "Etiquetas"; }
            .prospect-table td:nth-child(6)::before { content: "Notas"; }
            .prospect-table td:nth-child(7)::before { content: "Acciones"; }

            .prospect-table td:nth-child(1) {
                display: flex;
                align-items: center;
                gap: .5rem;
                background: #f8fafc;
            }

            .prospect-table td:nth-child(1)::after {
                content: "Seleccionar prospecto";
                font-size: .78rem;
                color: #64748b;
            }

            .prospect-table td:nth-child(7) {
                text-align: left;
            }

            .prospect-table .prospect-actions {
                display: flex;
                flex-wrap: wrap;
                justify-content: flex-start;
                gap: 8px;
            }

            .prospect-table .prospect-action {
                width: 36px;
                height: 36px;
            }
        }
    </style>

    <div class="modal fade" id="contactCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Nuevo contacto</h5>
                        <div class="small text-secondary">Carga rapida para la base comercial</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ route('contacts.store') }}" id="contactCreateForm">
                        @include('contacts._form', ['contact' => $newContact, 'categories' => $categories, 'users' => $users, 'contactStatuses' => $contactStatuses, 'acquisitionChannels' => $acquisitionChannels, 'contactTags' => $contactTags, 'modal' => true])
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="contactImportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Importar prospectos</h5>
                        <div class="small text-secondary">Subi el Excel exportado de Clienty</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form method="POST" action="{{ route('contacts.import') }}" enctype="multipart/form-data" id="contactImportForm" data-skip-loading="true">
                    @csrf
                    <div class="modal-body">
                        <label class="form-label d-block">Formato del archivo</label>
                        <div class="btn-group w-100 mb-3" role="group">
                            <input type="radio" class="btn-check" name="format" id="importFormatClienty" value="clienty" checked>
                            <label class="btn btn-outline-primary" for="importFormatClienty">Exportado de Clienty</label>
                            <input type="radio" class="btn-check" name="format" id="importFormatSimple" value="simple">
                            <label class="btn btn-outline-primary" for="importFormatSimple">Planilla simple</label>
                        </div>
                        <div class="alert alert-info mb-3 js-import-help-clienty">
                            El importador usa el ID del Excel para actualizar prospectos existentes y crear los nuevos. Tambien vincula estados, usuarios, canales y etiquetas por nombre.
                        </div>
                        <div class="alert alert-info mb-3 d-none js-import-help-simple">
                            Columnas esperadas: Nombre, Apellido, DNI, Email, Telefono, CUIT, Razon Social de la Empresa / Franquicia. Si el email ya existe en el CRM se completan solo los datos vacios; si no existe, se crea un prospecto nuevo.
                        </div>
                        <label class="form-label">Archivo Excel (.xlsx)</label>
                        <input type="file" name="prospects_file" class="form-control" accept=".xlsx" required>
                        <div class="d-none js-import-simple-fields mt-3">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Asignar a</label>
                                    @if (auth()->user()?->isAdmin())
                                        <select name="assigned_user_id" class="form-select">
                                            <option value="">Sin asignar</option>
                                            @foreach ($users as $user)
                                                <option value="{{ $user->id }}" @selected((string) auth()->id() === (string) $user->id)>{{ $user->name }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input type="text" class="form-control" value="{{ auth()->user()?->name }}" disabled>
                                        <div class="form-text">Se asigna a vos.</div>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Etiquetas para todos los importados (opcional)</label>
                                    <div class="tag-picker js-tag-picker" data-options='@json($contactTags->map(fn ($tag) => ['name' => $tag->name, 'color' => $tag->color, 'category' => $tag->category?->name])->values())'>
                                        <input type="hidden" name="tags" value="" class="js-tag-picker-hidden">
                                        <div class="tag-picker-pills js-tag-picker-pills"></div>
                                        <input type="text" class="tag-picker-input js-tag-picker-input" placeholder="Escribi para buscar o crear etiqueta">
                                        <div class="tag-picker-menu js-tag-picker-menu"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-text mt-1">Los prospectos nuevos entran con estado "Nuevo". A los que ya existen (mismo email) solo se les completa el usuario/estado si estaban vacios.</div>
                        </div>
                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" value="1" name="dry_run" id="importDryRun" checked>
                            <label class="form-check-label" for="importDryRun">Probar primero sin guardar cambios</label>
                        </div>
                        <div class="import-progress d-none mt-4">
                            <div class="d-flex justify-content-between small text-secondary mb-2">
                                <span class="js-import-status">Esperando archivo...</span>
                                <span class="js-import-percent">0%</span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="Progreso de importacion" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="height: 12px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated js-import-bar" style="width: 0%"></div>
                            </div>
                            <div class="row g-2 mt-3 text-center small">
                                <div class="col">
                                    <div class="bg-light rounded-2 p-2 js-import-stat" data-bucket="total" role="button" title="Ver detalle"><strong class="js-import-total">0</strong>
                                        <div class="text-secondary">leidas</div>
                                    </div>
                                </div>
                                <div class="col">
                                    <div class="bg-light rounded-2 p-2 js-import-stat" data-bucket="created" role="button" title="Ver detalle"><strong class="js-import-created">0</strong>
                                        <div class="text-secondary">nuevas</div>
                                    </div>
                                </div>
                                <div class="col">
                                    <div class="bg-light rounded-2 p-2 js-import-stat" data-bucket="updated" role="button" title="Ver detalle"><strong class="js-import-updated">0</strong>
                                        <div class="text-secondary">actualizadas</div>
                                    </div>
                                </div>
                                <div class="col">
                                    <div class="bg-light rounded-2 p-2 js-import-stat" data-bucket="skipped" role="button" title="Ver detalle"><strong class="js-import-skipped">0</strong>
                                        <div class="text-secondary">saltadas</div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 d-none js-import-detail-panel">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="small js-import-detail-title">Detalle</strong>
                                    <button type="button" class="btn-close btn-sm js-import-detail-close" aria-label="Cerrar"></button>
                                </div>
                                <div class="border rounded-2 js-import-detail-list small text-start" style="max-height: 220px; overflow-y: auto;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-primary"><i class="bi bi-upload me-1"></i>Importar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @php
    $emailTemplatePayload = $emailTemplates->map(fn ($template) => [
    'id' => $template->id,
    'subject' => $template->subject,
    'html_body' => $template->html_body,
    'is_quote_email' => $template->is_quote_email,
    ])->values();
    @endphp

    <script>
        window.crmEmailTemplates = @json($emailTemplatePayload);
        window.crmContactsTotal = {{ $contactsTotal }};

        document.querySelectorAll('.filter-multiselect').forEach((filter) => {
            const label = filter.dataset.filterLabel || 'Filtro';
            const summary = filter.querySelector('.js-filter-summary');

            const updateSummary = () => {
                const count = filter.querySelectorAll('.js-filter-check:checked').length;
                if (summary) {
                    summary.textContent = `${label}: ${count ? `${count} seleccionados` : 'todos'}`;
                }
            };

            filter.querySelectorAll('.js-filter-check').forEach((checkbox) => {
                checkbox.addEventListener('change', updateSummary);
            });
            updateSummary();
        });

        document.addEventListener('DOMContentLoaded', () => {
            const selectedCount = document.querySelector('.js-selected-count');
            const selectAll = document.querySelector('.js-select-all-contacts');
            const quickForm = document.getElementById('bulkQuickForm');
            const tableEl = document.querySelector('.prospect-table');
            const contactsTotal = () => window.crmContactsTotal || 0;
            let globalSelectAll = false;
            let dtApi = null;

            // Rows are replaced on every DataTables draw, so the checkbox list is always re-read fresh.
            function getCheckboxes() {
                return Array.from(document.querySelectorAll('.js-contact-checkbox'));
            }

            function selectedIds() {
                return getCheckboxes().filter((checkbox) => checkbox.checked).map((checkbox) => checkbox.value);
            }

            function fillIds(container, ids) {
                container.innerHTML = '';
                ids.forEach((id) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'selected_ids[]';
                    input.value = id;
                    container.appendChild(input);
                });
            }

            function clearGlobalSelectAll() {
                globalSelectAll = false;
                document.querySelectorAll('.js-select-all-global').forEach((el) => el.remove());
            }

            function refreshSelection() {
                const checkboxes = getCheckboxes();
                const ids = selectedIds();
                if (selectedCount) selectedCount.textContent = globalSelectAll ? String(contactsTotal()) : String(ids.length);
                if (selectAll) {
                    if (globalSelectAll) {
                        selectAll.checked = true;
                        selectAll.indeterminate = false;
                    } else {
                        selectAll.checked = checkboxes.length > 0 && ids.length === checkboxes.length;
                        selectAll.indeterminate = ids.length > 0 && ids.length < checkboxes.length;
                    }
                }
            }

            function requireSelection() {
                if (selectedIds().length > 0) return true;
                if (globalSelectAll) return true;
                alert('Selecciona al menos un prospecto.');
                return false;
            }

            document.addEventListener('change', (event) => {
                if (!event.target.matches('.js-contact-checkbox')) return;
                // If global select-all was active and the user unchecks any individual item,
                // cancel the global selection (we'll keep the current checked state).
                if (globalSelectAll && !event.target.checked) {
                    clearGlobalSelectAll();
                }
                refreshSelection();
            });

            selectAll?.addEventListener('change', async () => {
                const checkboxes = getCheckboxes();

                if (!selectAll.checked) {
                    clearGlobalSelectAll();
                    checkboxes.forEach((checkbox) => (checkbox.checked = false));
                    refreshSelection();
                    return;
                }

                const result = await Swal.fire({
                    title: 'Seleccionar prospectos',
                    text: `Deseas seleccionar solo los ${checkboxes.length} prospectos de esta página o los ${contactsTotal()} prospectos en total?`,
                    icon: 'question',
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: `Seleccionar todos (${contactsTotal()})`,
                    denyButtonText: `Solo esta página (${checkboxes.length})`,
                    cancelButtonText: 'Cancelar',
                });

                if (result.isConfirmed) {
                    globalSelectAll = true;
                    checkboxes.forEach((checkbox) => (checkbox.checked = true));
                    [quickForm, ...Array.from(document.querySelectorAll('.js-bulk-form'))].forEach((form) => {
                        if (!form) return;
                        if (form.querySelector('.js-select-all-global')) return;
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'select_all';
                        input.value = '1';
                        input.className = 'js-select-all-global';
                        form.appendChild(input);

                        const totalInput = document.createElement('input');
                        totalInput.type = 'hidden';
                        totalInput.name = 'select_all_total';
                        totalInput.value = String(contactsTotal());
                        totalInput.className = 'js-select-all-global';
                        form.appendChild(totalInput);
                    });
                    refreshSelection();
                } else if (result.isDenied) {
                    clearGlobalSelectAll();
                    checkboxes.forEach((checkbox) => (checkbox.checked = true));
                    refreshSelection();
                } else {
                    selectAll.checked = false;
                }
            });

            document.querySelector('.js-clear-selection')?.addEventListener('click', () => {
                clearGlobalSelectAll();
                getCheckboxes().forEach((checkbox) => {
                    checkbox.checked = false;
                });
                if (selectAll) selectAll.checked = false;
                refreshSelection();
            });

            document.querySelectorAll('.js-bulk-open').forEach((button) => {
                button.addEventListener('click', () => {
                    if (!requireSelection()) return;

                    const target = document.querySelector(button.getAttribute('data-bs-target'));
                    const ids = selectedIds();
                    if (globalSelectAll) {
                        target?.querySelectorAll('.js-bulk-ids').forEach((container) => (container.innerHTML = ''));
                    } else {
                        target?.querySelectorAll('.js-bulk-ids').forEach((container) => fillIds(container, ids));
                    }
                    bootstrap.Modal.getOrCreateInstance(target).show();
                });
            });

            document.querySelectorAll('.js-bulk-form').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (!requireSelection()) {
                        event.preventDefault();
                        return;
                    }

                    if (!globalSelectAll) {
                        form.querySelectorAll('.js-bulk-ids').forEach((container) => fillIds(container, selectedIds()));
                    } else {
                        form.querySelectorAll('.js-bulk-ids').forEach((container) => (container.innerHTML = ''));
                    }
                });
            });

            document.querySelectorAll('.js-bulk-submit').forEach((button) => {
                button.addEventListener('click', async () => {
                    if (!requireSelection() || !quickForm) return;

                    const count = globalSelectAll ? contactsTotal() : selectedIds().length;

                    if (button.dataset.action === 'delete') {
                        const result = await Swal.fire({
                            title: 'Eliminar prospectos?',
                            text: `Se eliminaran ${count} prospectos seleccionados.`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Si, eliminar',
                            cancelButtonText: 'Cancelar',
                        });
                        if (!result.isConfirmed) return;
                    }

                    quickForm.querySelector('.js-bulk-action').value = button.dataset.action;
                    if (!globalSelectAll) {
                        fillIds(quickForm.querySelector('.js-bulk-ids'), selectedIds());
                    } else {
                        quickForm.querySelector('.js-bulk-ids').innerHTML = '';
                    }
                    quickForm.submit();
                });
            });

            // The filter form no longer performs a full page reload: it redraws the DataTable in place.
            // (data-skip-loading="true" on the form keeps the global submit handler in this layout from
            // showing #appLoading, which otherwise only ever gets hidden by a real page navigation.)
            document.querySelector('form.prospect-filter-panel')?.addEventListener('submit', (event) => {
                event.preventDefault();
                document.getElementById('appLoading')?.classList.remove('show');
                clearGlobalSelectAll();
                dtApi?.draw();
            });

            // Clearing filters should also start back at page 1 (the table remembers its page across reloads).
            document.querySelector('.js-clear-filters')?.addEventListener('click', () => {
                try {
                    Object.keys(sessionStorage)
                        .filter((key) => key.startsWith(`crm-dt-state:${window.location.pathname}:`))
                        .forEach((key) => sessionStorage.removeItem(key));
                } catch (e) {}
            });

            function paintStatusPillColors() {
                function parseRGB(str) {
                    const m = str.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/i);
                    if (!m) return null;
                    return [Number(m[1]), Number(m[2]), Number(m[3])];
                }

                document.querySelectorAll('.prospect-table .status-pill').forEach((el) => {
                    const bg = window.getComputedStyle(el).backgroundColor || '';
                    const rgb = parseRGB(bg);
                    // Tags column: keep each pill on its own line (stacked) so the column can stay
                    // narrow instead of flowing pills horizontally and forcing extra width.
                    const isTagPill = el.parentElement?.matches('td:nth-child(5)');
                    el.style.display = isTagPill ? 'flex' : 'inline-block';
                    el.style.whiteSpace = 'nowrap';
                    if (!rgb) {
                        el.style.color = '#000';
                        el.style.border = '1px solid rgba(0,0,0,0.06)';
                        if (!bg || bg === 'transparent' || bg === 'rgba(0, 0, 0, 0)') {
                            el.style.backgroundColor = 'rgba(240,240,240,0.9)';
                        }
                        return;
                    }
                    const [r, g, b] = rgb;
                    const luminance = (0.2126 * r + 0.7152 * g + 0.0722 * b) / 255;
                    if (luminance > 0.75) {
                        el.style.color = '#000';
                        el.style.border = '1px solid rgba(0,0,0,0.08)';
                    } else {
                        el.style.color = '#fff';
                    }
                });
            }

            // The shared DataTables init script (components/layouts/app.blade.php) dispatches this
            // once it has created the instance for this table.
            tableEl?.addEventListener('crm:datatable:ready', (event) => {
                dtApi = event.detail.table;
                dtApi.on('draw.dt', () => {
                    if (globalSelectAll) {
                        getCheckboxes().forEach((checkbox) => (checkbox.checked = true));
                    }
                    refreshSelection();
                    paintStatusPillColors();
                    window.crmInitRowEditors?.();
                });
                paintStatusPillColors();
                window.crmInitRowEditors?.();
                refreshSelection();
            });

            refreshSelection();
        });

        document.addEventListener('DOMContentLoaded', () => {
            // Status-pill contrast painting for the prospect table now lives in the selection-tracking
            // script above (paintStatusPillColors), since it must re-run on every DataTables draw.

            const form = document.getElementById('contactImportForm');
            if (!form) return;

            const helpClienty = form.querySelector('.js-import-help-clienty');
            const helpSimple = form.querySelector('.js-import-help-simple');
            const simpleFields = form.querySelector('.js-import-simple-fields');
            const syncImportFormat = () => {
                const selected = form.querySelector('input[name="format"]:checked')?.value || 'clienty';
                helpClienty.classList.toggle('d-none', selected !== 'clienty');
                helpSimple.classList.toggle('d-none', selected !== 'simple');
                simpleFields.classList.toggle('d-none', selected !== 'simple');
            };
            form.querySelectorAll('input[name="format"]').forEach((radio) => radio.addEventListener('change', syncImportFormat));
            syncImportFormat();

            const progress = form.querySelector('.import-progress');
            const status = form.querySelector('.js-import-status');
            const percent = form.querySelector('.js-import-percent');
            const bar = form.querySelector('.js-import-bar');
            const submit = form.querySelector('button[type="submit"], button:not([type])');
            const setText = (selector, value) => {
                const element = form.querySelector(selector);
                if (element) element.textContent = value;
            };

            const detailPanel = form.querySelector('.js-import-detail-panel');
            const detailTitle = form.querySelector('.js-import-detail-title');
            const detailList = form.querySelector('.js-import-detail-list');
            const detailClose = form.querySelector('.js-import-detail-close');
            const bucketLabels = {
                total: 'Leidas',
                created: 'Nuevas',
                updated: 'Actualizadas',
                skipped: 'Saltadas'
            };
            let latestDetails = {
                created: [],
                updated: [],
                skipped: []
            };
            let activeBucket = null;

            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [ch]));

            const renderDetail = (bucket) => {
                const entries = bucket === 'total' ?
                    [...latestDetails.created, ...latestDetails.updated, ...latestDetails.skipped] :
                    (latestDetails[bucket] || []);

                detailTitle.textContent = `${bucketLabels[bucket] || 'Detalle'} (${entries.length})`;
                detailList.innerHTML = entries.length ?
                    entries.map((entry) => `<div class="js-import-detail-row"><span>${escapeHtml(entry.name) || '<em class="text-secondary">Sin nombre</em>'}</span><span class="text-secondary">${escapeHtml(entry.email)}</span><span class="text-secondary">${escapeHtml(entry.company)}</span></div>`).join('') :
                    '<div class="text-secondary p-2">Sin registros para mostrar.</div>';
            };

            form.querySelectorAll('.js-import-stat').forEach((el) => {
                el.addEventListener('click', () => {
                    const bucket = el.dataset.bucket;
                    if (activeBucket === bucket && !detailPanel.classList.contains('d-none')) {
                        detailPanel.classList.add('d-none');
                        activeBucket = null;
                        return;
                    }
                    activeBucket = bucket;
                    renderDetail(bucket);
                    detailPanel.classList.remove('d-none');
                });
            });

            detailClose?.addEventListener('click', () => {
                detailPanel.classList.add('d-none');
                activeBucket = null;
            });

            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const data = new FormData(form);
                data.set('stream', '1');
                progress.classList.remove('d-none');
                submit.disabled = true;
                status.textContent = 'Subiendo Excel...';
                bar.style.width = '0%';
                percent.textContent = '0%';
                latestDetails = {
                    created: [],
                    updated: [],
                    skipped: []
                };
                activeBucket = null;
                detailPanel.classList.add('d-none');

                try {
                    const response = await fetch(form.getAttribute('action'), {
                        method: 'POST',
                        body: data,
                        headers: {
                            'Accept': 'application/x-ndjson'
                        },
                    });

                    if (!response.ok || !response.body) {
                        throw new Error('No se pudo iniciar la importacion.');
                    }

                    const reader = response.body.getReader();
                    const decoder = new TextDecoder();
                    let buffer = '';

                    while (true) {
                        const {
                            value,
                            done
                        } = await reader.read();
                        if (done) break;

                        buffer += decoder.decode(value, {
                            stream: true
                        });
                        const lines = buffer.split('\n');
                        buffer = lines.pop() || '';

                        for (const line of lines) {
                            if (!line.trim()) continue;
                            let payload;

                            try {
                                payload = JSON.parse(line);
                            } catch (parseError) {
                                throw new Error('El servidor corto la importacion. Revisa la ventana de Laravel para ver el detalle.');
                            }

                            if (payload.event === 'start') {
                                status.textContent = payload.message || 'Importando...';
                                continue;
                            }

                            if (payload.event === 'error') {
                                throw new Error(payload.message || 'Error importando el Excel.');
                            }

                            const processed = Number(payload.imported || 0) + Number(payload.skipped || 0);
                            const total = Number(payload.total || 0);
                            const currentPercent = total > 0 ? Math.round((processed / total) * 100) : 0;

                            bar.style.width = `${currentPercent}%`;
                            bar.setAttribute('aria-valuenow', currentPercent);
                            percent.textContent = `${currentPercent}%`;
                            setText('.js-import-total', processed);
                            setText('.js-import-created', payload.created || 0);
                            setText('.js-import-updated', payload.updated || 0);
                            setText('.js-import-skipped', payload.skipped || 0);

                            if (payload.details) {
                                latestDetails = payload.details;
                                if (activeBucket && !detailPanel.classList.contains('d-none')) {
                                    renderDetail(activeBucket);
                                }
                            }

                            if (payload.event === 'done') {
                                bar.classList.remove('progress-bar-animated');
                                status.textContent = payload.dry_run ?
                                    'Prueba terminada: no se guardaron cambios.' :
                                    'Importacion terminada. Recargando contactos...';

                                if (!payload.dry_run) {
                                    setTimeout(() => window.location.reload(), 1200);
                                }
                            } else {
                                status.textContent = `Guardando prospectos ${processed} de ${total}...`;
                            }
                        }
                    }
                } catch (error) {
                    status.textContent = error.message;
                    bar.classList.remove('progress-bar-animated');
                    bar.classList.add('bg-danger');
                } finally {
                    submit.disabled = false;
                }
            });
        });

        document.addEventListener('DOMContentLoaded', () => {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

            function paintStars(container, quality) {
                container.dataset.quality = quality;
                container.querySelectorAll('.quality-star').forEach((star) => {
                    star.classList.toggle('active', Number(star.dataset.score) <= quality);
                });
            }

            function paintRow(contactId, quality) {
                document.querySelectorAll(`.js-row-quality[data-contact-id="${contactId}"]`).forEach((row) => {
                    row.querySelectorAll('span').forEach((star, index) => {
                        star.className = index < quality ? 'text-warning' : 'text-secondary opacity-50';
                    });
                });
            }

            function initQualityStars(container) {
                if (container.dataset.qualityStarsBound === '1') return;
                container.dataset.qualityStarsBound = '1';

                container.querySelectorAll('.quality-star').forEach((star) => {
                    star.addEventListener('click', async () => {
                        const score = Number(star.dataset.score);
                        const previous = Number(container.dataset.quality || 0);
                        const next = previous === score ? 0 : score;
                        const modal = container.closest('.modal');
                        const contactId = modal?.id?.replace('prospectSheetModal', '');

                        paintStars(container, next);
                        if (contactId) paintRow(contactId, next);

                        try {
                            const response = await fetch(container.dataset.url, {
                                method: 'PATCH',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                },
                                body: JSON.stringify({
                                    quality: next
                                }),
                            });

                            if (!response.ok) {
                                throw new Error('No se pudo guardar la calidad.');
                            }
                        } catch (error) {
                            paintStars(container, previous);
                            if (contactId) paintRow(contactId, previous);
                            alert(error.message);
                        }
                    });
                });
            }

            document.querySelectorAll('.js-quality-stars').forEach(initQualityStars);
            window.crmInitQualityStars = (root) => (root || document).querySelectorAll('.js-quality-stars').forEach(initQualityStars);
        });

        document.addEventListener('DOMContentLoaded', () => {
            const pad = (value) => String(value).padStart(2, '0');

            function dueDateValue(template) {
                const date = new Date();
                date.setDate(date.getDate() + Number(template.due_days || 0));

                if (template.due_time) {
                    const [hours, minutes] = template.due_time.split(':');
                    date.setHours(Number(hours || 0), Number(minutes || 0), 0, 0);
                }

                return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
            }

            function initTemplateTaskForm(form) {
                if (form.dataset.templateTaskBound === '1') return;
                form.dataset.templateTaskBound = '1';

                const templates = JSON.parse(form.dataset.templates || '[]');
                const select = form.querySelector('.js-task-template-select');
                const title = form.querySelector('.js-task-title');
                const description = form.querySelector('.js-task-description');
                const date = form.querySelector('input[name="activity_at"]');
                const important = form.querySelector('.js-task-important');

                select?.addEventListener('change', () => {
                    const template = templates.find((item) => String(item.id) === String(select.value));
                    if (!template) return;

                    title.value = template.title || '';
                    description.value = template.description || '';
                    date.value = dueDateValue(template);
                    if (important) important.checked = Boolean(template.is_important);
                });
            }

            document.querySelectorAll('.js-template-task-form').forEach(initTemplateTaskForm);
            window.crmInitTemplateTaskForm = (root) => (root || document).querySelectorAll('.js-template-task-form').forEach(initTemplateTaskForm);
        });

        document.addEventListener('DOMContentLoaded', () => {
            function initIndividualEmailForm(form) {
                if (form.dataset.individualEmailBound === '1') return;
                form.dataset.individualEmailBound = '1';

                const templates = window.crmEmailTemplates || [];
                const templateSelect = form.querySelector('.js-email-template-select');
                const subject = form.querySelector('.js-email-subject');
                const editor = form.querySelector('.js-html-editor');
                const visualBody = form.querySelector('textarea[name="visual_body"]');
                const rawBody = form.querySelector('textarea[name="html_body"]');
                const modeInput = form.querySelector('.js-email-body-mode');
                const editorWrap = form.querySelector('.js-html-editor-wrap');
                const rawWrap = form.querySelector('.js-raw-html-wrap');
                const quoteEmail = form.querySelector('input[name="is_quote_email"][type="checkbox"]');
                const attachmentInput = form.querySelector('.js-email-attachments');
                const attachmentLabel = form.querySelector('.js-email-attachments-label');

                function currentBody() {
                    return modeInput.value === 'html' ? rawBody.value : editor.innerHTML;
                }

                function setMode(mode) {
                    modeInput.value = mode;
                    editorWrap.classList.toggle('d-none', mode === 'html');
                    rawWrap.classList.toggle('d-none', mode !== 'html');

                    form.querySelectorAll('.js-email-mode-btn').forEach((button) => {
                        const active = button.dataset.mode === mode;
                        button.classList.toggle('btn-primary', active);
                        button.classList.toggle('btn-outline-primary', !active);
                    });
                }

                templateSelect?.addEventListener('change', () => {
                    const template = templates.find((item) => String(item.id) === String(templateSelect.value));
                    if (!template) return;

                    subject.value = template.subject || '';
                    editor.innerHTML = template.html_body || '';
                    visualBody.value = editor.innerHTML;
                    rawBody.value = template.html_body || '';
                    if (quoteEmail) quoteEmail.checked = Boolean(template.is_quote_email);
                });

                form.querySelectorAll('.js-email-mode-btn').forEach((button) => {
                    button.addEventListener('click', () => {
                        if (button.dataset.mode === 'html') {
                            rawBody.value = rawBody.value || editor.innerHTML;
                        } else if (rawBody.value.trim()) {
                            editor.innerHTML = rawBody.value;
                            visualBody.value = editor.innerHTML;
                        }

                        setMode(button.dataset.mode);
                    });
                });

                form.querySelector('.js-toggle-copy')?.addEventListener('click', () => {
                    const list = form.querySelector('.js-recipient-list');
                    const row = document.createElement('div');
                    row.className = 'input-group';
                    row.innerHTML = '<input type="email" name="recipients[]" class="form-control js-recipient-input" placeholder="copia@dominio.com"><button class="btn btn-outline-danger js-remove-recipient" type="button"><i class="bi bi-trash"></i></button>';
                    list.appendChild(row);
                    row.querySelector('input')?.focus();
                });

                form.addEventListener('click', (event) => {
                    const remove = event.target.closest('.js-remove-recipient');
                    if (remove) {
                        remove.closest('.input-group')?.remove();
                    }

                    if (event.target.closest('.js-email-attach-trigger')) {
                        attachmentInput?.click();
                    }

                    if (event.target.closest('.js-preview-email')) {
                        const previewWindow = window.open('', '_blank', 'width=900,height=700');
                        if (previewWindow) {
                            previewWindow.document.write(currentBody());
                            previewWindow.document.close();
                        }
                    }
                });

                attachmentInput?.addEventListener('change', () => {
                    const files = Array.from(attachmentInput.files || []);
                    attachmentLabel.textContent = files.length ?
                        files.map((file) => file.name).join(', ') :
                        'Sin fotos adjuntas';
                });

                function selectedContactsEmails() {
                    const recipients = [];
                    document.querySelectorAll('.js-contact-checkbox:checked').forEach((cb) => {
                        if (!cb.dataset || !cb.dataset.emails) return;
                        const list = (cb.dataset.emails || '').split(',').map(s => s.trim()).filter(Boolean);
                        list.forEach((v) => recipients.push(v.toLowerCase()));
                    });
                    return recipients;
                }

                function collectFormRecipients() {
                    const recipients = [];
                    form.querySelectorAll('input[name="recipients[]"]').forEach((inp) => {
                        if (inp.disabled) return;
                        const v = (inp.value || '').trim();
                        if (v) recipients.push(v.toLowerCase());
                    });

                    if (recipients.length === 0) {
                        // try to collect from selected_ids (bulk modal)
                        const ids = Array.from(form.querySelectorAll('input[name="selected_ids[]"]')).map(i => i.value);
                        ids.forEach(id => {
                            const cb = document.querySelector(`.js-contact-checkbox[value="${id}"]`);
                            if (cb && cb.dataset && cb.dataset.emails) {
                                const list = (cb.dataset.emails || '').split(',').map(s => s.trim()).filter(Boolean);
                                list.forEach(v => recipients.push(v.toLowerCase()));
                            }
                        });
                    }

                    if (recipients.length === 0) {
                        // if we still don't have recipients, use selected checkboxes directly
                        selectedContactsEmails().forEach((v) => recipients.push(v));
                    }

                    const seen = new Set();
                    const unique = [];
                    const duplicates = [];
                    recipients.forEach((r) => {
                        if (seen.has(r)) duplicates.push(r);
                        else {
                            seen.add(r);
                            unique.push(r);
                        }
                    });

                    return { original: recipients, unique, duplicates };
                }

                form.querySelector('.js-list-recipients')?.addEventListener('click', async () => {
                    const selectAll = !!form.querySelector('input[name="select_all"]');
                    const localRecipients = selectedContactsEmails();
                    const { original, unique, duplicates } = collectFormRecipients();

                    if (localRecipients.length > 0) {
                        const deduped = Array.from(new Set(duplicates));
                        const uniqueValues = Array.from(new Set(localRecipients));
                        let html = '<div style="text-align:left;max-height:420px;overflow:auto;">';
                        html += `<div><strong>Total seleccionados:</strong> ${original.length}</div>`;
                        html += `<div><strong>Destinatarios únicos:</strong> ${unique.length}</div>`;
                        if (deduped.length) {
                            html += `<div class="mt-2"><strong>Duplicados (${deduped.length})</strong><ul>`;
                            deduped.forEach(e => html += `<li>${e}</li>`);
                            html += '</ul></div>';
                        } else {
                            html += `<div class="mt-2"><em>No se encontraron emails duplicados.</em></div>`;
                        }
                        html += '<div class="mt-3"><strong>Emails seleccionados:</strong><ul class="list-unstyled">';
                        uniqueValues.slice(0, 200).forEach((email) => {
                            html += `<li>${email}</li>`;
                        });
                        if (uniqueValues.length > 200) {
                            html += `<li class="text-muted">...mostrando 200 de ${uniqueValues.length}</li>`;
                        }
                        html += '</ul></div>';
                        html += '</div>';

                        await Swal.fire({
                            title: 'Destinatarios seleccionados',
                            html,
                            width: '520px',
                            confirmButtonText: 'Cerrar'
                        });
                        return;
                    }

                    if (selectAll && original.length === 0) {
                        // fetch paginated recipients from server and show in modal table
                        const modalHtml = `
                            <div>
                                <div class="d-flex justify-content-between mb-2">
                                    <div>Destinatarios (previsualización)</div>
                                    <div><button id="js-download-recipients" class="btn btn-sm btn-outline-secondary">Descargar CSV</button></div>
                                </div>
                                <div class="mb-2"><strong id="js-recipient-summary">Cargando datos de destinatarios...</strong></div>
                                <div>
                                    <table class="table table-sm">
                                        <thead><tr><th>Email</th></tr></thead>
                                        <tbody id="js-recipient-rows"></tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <button id="js-prev-page" class="btn btn-sm btn-secondary">Anterior</button>
                                    <div id="js-recipient-pager" class="small"></div>
                                    <button id="js-next-page" class="btn btn-sm btn-secondary">Siguiente</button>
                                </div>
                            </div>
                        `;

                        await Swal.fire({
                            title: 'Destinatarios (global)',
                            html: modalHtml,
                            width: '800px',
                            showConfirmButton: false,
                        });

                        const perPage = 2000;
                        let page = 1;
                        async function loadPage(p) {
                            const params = new URLSearchParams(new FormData(document.querySelector('form.prospect-filter-panel')));
                            params.set('per_page', perPage);
                            params.set('page', p);
                            const res = await fetch(`{{ route('contacts.recipients.list') }}?${params.toString()}`);
                            if (!res.ok) throw new Error('Error fetching recipients');
                            const json = await res.json();
                            const tbody = document.getElementById('js-recipient-rows');
                            tbody.innerHTML = '';
                            json.data.forEach(row => {
                                const tr = document.createElement('tr');
                                tr.innerHTML = `<td>${row.email}</td>`;
                                tbody.appendChild(tr);
                            });
                            document.getElementById('js-recipient-pager').textContent = `Página ${json.meta.page} — Total aprox ${json.meta.total}`;
                            document.getElementById('js-recipient-summary').innerHTML = `Envío estimado: ${json.meta.total} emails únicos. Duplicados detectados: ${json.meta.duplicate_count}.`;
                        }

                        document.getElementById('js-next-page').addEventListener('click', () => { page++; loadPage(page).catch(err => alert(err.message)); });
                        document.getElementById('js-prev-page').addEventListener('click', () => { if (page>1) { page--; loadPage(page).catch(err => alert(err.message)); } });

                        document.getElementById('js-download-recipients').addEventListener('click', () => {
                            const params = new URLSearchParams(new FormData(document.querySelector('form.prospect-filter-panel')));
                            window.location = `{{ route('contacts.recipients.list') }}?${params.toString()}&download=1`;
                        });

                        loadPage(page).catch(err => alert(err.message));
                        return;
                    }

                    // Show counts and only duplicated emails (no long lists)
                    const deduped = Array.from(new Set(duplicates));
                    let html = '<div style="text-align:left;max-height:300px;overflow:auto;">';
                    html += `<div><strong>Total encontrados:</strong> ${original.length}</div>`;
                    html += `<div><strong>Destinatarios únicos:</strong> ${unique.length}</div>`;
                    if (deduped.length) {
                        html += `<div class="mt-2"><strong>Duplicados (${deduped.length})</strong><ul>`;
                        deduped.forEach(e => html += `<li>${e}</li>`);
                        html += '</ul></div>';
                    } else {
                        html += `<div class="mt-2"><em>No se encontraron emails duplicados.</em></div>`;
                    }
                    html += '</div>';

                    await Swal.fire({
                        title: 'Destinatarios',
                        html,
                        width: '520px',
                        confirmButtonText: 'Cerrar'
                    });
                });

                async function submitEmailForm() {
                    const submitBtn = form.querySelector('button[type="submit"], button:not([type])');
                    const originalSubmitHtml = submitBtn?.innerHTML;
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Enviando';
                    }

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
                            throw new Error(firstError || payload.message || 'No se pudo enviar el email.');
                        }

                        if (form.classList.contains('js-bulk-form')) {
                            const result = await Swal.fire({
                                icon: 'success',
                                title: 'Mailing en proceso',
                                text: payload.message || 'El envio masivo se puso en cola y se esta procesando en segundo plano.',
                                confirmButtonText: 'Ver reporte',
                                showCancelButton: true,
                                cancelButtonText: 'Cerrar',
                            });

                            if (result.isConfirmed && payload.campaign_url) {
                                window.location = payload.campaign_url;
                                return;
                            }

                            window.location.reload();
                            return;
                        }

                        // Individual send from the ficha: close this modal and refresh the sheet
                        // behind it (the new email shows up there as an activity) without reloading.
                        if (payload.failed) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'warning',
                                title: 'Envio parcial',
                                text: payload.message,
                                showConfirmButton: false,
                                timer: 4000,
                            });
                        }

                        const modalEl = form.closest('#contactEmailModal');
                        bootstrap.Modal.getInstance(modalEl)?.hide();
                        const sheetEl = document.getElementById('prospectSheetModal');
                        if (sheetEl?.classList.contains('show')) {
                            const nameEl = sheetEl.querySelector('.js-modal-contact-name');
                            await window.crmOpenContactModal?.('sheet', sheetEl.dataset.contactId, nameEl?.textContent || '');
                        }
                    } catch (error) {
                        alert(error.message);
                    } finally {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            if (originalSubmitHtml) {
                                submitBtn.innerHTML = originalSubmitHtml;
                            }
                        }
                    }
                }

                form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    visualBody.value = editor.innerHTML;

                    form.querySelectorAll('.js-recipient-list .input-group').forEach((row) => {
                        const checkbox = row.querySelector('input[type="checkbox"]');
                        const email = row.querySelector('input[type="email"]');
                        if (checkbox && !checkbox.checked && email) {
                            email.disabled = true;
                        }
                    });

                    const { original, unique, duplicates } = collectFormRecipients();
                    const selectAll = !!form.querySelector('input[name="select_all"]');
                    if (!selectAll && original.length > 0 && duplicates.length > 0) {
                        const deduped = Array.from(new Set(duplicates));
                        const dupHtml = `<div style="text-align:left"><p>Se detectaron ${deduped.length} emails duplicados y se eliminaron antes de enviar:</p><ul>${deduped.map(e => `<li>${e}</li>`).join('')}</ul></div>`;
                        Swal.fire({
                            title: 'Duplicados detectados',
                            html: dupHtml,
                            icon: 'info',
                            showCancelButton: true,
                            confirmButtonText: 'Continuar y enviar',
                            cancelButtonText: 'Cancelar'
                        }).then((res) => {
                            if (res.isConfirmed) {
                                // for individual form, remove duplicate inputs (keep first)
                                if (form.querySelectorAll('input[name="recipients[]"]').length) {
                                    const seen = new Set();
                                    form.querySelectorAll('input[name="recipients[]"]').forEach((inp) => {
                                        const v = (inp.value || '').trim().toLowerCase();
                                        if (!v) return;
                                        if (seen.has(v)) {
                                            inp.closest('.input-group')?.remove();
                                        } else {
                                            seen.add(v);
                                        }
                                    });
                                }
                                submitEmailForm();
                            }
                        });
                    } else {
                        submitEmailForm();
                    }
                });
            }

            document.querySelectorAll('.js-individual-email-form').forEach(initIndividualEmailForm);
            window.crmInitIndividualEmailForm = (root) => (root || document).querySelectorAll('.js-individual-email-form').forEach(initIndividualEmailForm);
        });
    </script>

    <script>
        // All forms/deletes inside the ficha modal (quotes, prospect contacts, activities,
        // attachments) are now handled generically by components/layouts/app.blade.php, so the
        // modal never closes and the page never reloads no matter which "Guardar" is used.
        document.addEventListener('DOMContentLoaded', () => {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const statuses = @json($contactStatuses->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'color' => $s->color])->values());
            const allTags = @json($contactTags->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'color' => $t->color])->values());

            function initRowEditor(row) {
                if (row.dataset.rowEditorBound === '1') return;
                row.dataset.rowEditorBound = '1';

                const checkbox = row.querySelector('.js-contact-checkbox');
                const contactId = checkbox?.value;
                const statusCell = row.querySelector('td:nth-child(4)');
                const tagsCell = row.querySelector('td:nth-child(5)');

                if (tagsCell && contactId) {
                    tagsCell.style.cursor = 'text';
                    tagsCell.addEventListener('click', (ev) => {
                        ev.preventDefault();
                        if (tagsCell.querySelector('.tag-editor')) return;

                        const originalHTML = tagsCell.innerHTML;
                        const existing = Array.from(tagsCell.querySelectorAll('.status-pill')).map(s => s.textContent.trim()).filter(Boolean);

                        const editor = document.createElement('div');
                        editor.className = 'tag-editor';
                        editor.style.display = 'flex';
                        editor.style.flexWrap = 'wrap';
                        editor.style.gap = '6px';

                        const pillsContainer = document.createElement('div');
                        pillsContainer.style.display = 'flex';
                        pillsContainer.style.flexWrap = 'wrap';
                        pillsContainer.style.gap = '6px';
                        editor.appendChild(pillsContainer);

                        const input = document.createElement('input');
                        input.type = 'text';
                        input.placeholder = 'Escribi para buscar o crear';
                        input.className = 'form-control form-control-sm';
                        input.style.minWidth = '180px';
                        input.style.flex = '0 0 auto';
                        editor.appendChild(input);

                        const suggestionBox = document.createElement('div');
                        suggestionBox.className = 'list-group position-absolute shadow-sm d-none';
                        suggestionBox.style.zIndex = 1200;
                        suggestionBox.style.maxHeight = '180px';
                        suggestionBox.style.overflow = 'auto';
                        suggestionBox.style.minWidth = '200px';
                        suggestionBox.style.background = '#fff';

                        tagsCell.innerHTML = '';
                        tagsCell.style.position = 'relative';
                        tagsCell.appendChild(editor);
                        tagsCell.appendChild(suggestionBox);

                        let currentTags = existing.slice();

                        function renderPills() {
                            pillsContainer.innerHTML = '';
                            if (currentTags.length === 0) {
                                const span = document.createElement('span');
                                span.className = 'text-secondary';
                                span.textContent = '-';
                                pillsContainer.appendChild(span);
                                return;
                            }
                            currentTags.forEach((name) => {
                                const pill = document.createElement('span');
                                pill.className = 'status-pill mb-1 me-1 d-inline-flex align-items-center';
                                pill.style.display = 'inline-flex';
                                pill.style.gap = '6px';
                                pill.textContent = name;

                                const tagDef = allTags.find(t => String(t.name).toLowerCase() === String(name).toLowerCase());
                                if (tagDef && tagDef.color) {
                                    pill.style.background = tagDef.color;
                                    pill.style.color = '#fff';
                                }

                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'btn btn-sm btn-link p-0 ms-2 text-white';
                                remove.style.opacity = 0.9;
                                remove.style.marginLeft = '6px';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', async () => {
                                    currentTags = currentTags.filter(t => t !== name);
                                    renderPills();
                                    await syncTagsDebounced();
                                });
                                pill.appendChild(remove);
                                pillsContainer.appendChild(pill);
                            });
                        }

                        let suggestTimer = null;
                        let selectedSuggestion = -1;
                        function highlightSuggestion(idx) {
                            const items = Array.from(suggestionBox.children);
                            items.forEach((it, i) => it.classList.toggle('active', i === idx));
                            selectedSuggestion = idx;
                            const el = items[idx];
                            if (el) el.scrollIntoView({ block: 'nearest' });
                        }

                        function showSuggestions(filter) {
                            suggestionBox.innerHTML = '';
                            const lower = (filter || '').toLowerCase();
                            const items = allTags.map(t => t.name).filter(n => n.toLowerCase().includes(lower) && !currentTags.includes(n));
                            if (items.length === 0) {
                                suggestionBox.classList.add('d-none');
                                selectedSuggestion = -1;
                                return;
                            }
                            items.slice(0, 8).forEach((n) => {
                                const item = document.createElement('button');
                                item.type = 'button';
                                item.className = 'list-group-item list-group-item-action';
                                item.textContent = n;
                                item.addEventListener('click', async () => {
                                    currentTags.push(n);
                                    input.value = '';
                                    renderPills();
                                    suggestionBox.classList.add('d-none');
                                    await syncTags();
                                    input.focus();
                                });
                                suggestionBox.appendChild(item);
                            });
                            suggestionBox.classList.remove('d-none');
                            // default select first
                            highlightSuggestion(0);
                        }

                        let saving = false;
                        const saveIndicator = document.createElement('span');
                        saveIndicator.className = 'ms-2 align-self-center';
                        saveIndicator.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
                        saveIndicator.style.display = 'none';
                        editor.appendChild(saveIndicator);

                        async function syncTags() {
                            if (saving) return;
                            saving = true;
                            saveIndicator.style.display = '';
                            try {
                                const resp = await fetch(`/contacts/${contactId}`, {
                                    method: 'PATCH',
                                    headers: {
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': csrf,
                                    },
                                    body: JSON.stringify({ tags: currentTags.join(', ') }),
                                });
                                    if (!resp.ok) {
                                        let msg = 'No se pudieron guardar las etiquetas';
                                        try {
                                            const data = await resp.json();
                                            if (data?.message) msg = data.message;
                                            else if (data?.errors) msg = Object.values(data.errors).flat().join('\n');
                                        } catch (e) {}
                                        throw new Error(msg);
                                    }

                                    const data = await resp.json();
                                    if (data?.tags) {
                                        // update allTags with any new tag defs
                                        data.tags.forEach(t => {
                                            if (!allTags.find(a => String(a.name).toLowerCase() === String(t.name).toLowerCase())) {
                                                allTags.push(t);
                                            }
                                        });
                                        currentTags = data.tags.map(t => t.name);
                                        renderPills();
                                    }

                                    Swal.fire({
                                        toast: true,
                                        position: 'top-end',
                                        icon: 'success',
                                        title: 'Etiquetas guardadas',
                                        showConfirmButton: false,
                                        timer: 1500,
                                    });
                            } catch (err) {
                                Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Error guardando etiquetas' });
                            } finally {
                                saving = false;
                                saveIndicator.style.display = 'none';
                            }
                        }

                        function syncTagsDebounced() {
                            if (suggestTimer) clearTimeout(suggestTimer);
                            suggestTimer = setTimeout(() => syncTags(), 400);
                        }

                        renderPills();

                        input.addEventListener('input', (e) => {
                            const v = e.target.value.trim();
                            if (v.length === 0) {
                                suggestionBox.classList.add('d-none');
                                return;
                            }
                            if (suggestTimer) clearTimeout(suggestTimer);
                            suggestTimer = setTimeout(() => showSuggestions(v), 200);
                            // position box
                            const rect = input.getBoundingClientRect();
                            const parentRect = tagsCell.getBoundingClientRect();
                            suggestionBox.style.left = (rect.left - parentRect.left) + 'px';
                            suggestionBox.style.top = (rect.bottom - parentRect.top + 6) + 'px';
                        });

                        input.addEventListener('keydown', async (ev) => {
                            if (ev.key === 'ArrowDown') {
                                ev.preventDefault();
                                const count = suggestionBox.children.length;
                                if (count === 0) return;
                                const next = selectedSuggestion < count - 1 ? selectedSuggestion + 1 : 0;
                                highlightSuggestion(next);
                                return;
                            }
                            if (ev.key === 'ArrowUp') {
                                ev.preventDefault();
                                const count = suggestionBox.children.length;
                                if (count === 0) return;
                                const prev = selectedSuggestion > 0 ? selectedSuggestion - 1 : suggestionBox.children.length - 1;
                                highlightSuggestion(prev);
                                return;
                            }
                            if (ev.key === 'Enter') {
                                ev.preventDefault();
                                const v = input.value.trim();
                                if (!suggestionBox.classList.contains('d-none') && selectedSuggestion >= 0) {
                                    const el = suggestionBox.children[selectedSuggestion];
                                    if (el) {
                                        el.click();
                                        return;
                                    }
                                }
                                if (v) {
                                    currentTags.push(v);
                                    input.value = '';
                                    renderPills();
                                    await syncTags();
                                }
                                suggestionBox.classList.add('d-none');
                                return;
                            }
                            if (ev.key === 'Escape') {
                                // cancel
                                tagsCell.innerHTML = originalHTML;
                                return;
                            }
                        });

                        // helper: render final tags into the cell (with colors)
                        const renderFinalTags = () => {
                            tagsCell.innerHTML = '';
                            tagsCell.style.position = '';
                            if (!currentTags || currentTags.length === 0) {
                                tagsCell.innerHTML = '<span class="text-secondary">-</span>';
                                return;
                            }
                            currentTags.forEach((name) => {
                                const span = document.createElement('span');
                                span.className = 'status-pill mb-1 me-1';
                                span.textContent = name;
                                const tagDef = allTags.find(t => String(t.name).toLowerCase() === String(name).toLowerCase());
                                if (tagDef && tagDef.color) {
                                    span.style.background = tagDef.color;
                                    span.style.color = '#fff';
                                }
                                tagsCell.appendChild(span);
                            });
                        };

                        // click outside closes editor
                        const onDocClick = async (ev) => {
                            if (!tagsCell.contains(ev.target)) {
                                // wait if saving
                                const waitSaving = async () => {
                                    let attempts = 0;
                                    while (saving && attempts < 20) {
                                        // wait up to ~2s
                                        // eslint-disable-next-line no-await-in-loop
                                        await new Promise(r => setTimeout(r, 100));
                                        attempts++;
                                    }
                                };

                                await waitSaving();

                                renderFinalTags();
                                document.removeEventListener('click', onDocClick);
                            }
                        };

                        document.addEventListener('click', onDocClick);
                        input.focus();
                    });
                }

                if (statusCell && contactId) {
                    statusCell.addEventListener('dblclick', (ev) => {
                        ev.preventDefault();
                        const currentStatusSpan = statusCell.querySelector('.status-pill');
                        const currentId = currentStatusSpan ? currentStatusSpan.dataset?.statusId : null;
                        // build select
                        const select = document.createElement('select');
                        select.className = 'form-select form-select-sm';
                        select.style.display = 'inline-block';
                        select.style.width = 'auto';
                        select.style.marginRight = '6px';

                        const emptyOpt = document.createElement('option');
                        emptyOpt.value = '';
                        emptyOpt.textContent = 'Sin estado';
                        select.appendChild(emptyOpt);

                        statuses.forEach((s) => {
                            const opt = document.createElement('option');
                            opt.value = s.id;
                            opt.textContent = s.name;
                            if (String(s.id) === String(currentId)) opt.selected = true;
                            select.appendChild(opt);
                        });

                        const saveBtn = document.createElement('button');
                        saveBtn.className = 'btn btn-sm btn-primary';
                        saveBtn.textContent = 'Guardar';
                        saveBtn.style.marginRight = '6px';

                        const cancelBtn = document.createElement('button');
                        cancelBtn.className = 'btn btn-sm btn-secondary';
                        cancelBtn.textContent = 'Cancelar';

                        const originalHTML = statusCell.innerHTML;
                        statusCell.innerHTML = '';
                        statusCell.appendChild(select);
                        statusCell.appendChild(saveBtn);
                        statusCell.appendChild(cancelBtn);

                        select.focus();

                        cancelBtn.addEventListener('click', () => {
                            statusCell.innerHTML = originalHTML;
                        });

                        saveBtn.addEventListener('click', async () => {
                            const value = select.value || null;
                            try {
                                const resp = await fetch(`/contacts/${contactId}`, {
                                    method: 'PATCH',
                                    headers: {
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': csrf,
                                    },
                                    body: JSON.stringify({ contact_status_id: value }),
                                });

                                if (!resp.ok) {
                                    let msg = 'No se pudo guardar el estado';
                                    try {
                                        const data = await resp.json();
                                        if (data?.message) msg = data.message;
                                        else if (data?.errors) msg = Object.values(data.errors).flat().join('\n');
                                    } catch (e) {}
                                    throw new Error(msg);
                                }

                                // Update UI: find status object
                                const newStatus = statuses.find(s => String(s.id) === String(value));
                                const respData = await resp.json();
                                const st = respData?.status;
                                const age = respData?.status_age ?? null;
                                if (st) {
                                    const ageText = age !== null ? `${age} días` : '0 días';
                                    statusCell.innerHTML = `<span class="status-pill" data-status-id="${st.id}" style="background: ${st.color}">${st.name}</span><span class="badge rounded-pill text-bg-primary ms-1">${ageText}</span>`;
                                } else {
                                    statusCell.innerHTML = '<span class="text-secondary">-</span>';
                                }

                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'Estado actualizado',
                                    showConfirmButton: false,
                                    timer: 1400,
                                });
                            } catch (err) {
                                Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Error actualizando estado' });
                                statusCell.innerHTML = originalHTML;
                            }
                        });
                    });
                }
            }

            document.querySelectorAll('.prospect-table tbody tr').forEach(initRowEditor);
            window.crmInitRowEditors = () => document.querySelectorAll('.prospect-table tbody tr').forEach(initRowEditor);
        });
    </script>

    {{-- The shared "ficha" modals (prospectSheetModal, etc.) now live in components/layouts/app.blade.php so they're available on every page, not just this one. --}}
</x-layouts.app>
