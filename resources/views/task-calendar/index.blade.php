@php
    $title = 'Calendario de tareas';
    $heading = 'Calendario de tareas';
    $subheading = auth()->user()?->isAdmin() ? 'Todas las tareas del equipo' : 'Tus tareas asignadas';
    $weekDays = ['Lun', 'Mar', 'Mie', 'Jue', 'Vie', 'Sab', 'Dom'];
    $today = now()->toDateString();
    $taskModalId = fn ($task) => 'calendarTaskModal'.$task->id;
@endphp

<x-layouts.app :title="$title" :heading="$heading" :subheading="$subheading">
    <x-slot:actions>
        <a class="btn btn-outline-secondary" href="{{ route('task-calendar.index', ['month' => $previousMonth, 'user_id' => $selectedUserId]) }}">
            <i class="bi bi-chevron-left"></i>
        </a>
        <a class="btn btn-outline-secondary" href="{{ route('task-calendar.index', ['month' => now()->format('Y-m'), 'user_id' => $selectedUserId]) }}">Hoy</a>
        <a class="btn btn-outline-secondary" href="{{ route('task-calendar.index', ['month' => $nextMonth, 'user_id' => $selectedUserId]) }}">
            <i class="bi bi-chevron-right"></i>
        </a>
    </x-slot:actions>

    <style>
        .calendar-toolbar {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 .5rem 1.5rem rgba(15, 23, 42, .07);
            padding: 16px;
        }
        .calendar-grid {
            background: #fff;
            border: 1px solid #dbe5e8;
            border-radius: 14px;
            overflow: hidden;
        }
        .calendar-weekdays,
        .calendar-days {
            display: grid;
            grid-template-columns: repeat(7, minmax(150px, 1fr));
        }
        .calendar-weekday {
            background: #f8fafc;
            border-bottom: 1px solid #dbe5e8;
            color: #64748b;
            font-size: .75rem;
            font-weight: 800;
            letter-spacing: .06em;
            padding: 11px 12px;
            text-transform: uppercase;
        }
        .calendar-day {
            border-bottom: 1px solid #edf2f7;
            border-right: 1px solid #edf2f7;
            min-height: 155px;
            padding: 10px;
        }
        .calendar-day:nth-child(7n) { border-right: 0; }
        .calendar-day.is-muted { background: #f8fafc; color: #94a3b8; }
        .calendar-day.is-today { box-shadow: inset 0 0 0 2px rgba(20, 184, 166, .55); }
        .calendar-day-number {
            align-items: center;
            display: inline-flex;
            font-weight: 800;
            height: 28px;
            justify-content: center;
            width: 28px;
        }
        .calendar-day.is-today .calendar-day-number {
            background: #14b8a6;
            border-radius: 999px;
            color: #062326;
        }
        .calendar-task {
            background: #eef6ff;
            border: 1px solid #d8eaff;
            border-left: 4px solid #2563eb;
            border-radius: 10px;
            color: #17212b;
            display: block;
            font-size: .82rem;
            margin-top: 7px;
            padding: 7px 8px;
            text-align: left;
            text-decoration: none;
            width: 100%;
        }
        .calendar-task:hover { background: #e0f2fe; color: #0f172a; }
        .calendar-task.is-important {
            background: #fff1f2;
            border-color: #ffe4e6;
            border-left-color: #e11d48;
        }
        .calendar-task.is-overdue {
            background: #fff7ed;
            border-color: #fed7aa;
            border-left-color: #f97316;
        }
        .calendar-task-time {
            color: #64748b;
            display: block;
            font-size: .74rem;
            font-weight: 700;
        }
        .calendar-empty {
            color: #94a3b8;
            font-size: .82rem;
            margin-top: 20px;
        }
        @media (max-width: 1199px) {
            .calendar-weekdays { display: none; }
            .calendar-days { display: block; }
            .calendar-day {
                border-right: 0;
                min-height: auto;
            }
            .calendar-day.is-muted:empty { display: none; }
        }
    </style>

    <div class="calendar-toolbar mb-4">
        <form class="row g-3 align-items-end" method="GET" action="{{ route('task-calendar.index') }}">
            <div class="col-md-4">
                <label class="form-label">Mes</label>
                <input type="month" name="month" value="{{ $month->format('Y-m') }}" class="form-control">
            </div>
            @if (auth()->user()?->isAdmin())
                <div class="col-md-4">
                    <label class="form-label">Usuario</label>
                    <select name="user_id" class="form-select">
                        <option value="">Todos los usuarios</option>
                        @foreach ($users as $userOption)
                            <option value="{{ $userOption->id }}" @selected((int) $selectedUserId === (int) $userOption->id)>{{ $userOption->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-primary flex-fill" type="submit"><i class="bi bi-funnel me-1"></i>Filtrar</button>
                <a class="btn btn-outline-secondary" href="{{ route('task-calendar.index') }}"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h4 mb-0 text-capitalize">{{ $month->locale('es')->translatedFormat('F Y') }}</h2>
        <span class="badge rounded-pill text-bg-light">{{ $tasksByDate->flatten(1)->count() }} tareas con fecha</span>
    </div>

    <div class="calendar-grid shadow-sm mb-4">
        <div class="calendar-weekdays">
            @foreach ($weekDays as $weekDay)
                <div class="calendar-weekday">{{ $weekDay }}</div>
            @endforeach
        </div>
        <div class="calendar-days">
            @foreach ($days as $day)
                @php
                    $dateKey = $day->toDateString();
                    $dayTasks = $tasksByDate->get($dateKey, collect());
                @endphp
                <div class="calendar-day {{ $day->month !== $month->month ? 'is-muted' : '' }} {{ $dateKey === $today ? 'is-today' : '' }}">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="calendar-day-number">{{ $day->day }}</span>
                        @if ($dayTasks->count())
                            <span class="badge text-bg-light">{{ $dayTasks->count() }}</span>
                        @endif
                    </div>

                    @forelse ($dayTasks as $task)
                        @php($isOverdue = $task->activity_at?->isPast() && $dateKey !== $today)
                        <button
                            class="calendar-task {{ $task->is_important ? 'is-important' : '' }} {{ $isOverdue ? 'is-overdue' : '' }}"
                            type="button"
                            data-bs-toggle="modal"
                            data-bs-target="#{{ $taskModalId($task) }}"
                        >
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="calendar-task-time">{{ $task->activity_at?->format('H:i') ?: 'Sin hora' }}</span>
                                <span class="badge text-bg-{{ $task->is_completed ? 'success' : 'secondary' }} small">{{ $task->is_completed ? 'Completada' : 'Pendiente' }}</span>
                            </div>
                            <strong>{{ $task->subject }}</strong>
                            <span class="d-block text-truncate">{{ $task->contact?->company ?: $task->contact?->full_name ?: 'Sin prospecto' }}</span>
                        </button>
                    @empty
                        @if ($day->month === $month->month)
                            <div class="calendar-empty">Sin tareas</div>
                        @endif
                    @endforelse
                </div>
            @endforeach
        </div>
    </div>

    @if ($undatedTasks->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">Tareas sin fecha</div>
            <div class="list-group list-group-flush">
                @foreach ($undatedTasks as $task)
                    <button class="list-group-item list-group-item-action" data-bs-toggle="modal" data-bs-target="#{{ $taskModalId($task) }}">
                        <div class="d-flex justify-content-between gap-3">
                            <strong>{{ $task->subject }}</strong>
                            <span class="small text-secondary">{{ $task->assignedUser?->name ?: 'Sin usuario' }}</span>
                        </div>
                        <div class="d-flex justify-content-between gap-3 align-items-center">
                            <div class="small text-secondary">{{ $task->contact?->company ?: $task->contact?->full_name ?: 'Sin prospecto' }}</div>
                            <span class="badge text-bg-{{ $task->is_completed ? 'success' : 'secondary' }} small">{{ $task->is_completed ? 'Completada' : 'Pendiente' }}</span>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @foreach ($tasksByDate->flatten(1)->merge($undatedTasks)->unique('id') as $task)
        <div class="modal fade" id="{{ $taskModalId($task) }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">{{ $task->subject }}</h5>
                            <div class="small text-secondary">{{ $task->activity_at?->format('d/m/Y H:i') ?: 'Sin fecha' }}</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <span class="badge text-bg-{{ $task->is_completed ? 'success' : 'secondary' }} me-2">{{ $task->is_completed ? 'Completada' : 'Pendiente' }}</span>
                            @if ($task->is_important)
                                <span class="badge text-bg-danger">Importante</span>
                            @endif
                        </div>
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Prospecto</dt>
                            <dd class="col-sm-8">
                                @if ($task->contact)
                                    <a href="{{ route('contacts.index', ['search' => $task->contact->external_prospect_id ?: $task->contact->company ?: $task->contact->email]) }}">{{ $task->contact->company ?: $task->contact->full_name ?: 'Prospecto' }}</a>
                                @else
                                    Sin prospecto
                                @endif
                            </dd>
                            <dt class="col-sm-4">Contacto</dt>
                            <dd class="col-sm-8">{{ $task->prospectContact?->full_name ?: $task->prospectContact?->email ?: 'Sin contacto' }}</dd>
                            <dt class="col-sm-4">Usuario</dt>
                            <dd class="col-sm-8">{{ $task->assignedUser?->name ?: $task->contact?->assignedUser?->name ?: 'Sin asignar' }}</dd>
                            <dt class="col-sm-4">Descripcion</dt>
                            <dd class="col-sm-8 text-preline">{{ $task->body ?: '-' }}</dd>
                        </dl>
                    </div>
                    <div class="modal-footer">
                        <form method="POST" action="{{ route('contact-activities.destroy', $task) }}" class="js-delete-form me-auto" data-confirm-text="Se eliminara la tarea {{ $task->subject }}.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Eliminar</button>
                        </form>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</x-layouts.app>
