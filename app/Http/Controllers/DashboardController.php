<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ContactActivity;
use App\Models\EmailCampaign;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteInstallment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class DashboardController extends Controller
{
    private const MONTH_NAMES_FULL = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
    ];

    public function __invoke(Request $request)
    {
        try {
            $contactScope = fn ($query) => auth()->user()?->isAdmin() ? $query : $query->where('user_id', auth()->id());
            $quoteScope = fn ($query) => auth()->user()?->isAdmin()
                ? $query
                : $query->whereHas('contact', fn ($contact) => $contact->where('user_id', auth()->id()));
            $taskScope = fn ($query) => auth()->user()?->isAdmin()
                ? $query
                : $query->where(function ($inner) {
                    $inner->where('assigned_user_id', auth()->id())
                        ->orWhere(function ($fallback) {
                            $fallback->whereNull('assigned_user_id')
                                ->whereHas('contact', fn ($contact) => $contact->where('user_id', auth()->id()));
                        });
                });

            // Global year filter: drives every historical stat on the dashboard (KPIs, charts,
            // ranking, status/category breakdowns, product sales, recent sales, sales report).
            // "Live state" widgets (pending tasks, active rentals, overdue count, recently active
            // contacts, recent quotes/campaigns feeds) only make sense for "right now", so they're
            // hidden entirely - not just left unfiltered - once you browse away from the current
            // year (see $isCurrentYear below).
            $currentYear = (int) now()->year;
            // Future years are allowed: sales can be loaded with a date in the coming year.
            $selectedYear = (int) $request->integer('year', $currentYear);
            $isCurrentYear = $selectedYear === $currentYear;

            // A quote's "year" is its sent_at year, falling back to created_at for quotes that
            // were never sent (drafts) - same convention as the sales report below.
            $quoteYearScope = function ($query, string $sentAtCol = 'sent_at', string $createdAtCol = 'created_at') use ($selectedYear) {
                return $query->where(function ($q) use ($sentAtCol, $createdAtCol, $selectedYear) {
                    $q->whereYear($sentAtCol, $selectedYear)
                        ->orWhere(fn ($fallback) => $fallback->whereNull($sentAtCol)->whereYear($createdAtCol, $selectedYear));
                });
            };

            // A rental contract is sent once but collected over several years, so it also belongs
            // to every year in which one of its cuotas was collected.
            $paidInYear = fn ($query) => $query->whereNotNull('paid_at')->whereYear('due_date', $selectedYear);
            $quoteOrRentalYearScope = fn ($query) => $query->where(fn ($outer) => $quoteYearScope($outer)
                ->orWhere(fn ($rental) => $rental->where('is_rental', true)
                    ->where('status', 'approved')
                    ->whereHas('installments', $paidInYear)));

            // For rentals, `amount` is the value of a single cuota, not the total contract value -
            // pipeline/status totals need amount * rental_installments to reflect the real total.
            $totalPipeline = $quoteYearScope($quoteScope(Quote::query()))
                ->whereNotIn('status', ['approved', 'rejected', 'expired'])
                ->get(['id', 'amount', 'is_rental', 'rental_installments'])
                ->sum(fn ($quote) => $quote->is_rental ? $quote->total_rental_amount : (float) $quote->amount);
            $closedSalesAmount = $quoteYearScope($quoteScope(Quote::query()))->where('status', 'approved')->where('is_rental', false)->sum('amount');
            // Rentals only count as "closed" revenue for the cuotas actually collected so far,
            // bucketed by each cuota's own due_date (when the cash was actually due/collected),
            // not by when the rental contract itself was sent.
            $closedRentalAmount = QuoteInstallment::whereNotNull('paid_at')
                ->whereYear('due_date', $selectedYear)
                ->whereHas('quote', fn ($query) => $quoteScope($query)->where('status', 'approved')->where('is_rental', true))
                ->sum('amount');
            $closedAmount = $closedSalesAmount + $closedRentalAmount;
            $quoteCount = $quoteYearScope($quoteScope(Quote::query()))->count();
            $sentCount = $quoteYearScope($quoteScope(Quote::query()))->where('status', '!=', 'draft')->count();
            // Close rate compares quotes sent in the year against how many of those were won.
            $wonFromSentCount = $quoteYearScope($quoteScope(Quote::query()))->where('status', 'approved')->count();
            $wonSalesCount = $quoteYearScope($quoteScope(Quote::query()))->where('status', 'approved')->where('is_rental', false)->count();
            $wonRentalCount = $quoteOrRentalYearScope($quoteScope(Quote::query()))->where('status', 'approved')->where('is_rental', true)->count();
            $wonCount = $wonSalesCount + $wonRentalCount;
            $openCount = $quoteYearScope($quoteScope(Quote::query()))->whereNotIn('status', ['approved', 'rejected', 'expired'])->count();
            $lostCount = $quoteYearScope($quoteScope(Quote::query()))->whereIn('status', ['rejected', 'expired'])->count();

            $monthNames = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            // Bucketed by sent_at, not created_at - migrated/bulk-loaded quotes all share a
            // created_at from whenever they were imported, which isn't a meaningful business date.
            $trendRows = $quoteScope(Quote::query())
                ->whereYear('sent_at', $selectedYear)
                ->get(['sent_at', 'status'])
                ->groupBy(fn ($quote) => $quote->sent_at->month);
            $quotesTrend = collect(range(1, 12))->map(function ($month) use ($trendRows, $monthNames) {
                $rows = $trendRows->get($month) ?? collect();

                return [
                    'label' => $monthNames[$month - 1],
                    'total' => $rows->count(),
                    'won' => $rows->where('status', 'approved')->count(),
                ];
            });

            // Actual rental cash collected per month. Bucketed by each cuota's own due_date (one
            // cuota = one month), not by when it happened to be clicked paid - otherwise catching
            // up on several cuotas the same day would wrongly stack them into a single month.
            $rentalIncomeRows = QuoteInstallment::whereNotNull('paid_at')
                ->whereYear('due_date', $selectedYear)
                ->whereHas('quote', fn ($query) => $quoteScope($query))
                ->get(['amount', 'due_date'])
                ->groupBy(fn ($installment) => $installment->due_date->month);
            $rentalIncomeTrend = collect(range(1, 12))->map(function ($month) use ($rentalIncomeRows, $monthNames) {
                $rows = $rentalIncomeRows->get($month) ?? collect();

                return [
                    'label' => $monthNames[$month - 1],
                    'amount' => (float) $rows->sum('amount'),
                ];
            });

            // "Rentas activas" is an actionable to-do (advance the next cuota) for contracts that
            // are running right now, not a historical report - so it's hidden for past years. A
            // future year shows the contracts that have cuotas due in it.
            $showActiveRentals = $selectedYear >= $currentYear;
            $activeRentals = $showActiveRentals
                ? $quoteScope(Quote::with(['contact', 'installments']))
                    ->where('is_rental', true)
                    ->where('status', 'approved')
                    ->get()
                    ->filter(fn ($quote) => $isCurrentYear
                        ? $quote->installments->isNotEmpty()
                        : $quote->installments->contains(fn ($installment) => $installment->due_date?->year === $selectedYear))
                    ->map(function ($quote) {
                        $next = $quote->installments->firstWhere('paid_at', null);
                        $daysUntilDue = $next?->due_date
                            ? (int) floor((strtotime($next->due_date->toDateString()) - strtotime(now()->toDateString())) / 86400)
                            : null;

                        return [
                            'quote' => $quote,
                            'next' => $next,
                            'paid_count' => $quote->installments->whereNotNull('paid_at')->count(),
                            'total_count' => $quote->installments->count(),
                            'days_until_due' => $daysUntilDue,
                        ];
                    })
                : collect();
            $overdueInstallmentsCount = $activeRentals->filter(fn ($row) => $row['next'] && $row['days_until_due'] < 0)->count();

            // Ranking de vendedores: closed amount attributed to whoever actually sent/closed each
            // quote, using the same "only collected cuotas count" rule as the rest of the dashboard.
            $sellerRanking = $quoteOrRentalYearScope($quoteScope(Quote::query()))
                ->where('status', 'approved')
                ->whereNotNull('sent_by_user_id')
                ->with('sentBy')
                ->withSum(['installments as paid_installments_amount' => $paidInYear], 'amount')
                ->get(['id', 'sent_by_user_id', 'amount', 'is_rental', 'rental_installments'])
                ->groupBy('sent_by_user_id')
                ->map(fn ($rows) => [
                    'user' => $rows->first()->sentBy,
                    'deals' => $rows->count(),
                    'amount' => $rows->sum(fn ($quote) => $quote->is_rental ? (float) ($quote->paid_installments_amount ?? 0) : (float) $quote->amount),
                ])
                ->sortByDesc('amount')
                ->take(8)
                ->values();

            // Most recently active contacts, one row per contact (their latest logged activity).
            // Live "what's happening now" widget - hidden for past years, same reasoning as below.
            $recentActiveContacts = $isCurrentYear
                ? ContactActivity::query()
                    ->whereNotNull('activity_at')
                    ->when(! auth()->user()?->isAdmin(), fn ($query) => $query->whereHas('contact', fn ($contact) => $contact->where('user_id', auth()->id())))
                    ->whereHas('contact')
                    ->with('contact')
                    ->orderByDesc('activity_at')
                    ->limit(50)
                    ->get()
                    ->unique('contact_id')
                    ->take(6)
                    ->values()
                : collect();

            // Pending tasks are due "now", regardless of when they were created - a past year has
            // no meaningful set of pending tasks, so this only shows up for the current year too.
            $pendingTasks = $isCurrentYear
                ? $taskScope(ContactActivity::query())
                    ->where('type', 'task')
                    ->where('is_completed', false)
                    ->whereNotNull('activity_at')
                    ->whereHas('contact')
                    ->with('contact')
                    ->orderBy('activity_at')
                    ->limit(6)
                    ->get()
                : collect();

            // Reporte de ventas por periodo: "ventas" (no rental) se bucketea por la fecha de
            // envio del presupuesto (sent_at) - closed_at/created_at suelen quedar pegados a
            // "hoy" cuando se aprueban en lote. Las "rentas" se bucketean por el due_date de cada
            // cuota, no por el sent_at del presupuesto - una renta se envia una sola vez pero sus
            // cuotas se cobran mes a mes, asi que agruparlas todas por sent_at las amontonaria en
            // un solo mes en vez de reflejar cuando se cobro cada una (misma convencion que el
            // grafico de Ingresos de renta por mes).
            $salesRows = $quoteScope(Quote::query())
                ->where('status', 'approved')
                ->where('is_rental', false)
                ->whereNotNull('sent_at')
                ->get(['id', 'amount', 'sent_at']);
            $rentalRows = QuoteInstallment::whereNotNull('paid_at')
                ->whereNotNull('due_date')
                ->whereHas('quote', fn ($query) => $quoteScope($query)->where('status', 'approved')->where('is_rental', true))
                ->get(['id', 'amount', 'due_date']);

            // Years offered by the top year picker: any year with a quote, an actually-collected
            // cuota, or a contact - not just years with a closed sale, so switching years never
            // hides a period that has data on some other widget (e.g. only open quotes, no sales
            // yet). Uses $rentalRows (paid_at + due_date not null) rather than every scheduled
            // installment, so a rental's still-unpaid future cuotas don't offer years nothing has
            // actually happened in yet.
            $availableYears = $quoteScope(Quote::query())->get(['sent_at', 'created_at'])
                ->toBase()
                ->map(fn ($quote) => ($quote->sent_at ?? $quote->created_at)->year)
                ->merge($rentalRows->pluck('due_date')->map(fn ($date) => $date->year))
                ->merge($contactScope(Contact::query())->pluck('created_at')->map(fn ($date) => $date->year))
                ->push($currentYear)
                ->push($selectedYear)
                ->unique()
                ->sortDesc()
                ->values();

            $summarizePeriod = fn ($sales, $rentals, string $label) => [
                'label' => $label,
                'sales_count' => $sales->count(),
                'sales_amount' => (float) $sales->sum('amount'),
                'rental_count' => $rentals->count(),
                'rental_amount' => (float) $rentals->sum('amount'),
                'total_amount' => (float) $sales->sum('amount') + (float) $rentals->sum('amount'),
            ];

            $salesMonthly = collect(range(1, 12))->map(function ($month) use ($salesRows, $rentalRows, $selectedYear, $summarizePeriod) {
                $sales = $salesRows->filter(fn ($q) => $q->sent_at->year === $selectedYear && $q->sent_at->month === $month);
                $rentals = $rentalRows->filter(fn ($i) => $i->due_date->year === $selectedYear && $i->due_date->month === $month);

                return $summarizePeriod($sales, $rentals, self::MONTH_NAMES_FULL[$month - 1]);
            });

            $sumPeriod = fn ($months, $label) => [
                'label' => $label,
                'sales_count' => $months->sum('sales_count'),
                'sales_amount' => $months->sum('sales_amount'),
                'rental_count' => $months->sum('rental_count'),
                'rental_amount' => $months->sum('rental_amount'),
                'total_amount' => $months->sum('total_amount'),
            ];

            $salesQuarterly = collect([1, 2, 3, 4])->map(fn ($quarter) => $sumPeriod($salesMonthly->slice(($quarter - 1) * 3, 3), 'Trimestre '.$quarter));
            $salesSemiannual = collect([1, 2])->map(fn ($half) => $sumPeriod($salesMonthly->slice(($half - 1) * 6, 6), 'Semestre '.$half));
            $salesAnnual = $availableYears->map(function ($year) use ($salesRows, $rentalRows, $summarizePeriod) {
                $sales = $salesRows->filter(fn ($q) => $q->sent_at->year === $year);
                $rentals = $rentalRows->filter(fn ($i) => $i->due_date->year === $year);

                return $summarizePeriod($sales, $rentals, (string) $year);
            });

            return view('dashboard.index', [
                'contactCount' => $contactScope(Contact::query())->whereYear('created_at', $selectedYear)->count(),
                'subscribedCount' => $contactScope(Contact::query())->whereYear('created_at', $selectedYear)->where('is_subscribed', true)->whereNotNull('email')->count(),
                'quoteCount' => $quoteCount,
                'totalPipeline' => $totalPipeline,
                'closedAmount' => $closedAmount,
                'closedSalesAmount' => $closedSalesAmount,
                'closedRentalAmount' => $closedRentalAmount,
                'openQuoteCount' => $openCount,
                'wonQuoteCount' => $wonCount,
                'wonSalesCount' => $wonSalesCount,
                'wonRentalCount' => $wonRentalCount,
                'lostQuoteCount' => $lostCount,
                'closeRate' => $sentCount > 0 ? round(($wonFromSentCount / $sentCount) * 100, 1) : 0,
                'quotesByStatus' => $quoteOrRentalYearScope($quoteScope(Quote::query()))
                    ->withSum(['installments as paid_installments_amount' => $paidInYear], 'amount')
                    ->get(['id', 'status', 'amount', 'is_rental', 'rental_installments'])
                    ->groupBy('status')
                    ->map(fn ($rows, $status) => (object) [
                        'status' => $status,
                        'total' => $rows->count(),
                        // Won rentals only count cuotas actually collected so far - not the full
                        // contract value, since the rest hasn't been cobrado yet. Open/lost rentals
                        // still show the full contracted value (potential, not yet started).
                        'amount' => $rows->sum(function ($quote) use ($status) {
                            if (! $quote->is_rental) {
                                return (float) $quote->amount;
                            }

                            return $status === 'approved'
                                ? (float) ($quote->paid_installments_amount ?? 0)
                                : $quote->total_rental_amount;
                        }),
                    ])
                    ->sortBy('status')
                    ->values(),
                'contactsByCategory' => $contactScope(Contact::query())
                    ->whereYear('contacts.created_at', $selectedYear)
                    ->join('contact_categories', 'contact_categories.id', '=', 'contacts.contact_category_id')
                    ->select('contact_categories.name as category', DB::raw('COUNT(*) as total'))
                    ->groupBy('contact_categories.name')
                    ->orderBy('contact_categories.name')
                    ->get(),
                'productSales' => Product::query()
                    ->select('products.id', 'products.name', DB::raw('SUM(quote_product_items.quantity) as quantity'), DB::raw('COUNT(DISTINCT quotes.id) as quotes_count'))
                    ->join('quote_product_items', 'quote_product_items.product_id', '=', 'products.id')
                    ->join('quotes', 'quotes.id', '=', 'quote_product_items.quote_id')
                    ->when(! auth()->user()?->isAdmin(), fn ($query) => $query->join('contacts', 'contacts.id', '=', 'quotes.contact_id')->where('contacts.user_id', auth()->id()))
                    ->where('quotes.status', 'approved')
                    ->where('quotes.is_rental', false)
                    ->where(fn ($query) => $query->whereYear('quotes.sent_at', $selectedYear)
                        ->orWhere(fn ($fallback) => $fallback->whereNull('quotes.sent_at')->whereYear('quotes.created_at', $selectedYear)))
                    ->groupBy('products.id', 'products.name')
                    ->orderByDesc('quantity')
                    ->limit(8)
                    ->get(),
                'productRentals' => Product::query()
                    ->select(
                        'products.id',
                        'products.name',
                        'quote_product_items.quantity',
                        'contacts.name as contact_name',
                        'contacts.last_name as contact_last_name',
                        'contacts.company as contact_company'
                    )
                    ->join('quote_product_items', 'quote_product_items.product_id', '=', 'products.id')
                    ->join('quotes', 'quotes.id', '=', 'quote_product_items.quote_id')
                    ->join('contacts', 'contacts.id', '=', 'quotes.contact_id')
                    ->when(! auth()->user()?->isAdmin(), fn ($query) => $query->where('contacts.user_id', auth()->id()))
                    ->where('quotes.status', 'approved')
                    ->where('quotes.is_rental', true)
                    ->whereIn('quotes.id', $quoteOrRentalYearScope(Quote::query())->select('quotes.id'))
                    ->orderBy('products.name')
                    ->get()
                    ->groupBy('name')
                    ->map(fn ($rows, $name) => [
                        'name' => $name,
                        'rentals' => $rows->map(fn ($row) => [
                            'quantity' => $row->quantity,
                            'contact' => trim($row->contact_name.' '.$row->contact_last_name).($row->contact_company ? ' ('.$row->contact_company.')' : ''),
                        ])->values(),
                    ])
                    ->sortByDesc(fn ($group) => $group['rentals']->count())
                    ->take(8)
                    ->values(),
                // Every rental with a pending cuota is listed; completed ones only fill up to 8 rows.
                'activeRentals' => $activeRentals->sortBy(fn ($row) => $row['next'] ? $row['days_until_due'] : PHP_INT_MAX)
                    ->take(max(8, $activeRentals->whereNotNull('next')->count()))
                    ->values(),
                'showActiveRentals' => $showActiveRentals,
                'overdueInstallmentsCount' => $overdueInstallmentsCount,
                'quotesTrend' => $quotesTrend,
                'rentalIncomeTrend' => $rentalIncomeTrend,
                'sellerRanking' => $sellerRanking,
                'recentActiveContacts' => $recentActiveContacts,
                'pendingTasks' => $pendingTasks,
                // "Presupuestos" pendientes solamente - oportunidades todavia abiertas, asi que
                // (como tareas/rentas activas) solo tienen sentido mirando el año actual.
                'recentQuotes' => $isCurrentYear
                    ? $quoteScope(Quote::with(['contact', 'products']))
                        ->whereIn('status', ['draft', 'sent', 'follow_up'])
                        ->orderByRaw('COALESCE(sent_at, created_at) desc')
                        ->limit(6)
                        ->get()
                    : collect(),
                // Ordenado por sent_at (fecha real de la venta), no por created_at - si hoy cargas
                // una venta del año pasado, tiene que aparecer segun cuando fue la venta, no segun
                // cuando la tipeaste en el sistema. Filtrado por el año elegido, igual que el resto
                // de los reportes historicos.
                'recentSales' => $quoteYearScope($quoteScope(Quote::with(['contact', 'products'])))
                    ->where('status', 'approved')
                    ->where('is_rental', false)
                    ->orderByRaw('COALESCE(sent_at, closed_at, created_at) desc')
                    ->limit(6)
                    ->get(),
                // Feed operativo (envios/errores de campañas de email), no ligado a ningun año de
                // negocio - se oculta al mirar años anteriores, igual que tareas y rentas activas.
                'recentCampaigns' => $isCurrentYear ? EmailCampaign::latest()->limit(5)->get() : collect(),
                'salesMonthly' => $salesMonthly,
                'salesQuarterly' => $salesQuarterly,
                'salesSemiannual' => $salesSemiannual,
                'salesAnnual' => $salesAnnual,
                'availableYears' => $availableYears,
                'selectedYear' => $selectedYear,
                'isCurrentYear' => $isCurrentYear,
            ]);
        } catch (Throwable $exception) {
            return response()->view('errors.database', [
                'message' => $exception->getMessage(),
            ], 503);
        }
    }

    public function exportSalesReportPdf(Request $request)
    {
        $quoteScope = fn ($query) => auth()->user()?->isAdmin()
            ? $query
            : $query->whereHas('contact', fn ($contact) => $contact->where('user_id', auth()->id()));

        $year = (int) $request->integer('year', now()->year);

        $salesRows = $quoteScope(Quote::query())
            ->where('status', 'approved')
            ->where('is_rental', false)
            ->whereYear('sent_at', $year)
            ->with(['contact', 'products'])
            ->orderBy('sent_at')
            ->get(['id', 'title', 'contact_id', 'amount', 'sent_at']);

        $rentalRows = QuoteInstallment::whereNotNull('paid_at')
            ->whereYear('due_date', $year)
            ->whereHas('quote', fn ($query) => $quoteScope($query)->where('status', 'approved')->where('is_rental', true))
            ->with(['quote.contact'])
            ->orderBy('due_date')
            ->get();

        $months = collect(range(1, 12))->map(function ($month) use ($salesRows, $rentalRows) {
            $sales = $salesRows->filter(fn ($q) => $q->sent_at->month === $month)->values();
            $rentals = $rentalRows->filter(fn ($i) => $i->due_date->month === $month)->values();

            return [
                'label' => self::MONTH_NAMES_FULL[$month - 1],
                'sales' => $sales,
                'rentals' => $rentals,
                'sales_amount' => (float) $sales->sum('amount'),
                'rentals_amount' => (float) $rentals->sum('amount'),
            ];
        })->filter(fn ($month) => $month['sales']->isNotEmpty() || $month['rentals']->isNotEmpty())->values();

        $totalSales = $salesRows->sum('amount');
        $totalRentals = $rentalRows->sum('amount');

        $pdf = Pdf::loadView('reports.sales-pdf', [
            'year' => $year,
            'months' => $months,
            'totalSales' => (float) $totalSales,
            'totalRentals' => (float) $totalRentals,
            'totalDeals' => $salesRows->count(),
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('reporte-ventas-'.$year.'.pdf');
    }
}
