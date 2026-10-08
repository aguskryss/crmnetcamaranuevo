<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'CRM Netcamara' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --crm-primary: #0f766e;
            --crm-primary-dark: #134e4a;
            --crm-ink: #17212b;
            --crm-muted: #64748b;
            --crm-bg: #eef3f6;
        }
        body { background: radial-gradient(circle at top left, #d8f3ee 0, #eef3f6 330px, #f7f8fa 100%); color: var(--crm-ink); }
        .app-sidebar { width: 260px; }
        .app-main { min-height: 100vh; }
        @media (min-width: 992px) { .app-main { margin-left: 260px; } }
        .table td, .table th { vertical-align: middle; }
        .text-preline { white-space: pre-line; }
        .app-sidebar {
            background: linear-gradient(180deg, #092f35 0%, #12202a 100%) !important;
            color: #e6fffb;
            border-right: 0 !important;
            box-shadow: 12px 0 28px rgba(15, 23, 42, .12);
        }
        .brand-mark {
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, #14b8a6, #38bdf8);
            color: white;
            font-weight: 800;
        }
        .app-sidebar .nav-link { color: rgba(255,255,255,.78) !important; border-radius: 12px; }
        .app-sidebar .nav-link:hover { background: rgba(255,255,255,.08); color: #fff !important; }
        .app-sidebar .nav-link.active { background: #14b8a6; color: #062326 !important; font-weight: 700; }
        .app-sidebar button.nav-link {
            background: transparent;
            border: 0;
            text-align: left;
            width: 100%;
        }
        .sidebar-group-toggle {
            align-items: center;
            display: flex;
            justify-content: space-between;
        }
        .sidebar-group-toggle.active,
        .sidebar-group-toggle[aria-expanded="true"] {
            background: rgba(255,255,255,.11) !important;
            color: #fff !important;
            font-weight: 700;
        }
        .sidebar-group-toggle.active[aria-expanded="true"] {
            background: #14b8a6 !important;
            color: #062326 !important;
        }
        .sidebar-chevron { transition: transform .15s ease; }
        .sidebar-group-toggle[aria-expanded="true"] .sidebar-chevron { transform: rotate(180deg); }
        .sidebar-subnav {
            border-left: 1px solid rgba(255,255,255,.14);
            margin: 4px 0 6px 16px;
            padding-left: 8px;
        }
        .sidebar-subnav .nav-link {
            border-radius: 10px;
            font-size: .94rem;
            padding: .52rem .75rem;
        }
        .sidebar-online {
            border-top: 1px solid rgba(255,255,255,.12);
            margin: 12px 16px 0;
            padding-top: 14px;
        }
        .sidebar-online-title {
            color: rgba(255,255,255,.48);
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .08em;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .sidebar-online-user {
            align-items: center;
            color: rgba(255,255,255,.84);
            display: flex;
            gap: 9px;
            padding: 6px 0;
        }
        .sidebar-online-dot {
            background: #22c55e;
            border: 2px solid rgba(255,255,255,.25);
            border-radius: 50%;
            box-shadow: 0 0 0 3px rgba(34,197,94,.14);
            flex: 0 0 auto;
            height: 10px;
            width: 10px;
        }
        .sidebar-online-name {
            font-size: .9rem;
            font-weight: 600;
            line-height: 1.1;
        }
        .sidebar-online-meta {
            color: rgba(255,255,255,.45);
            font-size: .72rem;
            line-height: 1.1;
            margin-top: 2px;
        }
        .page-shell { max-width: 1500px; }
        .card { border-radius: 14px; }
        .shadow-sm { box-shadow: 0 .5rem 1.5rem rgba(15, 23, 42, .07) !important; }
        .btn { border-radius: 10px; }
        .btn-primary { --bs-btn-bg: var(--crm-primary); --bs-btn-border-color: var(--crm-primary); --bs-btn-hover-bg: var(--crm-primary-dark); --bs-btn-hover-border-color: var(--crm-primary-dark); }
        .table-actions {
            align-items: center;
            display: inline-flex;
            gap: 6px;
            justify-content: flex-end;
        }
        .table-action-btn {
            align-items: center;
            border: 0;
            border-radius: 9px;
            display: inline-flex;
            height: 34px;
            justify-content: center;
            padding: 0;
            transition: background-color .15s ease, color .15s ease, transform .15s ease;
            width: 34px;
        }
        .table-action-btn:hover { transform: translateY(-1px); }
        .table-action-btn.view { background: #eef2f7; color: #334155; }
        .table-action-btn.view:hover { background: #e2e8f0; color: #0f172a; }
        .table-action-btn.edit { background: #eaf3ff; color: #2563eb; }
        .table-action-btn.edit:hover { background: #dbeafe; color: #1d4ed8; }
        .table-action-btn.delete { background: #fff0f1; color: #e11d48; }
        .table-action-btn.delete:hover { background: #ffe4e6; color: #be123c; }
        .badge-soft { background: #e0f2fe; color: #075985; }
        .badge-stage { background: #ccfbf1; color: #115e59; }
        .table thead th { font-size: .76rem; letter-spacing: .03em; text-transform: uppercase; color: var(--crm-muted); }
        .modal-content { border: 0; border-radius: 18px; box-shadow: 0 1.5rem 4rem rgba(15, 23, 42, .22); }
        .modal-header { background: #f8fafc; border-top-left-radius: 18px; border-top-right-radius: 18px; }
        .form-section-title {
            background: #eef2f4;
            border-radius: 8px;
            color: #111827;
            font-weight: 700;
            margin-top: 4px;
            padding: 12px 14px;
        }
        .status-pill {
            border-radius: 8px;
            color: #fff;
            display: inline-flex;
            font-size: .76rem;
            font-weight: 700;
            line-height: 1;
            padding: .42rem .55rem;
        }
        .tag-picker {
            border: 1px solid #dbe5e8;
            border-radius: 10px;
            min-height: 44px;
            padding: 6px;
            position: relative;
        }
        .tag-picker:focus-within {
            border-color: #86b7fe;
            box-shadow: 0 0 0 .25rem rgba(13,110,253,.25);
        }
        .tag-picker-pills { display: flex; flex-wrap: wrap; gap: 6px; }
        .tag-picker-pill {
            align-items: center;
            background: #ccfbf1;
            border-radius: 999px;
            color: #115e59;
            display: inline-flex;
            font-size: .85rem;
            gap: 5px;
            padding: 5px 9px;
        }
        .tag-picker-pill button {
            align-items: center;
            background: transparent;
            border: 0;
            color: inherit;
            display: inline-flex;
            height: 18px;
            justify-content: center;
            padding: 0;
            width: 18px;
        }
        .tag-picker-input {
            border: 0;
            flex: 1 1 180px;
            min-width: 180px;
            outline: 0;
            padding: 5px;
        }
        .tag-picker-menu {
            background: #fff;
            border: 1px solid #dbe5e8;
            border-radius: 10px;
            box-shadow: 0 .75rem 1.5rem rgba(15, 23, 42, .16);
            display: none;
            left: 0;
            max-height: 190px;
            overflow: auto;
            position: absolute;
            right: 0;
            top: calc(100% + 4px);
            z-index: 20;
        }
        .tag-picker-menu.show { display: block; }
        .tag-picker-option { cursor: pointer; padding: 9px 12px; }
        .tag-picker-option:hover { background: #f1f5f9; }
        .tag-picker-option small { color: var(--crm-muted); display: block; margin-top: 2px; }
        .html-editor-toolbar {
            background: #f8fafc;
            border: 1px solid #dbe5e8;
            border-bottom: 0;
            border-radius: 12px 12px 0 0;
            padding: 8px;
        }
        .html-editor {
            background: #fff;
            border: 1px solid #dbe5e8;
            border-radius: 0 0 12px 12px;
            min-height: 320px;
            padding: 18px;
        }
        .html-editor img {
            cursor: pointer;
            height: auto;
            max-width: 100%;
        }
        .html-editor:focus {
            box-shadow: 0 0 0 .2rem rgba(15, 118, 110, .16);
            outline: 0;
        }
        .app-loading {
            align-items: center;
            background: rgba(8, 20, 28, .62);
            backdrop-filter: blur(4px);
            display: none;
            inset: 0;
            justify-content: center;
            position: fixed;
            z-index: 2000;
        }
        .app-loading.show { display: flex; }
        .loading-card {
            align-items: center;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 1.5rem 4rem rgba(15, 23, 42, .25);
            display: flex;
            gap: 14px;
            padding: 22px 26px;
        }
        .inline-editable {
            border-radius: 6px;
            cursor: text;
            display: inline-block;
            min-width: 2ch;
            padding: 1px 4px;
            transition: background-color .15s ease, box-shadow .15s ease;
        }
        .inline-editable:hover { background: #eef6f5; box-shadow: inset 0 0 0 1px #b6ddd8; }
        .inline-editable.is-saving { color: var(--crm-muted); }
        .inline-edit-control { min-width: min(100%, 260px); }
        textarea.inline-edit-control { min-height: 96px; }
    </style>
</head>
<body>
    <div class="app-loading" id="appLoading">
        <div class="loading-card">
            <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
            <div>
                <div class="fw-semibold">Procesando...</div>
                <div class="small text-secondary">Un momento por favor</div>
            </div>
        </div>
    </div>

    <div class="min-vh-100">
        <aside class="app-sidebar d-none d-lg-block position-fixed top-0 bottom-0 start-0 bg-white border-end">
            <div class="p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-mark">N</div>
                    <div>
                        <div class="fs-5 fw-bold text-white">CRM Netcamara</div>
                        <div class="small text-white-50">Ventas y mailing</div>
                    </div>
                </div>
            </div>
            @php
                $commercialOpen = request()->routeIs('quotes.*')
                    || request()->routeIs('task-calendar.*')
                    || request()->routeIs('products.*')
                    || request()->routeIs('acquisition-channels.*');
                $mailingOpen = request()->routeIs('email-campaigns.*')
                    || request()->routeIs('individual-emails.*')
                    || request()->routeIs('email-templates.*')
                    || request()->routeIs('email-template-categories.*');
                $settingsOpen = request()->routeIs('users.signature*')
                    || (request()->routeIs('users.*') && ! request()->routeIs('users.signature*'))
                    || request()->routeIs('contact-statuses.*')
                    || request()->routeIs('contact-categories.*')
                    || request()->routeIs('contact-tags.*')
                    || request()->routeIs('contact-tag-categories.*')
                    || request()->routeIs('task-templates.*');
            @endphp
            <nav class="nav nav-pills flex-column gap-1 p-3">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : 'text-dark' }}" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
                <a class="nav-link {{ request()->routeIs('contacts.*') ? 'active' : 'text-dark' }}" href="{{ route('contacts.index') }}"><i class="bi bi-person-lines-fill me-2"></i>Contactos</a>

                <button class="nav-link sidebar-group-toggle {{ $commercialOpen ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarCommercial" aria-expanded="{{ $commercialOpen ? 'true' : 'false' }}" aria-controls="sidebarCommercial">
                    <span><i class="bi bi-briefcase me-2"></i>Comercial</span>
                    <i class="bi bi-chevron-down sidebar-chevron"></i>
                </button>
                <div class="collapse {{ $commercialOpen ? 'show' : '' }}" id="sidebarCommercial">
                    <div class="sidebar-subnav nav nav-pills flex-column gap-1">
                        <a class="nav-link {{ request()->routeIs('task-calendar.*') ? 'active' : 'text-dark' }}" href="{{ route('task-calendar.index') }}"><i class="bi bi-calendar3 me-2"></i>Calendario tareas</a>
                        @if (auth()->user()?->isAdmin())
                            <a class="nav-link {{ request()->routeIs('products.*') ? 'active' : 'text-dark' }}" href="{{ route('products.index') }}"><i class="bi bi-box-seam me-2"></i>Productos</a>
                            <a class="nav-link {{ request()->routeIs('acquisition-channels.*') ? 'active' : 'text-dark' }}" href="{{ route('acquisition-channels.index') }}"><i class="bi bi-diagram-3 me-2"></i>Canales</a>
                        @endif
                    </div>
                </div>

                <button class="nav-link sidebar-group-toggle {{ $mailingOpen ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMailing" aria-expanded="{{ $mailingOpen ? 'true' : 'false' }}" aria-controls="sidebarMailing">
                    <span><i class="bi bi-send me-2"></i>Marketing</span>
                    <i class="bi bi-chevron-down sidebar-chevron"></i>
                </button>
                <div class="collapse {{ $mailingOpen ? 'show' : '' }}" id="sidebarMailing">
                    <div class="sidebar-subnav nav nav-pills flex-column gap-1">
                        <a class="nav-link {{ request()->routeIs('email-campaigns.*') ? 'active' : 'text-dark' }}" href="{{ route('email-campaigns.index') }}"><i class="bi bi-send me-2"></i>Mailing</a>
                        <a class="nav-link {{ request()->routeIs('individual-emails.*') ? 'active' : 'text-dark' }}" href="{{ route('individual-emails.index') }}"><i class="bi bi-envelope-check me-2"></i>Emails individuales</a>
                        @if (auth()->user()?->isAdmin())
                            <a class="nav-link {{ request()->routeIs('email-templates.*') ? 'active' : 'text-dark' }}" href="{{ route('email-templates.index') }}"><i class="bi bi-envelope-paper me-2"></i>Plantillas email</a>
                            <a class="nav-link {{ request()->routeIs('email-template-categories.*') ? 'active' : 'text-dark' }}" href="{{ route('email-template-categories.index') }}"><i class="bi bi-folder2-open me-2"></i>Cat. plantillas</a>
                        @endif
                    </div>
                </div>

                <button class="nav-link sidebar-group-toggle {{ $settingsOpen ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarSettings" aria-expanded="{{ $settingsOpen ? 'true' : 'false' }}" aria-controls="sidebarSettings">
                    <span><i class="bi bi-gear me-2"></i>Configuración</span>
                    <i class="bi bi-chevron-down sidebar-chevron"></i>
                </button>
                <div class="collapse {{ $settingsOpen ? 'show' : '' }}" id="sidebarSettings">
                    <div class="sidebar-subnav nav nav-pills flex-column gap-1">
                        <a class="nav-link {{ request()->routeIs('users.signature') ? 'active' : 'text-dark' }}" href="{{ route('users.signature') }}"><i class="bi bi-vector-pen me-2"></i>Mi firma</a>
                        @if (auth()->user()?->isAdmin())
                            <a class="nav-link {{ request()->routeIs('users.*') && ! request()->routeIs('users.signature*') ? 'active' : 'text-dark' }}" href="{{ route('users.index') }}"><i class="bi bi-people me-2"></i>Usuarios</a>
                            <a class="nav-link {{ request()->routeIs('contact-statuses.*') ? 'active' : 'text-dark' }}" href="{{ route('contact-statuses.index') }}"><i class="bi bi-kanban me-2"></i>Estados</a>
                            <a class="nav-link {{ request()->routeIs('contact-categories.*') ? 'active' : 'text-dark' }}" href="{{ route('contact-categories.index') }}"><i class="bi bi-bookmark me-2"></i>Categorias</a>
                            <a class="nav-link {{ request()->routeIs('contact-tags.*') ? 'active' : 'text-dark' }}" href="{{ route('contact-tags.index') }}"><i class="bi bi-tags me-2"></i>Etiquetas</a>
                            <a class="nav-link {{ request()->routeIs('contact-tag-categories.*') ? 'active' : 'text-dark' }}" href="{{ route('contact-tag-categories.index') }}"><i class="bi bi-collection me-2"></i>Cat. etiquetas</a>
                            <a class="nav-link {{ request()->routeIs('task-templates.*') ? 'active' : 'text-dark' }}" href="{{ route('task-templates.index') }}"><i class="bi bi-calendar-check me-2"></i>Plantillas tareas</a>
                        @endif
                    </div>
                </div>
            </nav>
            @if (auth()->user()?->isAdmin())
                @include('components.layouts._online-users', ['onlineUsers' => $onlineUsers ?? collect()])
            @endif
        </aside>

        <main class="app-main">
            <header class="sticky-top bg-white border-bottom px-3 px-lg-4 py-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <h1 class="h4 mb-0">{{ $heading ?? 'CRM Netcamara' }}</h1>
                        @isset($subheading)
                            <p class="small text-secondary mb-0">{{ $subheading }}</p>
                        @endisset
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        {{ $actions ?? '' }}
                        @auth
                            <div class="dropdown">
                                <button class="btn btn-light border dropdown-toggle" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}
                                </button>
                                <div class="dropdown-menu dropdown-menu-end">
                                    <div class="dropdown-item-text small text-secondary">{{ auth()->user()->email }}</div>
                                    <form method="POST" action="{{ route('logout') }}" data-skip-loading="true">
                                        @csrf
                                        <button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Salir</button>
                                    </form>
                                </div>
                            </div>
                        @endauth
                    </div>
                </div>
                <nav class="nav nav-pills gap-2 mt-3 d-lg-none flex-nowrap overflow-auto">
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : 'bg-light text-dark' }}" href="{{ route('dashboard') }}">Dashboard</a>
                    <a class="nav-link {{ request()->routeIs('contacts.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('contacts.index') }}">Contactos</a>
                    <a class="nav-link {{ request()->routeIs('users.signature') ? 'active' : 'bg-light text-dark' }}" href="{{ route('users.signature') }}">Mi firma</a>
                    @if (auth()->user()?->isAdmin())
                        <a class="nav-link {{ request()->routeIs('users.*') && ! request()->routeIs('users.signature*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('users.index') }}">Usuarios</a>
                        <a class="nav-link {{ request()->routeIs('contact-statuses.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('contact-statuses.index') }}">Estados</a>
                        <a class="nav-link {{ request()->routeIs('contact-categories.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('contact-categories.index') }}">Categorias</a>
                        <a class="nav-link {{ request()->routeIs('contact-tags.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('contact-tags.index') }}">Etiquetas</a>
                        <a class="nav-link {{ request()->routeIs('contact-tag-categories.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('contact-tag-categories.index') }}">Cat. etiquetas</a>
                        <a class="nav-link {{ request()->routeIs('task-templates.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('task-templates.index') }}">Plantillas tareas</a>
                        <a class="nav-link {{ request()->routeIs('email-templates.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('email-templates.index') }}">Plantillas email</a>
                        <a class="nav-link {{ request()->routeIs('email-template-categories.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('email-template-categories.index') }}">Cat. plantillas</a>
                        <a class="nav-link {{ request()->routeIs('acquisition-channels.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('acquisition-channels.index') }}">Canales</a>
                        <a class="nav-link {{ request()->routeIs('products.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('products.index') }}">Productos</a>
                    @endif
                    <a class="nav-link {{ request()->routeIs('task-calendar.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('task-calendar.index') }}">Calendario tareas</a>
                    <a class="nav-link {{ request()->routeIs('email-campaigns.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('email-campaigns.index') }}">Mailing</a>
                    <a class="nav-link {{ request()->routeIs('individual-emails.*') ? 'active' : 'bg-light text-dark' }}" href="{{ route('individual-emails.index') }}">Emails individuales</a>
                </nav>
            </header>

            <div class="container-fluid page-shell p-3 p-lg-4">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                {{ $slot }}
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.jQuery || !$.fn.DataTable) {
                return;
            }

            $('table.datatable').each(function () {
                const $table = $(this);
                if ($table.hasClass('dataTable')) {
                    return;
                }

                const ajaxUrl = $table.data('ajax-url');
                const columnsData = $table.data('dt-columns') || [];
                const searchable = $table.data('dt-searchable') !== false;
                const orderable = $table.data('dt-orderable') !== false;
                const customOrder = $table.data('dt-order');
                const stateKey = `crm-dt-state:${window.location.pathname}:${this.id || $('table.datatable').index(this)}`;

                const options = {
                    responsive: true,
                    autoWidth: false,
                    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Todo']],
                    pageLength: 25,
                    language: {
                        url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json',
                    },
                    dom: '<"d-flex justify-content-between mb-3"lf>t<"d-flex justify-content-between mt-3"ip>',
                    searching: searchable,
                };

                if (ajaxUrl) {
                    options.processing = true;
                    options.serverSide = true;
                    options.ajax = {
                        url: ajaxUrl,
                        type: 'GET',
                        data: function (data) {
                            let filterForm = null;
                            const filterFormSelector = $table.data('filter-form');

                            if (filterFormSelector) {
                                filterForm = document.querySelector(filterFormSelector);
                            }

                            if (!filterForm) {
                                const card = $table.closest('.card');
                                if (card) {
                                    const forms = card.querySelectorAll('form');
                                    if (forms.length === 1) {
                                        filterForm = forms[0];
                                    }
                                }
                            }

                            if (!filterForm) {
                                const forms = document.querySelectorAll('form');
                                if (forms.length === 1) {
                                    filterForm = forms[0];
                                }
                            }

                            if (filterForm) {
                                const formData = new FormData(filterForm);
                                for (const [rawName, value] of formData.entries()) {
                                    if (rawName.endsWith('[]')) {
                                        const name = rawName.slice(0, -2);
                                        if (!Array.isArray(data[name])) {
                                            data[name] = [];
                                        }
                                        data[name].push(value);
                                    } else {
                                        data[rawName] = value;
                                    }
                                }
                            }
                            return data;
                        },
                    };

                    if (columnsData.length) {
                        options.columns = columnsData.map((name) => ({
                            data: name,
                            orderable: orderable && !['checkbox', 'tags', 'notes', 'actions'].includes(name),
                            searchable: searchable && !['checkbox', 'tags', 'notes', 'actions'].includes(name),
                        }));
                    }
                    if (customOrder) {
                        options.order = customOrder;
                    } else if (orderable) {
                        options.order = [[1, 'desc']];
                    } else {
                        options.order = [];
                    }
                } else if (customOrder) {
                    options.order = customOrder;
                }

                // Opt-in (data-dt-state-save="true"): keep the current page and page length across reloads
                // (e.g. after an action that redirects back), so the user doesn't get bounced to page 1.
                if ($table.data('dt-state-save') === true) {
                    options.stateSave = true;
                    options.stateDuration = 0;
                    options.stateSaveCallback = function (settings, data) {
                        try {
                            sessionStorage.setItem(stateKey, JSON.stringify({ time: data.time, start: data.start, length: data.length }));
                        } catch (e) {}
                    };
                    options.stateLoadCallback = function () {
                        try {
                            return JSON.parse(sessionStorage.getItem(stateKey));
                        } catch (e) {
                            return null;
                        }
                    };
                }

                const dt = $table.DataTable(options);

                if (options.stateSave) {
                    // If the saved page no longer exists (fewer results now), jump to the last available page.
                    $table.on('xhr.dt', function (event, settings, json) {
                        const info = dt.page.info();
                        if (json && json.recordsFiltered > 0 && info.length > 0 && info.start >= json.recordsFiltered) {
                            setTimeout(() => dt.page(Math.ceil(json.recordsFiltered / info.length) - 1).draw('page'), 0);
                        }
                    });
                }
                this.dispatchEvent(new CustomEvent('crm:datatable:ready', { detail: { table: dt } }));
            });
        });
    </script>
    <script>
        const loadingOverlay = document.getElementById('appLoading');

        function showLoading() {
            loadingOverlay?.classList.add('show');
        }

        function setSubmittingState(form) {
            form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
                button.disabled = true;
                if (!button.dataset.originalHtml) {
                    button.dataset.originalHtml = button.innerHTML;
                }
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Procesando';
            });
        }

        document.querySelectorAll('form').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.classList.contains('js-delete-form')) {
                    event.preventDefault();

                    Swal.fire({
                        title: 'Eliminar registro',
                        text: form.dataset.confirmText || 'Esta accion no se puede deshacer.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Si, eliminar',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#dc3545',
                        reverseButtons: true,
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.classList.remove('js-delete-form');
                            showLoading();
                            setSubmittingState(form);
                            form.submit();
                        }
                    });

                    return;
                }

                if (form.dataset.skipLoading === 'true') {
                    return;
                }

                showLoading();
                setSubmittingState(form);
            });
        });

        function saveEditorRange(editor) {
            const selection = window.getSelection();
            if (selection?.rangeCount && editor.contains(selection.getRangeAt(0).commonAncestorContainer)) {
                editor._savedRange = selection.getRangeAt(0).cloneRange();
            }
        }

        function syncEditorTextarea(editor) {
            const textarea = document.getElementById(editor.dataset.target);
            if (textarea) textarea.value = editor.innerHTML;
        }

        function pickEmailImage(editor) {
            saveEditorRange(editor);
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/png,image/jpeg,image/gif,image/webp';
            input.multiple = true;
            input.addEventListener('change', () => {
                [...input.files].forEach((file) => uploadEmailImage(editor, file));
            });
            input.click();
        }

        async function uploadEmailImage(editor, file) {
            const body = new FormData();
            body.append('image', file);

            // Placeholder shown while the upload runs, swapped for the real image afterwards.
            const placeholder = document.createElement('span');
            placeholder.className = 'text-secondary small';
            placeholder.textContent = ' [Subiendo imagen...] ';
            insertNodeInEditor(editor, placeholder);

            try {
                const response = await fetch(@json(route('email-images.store')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body,
                });
                const data = await response.json().catch(() => ({}));

                if (!response.ok || !data.url) {
                    throw new Error(data.errors?.image?.[0] || data.message || 'No se pudo subir la imagen.');
                }

                const img = new Image();
                img.onload = () => {
                    // Emails are ~600px wide; anything bigger gets capped so it doesn't overflow.
                    const width = Math.min(img.naturalWidth || 600, 600);
                    const tag = document.createElement('img');
                    tag.src = data.url;
                    tag.alt = '';
                    tag.width = width;
                    tag.style.cssText = `width:${width}px;max-width:100%;height:auto;display:block;border:0;`;
                    placeholder.replaceWith(tag);
                    syncEditorTextarea(editor);
                };
                img.onerror = () => {
                    placeholder.remove();
                    syncEditorTextarea(editor);
                };
                img.src = data.url;
            } catch (error) {
                placeholder.remove();
                syncEditorTextarea(editor);
                Swal.fire({icon: 'error', title: 'Imagen', text: error.message});
            }
        }

        function insertNodeInEditor(editor, node) {
            let range = editor._savedRange;
            if (!range || !editor.contains(range.commonAncestorContainer)) {
                range = document.createRange();
                range.selectNodeContents(editor);
                range.collapse(false);
            }
            range.deleteContents();
            range.insertNode(node);
            range.setStartAfter(node);
            range.collapse(true);
            editor._savedRange = range.cloneRange();
            syncEditorTextarea(editor);
        }

        function resizeEmailImage(editor, img) {
            const current = parseInt(img.getAttribute('width') || img.style.width || img.naturalWidth, 10) || 600;
            Swal.fire({
                title: 'Ancho de la imagen',
                input: 'number',
                inputValue: current,
                inputLabel: 'En pixeles (el cuerpo del email mide ~600px)',
                inputAttributes: {min: 20, max: 1200, step: 10},
                showCancelButton: true,
                showDenyButton: true,
                confirmButtonText: 'Aplicar',
                denyButtonText: 'Quitar imagen',
                cancelButtonText: 'Cancelar',
            }).then((result) => {
                if (result.isDenied) {
                    img.remove();
                } else if (result.isConfirmed) {
                    const width = Math.max(20, Math.min(1200, parseInt(result.value, 10) || current));
                    img.setAttribute('width', width);
                    img.style.width = `${width}px`;
                    img.style.maxWidth = '100%';
                    img.style.height = 'auto';
                }
                syncEditorTextarea(editor);
            });
        }

        function initHtmlEditor(editor) {
            if (editor.dataset.htmlEditorBound === '1') return;
            editor.dataset.htmlEditorBound = '1';

            const textarea = document.getElementById(editor.dataset.target);
            const form = editor.closest('form');

            if (textarea && textarea.value.trim()) {
                editor.innerHTML = textarea.value;
            }

            editor.closest('.js-html-editor-wrap')?.querySelectorAll('[data-command]').forEach((button) => {
                button.addEventListener('click', () => {
                    editor.focus();
                    const command = button.dataset.command;

                    if (command === 'insertImage') {
                        pickEmailImage(editor);
                        return;
                    }

                    if (command === 'createLink') {
                        const url = prompt('URL del enlace');
                        if (url) {
                            document.execCommand(command, false, url);
                        }
                    } else {
                        document.execCommand(command, false, null);
                    }

                    if (textarea) {
                        textarea.value = editor.innerHTML;
                    }
                });
            });

            editor.addEventListener('input', () => {
                if (textarea) {
                    textarea.value = editor.innerHTML;
                }
            });

            // Remember where the caret was, so an image picked through the file dialog (which
            // steals focus) still lands where the user was writing instead of at the end.
            ['keyup', 'mouseup', 'input'].forEach((type) => editor.addEventListener(type, () => saveEditorRange(editor)));

            editor.addEventListener('paste', (event) => {
                const files = [...(event.clipboardData?.files || [])].filter((file) => file.type.startsWith('image/'));
                if (!files.length) return;
                event.preventDefault();
                saveEditorRange(editor);
                files.forEach((file) => uploadEmailImage(editor, file));
            });

            editor.addEventListener('dragover', (event) => {
                if ([...(event.dataTransfer?.items || [])].some((item) => item.type.startsWith('image/'))) {
                    event.preventDefault();
                }
            });

            editor.addEventListener('drop', (event) => {
                const files = [...(event.dataTransfer?.files || [])].filter((file) => file.type.startsWith('image/'));
                if (!files.length) return;
                event.preventDefault();
                const range = document.caretRangeFromPoint?.(event.clientX, event.clientY);
                if (range) editor._savedRange = range;
                files.forEach((file) => uploadEmailImage(editor, file));
            });

            // Double click on an image to change its width (email clients ignore CSS resizing
            // handles, so the size has to be baked into the tag).
            editor.addEventListener('dblclick', (event) => {
                const img = event.target.closest('img');
                if (!img || !editor.contains(img)) return;
                resizeEmailImage(editor, img);
            });

            form?.addEventListener('submit', () => {
                if (textarea) {
                    textarea.value = editor.innerHTML;
                }
            });
        }

        document.querySelectorAll('.js-html-editor').forEach(initHtmlEditor);
        window.crmInitHtmlEditors = (root) => (root || document).querySelectorAll('.js-html-editor').forEach(initHtmlEditor);

        // Any modal whose form is for CREATING something (or a bulk action) gets wiped clean
        // once it's closed, so reopening it later is always a blank slate instead of showing
        // whatever was left half-typed from the last time it was cancelled. Forms that show an
        // existing record (edit forms - detected via the method-spoofed PUT/PATCH input Laravel's
        // @@method directive renders) are left completely untouched, since clearing those would
        // blank out real data on screen instead of just discarding a draft.
        document.addEventListener('hidden.bs.modal', (event) => {
            const modalEl = event.target;
            if (!(modalEl instanceof HTMLElement)) return;

            modalEl.querySelectorAll('form').forEach((form) => {
                const method = (form.querySelector('input[name="_method"]')?.value || '').toUpperCase();
                if (method === 'PUT' || method === 'PATCH' || form.classList.contains('js-no-reset-on-close')) {
                    return;
                }

                form.reset();

                // form.reset() doesn't fire change/input events, so anything driven by those (the
                // rental-cuotas toggle on quote forms, template-fill selects, the attachments
                // label, etc.) needs a manual nudge to fall back in sync with the reset fields.
                form.querySelectorAll('input, select, textarea').forEach((field) => {
                    field.dispatchEvent(new Event('change', {bubbles: true}));
                });

                // form.reset() can't reach into a contenteditable rich-text editor, but it HAS
                // already reverted the editor's backing textarea to its original parse-time
                // content (blank for most "create" forms, or an authored default greeting where
                // one is defined, e.g. new email campaigns) - mirror that back into the editor
                // instead of hardcoding it blank, so the two stay consistent.
                form.querySelectorAll('.js-html-editor').forEach((richEditor) => {
                    const target = document.getElementById(richEditor.dataset.target);
                    richEditor.innerHTML = target ? target.value : '';
                });

                // <input type="hidden"> is a DOM special case: writing to its .value ALSO
                // overwrites its defaultValue, so once JS has touched one, form.reset() can never
                // put it back - unlike every other field type (confirmed against a live DOM, not
                // assumed). This app's JS only ever writes to two hidden fields, so those two get
                // put back by hand instead of trusting reset() to have done it.
                const modeInput = form.querySelector('.js-email-body-mode');
                if (modeInput) {
                    modeInput.value = 'visual';
                    form.querySelector('.js-html-editor-wrap')?.classList.remove('d-none');
                    form.querySelector('.js-raw-html-wrap')?.classList.add('d-none');
                    form.querySelectorAll('.js-email-mode-btn').forEach((button) => {
                        const active = button.dataset.mode === 'visual';
                        button.classList.toggle('btn-primary', active);
                        button.classList.toggle('btn-outline-primary', !active);
                    });
                }

                const tagPickerHidden = form.querySelector('.js-tag-picker-hidden');
                if (tagPickerHidden) {
                    tagPickerHidden.value = '';
                    tagPickerHidden.dispatchEvent(new Event('change', {bubbles: true}));
                }
            });
        });

        document.querySelectorAll('.js-tag-picker').forEach((picker) => {
            const hidden = picker.querySelector('.js-tag-picker-hidden');
            const input = picker.querySelector('.js-tag-picker-input');
            const pills = picker.querySelector('.js-tag-picker-pills');
            const menu = picker.querySelector('.js-tag-picker-menu');
            const options = JSON.parse(picker.dataset.options || '[]');
            let selected = (hidden?.value || '').split(',').map((tag) => tag.trim()).filter(Boolean);

            function sync() {
                if (hidden) {
                    hidden.value = selected.join(', ');
                }
            }

            function renderPills() {
                pills.innerHTML = '';
                selected.forEach((tag) => {
                    const pill = document.createElement('span');
                    pill.className = 'tag-picker-pill';
                    pill.innerHTML = `<span>${tag}</span><button type="button" aria-label="Quitar ${tag}"><i class="bi bi-x"></i></button>`;
                    pill.querySelector('button').addEventListener('click', () => {
                        selected = selected.filter((item) => item.toLowerCase() !== tag.toLowerCase());
                        renderPills();
                        renderMenu();
                        sync();
                    });
                    pills.appendChild(pill);
                });
            }

            function addTag(tag) {
                const clean = tag.trim();
                if (!clean || selected.some((item) => item.toLowerCase() === clean.toLowerCase())) {
                    return;
                }

                selected.push(clean);
                input.value = '';
                renderPills();
                renderMenu();
                sync();
            }

            function renderMenu() {
                const search = input.value.trim().toLowerCase();
                menu.innerHTML = '';

                if (!search) {
                    menu.classList.remove('show');
                    return;
                }

                const matches = options
                    .filter((option) => option.name.toLowerCase().includes(search))
                    .filter((option) => !selected.some((tag) => tag.toLowerCase() === option.name.toLowerCase()))
                    .slice(0, 8);

                matches.forEach((option) => {
                    const item = document.createElement('div');
                    item.className = 'tag-picker-option';
                    item.innerHTML = `<div>${option.name}</div>${option.category ? `<small>${option.category}</small>` : ''}`;
                    item.addEventListener('mousedown', (event) => {
                        event.preventDefault();
                        addTag(option.name);
                    });
                    menu.appendChild(item);
                });

                if (!matches.some((option) => option.name.toLowerCase() === search)) {
                    const create = document.createElement('div');
                    create.className = 'tag-picker-option text-primary';
                    create.textContent = `Crear "${input.value.trim()}"`;
                    create.addEventListener('mousedown', (event) => {
                        event.preventDefault();
                        addTag(input.value);
                    });
                    menu.appendChild(create);
                }

                menu.classList.toggle('show', menu.children.length > 0);
            }

            input.addEventListener('input', renderMenu);
            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ',') {
                    event.preventDefault();
                    addTag(input.value);
                }
            });
            input.addEventListener('blur', () => setTimeout(() => menu.classList.remove('show'), 150));
            // Re-derive the pills whenever something outside this widget changes the hidden
            // field's value directly (e.g. the modal-close form.reset() below) instead of going
            // through addTag()/removeTag() - otherwise the pills would keep showing stale tags.
            hidden?.addEventListener('change', () => {
                selected = (hidden.value || '').split(',').map((tag) => tag.trim()).filter(Boolean);
                renderPills();
                renderMenu();
            });
            picker.closest('form')?.addEventListener('submit', () => {
                if (input.value.trim()) {
                    addTag(input.value);
                }
                sync();
            });

            renderPills();
            sync();
        });

        function initInlineEdit(editable) {
            if (editable.dataset.inlineEditBound === '1') return;
            editable.dataset.inlineEditBound = '1';

            let activeControl = null;

            function labelFor(value) {
                return String(value || '').trim() || editable.dataset.empty || '<<Sin valor>>';
            }

            function formForEditable() {
                return editable.dataset.formSelector
                    ? document.querySelector(editable.dataset.formSelector)
                    : document.querySelector(`[data-contact-update-form="${CSS.escape(editable.dataset.contactId || '')}"]`);
            }

            function updateFormField(form, field, value) {
                const target = form.querySelector(`[name="${CSS.escape(field)}"]`);
                if (!target) return false;

                if (target.type === 'checkbox') {
                    target.checked = ['1', 'true', 'si', 'sí', 'on'].includes(value.trim().toLowerCase());
                } else {
                    target.value = value;
                }

                return true;
            }

            function formatDateForLabel(value) {
                const match = /^([0-9]{4})-([0-9]{2})-([0-9]{2})$/.exec(value);
                return match ? `${match[3]}/${match[2]}/${match[1]}` : value;
            }

            function parseDateForInput(value) {
                if (/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test(value)) {
                    return value;
                }
                const match = /^([0-9]{2})\/([0-9]{2})\/([0-9]{4})$/.exec(value);
                return match ? `${match[3]}-${match[2]}-${match[1]}` : value;
            }

            async function save(value) {
                const form = formForEditable();
                const field = editable.dataset.field;
                const target = form?.querySelector(`[name="${CSS.escape(field || '')}"]`);
                const previousValue = target?.type === 'checkbox' ? target.checked : target?.value;

                if (!form || !field || !updateFormField(form, field, value)) {
                    throw new Error('No se encontro el formulario de edicion.');
                }

                const data = new FormData(form);
                editable.classList.add('is-saving');

                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: data,
                });

                if (!response.ok) {
                    if (target) {
                        if (target.type === 'checkbox') {
                            target.checked = Boolean(previousValue);
                        } else {
                            target.value = previousValue || '';
                        }
                    }

                    let message = 'No se pudo guardar el cambio.';
                    try {
                        const payload = await response.json();
                        message = payload.message || Object.values(payload.errors || {})[0]?.[0] || message;
                    } catch (error) {
                        // Keep the generic message when the server sends HTML.
                    }
                    throw new Error(message);
                }
            }

            editable.addEventListener('dblclick', () => {
                if (activeControl) return;

                const original = editable.dataset.value || '';
                const originalNodes = Array.from(editable.childNodes).map((node) => node.cloneNode(true));
                const type = editable.dataset.type || 'text';
                const multiline = type === 'textarea';
                const select = type === 'select';
                const form = formForEditable();
                const sourceField = form?.querySelector(`[name="${CSS.escape(editable.dataset.field || '')}"]`);
                activeControl = document.createElement(select ? 'select' : (multiline ? 'textarea' : 'input'));
                activeControl.className = 'form-control form-control-sm inline-edit-control';

                if (!select && !multiline) {
                    activeControl.type = type;
                }

                if (select && sourceField) {
                    activeControl.innerHTML = sourceField.innerHTML;
                }

                activeControl.value = type === 'date' ? parseDateForInput(original) : original;

                editable.replaceChildren(activeControl);
                activeControl.focus();
                if (typeof activeControl.select === 'function') {
                    activeControl.select();
                }

                let closed = false;
                const restoreOriginal = () => {
                    editable.replaceChildren(...originalNodes.map((node) => node.cloneNode(true)));
                };

                const finish = async (shouldSave) => {
                    if (closed) return;
                    closed = true;

                    const next = activeControl.value;
                    activeControl.disabled = true;

                    if (!shouldSave || next === original) {
                        restoreOriginal();
                        activeControl = null;
                        return;
                    }

                    try {
                        await save(next);
                        editable.dataset.value = next;
                        editable.textContent = select
                            ? (String(next).trim() ? labelFor(activeControl.selectedOptions[0]?.textContent || '') : labelFor(''))
                            : (type === 'date' ? formatDateForLabel(next) : labelFor(next));
                    } catch (error) {
                        restoreOriginal();
                        alert(error.message);
                    } finally {
                        editable.classList.remove('is-saving');
                        activeControl = null;
                    }
                };

                activeControl.addEventListener('blur', () => finish(true));
                activeControl.addEventListener('change', () => {
                    if (select) {
                        finish(true);
                    }
                });
                activeControl.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        finish(false);
                    }
                    if (event.key === 'Enter' && !multiline) {
                        event.preventDefault();
                        finish(true);
                    }
                    if (event.key === 'Enter' && multiline && (event.ctrlKey || event.metaKey)) {
                        event.preventDefault();
                        finish(true);
                    }
                });
            });
        }

        document.querySelectorAll('.js-inline-edit').forEach(initInlineEdit);
        window.crmInitInlineEditors = (root) => (root || document).querySelectorAll('.js-inline-edit').forEach(initInlineEdit);
    </script>
    @auth
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const refreshUrl = @json(route('online-users.index'));
                const offlineUrl = @json(route('online-users.offline'));

                async function refreshOnlineUsers() {
                    const onlinePanel = document.getElementById('sidebarOnlineUsers');
                    if (!onlinePanel) return;

                    try {
                        const response = await fetch(refreshUrl, {
                            headers: {
                                'Accept': 'text/html',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });

                        if (!response.ok) return;

                        const html = await response.text();
                        onlinePanel.outerHTML = html;
                    } catch (error) {
                        // Presence is informational; keep the current list if refresh fails.
                    }
                }

                function markOffline() {
                    if (!csrfToken) return;

                    const data = new FormData();
                    data.append('_token', csrfToken);

                    if (navigator.sendBeacon) {
                        navigator.sendBeacon(offlineUrl, data);
                        return;
                    }

                    fetch(offlineUrl, {
                        method: 'POST',
                        body: data,
                        keepalive: true,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    }).catch(() => {});
                }

                if (document.getElementById('sidebarOnlineUsers')) {
                    setInterval(refreshOnlineUsers, 30000);
                    document.addEventListener('visibilitychange', () => {
                        if (!document.hidden) refreshOnlineUsers();
                    });
                }

                window.addEventListener('pagehide', markOffline);
            });
        </script>
    @endauth

    {{-- Shared, single-instance "ficha" modals: available on every page so any link/button with
    class js-open-contact-modal opens the prospect's ficha in place instead of navigating away.
    Content is fetched on demand for whichever contact was clicked. --}}
    <div class="modal fade" id="prospectSheetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-body p-4 js-modal-body"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="prospectTimelineModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-body p-4 js-modal-body"></div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="contactTaskModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title text-uppercase letter-spaced">Nueva tarea</h5>
                        <div class="small text-secondary js-modal-contact-name"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body js-modal-body"></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="contactEmailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title text-uppercase letter-spaced">Enviar email</h5>
                        <div class="small text-secondary js-modal-contact-name"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body js-modal-body"></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="crmContactEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Editar contacto</h5>
                        <div class="small text-secondary js-modal-contact-name"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body js-modal-body"></div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalShells = {
                sheet: document.getElementById('prospectSheetModal'),
                timeline: document.getElementById('prospectTimelineModal'),
                task: document.getElementById('contactTaskModal'),
                email: document.getElementById('contactEmailModal'),
                edit: document.getElementById('crmContactEditModal'),
            };

            let modalRequestToken = 0;

            function initSheetTagEditor(root) {
                const cell = (root || document).querySelector('.js-sheet-tag-cell');
                if (!cell || cell.dataset.tagEditorBound === '1') return;
                cell.dataset.tagEditorBound = '1';

                const contactId = cell.dataset.contactId;
                if (!contactId) return;

                let allTags = [];
                try { allTags = JSON.parse(cell.dataset.tagCatalog || '[]'); } catch (e) { allTags = []; }

                const emptyLabel = cell.dataset.empty || '-';
                const titleEl = cell.previousElementSibling?.classList?.contains('sheet-section-title') ? cell.previousElementSibling : null;
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

                function currentTagsFromData() {
                    try { return JSON.parse(cell.dataset.tags || '[]'); } catch (e) { return []; }
                }

                function renderReadOnly(tagNames) {
                    cell.dataset.tags = JSON.stringify(tagNames);
                    cell.style.position = '';
                    cell.innerHTML = '';
                    if (tagNames.length === 0) {
                        cell.innerHTML = `<span class="text-secondary">${emptyLabel}</span>`;
                    } else {
                        tagNames.forEach((name) => {
                            const span = document.createElement('span');
                            span.className = 'status-pill me-1 mb-1';
                            span.textContent = name;
                            const tagDef = allTags.find((t) => String(t.name).toLowerCase() === String(name).toLowerCase());
                            if (tagDef?.color) {
                                span.style.background = tagDef.color;
                                span.style.color = '#fff';
                            }
                            cell.appendChild(span);
                        });
                    }
                    if (titleEl) titleEl.textContent = `Etiquetas (${tagNames.length})`;
                }

                cell.style.cursor = 'text';

                cell.addEventListener('click', () => {
                    if (cell.querySelector('.tag-editor')) return;

                    let currentTags = currentTagsFromData();

                    const editor = document.createElement('div');
                    editor.className = 'tag-editor d-flex flex-wrap gap-2';

                    const pillsContainer = document.createElement('div');
                    pillsContainer.className = 'd-flex flex-wrap gap-2';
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

                    cell.innerHTML = '';
                    cell.style.position = 'relative';
                    cell.appendChild(editor);
                    cell.appendChild(suggestionBox);

                    function renderPills() {
                        pillsContainer.innerHTML = '';
                        if (currentTags.length === 0) {
                            const span = document.createElement('span');
                            span.className = 'text-secondary';
                            span.textContent = emptyLabel;
                            pillsContainer.appendChild(span);
                            return;
                        }
                        currentTags.forEach((name) => {
                            const pill = document.createElement('span');
                            pill.className = 'status-pill mb-1 me-1 d-inline-flex align-items-center';
                            pill.style.gap = '6px';
                            pill.textContent = name;
                            const tagDef = allTags.find((t) => String(t.name).toLowerCase() === String(name).toLowerCase());
                            if (tagDef?.color) {
                                pill.style.background = tagDef.color;
                                pill.style.color = '#fff';
                            }

                            const remove = document.createElement('button');
                            remove.type = 'button';
                            remove.className = 'btn btn-sm btn-link p-0 ms-2 text-white';
                            remove.innerHTML = '&times;';
                            remove.addEventListener('click', async () => {
                                currentTags = currentTags.filter((t) => t !== name);
                                renderPills();
                                await syncTags();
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
                        items[idx]?.scrollIntoView({ block: 'nearest' });
                    }

                    function showSuggestions(filter) {
                        suggestionBox.innerHTML = '';
                        const lower = (filter || '').toLowerCase();
                        const items = allTags.map((t) => t.name).filter((n) => n.toLowerCase().includes(lower) && !currentTags.includes(n));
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
                                    Accept: 'application/json',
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
                                } catch (e) { /* keep generic message */ }
                                throw new Error(msg);
                            }

                            const data = await resp.json();
                            if (data?.tags) {
                                data.tags.forEach((t) => {
                                    if (!allTags.find((a) => String(a.name).toLowerCase() === String(t.name).toLowerCase())) {
                                        allTags.push(t);
                                    }
                                });
                                currentTags = data.tags.map((t) => t.name);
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

                    renderPills();

                    input.addEventListener('input', (e) => {
                        const v = e.target.value.trim();
                        if (v.length === 0) {
                            suggestionBox.classList.add('d-none');
                            return;
                        }
                        if (suggestTimer) clearTimeout(suggestTimer);
                        suggestTimer = setTimeout(() => showSuggestions(v), 200);
                        const rect = input.getBoundingClientRect();
                        const parentRect = cell.getBoundingClientRect();
                        suggestionBox.style.left = (rect.left - parentRect.left) + 'px';
                        suggestionBox.style.top = (rect.bottom - parentRect.top + 6) + 'px';
                    });

                    input.addEventListener('keydown', async (ev) => {
                        if (ev.key === 'ArrowDown') {
                            ev.preventDefault();
                            const count = suggestionBox.children.length;
                            if (count === 0) return;
                            highlightSuggestion(selectedSuggestion < count - 1 ? selectedSuggestion + 1 : 0);
                            return;
                        }
                        if (ev.key === 'ArrowUp') {
                            ev.preventDefault();
                            const count = suggestionBox.children.length;
                            if (count === 0) return;
                            highlightSuggestion(selectedSuggestion > 0 ? selectedSuggestion - 1 : count - 1);
                            return;
                        }
                        if (ev.key === 'Enter') {
                            ev.preventDefault();
                            const v = input.value.trim();
                            if (!suggestionBox.classList.contains('d-none') && selectedSuggestion >= 0) {
                                suggestionBox.children[selectedSuggestion]?.click();
                                return;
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
                            renderReadOnly(currentTags);
                        }
                    });

                    const onDocClick = async (ev) => {
                        if (!cell.contains(ev.target)) {
                            let attempts = 0;
                            while (saving && attempts < 20) {
                                await new Promise((r) => setTimeout(r, 100));
                                attempts++;
                            }
                            renderReadOnly(currentTags);
                            document.removeEventListener('click', onDocClick);
                        }
                    };

                    document.addEventListener('click', onDocClick);
                    input.focus();
                });
            }

            async function openContactModal(type, contactId, contactName) {
                const modalEl = modalShells[type];
                if (!modalEl || !contactId) return;

                modalEl.dataset.contactId = contactId;

                const token = ++modalRequestToken;
                const nameEl = modalEl.querySelector('.js-modal-contact-name');
                if (nameEl) nameEl.textContent = contactName || '';

                const body = modalEl.querySelector('.js-modal-body');
                if (!body) return;
                body.innerHTML = '<div class="text-center text-secondary py-5"><div class="spinner-border" role="status"></div></div>';

                bootstrap.Modal.getOrCreateInstance(modalEl).show();

                try {
                    const url = `{{ route('contacts.modal', ['contact' => '__ID__', 'type' => '__TYPE__']) }}`
                        .replace('__ID__', encodeURIComponent(contactId))
                        .replace('__TYPE__', encodeURIComponent(type));
                    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (token !== modalRequestToken) return; // a newer request superseded this one

                    if (!response.ok) {
                        throw new Error('No se pudo cargar la informacion del prospecto.');
                    }

                    body.innerHTML = await response.text();

                    window.crmInitHtmlEditors?.(body);
                    window.crmInitInlineEditors?.(body);
                    window.crmInitQualityStars?.(body);
                    window.crmInitTemplateTaskForm?.(body);
                    window.crmInitIndividualEmailForm?.(body);
                    initSheetTagEditor(body);
                } catch (error) {
                    if (token !== modalRequestToken) return;
                    body.innerHTML = `<div class="alert alert-danger">${error.message}</div>`;
                }
            }

            window.crmOpenContactModal = openContactModal;

            document.addEventListener('click', (event) => {
                const trigger = event.target.closest('.js-open-contact-modal');
                if (!trigger) return;
                event.preventDefault();
                openContactModal(trigger.dataset.contactModal, trigger.dataset.contactId, trigger.dataset.contactName);
            });

            async function refreshSheetModal(modalEl) {
                const contactId = modalEl.dataset.contactId;
                if (!contactId) return;
                const nameEl = modalEl.querySelector('.js-modal-contact-name');
                await openContactModal('sheet', contactId, nameEl?.textContent || '');
            }

            // Every plain <form> rendered inside the ficha modal or the task/edit popups it opens
            // (prospect contacts, activities, attachments, quotes, deletes, tasks, contact edit)
            // is submitted via AJAX here, so no "Guardar" reachable from the ficha ever navigates
            // the page. The email form is deliberately NOT included here: it shares its submit
            // logic with the bulk email sender, so it needs its own dedicated fix.
            document.addEventListener('submit', async (event) => {
                const form = event.target;
                const modalEl = form.closest?.('#prospectSheetModal, #contactTaskModal, #crmContactEditModal');
                if (!modalEl || !(form instanceof HTMLFormElement)) return;
                event.preventDefault();

                if (form.classList.contains('js-delete-form')) {
                    const result = await Swal.fire({
                        title: 'Eliminar registro',
                        text: form.dataset.confirmText || 'Esta accion no se puede deshacer.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Eliminar',
                        cancelButtonText: 'Cancelar',
                    });
                    if (!result.isConfirmed) return;
                }

                const submitBtn = form.querySelector('button[type="submit"], .btn-primary, .btn-success');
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
                        throw new Error(firstError || payload.message || 'No se pudo guardar.');
                    }

                    if (modalEl.id === 'prospectSheetModal') {
                        await refreshSheetModal(modalEl);
                    } else {
                        bootstrap.Modal.getInstance(modalEl)?.hide();
                        const sheetEl = document.getElementById('prospectSheetModal');
                        if (sheetEl?.classList.contains('show')) {
                            await refreshSheetModal(sheetEl);
                        }
                    }
                } catch (error) {
                    alert(error.message);
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });

            // Quote delete inside the ficha uses a plain button (not a form) with a data-url.
            document.addEventListener('click', async (event) => {
                const btn = event.target.closest('.js-ajax-quote-delete');
                if (!btn) return;
                const modalEl = btn.closest('#prospectSheetModal');
                if (!modalEl) return;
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

                    await refreshSheetModal(modalEl);
                } catch (error) {
                    alert(error.message);
                    btn.disabled = false;
                }
            });
        });
    </script>
</body>
</html>
