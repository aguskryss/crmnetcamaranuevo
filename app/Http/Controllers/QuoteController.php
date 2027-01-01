<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SupportsDataTables;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteInstallment;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuoteController extends Controller
{
    use SupportsDataTables;

    private const MONTH_NAMES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
        7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    // Un presupuesto se filtra por su sent_at, salvo los que nunca se enviaron (borradores),
    // que caen por created_at - misma convencion que el dashboard. Una renta aprobada aparece
    // ademas en cada anio (y mes de ese anio) en el que le vence una cuota.
    private function applyPeriodFilters($query, Request $request)
    {
        $year = $request->year;
        $month = $request->month;

        if (! $year && ! $month) {
            return $query;
        }

        $inPeriod = fn ($q, string $column) => $q
            ->when($year, fn ($inner) => $inner->whereYear($column, $year))
            ->when($month, fn ($inner) => $inner->whereMonth($column, $month));

        return $query->where(fn ($outer) => $outer
            ->where(fn ($sent) => $inPeriod($sent, 'sent_at'))
            ->orWhere(fn ($draft) => $inPeriod($draft->whereNull('sent_at'), 'created_at'))
            ->when($year, fn ($q) => $q->orWhere(fn ($rental) => $rental
                ->where('is_rental', true)
                ->where('status', 'approved')
                ->whereHas('installments', fn ($installment) => $inPeriod($installment, 'due_date')))));
    }

    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson() || $request->has('draw')) {
            $baseQuery = Quote::with(['contact', 'sentBy', 'products'])->latest();
            $filteredQuery = $this->applyPeriodFilters(
                Quote::with(['contact', 'sentBy', 'products'])
                    ->when(! $request->user()?->isAdmin(), fn ($query) => $query->whereHas('contact', fn ($contact) => $contact->where('user_id', $request->user()?->id)))
                    ->when($request->status, fn ($query, $status) => $query->where('status', $status))
                    ->when($request->is_rental !== null && $request->is_rental !== '', fn ($query) => $query->where('is_rental', $request->boolean('is_rental')))
                    ->when($request->search, function ($query, $search) {
                        $query->where(function ($inner) use ($search) {
                            $inner->where('title', 'like', "%{$search}%")
                                ->orWhereHas('contact', fn ($contact) => $contact->where('name', 'like', "%{$search}%")->orWhere('company', 'like', "%{$search}%"));
                        });
                    }),
                $request
            )->latest();

            return $this->dataTableResponse($request, $baseQuery, $filteredQuery, [
                ['data' => 'title', 'name' => 'title', 'orderable' => true],
                ['data' => 'contact.name', 'name' => 'contacts.name', 'orderable' => true],
                ['data' => 'status', 'name' => 'status', 'orderable' => true],
                ['data' => 'type_label', 'name' => 'is_rental', 'orderable' => true],
                ['data' => 'amount_label', 'name' => 'amount', 'orderable' => true],
                ['data' => 'probability', 'name' => 'probability', 'orderable' => true],
                ['data' => 'actions', 'orderable' => false],
            ]);
        }

        $quotes = $this->applyPeriodFilters(
            Quote::with('contact')
                ->when(! $request->user()?->isAdmin(), fn ($query) => $query->whereHas('contact', fn ($contact) => $contact->where('user_id', $request->user()?->id)))
                ->when($request->status, fn ($query, $status) => $query->where('status', $status))
                ->when($request->is_rental !== null && $request->is_rental !== '', fn ($query) => $query->where('is_rental', $request->boolean('is_rental')))
                ->when($request->search, function ($query, $search) {
                    $query->where(function ($inner) use ($search) {
                        $inner->where('title', 'like', "%{$search}%")
                            ->orWhereHas('contact', fn ($contact) => $contact->where('name', 'like', "%{$search}%")->orWhere('company', 'like', "%{$search}%"));
                    });
                }),
            $request
        )->latest()->get();

        // Anios disponibles para el filtro: cualquier anio con un presupuesto (sent_at, o
        // created_at para los que nunca se enviaron) o con cuotas de una renta aprobada,
        // visible segun el scope del usuario.
        $availableYears = Quote::query()
            ->when(! $request->user()?->isAdmin(), fn ($query) => $query->whereHas('contact', fn ($contact) => $contact->where('user_id', $request->user()?->id)))
            ->with('installments:id,quote_id,number,due_date')
            ->get(['id', 'status', 'is_rental', 'sent_at', 'created_at'])
            ->toBase()
            ->flatMap(fn ($quote) => [
                ($quote->sent_at ?? $quote->created_at)->year,
                ...($quote->is_rental && $quote->status === 'approved'
                    ? $quote->installments->pluck('due_date')->filter()->map(fn ($date) => $date->year)
                    : []),
            ])
            ->unique()
            ->sortDesc()
            ->values();

        return view('quotes.index', [
            'quotes' => $quotes,
            'statuses' => Quote::STATUSES,
            'contacts' => $this->visibleContacts($request),
            'users' => $this->visibleUsers($request),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'availableYears' => $availableYears,
            'months' => self::MONTH_NAMES,
            'newQuote' => new Quote([
                'status' => 'sent',
                'currency' => 'USD',
                'probability' => 25,
            ]),
        ]);
    }

    public function create(Request $request)
    {
        return view('quotes.create', [
            'quote' => new Quote([
                'contact_id' => $request->integer('contact_id') ?: null,
                'status' => 'sent',
                'currency' => 'USD',
                'probability' => 25,
            ]),
            'contacts' => $this->visibleContacts($request),
            'users' => $this->visibleUsers($request),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'statuses' => Quote::STATUSES,
        ]);
    }

    public function store(Request $request, NotificationService $notifications)
    {
        $data = $this->validatedData($request);
        $this->authorizeContactId((int) $data['contact_id']);
        if (! $request->user()?->isAdmin()) {
            $data['sent_by_user_id'] = $request->user()?->id;
        }
        $products = $this->productData($request);

        if (($data['status'] ?? null) === 'approved' && empty($data['closed_at'])) {
            $data['closed_at'] = now();
        }

        if (($data['status'] ?? null) === 'sent' && empty($data['sent_at'])) {
            $data['sent_at'] = now();
        }

        $quote = Quote::create($data);
        $quote->products()->sync($products);
        $quote->syncInstallments();
        $quote->setRelation('contact', $quote->contact()->first());
        $notifications->quoteCreated($quote, $request->user());

        $message = $quote->status === 'approved' ? 'Venta realizada cargada.' : 'Presupuesto creado.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'quote_id' => $quote->id]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function show(Quote $quote)
    {
        $this->authorizeQuote($quote);

        $quote->load('contact', 'activities', 'sentBy', 'products', 'installments');

        return view('quotes.show', [
            'quote' => $quote,
            'contacts' => $this->visibleContacts(request()),
            'users' => $this->visibleUsers(request()),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'statuses' => Quote::STATUSES,
        ]);
    }

    public function edit(Quote $quote)
    {
        $this->authorizeQuote($quote);

        $quote->load('products');

        // El listado de /quotes pide solo el formulario para inyectarlo en un modal compartido,
        // en vez de renderizar un modal de edicion completo por cada presupuesto de la tabla.
        $view = request()->ajax() ? 'quotes._edit_modal_form' : 'quotes.edit';

        return view($view, [
            'quote' => $quote,
            'contacts' => $this->visibleContacts(request()),
            'users' => $this->visibleUsers(request()),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'statuses' => Quote::STATUSES,
        ]);
    }

    public function update(Request $request, Quote $quote, NotificationService $notifications)
    {
        $this->authorizeQuote($quote);

        $data = $this->validatedData($request);
        $this->authorizeContactId((int) $data['contact_id']);
        if (! $request->user()?->isAdmin()) {
            $data['sent_by_user_id'] = $request->user()?->id;
        }

        $wasAlreadyClosed = (bool) $quote->closed_at;
        $previousStatus = $quote->status;

        // Fecha de cierre = el momento real en que el presupuesto paso a "vendido" (o
        // "rechazado"), no solo la primera vez que se cerro alguna vez - si se reabre y se
        // vuelve a marcar como vendido, el cierre tiene que reflejar esta nueva fecha en vez de
        // quedar pegado a un cierre anterior (por ejemplo, un rechazo previo).
        if (in_array($data['status'], ['approved', 'rejected'], true) && $data['status'] !== $previousStatus) {
            $data['closed_at'] = now();
        }

        if ($data['status'] === 'sent' && ! $quote->sent_at) {
            $data['sent_at'] = now();
        }

        $quote->update($data);
        $quote->products()->sync($this->productData($request));
        $quote->syncInstallments();

        if (! $wasAlreadyClosed && $previousStatus !== $quote->status && in_array($quote->status, ['approved', 'rejected'], true)) {
            $quote->setRelation('contact', $quote->contact()->first());
            $notifications->quoteClosed($quote, $quote->status, $request->user());
        }

        $message = $quote->status === 'approved' ? 'Venta realizada actualizada.' : 'Presupuesto actualizado.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'quote_id' => $quote->id]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function toggleInstallment(QuoteInstallment $installment)
    {
        $this->authorizeQuote($installment->quote);

        $installment->update(['paid_at' => $installment->paid_at ? null : now()]);

        return response()->json([
            'ok' => true,
            'is_paid' => $installment->paid_at !== null,
            'paid_at' => $installment->paid_at?->format('d/m/Y H:i'),
        ]);
    }

    public function destroy(Request $request, Quote $quote)
    {
        $this->authorizeQuote($quote);

        $quote->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Presupuesto eliminado.']);
        }

        return redirect()->route('quotes.index')->with('success', 'Presupuesto eliminado.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'contact_id' => ['required', 'exists:contacts,id'],
            'sent_by_user_id' => ['nullable', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(Quote::STATUSES))],
            'is_rental' => ['nullable', 'boolean'],
            'rental_installments' => ['nullable', 'integer', 'min:1'],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'probability' => ['required', 'integer', 'min:0', 'max:100'],
            'valid_until' => ['nullable', 'date'],
            'sent_at' => ['nullable', 'date'],
            'closed_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'next_step' => ['nullable', 'string'],
        ]);

        $data['is_rental'] = $request->boolean('is_rental');
        $data['rental_installments'] = $data['is_rental'] ? max(1, (int) ($data['rental_installments'] ?? 1)) : null;

        return $data;
    }

    private function productData(Request $request): array
    {
        $items = [];

        foreach ($request->input('products', []) as $productId => $item) {
            if (! isset($item['selected'])) {
                continue;
            }

            $items[(int) $productId] = [
                'quantity' => max(1, (float) ($item['quantity'] ?? 1)),
                'notes' => $item['notes'] ?? null,
            ];
        }

        return $items;
    }

    private function visibleContacts(Request $request)
    {
        return Contact::query()
            ->when(! $request->user()?->isAdmin(), fn ($query) => $query->where('user_id', $request->user()?->id))
            ->orderBy('name')
            ->get();
    }

    private function visibleUsers(Request $request)
    {
        if (! $request->user()?->isAdmin()) {
            return User::whereKey($request->user()?->id)->get();
        }

        return User::where('is_active', true)->orderBy('name')->get();
    }

    private function authorizeQuote(Quote $quote): void
    {
        if (request()->user()?->isAdmin()) {
            return;
        }

        abort_unless((int) $quote->contact()->value('user_id') === (int) request()->user()?->id, 403);
    }

    private function authorizeContactId(int $contactId): void
    {
        if (request()->user()?->isAdmin()) {
            return;
        }

        abort_unless(Contact::whereKey($contactId)->where('user_id', request()->user()?->id)->exists(), 403);
    }
}
