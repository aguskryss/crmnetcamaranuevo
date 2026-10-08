<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SupportsDataTables;
use App\Jobs\SendBulkContactEmailJob;
use App\Models\AcquisitionChannel;
use App\Models\Contact;
use App\Models\ContactActivity;
use App\Models\ContactCategory;
use App\Models\ContactStatus;
use App\Models\ContactTag;
use App\Models\EmailCampaign;
use App\Models\EmailTemplate;
use App\Models\EmailUnsubscribe;
use App\Models\Product;
use App\Services\MailingRecipientResolver;
use App\Services\NotificationService;
use App\Services\ProspectImporter;
use App\Models\TaskTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    use SupportsDataTables;

    private const CONTACT_FILTER_ARRAY_KEYS = [
        'contact_category_id',
        'user_id',
        'contact_status_id',
        'acquisition_channel_id',
        'tag_id',
        'quality',
        'landing_page',
    ];

    private const CONTACT_FILTER_SCALAR_KEYS = [
        'sort',
        'search_field',
        'search',
        'date_from',
        'date_to',
    ];

    public function index(Request $request)
    {
        if ($request->boolean('clear_filters')) {
            $this->clearContactFilterState($request);

            return redirect()->route('contacts.index');
        }

        $this->applySavedContactFilters($request);
        $this->saveContactFilterState($request);

        if ($request->ajax() || $request->wantsJson() || $request->has('draw')) {
            $baseQuery = $this->scopedContactsQuery($request);
            $filteredQuery = $this->sortedContactsQuery($request)
                ->with([
                    'assignedUser',
                    'status',
                    'acquisitionChannel',
                    'contactTags',
                    'prospectContacts' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id'),
                ]);

            return $this->dataTableResponse($request, $baseQuery, $filteredQuery, $this->contactColumns());
        }

        return view('contacts.index', [
            'categories' => $this->activeCategories(),
            'countries' => Contact::COUNTRIES,
            'sort' => $request->input('sort', 'activity_desc'),
            'searchField' => $request->input('search_field', 'all'),
            'landingPages' => Contact::query()->whereNotNull('landing_page')->where('landing_page', '<>', '')->distinct()->orderBy('landing_page')->pluck('landing_page'),
            'qualityOptions' => Contact::query()->whereNotNull('quality')->distinct()->orderBy('quality')->pluck('quality'),
            'users' => $this->visibleUsers($request),
            'contactStatuses' => ContactStatus::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'acquisitionChannels' => AcquisitionChannel::where('is_active', true)->orderBy('name')->get(),
            'contactTags' => ContactTag::with('category')->where('is_active', true)->orderBy('name')->get(),
            'taskTemplates' => TaskTemplate::where('is_active', true)->orderBy('name')->get(),
            'emailTemplates' => EmailTemplate::with('category')->where('is_active', true)->orderBy('name')->get(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'quoteStatuses' => \App\Models\Quote::STATUSES,
            'newContact' => new Contact(['contact_category_id' => $this->defaultCategoryId(), 'is_subscribed' => true]),
            'contactsTotal' => $this->filteredContactsQuery($request)->count(),
        ]);
    }

    private function activeCategories()
    {
        return ContactCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
    }

    private function defaultCategoryId(): ?int
    {
        return ContactCategory::where('name', 'Cliente final')->value('id')
            ?? ContactCategory::orderBy('sort_order')->orderBy('name')->value('id');
    }

    private function scopedContactsQuery(Request $request): Builder
    {
        return Contact::query()
            ->when(! $request->user()?->isAdmin(), fn ($query) => $query->where('user_id', $request->user()?->id));
    }

    private function filteredContactsQuery(Request $request): Builder
    {
        $categoryFilters = $this->filterValues($request, 'contact_category_id');
        $userFilters = $this->filterValues($request, 'user_id');
        $statusFilters = $this->filterValues($request, 'contact_status_id');
        $channelFilters = $this->filterValues($request, 'acquisition_channel_id');
        $tagFilters = $this->filterValues($request, 'tag_id');
        $qualityFilters = $this->filterValues($request, 'quality');
        $landingFilters = $this->filterValues($request, 'landing_page');

        return $this->scopedContactsQuery($request)
            ->when($request->search, function ($query, $search) use ($request) {
                $field = $request->input('search_field', 'all');

                $this->applyContactSearch($query, (string) $search, (string) $field);
            })
            ->when($categoryFilters !== [], fn ($query) => $query->whereIn('contact_category_id', $categoryFilters))
            ->when($userFilters !== [], fn ($query) => $query->whereIn('user_id', $userFilters))
            ->when($statusFilters !== [], fn ($query) => $query->whereIn('contact_status_id', $statusFilters))
            ->when($channelFilters !== [], fn ($query) => $query->whereIn('acquisition_channel_id', $channelFilters))
            ->when($tagFilters !== [], function ($query) use ($tagFilters) {
                $includeUntagged = in_array('none', $tagFilters, true);
                $tagIds = array_values(array_filter($tagFilters, fn ($value) => $value !== 'none'));

                $query->where(function ($query) use ($includeUntagged, $tagIds) {
                    if ($tagIds !== []) {
                        $query->whereHas('contactTags', fn ($tags) => $tags->whereIn('contact_tags.id', $tagIds));
                    }

                    if ($includeUntagged) {
                        $query->orWhereDoesntHave('contactTags');
                    }
                });
            })
            ->when($qualityFilters !== [], fn ($query) => $query->whereIn('quality', $qualityFilters))
            ->when($landingFilters !== [], fn ($query) => $query->whereIn('landing_page', $landingFilters))
            ->when($request->date_from, fn ($query, $date) => $query->whereRaw('DATE(COALESCE(lead_entered_at, created_at)) >= ?', [$date]))
            ->when($request->date_to, fn ($query, $date) => $query->whereRaw('DATE(COALESCE(lead_entered_at, created_at)) <= ?', [$date]));
    }

    private function sortedContactsQuery(Request $request): Builder
    {
        $query = $this->filteredContactsQuery($request);

        $effectiveLeadDate = DB::raw('COALESCE(lead_entered_at, created_at)');
        $lastActivityDate = DB::raw('COALESCE((SELECT MAX(ca.created_at) FROM contact_activities ca WHERE ca.contact_id = contacts.id), lead_entered_at, created_at)');

        match ($request->input('sort', 'activity_desc')) {
            'activity_asc' => $query->orderBy($lastActivityDate)->orderBy('id'),
            'lead_asc' => $query->orderBy($effectiveLeadDate)->orderBy('id'),
            'lead_desc' => $query->orderByDesc($effectiveLeadDate)->latest(),
            'created_desc' => $query->latest(),
            'created_asc' => $query->oldest(),
            'name_asc' => $query->orderBy('name')->orderBy('last_name'),
            'name_desc' => $query->orderByDesc('name')->orderByDesc('last_name'),
            'quality_desc' => $query->orderByDesc('quality')->orderByDesc($effectiveLeadDate),
            'quality_asc' => $query->orderBy('quality')->orderByDesc($effectiveLeadDate),
            default => $query->orderByDesc($lastActivityDate)->latest(),
        };

        return $query;
    }

    private function contactColumns(): array
    {
        return [
            ['data' => 'checkbox', 'orderable' => false, 'formatter' => fn ($contact) => $this->contactCheckboxCell($contact)],
            ['data' => 'date', 'orderable' => false, 'formatter' => fn ($contact) => $this->contactDateCell($contact)],
            ['data' => 'contact', 'orderable' => false, 'formatter' => fn ($contact) => $this->contactInfoCell($contact)],
            ['data' => 'status', 'orderable' => false, 'formatter' => fn ($contact) => $this->contactStatusCell($contact)],
            ['data' => 'tags', 'orderable' => false, 'formatter' => fn ($contact) => $this->contactTagsCell($contact)],
            ['data' => 'notes', 'orderable' => false, 'formatter' => fn ($contact) => $this->contactNotesCell($contact)],
            ['data' => 'actions', 'orderable' => false, 'formatter' => fn ($contact) => $this->contactActionsCell($contact)],
        ];
    }

    private function contactCheckboxCell(Contact $contact): string
    {
        $allEmails = collect([$contact->email, $contact->email_2])
            ->merge($contact->prospectContacts->pluck('email'))
            ->filter()
            ->map(fn ($email) => trim($email))
            ->unique(fn ($email) => mb_strtolower($email))
            ->values()
            ->implode(',');

        return '<input class="form-check-input js-contact-checkbox" type="checkbox" value="'.$contact->id.'" data-emails="'.e($allEmails).'">';
    }

    private function contactDateCell(Contact $contact): string
    {
        $date = $contact->lead_entered_at ?: $contact->created_at;

        return '<div>'.($date?->format('d/m/Y') ?: '-').'</div>'
            .'<div>'.($date?->format('H:i') ?: '--:--').' hs.</div>'
            .'<div class="text-secondary mt-1">ID: '.e($contact->external_prospect_id ?: $contact->id).'</div>';
    }

    private function contactInfoCell(Contact $contact): string
    {
        $primaryPerson = $contact->prospectContacts->firstWhere('is_primary', true) ?: $contact->prospectContacts->first();
        $referenceName = $primaryPerson?->full_name ?: $contact->full_name ?: $contact->company;
        $referenceEmail = $primaryPerson?->email ?: $contact->email;
        $referencePhone = $primaryPerson?->phone ?: $contact->whatsapp ?: $contact->phone;
        $phone = preg_replace('/\D+/', '', (string) $referencePhone);
        $quality = max(0, min(3, (int) ($contact->quality ?? 0)));

        $html = '<button class="btn btn-link text-decoration-none text-body p-0 border-0 align-baseline js-open-contact-modal" type="button" data-contact-modal="sheet" data-contact-id="'.$contact->id.'" data-contact-name="'.e($referenceName ?: '-').'">'.e($referenceName ?: '-').'</button>';

        if ($phone) {
            $html .= ' <a class="text-success ms-1" href="https://wa.me/'.e($phone).'" target="_blank"><i class="bi bi-whatsapp"></i></a>';
        }

        $html .= '<div class="mt-1">'.e($referenceEmail ?: '-').'</div>';

        if ($referencePhone) {
            $html .= '<div>'.e($referencePhone).'</div>';
        }
        if ($contact->company) {
            $html .= '<div>Empresa: '.e($contact->company).'</div>';
        }
        if ($contact->country) {
            $html .= '<div>Pais: '.e($contact->country).'</div>';
        }
        if ($contact->vertical) {
            $html .= '<div>Vertical: '.e($contact->vertical).'</div>';
        }

        $html .= '<div>Calidad: <span class="js-row-quality" data-contact-id="'.$contact->id.'">';
        for ($i = 1; $i <= 3; $i++) {
            $html .= '<span class="'.($i <= $quality ? 'text-warning' : 'text-secondary opacity-50').'">&#9733;</span>';
        }
        $html .= '</span></div>';

        $html .= '<div class="text-secondary">Asignado a: '.e($contact->assignedUser?->name ?: '-').'</div>';

        return $html;
    }

    private function contactStatusCell(Contact $contact): string
    {
        if (! $contact->status) {
            return '<span class="text-secondary">-</span>';
        }

        $age = $contact->status_age !== null ? $contact->status_age.' días' : '0 días';

        return '<span class="status-pill" data-status-id="'.$contact->status->id.'" style="background: '.e($contact->status->color).'">'.e($contact->status->name).'</span>'
            .'<span class="badge rounded-pill text-bg-primary ms-1">'.e($age).'</span>';
    }

    private function contactTagsCell(Contact $contact): string
    {
        if ($contact->contactTags->isEmpty()) {
            return '<span class="text-secondary">-</span>';
        }

        return $contact->contactTags
            ->map(fn ($tag) => '<span class="status-pill mb-1 me-1" style="background: '.e($tag->color).'">'.e($tag->name).'</span>')
            ->implode('');
    }

    private function contactNotesCell(Contact $contact): string
    {
        $notes = $contact->notes ?: $contact->message;

        if (! $notes) {
            return '<span class="text-secondary">-</span>';
        }

        $preview = e(Str::limit($notes, 170));
        $createdBy = e($contact->assignedUser?->name ?: 'Sistema');
        $createdAt = $contact->created_at?->format('d/m/Y');

        return $preview.'<div class="text-secondary mt-2">Creada: '.$createdAt.' por '.$createdBy.'.</div>';
    }

    private function contactActionsCell(Contact $contact): string
    {
        $primaryPerson = $contact->prospectContacts->firstWhere('is_primary', true) ?: $contact->prospectContacts->first();
        $referenceName = e($primaryPerson?->full_name ?: $contact->full_name ?: $contact->company ?: '-');
        $referencePhone = $primaryPerson?->phone ?: $contact->whatsapp ?: $contact->phone;
        $phone = preg_replace('/\D+/', '', (string) $referencePhone);

        $html = '<div class="prospect-actions">';
        $html .= '<button class="prospect-action mail js-open-contact-modal" type="button" data-contact-modal="email" data-contact-id="'.$contact->id.'" data-contact-name="'.$referenceName.'" title="Enviar email"><i class="bi bi-envelope-fill"></i></button>';

        if ($phone) {
            $html .= '<a class="prospect-action whatsapp" href="https://wa.me/'.e($phone).'" target="_blank" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>';
        } else {
            $html .= '<span class="prospect-action disabled"><i class="bi bi-whatsapp"></i></span>';
        }

        $html .= '<button class="prospect-action task js-open-contact-modal" type="button" data-contact-modal="task" data-contact-id="'.$contact->id.'" data-contact-name="'.$referenceName.'" title="Crear tarea"><i class="bi bi-calendar-plus"></i></button>';
        $html .= '<button class="prospect-action view js-open-contact-modal" type="button" data-contact-modal="timeline" data-contact-id="'.$contact->id.'" data-contact-name="'.$referenceName.'" title="Ver linea de tiempo/historial"><i class="bi bi-arrow-clockwise"></i></button>';
        $html .= '</div>';

        return $html;
    }

    private function filterValues(Request $request, string $key): array
    {
        $value = $request->input($key, []);

        return collect(is_array($value) ? $value : [$value])
            ->map(fn ($item) => is_string($item) ? trim($item) : $item)
            ->reject(fn ($item) => $item === null || $item === '')
            ->unique(fn ($item) => (string) $item)
            ->values()
            ->all();
    }

    private function applySavedContactFilters(Request $request): void
    {
        if ($this->hasContactFilterInput($request)) {
            return;
        }

        $savedFilters = $request->user()?->contact_filter_state;

        if (! is_array($savedFilters) || $savedFilters === []) {
            return;
        }

        $request->merge($this->normalizeContactFilterState($savedFilters));
    }

    private function saveContactFilterState(Request $request): void
    {
        if (! $this->hasContactFilterInput($request) || ! Schema::hasColumn('users', 'contact_filter_state')) {
            return;
        }

        $request->user()?->forceFill([
            'contact_filter_state' => $this->currentContactFilterState($request),
        ])->save();
    }

    private function clearContactFilterState(Request $request): void
    {
        if (! Schema::hasColumn('users', 'contact_filter_state')) {
            return;
        }

        $request->user()?->forceFill(['contact_filter_state' => null])->save();
    }

    private function hasContactFilterInput(Request $request): bool
    {
        return $request->hasAny(array_merge(self::CONTACT_FILTER_ARRAY_KEYS, self::CONTACT_FILTER_SCALAR_KEYS));
    }

    private function currentContactFilterState(Request $request): array
    {
        $filters = [
            'sort' => $request->input('sort', 'activity_desc'),
            'search_field' => $request->input('search_field', 'all'),
            'search' => $request->input('search', ''),
            'date_from' => $request->input('date_from', ''),
            'date_to' => $request->input('date_to', ''),
        ];

        foreach (self::CONTACT_FILTER_ARRAY_KEYS as $key) {
            $filters[$key] = $this->filterValues($request, $key);
        }

        return $this->normalizeContactFilterState($filters);
    }

    private function normalizeContactFilterState(array $filters): array
    {
        $normalized = [];

        foreach (self::CONTACT_FILTER_ARRAY_KEYS as $key) {
            $value = $filters[$key] ?? [];
            $normalized[$key] = collect(is_array($value) ? $value : [$value])
                ->map(fn ($item) => is_string($item) ? trim($item) : $item)
                ->reject(fn ($item) => $item === null || $item === '')
                ->unique(fn ($item) => (string) $item)
                ->values()
                ->all();
        }

        foreach (self::CONTACT_FILTER_SCALAR_KEYS as $key) {
            $value = $filters[$key] ?? '';
            $normalized[$key] = is_string($value) ? trim($value) : $value;
        }

        $normalized['sort'] = $normalized['sort'] ?: 'activity_desc';
        $normalized['search_field'] = $normalized['search_field'] ?: 'all';

        return $normalized;
    }

    private function applyContactSearch(Builder $query, string $search, string $field): void
    {
        $terms = $this->searchTerms($search);

        if ($terms === []) {
            return;
        }

        $query->where(function (Builder $outer) use ($terms, $field) {
            foreach ($terms as $term) {
                $like = '%'.$this->escapeLike($term).'%';

                $outer->where(function (Builder $inner) use ($field, $like) {
                    $this->applyContactSearchTerm($inner, $field, $like);
                });
            }
        });
    }

    private function applyContactSearchTerm(Builder $query, string $field, string $like): void
    {
        match ($field) {
            'id' => $query
                ->where('id', 'like', $like)
                ->orWhere('external_prospect_id', 'like', $like),

            'name' => $query
                ->where('name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhereHas('prospectContacts', fn ($people) => $people
                    ->where('name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)),

            'company' => $query
                ->where('company', 'like', $like),

            'email' => $query
                ->where('email', 'like', $like)
                ->orWhere('email_2', 'like', $like)
                ->orWhereHas('prospectContacts', fn ($people) => $people->where('email', 'like', $like)),

            'phone' => $query
                ->where('phone', 'like', $like)
                ->orWhere('phone_2', 'like', $like)
                ->orWhere('whatsapp', 'like', $like)
                ->orWhereHas('prospectContacts', fn ($people) => $people->where('phone', 'like', $like)),

            'notes' => $query
                ->where('notes', 'like', $like)
                ->orWhere('message', 'like', $like),

            default => $query
                ->where('id', 'like', $like)
                ->orWhere('external_prospect_id', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhere('company', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('email_2', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('phone_2', 'like', $like)
                ->orWhere('whatsapp', 'like', $like)
                ->orWhere('country', 'like', $like)
                ->orWhere('notes', 'like', $like)
                ->orWhere('message', 'like', $like)
                ->orWhere('source', 'like', $like)
                ->orWhereHas('assignedUser', fn ($user) => $user
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like))
                ->orWhereHas('prospectContacts', fn ($people) => $people
                    ->where('name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)),
        };
    }

    private function searchTerms(string $search): array
    {
        return collect(preg_split('/\s+/', Str::squish($search)) ?: [])
            ->map(fn ($term) => trim($term))
            ->filter()
            ->values()
            ->all();
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    public function create()
    {
        return view('contacts.create', [
            'contact' => new Contact(['contact_category_id' => $this->defaultCategoryId(), 'is_subscribed' => true]),
            'categories' => $this->activeCategories(),
            'countries' => Contact::COUNTRIES,
            'users' => User::where('is_active', true)->orderBy('name')->get(),
            'contactStatuses' => ContactStatus::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'acquisitionChannels' => AcquisitionChannel::where('is_active', true)->orderBy('name')->get(),
            'contactTags' => ContactTag::with('category')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, NotificationService $notifications)
    {
        $data = $this->validatedData($request);
        $tagNames = $this->tagNamesFromRequest($data);
        unset($data['tags']);

        if (array_key_exists('contact_status_id', $data) && $data['contact_status_id']) {
            $data['contact_status_changed_at'] = now();
        }

        $contact = Contact::create($data);
        $this->syncTags($contact, $tagNames);
        $notifications->handleNewProspect($contact, $request->user());

        return redirect()->route('contacts.show', $contact)->with('success', 'Contacto creado.');
    }

    public function import(Request $request, ProspectImporter $importer)
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        $request->validate([
            'prospects_file' => ['required', 'file', 'mimes:xlsx', 'max:30720'],
            'format' => ['nullable', 'in:clienty,simple'],
            'tags' => ['nullable', 'string', 'max:2000'],
            'assigned_user_id' => ['nullable', 'exists:users,id'],
            'dry_run' => ['nullable', 'boolean'],
            'stream' => ['nullable', 'boolean'],
        ]);

        $format = $request->input('format', 'clienty');
        $tagNames = $format === 'simple' ? $this->tagNamesFromRequest($request->only('tags')) : [];
        $assignedUserId = $request->user()?->isAdmin() ? $request->input('assigned_user_id') : $request->user()?->id;

        $file = $request->file('prospects_file');
        $path = $file->storeAs('imports', Str::uuid().'.xlsx');
        $fullPath = Storage::path($path);

        $run = fn (?callable $tick = null) => $format === 'simple'
            ? $importer->importSimple($fullPath, $tagNames, $request->boolean('dry_run'), $tick, $assignedUserId ? (int) $assignedUserId : null)
            : $importer->import($fullPath, $request->boolean('dry_run'), $tick);

        if ($request->boolean('stream')) {
            return new StreamedResponse(function () use ($run, $path): void {
                $send = function (string $event, array $payload): void {
                    echo json_encode(['event' => $event] + $payload, JSON_UNESCAPED_UNICODE)."\n";
                    @ob_flush();
                    flush();
                };

                try {
                    $send('start', ['message' => 'Preparando importacion...']);
                    $stats = $run(function (array $stats) use ($send): void {
                        $send('progress', $stats);
                    });
                    $send('done', $stats);
                } catch (\Throwable $exception) {
                    $send('error', ['message' => $exception->getMessage()]);
                } finally {
                    Storage::delete($path);
                }
            }, 200, [
                'Content-Type' => 'application/x-ndjson',
                'Cache-Control' => 'no-cache',
                'X-Accel-Buffering' => 'no',
            ]);
        }

        try {
            $stats = $run();
        } finally {
            Storage::delete($path);
        }

        $prefix = $stats['dry_run'] ? 'Prueba realizada sin guardar.' : 'Importacion terminada.';
        $message = "{$prefix} Leidas: {$stats['total']}. Importadas: {$stats['imported']}. Nuevas: {$stats['created']}. Actualizadas: {$stats['updated']}. Saltadas: {$stats['skipped']}.";

        return redirect()->route('contacts.index')->with('success', $message);
    }

    public function bulk(Request $request, NotificationService $notifications)
    {
        // Temporary debug log to inspect incoming bulk request payload
        try {
            $debug = $request->only(['template_id', 'subject', 'body', 'visual_body', 'html_body', 'select_all']);
            $debug['selected_ids_count'] = is_array($request->input('selected_ids')) ? count($request->input('selected_ids')) : 0;
            Log::info('bulk.request.debug', $debug);
        } catch (\Throwable $e) {
            // ignore logging errors
        }
        $data = $request->validate([
            'action' => ['required', Rule::in(['status', 'user', 'channel', 'tags', 'task', 'note', 'email', 'delete', 'export'])],
            'select_all' => ['nullable', 'boolean'],
            'selected_ids' => ['required_without:select_all', 'array'],
            'selected_ids.*' => ['integer'],
            'contact_status_id' => ['nullable', 'exists:contact_statuses,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'acquisition_channel_id' => ['nullable', 'exists:acquisition_channels,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:contact_tags,id'],
            'tag_mode' => ['nullable', Rule::in(['add', 'replace', 'remove'])],
            'task_template_id' => ['nullable', 'exists:task_templates,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'template_id' => ['nullable', 'exists:email_templates,id'],
            'body' => ['nullable', 'string'],
            'visual_body' => ['nullable', 'string'],
            'html_body' => ['nullable', 'string'],
            'activity_at' => ['nullable', 'date'],
            'is_important' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('select_all')) {
            $contacts = $this->filteredContactsQuery($request)
                ->with(['assignedUser', 'status', 'acquisitionChannel', 'contactTags', 'prospectContacts' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id')])
                ->get();
        } else {
            $contacts = $this->selectedContacts($request, $data['selected_ids'])->get();
        }

        if ($contacts->isEmpty()) {
            return back()->with('error', 'No hay prospectos seleccionados validos.');
        }

        return match ($data['action']) {
            'status' => $this->bulkUpdate($contacts, ['contact_status_id' => $data['contact_status_id'] ?? null], 'Estado actualizado en '.$contacts->count().' prospectos.'),
            'user' => $this->bulkChangeUser($request, $contacts, $data['user_id'] ?? null, $notifications),
            'channel' => $this->bulkUpdate($contacts, ['acquisition_channel_id' => $data['acquisition_channel_id'] ?? null], 'Canal actualizado en '.$contacts->count().' prospectos.'),
            'tags' => $this->bulkTags($contacts, $data['tag_ids'] ?? [], $data['tag_mode'] ?? 'add'),
            'task' => $this->bulkTask($request, $contacts, $data, $notifications),
            'note' => $this->bulkNote($request, $contacts, $data, $notifications),
            'email' => $this->bulkEmail($request, $contacts, $data),
            'delete' => $this->bulkDelete($contacts),
            'export' => $this->bulkExport($contacts),
        };
    }

    // API endpoint: return paginated, deduplicated recipient emails for current filters
    public function listRecipients(Request $request)
    {
        $this->authorize('viewAny', Contact::class);

        $filteredContacts = Contact::query()
            ->when(! $request->user()?->isAdmin(), fn ($query) => $query->where('user_id', $request->user()?->id))
            ->when($request->search, function ($query, $search) {
                $field = request('search_field', 'all');
                $query->where(function ($inner) use ($search, $field) {
                    match ($field) {
                        'email' => $inner->where('email', 'like', "%{$search}%")
                            ->orWhere('email_2', 'like', "%{$search}%")
                            ->orWhereHas('prospectContacts', fn ($people) => $people->where('email', 'like', "%{$search}%")),
                        default => $inner->where('email', 'like', "%{$search}%")
                            ->orWhere('email_2', 'like', "%{$search}%")
                            ->orWhereHas('prospectContacts', fn ($people) => $people->where('email', 'like', "%{$search}%")),
                    };
                });
            })
            ->when($request->input('contact_category_id'), fn ($q, $v) => $q->whereIn('contact_category_id', (array) $v))
            ->when($request->input('user_id'), fn ($q, $v) => $q->whereIn('user_id', (array) $v))
            ->when($request->input('contact_status_id'), fn ($q, $v) => $q->whereIn('contact_status_id', (array) $v))
            ->when($request->input('acquisition_channel_id'), fn ($q, $v) => $q->whereIn('acquisition_channel_id', (array) $v));

        $perPage = (int) $request->input('per_page', 1000);
        $page = max(1, (int) $request->input('page', 1));
        $skip = ($page - 1) * $perPage;

        $contactIdsSubquery = $filteredContacts->select('contacts.id');

        $emailSource = DB::table('contacts')
            ->whereIn('contacts.id', $contactIdsSubquery)
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->select('email')
            ->unionAll(
                DB::table('contacts')
                    ->whereIn('contacts.id', $contactIdsSubquery)
                    ->whereNotNull('email_2')
                    ->where('email_2', '<>', '')
                    ->select('email_2 as email')
            )
            ->unionAll(
                DB::table('prospect_contacts')
                    ->whereIn('contact_id', $contactIdsSubquery)
                    ->whereNotNull('email')
                    ->where('email', '<>', '')
                    ->select('email')
            );

        $totalUnique = DB::query()
            ->fromSub($emailSource, 'emails')
            ->selectRaw('COUNT(DISTINCT email) as count')
            ->value('count');

        $originalCount = DB::query()
            ->fromSub($emailSource, 'emails')
            ->count();

        $duplicateCount = max(0, $originalCount - $totalUnique);
        $duplicateEmails = DB::query()
            ->fromSub($emailSource, 'emails')
            ->select('email')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('email')
            ->limit(50)
            ->pluck('email')
            ->all();

        $emails = DB::query()
            ->fromSub($emailSource, 'emails')
            ->select('email')
            ->distinct()
            ->orderBy('email')
            ->offset($skip)
            ->limit($perPage)
            ->pluck('email')
            ->all();

        return response()->json([
            'data' => array_map(fn ($email) => ['email' => $email], $emails),
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => (int) $totalUnique,
                'total_original' => (int) $originalCount,
                'duplicate_count' => (int) $duplicateCount,
                'duplicate_list' => $duplicateEmails,
            ],
        ]);
    }

    public function show(Contact $contact)
    {
        $this->authorizeVisibleContact($contact);

        $contact->load([
            'assignedUser',
            'status',
            'category',
            'acquisitionChannel',
            'contactTags',
            'attachments',
            'individualEmails.user',
            'prospectContacts' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id'),
            'quotes' => fn ($query) => $query->with(['products', 'sentBy'])->latest(),
            'activities.quote',
            'activities.assignedUser',
            'activities.prospectContact',
        ]);

        return view('contacts.show', [
            'contact' => $contact,
            'categories' => $this->activeCategories(),
            'countries' => Contact::COUNTRIES,
            'users' => $this->visibleUsers(request()),
            'contactStatuses' => ContactStatus::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'acquisitionChannels' => AcquisitionChannel::where('is_active', true)->orderBy('name')->get(),
            'contactTags' => ContactTag::with('category')->where('is_active', true)->orderBy('name')->get(),
            'taskTemplates' => TaskTemplate::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'activityTypes' => ContactActivity::TYPES,
            'quote' => new \App\Models\Quote([
                'contact_id' => $contact->id,
                'status' => 'draft',
                'currency' => 'USD',
                'probability' => 25,
            ]),
            'contacts' => collect([$contact]),
            'statuses' => \App\Models\Quote::STATUSES,
        ]);
    }

    public function edit(Contact $contact)
    {
        $this->authorizeVisibleContact($contact);

        return view('contacts.edit', [
            'contact' => $contact,
            'categories' => $this->activeCategories(),
            'countries' => Contact::COUNTRIES,
            'users' => $this->visibleUsers(request()),
            'contactStatuses' => ContactStatus::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'acquisitionChannels' => AcquisitionChannel::where('is_active', true)->orderBy('name')->get(),
            'contactTags' => ContactTag::with('category')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function modal(Request $request, Contact $contact, string $type)
    {
        $this->authorizeVisibleContact($contact);

        abort_unless(in_array($type, ['sheet', 'timeline', 'task', 'email', 'edit'], true), 404);

        $contact->load([
            'assignedUser',
            'status',
            'category',
            'acquisitionChannel',
            'contactTags',
            'attachments',
            'individualEmails.user',
            'prospectContacts' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id'),
            'quotes' => fn ($query) => $query->with(['products', 'sentBy'])->latest(),
            'activities' => fn ($query) => $query->with(['assignedUser', 'prospectContact', 'quote'])->latest('activity_at'),
        ]);

        $users = $this->visibleUsers($request);
        $taskTemplates = TaskTemplate::where('is_active', true)->orderBy('name')->get();

        return match ($type) {
            'sheet' => view('contacts._sheet', [
                'contact' => $contact,
                'taskTemplates' => $taskTemplates,
                'products' => Product::where('is_active', true)->orderBy('name')->get(),
                'users' => $users,
                'statuses' => \App\Models\Quote::STATUSES,
                'categories' => $this->activeCategories(),
                'countries' => Contact::COUNTRIES,
                'contactStatuses' => ContactStatus::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
                'acquisitionChannels' => AcquisitionChannel::where('is_active', true)->orderBy('name')->get(),
                'contactTags' => ContactTag::with('category')->where('is_active', true)->orderBy('name')->get(),
            ]),
            'timeline' => view('contacts._timeline', ['contact' => $contact]),
            'task' => $this->taskModalView($contact, $users, $taskTemplates),
            'email' => view('contacts._email_form', [
                'contact' => $contact,
                'emailTemplates' => EmailTemplate::with('category')->where('is_active', true)->orderBy('name')->get(),
            ]),
            'edit' => view('contacts._edit_modal', [
                'contact' => $contact,
                'categories' => $this->activeCategories(),
                'countries' => Contact::COUNTRIES,
                'users' => $users,
                'contactStatuses' => ContactStatus::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
                'acquisitionChannels' => AcquisitionChannel::where('is_active', true)->orderBy('name')->get(),
                'contactTags' => ContactTag::with('category')->where('is_active', true)->orderBy('name')->get(),
            ]),
        };
    }

    private function taskModalView(Contact $contact, $users, $taskTemplates)
    {
        $taskPerson = $contact->prospectContacts->firstWhere('is_primary', true) ?: $contact->prospectContacts->first();

        if ($taskPerson) {
            return view('contacts._task_form', [
                'contact' => $contact,
                'person' => $taskPerson,
                'users' => $users,
                'taskTemplates' => $taskTemplates,
                'action' => route('prospect-contacts.tasks.store', $taskPerson),
            ]);
        }

        return view('contacts._task_form', [
            'contact' => $contact,
            'person' => null,
            'users' => $users,
            'taskTemplates' => $taskTemplates,
            'action' => route('contacts.activities.store', $contact),
            'type' => 'task',
        ]);
    }

    public function update(Request $request, Contact $contact, NotificationService $notifications)
    {
        $this->authorizeVisibleContact($contact);

        // For JSON/AJAX requests allow partial updates (validate only provided fields)
        $isPartial = $request->expectsJson() || $request->ajax() || $request->wantsJson();
        $data = $this->validatedData($request, $isPartial);
        $tagNames = $this->tagNamesFromRequest($data);
        unset($data['tags']);

        $normalizeStatusId = fn ($value) => filled($value) ? (int) $value : null;
        $statusWasChanged = array_key_exists('contact_status_id', $data)
            && $normalizeStatusId($data['contact_status_id']) !== $normalizeStatusId($contact->contact_status_id);

        if ($statusWasChanged) {
            $data['contact_status_changed_at'] = now();
        }

        $reassignedToUserId = array_key_exists('user_id', $data) && (int) $data['user_id'] !== (int) $contact->user_id
            ? $data['user_id']
            : null;

        $contact->update($data);

        if ($contact->wasChanged('is_subscribed') && filled($contact->email)) {
            if ($contact->is_subscribed) {
                EmailUnsubscribe::where('email', EmailUnsubscribe::normalize($contact->email))->delete();
            } else {
                EmailUnsubscribe::record($contact->email, $contact->id);
            }
        }

        if ($reassignedToUserId) {
            $newAssignee = User::find($reassignedToUserId);
            if ($newAssignee) {
                $notifications->prospectAssigned($contact, $newAssignee, $request->user());
            }
        }

        if ($statusWasChanged) {
            $contact->refresh();
            $contact->activities()->create([
                'assigned_user_id' => $request->user()?->id ?? $contact->user_id,
                'type' => 'status',
                'subject' => 'Estado actualizado',
                'body' => 'Estado actual: '.$contact->status?->name,
                'activity_at' => now(),
            ]);
        }

        $this->syncTags($contact, $tagNames);

        if ($request->expectsJson()) {
            $contact->refresh();
            $contact->load(['contactTags', 'status']);

            return response()->json([
                'ok' => true,
                'message' => 'Contacto actualizado.',
                'status' => $contact->status ? ['id' => $contact->status->id, 'name' => $contact->status->name, 'color' => $contact->status->color] : null,
                'status_age' => $contact->status_age,
                'tags' => $contact->contactTags->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'color' => $t->color])->values(),
            ]);
        }

        return redirect()->route('contacts.show', $contact)->with('success', 'Contacto actualizado.');
    }

    public function quality(Request $request, Contact $contact)
    {
        $this->authorizeVisibleContact($contact);

        $data = $request->validate([
            'quality' => ['required', 'integer', 'min:0', 'max:3'],
        ]);

        $contact->update(['quality' => $data['quality']]);

        return response()->json([
            'ok' => true,
            'quality' => $contact->quality,
        ]);
    }

    public function destroy(Contact $contact)
    {
        $this->authorizeVisibleContact($contact);

        $contact->delete();

        return redirect()->route('contacts.index')->with('success', 'Contacto eliminado.');
    }

    private function validatedData(Request $request, bool $partial = false): array
    {
        $rules = [
            'contact_category_id' => ['required', 'exists:contact_categories,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'contact_status_id' => ['nullable', 'exists:contact_statuses,id'],
            'acquisition_channel_id' => ['nullable', 'exists:acquisition_channels,id'],
            'company' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'email_2' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'phone_2' => ['nullable', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:255'],
            'vertical' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string'],
            'support_end_date_1' => ['nullable', 'date'],
            'support_end_date_2' => ['nullable', 'date'],
            'support_end_date_3' => ['nullable', 'date'],
            'distribution_final_clients' => ['nullable', 'string', 'max:255'],
            'quality' => ['nullable', 'integer', 'min:0', 'max:3'],
            'tags' => ['nullable', 'string', 'max:2000'],
            'is_subscribed' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ];

        if ($partial) {
            // apply 'sometimes' so only provided fields are validated
            foreach ($rules as $key => $rule) {
                $rules[$key] = array_merge(['sometimes'], (array) $rule);
            }
        }

        $data = $request->validate($rules);

        $data['is_subscribed'] = $request->boolean('is_subscribed');

        if (! $request->user()?->isAdmin()) {
            $data['user_id'] = $request->user()?->id;
        }

        return $data;
    }

    private function visibleUsers(Request $request)
    {
        if (! $request->user()?->isAdmin()) {
            return User::whereKey($request->user()?->id)->get();
        }

        return User::where('is_active', true)->orderBy('name')->get();
    }

    private function authorizeVisibleContact(Contact $contact): void
    {
        if (request()->user()?->isAdmin()) {
            return;
        }

        abort_unless((int) $contact->user_id === (int) request()->user()?->id, 403);
    }

    private function tagNamesFromRequest(array $data): array
    {
        return collect(explode(',', $data['tags'] ?? ''))
            ->map(fn ($tag) => trim($tag))
            ->filter()
            ->unique(fn ($tag) => mb_strtolower($tag))
            ->values()
            ->all();
    }

    private function syncTags(Contact $contact, array $tagNames): void
    {
        $tagIds = collect($tagNames)
            ->map(fn (string $name) => ContactTag::firstOrCreate(
                ['name' => $name],
                ['color' => '#0f766e', 'last_used_at' => now()->toDateString(), 'is_active' => true]
            )->id)
            ->all();

        $contact->contactTags()->sync($tagIds);

        if ($tagIds !== []) {
            ContactTag::whereIn('id', $tagIds)->update(['last_used_at' => now()->toDateString()]);
        }
    }

    private function selectedContacts(Request $request, array $ids)
    {
        return Contact::query()
            ->with(['assignedUser', 'status', 'acquisitionChannel', 'contactTags', 'prospectContacts' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id')])
            ->whereIn('id', $ids)
            ->when(! $request->user()?->isAdmin(), fn ($query) => $query->where('user_id', $request->user()?->id));
    }

    private function bulkUpdate($contacts, array $values, string $message)
    {
        if (array_key_exists('contact_status_id', $values)) {
            $values['contact_status_changed_at'] = now();
        }

        Contact::whereIn('id', $contacts->pluck('id'))->update($values);

        return back()->with('success', $message);
    }

    private function bulkChangeUser(Request $request, $contacts, ?int $userId, NotificationService $notifications)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $result = $this->bulkUpdate($contacts, ['user_id' => $userId], 'Usuario actualizado en '.$contacts->count().' prospectos.');

        if ($userId) {
            $newAssignee = User::find($userId);
            if ($newAssignee) {
                foreach ($contacts as $contact) {
                    if ((int) $contact->user_id !== (int) $userId) {
                        $notifications->prospectAssigned($contact, $newAssignee, $request->user());
                    }
                }
            }
        }

        return $result;
    }

    private function bulkTags($contacts, array $tagIds, string $mode)
    {
        if ($tagIds === [] && $mode !== 'replace') {
            return back()->with('error', 'Selecciona al menos una etiqueta.');
        }

        foreach ($contacts as $contact) {
            if ($mode === 'replace') {
                $contact->contactTags()->sync($tagIds);
            } elseif ($mode === 'remove') {
                $contact->contactTags()->detach($tagIds);
            } else {
                $contact->contactTags()->syncWithoutDetaching($tagIds);
            }
        }

        if ($tagIds !== [] && $mode !== 'remove') {
            ContactTag::whereIn('id', $tagIds)->update(['last_used_at' => now()->toDateString()]);
        }

        return back()->with('success', 'Etiquetas actualizadas en '.$contacts->count().' prospectos.');
    }

    private function bulkTask(Request $request, $contacts, array $data, NotificationService $notifications)
    {
        $template = filled($data['task_template_id'] ?? null) ? TaskTemplate::find($data['task_template_id']) : null;
        if (! $template && ! filled($data['subject'] ?? null)) {
            return back()->withErrors(['subject' => 'Elegi una plantilla o carga un titulo para la tarea.']);
        }

        foreach ($contacts as $contact) {
            $activity = $contact->activities()->create([
                'prospect_contact_id' => $contact->prospectContacts->first()?->id,
                'assigned_user_id' => $data['user_id'] ?? $contact->user_id ?? $request->user()?->id,
                'type' => 'task',
                'subject' => ($data['subject'] ?? null) ?: $template?->title,
                'body' => $data['body'] ?? $template?->description,
                'activity_at' => $data['activity_at'] ?? ($template ? $template->dueDateFrom(now()) : now()),
                'is_important' => $request->boolean('is_important') || (bool) $template?->is_important,
            ]);
            $activity->setRelation('contact', $contact);
            $notifications->taskCreated($activity, $request->user());
        }

        return back()->with('success', 'Tareas creadas en '.$contacts->count().' prospectos.');
    }

    private function bulkNote(Request $request, $contacts, array $data, NotificationService $notifications)
    {
        if (! filled($data['body'] ?? null)) {
            return back()->withErrors(['body' => 'Carga el texto de la nota.']);
        }

        foreach ($contacts as $contact) {
            $activity = $contact->activities()->create([
                'assigned_user_id' => $request->user()?->id,
                'type' => 'note',
                'subject' => ($data['subject'] ?? null) ?: 'Nota',
                'body' => $data['body'],
                'activity_at' => now(),
                'is_important' => $request->boolean('is_important'),
            ]);

            $activity->setRelation('contact', $contact);
            $notifications->activityCreated($activity, $request->user());
        }

        return back()->with('success', 'Notas creadas en '.$contacts->count().' prospectos.');
    }

    private function bulkEmail(Request $request, $contacts, array $data)
    {
        // allow using a template id instead of manually filling subject/body
        $template = null;
        if (! empty($data['template_id'])) {
            $template = EmailTemplate::find($data['template_id']);
            if ($template) {
                $data['subject'] = $data['subject'] ?? $template->subject;
                $data['html_body'] = $data['html_body'] ?? $template->html_body;
                $data['visual_body'] = $data['visual_body'] ?? $template->html_body;
            }
        }

        if (! filled($data['subject'] ?? null) || (! filled($data['body'] ?? null) && ! filled($data['visual_body'] ?? null) && ! filled($data['html_body'] ?? null))) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Carga asunto y mensaje para enviar el email masivo.'], 422);
            }

            return back()->withErrors(['subject' => 'Carga asunto y mensaje para enviar el email masivo.']);
        }

        $totalSelected = $contacts->count();
        // Each person grouped under a contact/lead is tracked individually: a lead is only
        // skipped here if every one of its people (contact email/email_2 + additional contacts)
        // has unsubscribed - one person opting out doesn't silence the rest of the group.
        $contacts = $contacts->filter(fn ($contact) => MailingRecipientResolver::eligibleTargets($contact)->isNotEmpty())->values();
        $skippedUnsubscribed = $totalSelected - $contacts->count();

        if ($contacts->isEmpty()) {
            $message = 'Todos los prospectos seleccionados estan dados de baja del mailing.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $user = $request->user();
        $fromEmail = $user?->email ?: config('services.resend.from_email');
        $fromName = $user?->name ?: config('services.resend.from_name');
        $bodyRaw = $data['body'] ?? null;
        if (! $bodyRaw) {
            $mode = $request->input('body_mode', 'visual');
            $bodyRaw = $mode === 'html' ? ($data['html_body'] ?? '') : ($data['visual_body'] ?? '');
        }

        $campaign = EmailCampaign::create([
            'name' => 'Email masivo - '.Str::limit($data['subject'], 80, ''),
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'subject' => $data['subject'],
            'html_body' => $bodyRaw,
            'text_body' => null,
            'status' => 'sending',
        ]);

        SendBulkContactEmailJob::dispatch($campaign, $contacts->pluck('id')->all(), $data['subject'], $bodyRaw, $user?->id);

        $message = 'El envio masivo se puso en cola y se esta procesando en segundo plano.';
        if ($skippedUnsubscribed > 0) {
            $message .= " Omitidos por baja de mailing: {$skippedUnsubscribed}.";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'campaign_id' => $campaign->id,
                'campaign_url' => route('email-campaigns.show', $campaign),
            ]);
        }

        return back()->with('success', $message);
    }

    private function bulkDelete($contacts)
    {
        Contact::whereIn('id', $contacts->pluck('id'))->delete();

        return redirect()->route('contacts.index')->with('success', 'Prospectos eliminados: '.$contacts->count().'.');
    }

    private function bulkExport($contacts): StreamedResponse
    {
        $filename = 'prospectos-seleccionados-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($contacts): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Nombre', 'Empresa', 'Email', 'Telefono', 'Pais', 'Estado', 'Usuario', 'Canal', 'Etiquetas']);

            foreach ($contacts as $contact) {
                $person = $contact->prospectContacts->first();
                fputcsv($out, [
                    $contact->external_prospect_id ?: $contact->id,
                    $person?->full_name ?: $contact->full_name,
                    $contact->company,
                    $person?->email ?: $contact->email,
                    $person?->phone ?: $contact->phone,
                    $contact->country,
                    $contact->status?->name,
                    $contact->assignedUser?->name,
                    $contact->acquisitionChannel?->name,
                    $contact->contactTags->pluck('name')->implode(', '),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

}
