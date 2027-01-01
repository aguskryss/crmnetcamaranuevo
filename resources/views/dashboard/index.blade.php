<x-layouts.app heading="Dashboard" subheading="Resumen comercial y actividad reciente">
    <style>
        .kpi-tile { display: flex; align-items: center; gap: .9rem; }
        .kpi-icon {
            flex: 0 0 auto;
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            font-size: 1.25rem;
            color: #fff;
        }
        .kpi-value { font-size: 1.5rem; font-weight: 700; line-height: 1.15; }
        .kpi-label { font-size: .8rem; color: var(--crm-muted); font-weight: 600; text-transform: uppercase; letter-spacing: .03em; }
        .mini-stat { flex: 1; text-align: center; padding: .75rem .5rem; }
        .mini-stat + .mini-stat { border-left: 1px solid #eef0f2; }
        .mini-stat-value { font-size: 1.35rem; font-weight: 700; }
        .mini-stat-label { font-size: .78rem; color: var(--crm-muted); }
        .spark-bar-track { background: #eef1f4; border-radius: 4px; height: 6px; overflow: hidden; margin-top: 4px; }
        .spark-bar-fill { height: 100%; border-radius: 4px; background: var(--crm-primary); }
        .chart-canvas-wrap { position: relative; height: 260px; padding: 1rem; }
        .chart-canvas-wrap.chart-canvas-tall { height: 300px; }
        .legend-figure { display: flex; align-items: center; gap: .5rem; }
        .legend-dot { width: 10px; height: 10px; border-radius: 50%; flex: 0 0 auto; }
    </style>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="text-secondary small">
            Estad&iacute;sticas de <strong>{{ $selectedYear }}</strong>.
            @unless ($isCurrentYear)
                Las secciones de actividad en vivo (tareas, {{ $showActiveRentals ? '' : 'rentas activas, ' }}presupuestos pendientes, clientes recientes, campa&ntilde;as) solo se muestran para el a&ntilde;o actual.
            @endunless
        </div>
        <form method="GET" action="{{ route('dashboard') }}" class="d-flex align-items-center gap-2">
            <label for="dashboardYearSelect" class="small text-secondary mb-0 fw-semibold">A&ntilde;o</label>
            <select id="dashboardYearSelect" name="year" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                @foreach ($availableYears as $year)
                    <option value="{{ $year }}" {{ $year === $selectedYear ? 'selected' : '' }}>{{ $year }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="row g-3">
        @foreach ([
            ['Contactos', $contactCount, 'bi-people-fill', '#2a78d6'],
            ['Suscriptos', $subscribedCount, 'bi-envelope-check-fill', '#1baf7a'],
            ['Presupuestos', $quoteCount, 'bi-file-earmark-text-fill', '#4a3aa7'],
            ['Pipeline', 'USD '.number_format($totalPipeline, 2), 'bi-graph-up-arrow', '#eb6834'],
            ['Ventas cerradas', 'USD '.number_format($closedSalesAmount, 2), 'bi-cash-coin', '#0f766e'],
            ['Rentas cerradas', 'USD '.number_format($closedRentalAmount, 2), 'bi-house-check-fill', '#eda100'],
            ['Cierre', $closeRate.'%', 'bi-percent', '#e34948'],
        ] as [$label, $value, $icon, $color])
            <div class="col-12 col-md-6 col-xl">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body kpi-tile">
                        <div class="kpi-icon" style="background: {{ $color }};"><i class="bi {{ $icon }}"></i></div>
                        <div>
                            <div class="kpi-label">{{ $label }}</div>
                            <div class="kpi-value">{{ $value }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4 mt-1">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Presupuestos por mes ({{ $selectedYear }})</div>
                <div class="chart-canvas-wrap"><canvas id="quotesTrendChart"></canvas></div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Resumen de cierre</div>
                <div class="card-body d-flex p-0">
                    <div class="mini-stat">
                        <div class="mini-stat-value">{{ $openQuoteCount }}</div>
                        <div class="mini-stat-label">Abiertos</div>
                    </div>
                    <div class="mini-stat">
                        <div class="mini-stat-value">{{ $wonQuoteCount }}</div>
                        <div class="mini-stat-label">Vendidos</div>
                    </div>
                    <div class="mini-stat">
                        <div class="mini-stat-value">{{ $lostQuoteCount }}</div>
                        <div class="mini-stat-label">Perdidos</div>
                    </div>
                </div>
                <div class="list-group list-group-flush">
                    <div class="list-group-item d-flex justify-content-between"><span class="text-secondary">Vendidos - ventas</span><strong>{{ $wonSalesCount }}</strong></div>
                    <div class="list-group-item d-flex justify-content-between"><span class="text-secondary">Vendidos - rentas</span><strong>{{ $wonRentalCount }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                    <span>Ingresos de renta por mes ({{ $selectedYear }})</span>
                    <span class="small text-secondary fw-normal">Cuotas efectivamente cobradas</span>
                </div>
                <div class="chart-canvas-wrap"><canvas id="rentalIncomeChart"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-semibold">Reporte de ventas</span>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.sales-report.pdf', ['year' => $selectedYear]) }}">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Exportar PDF
                    </a>
                </div>
                <div class="card-body">
                    <ul class="nav nav-tabs" id="salesReportTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-monthly-btn" data-bs-toggle="tab" data-bs-target="#tab-monthly" type="button" role="tab">Mensual</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-quarterly-btn" data-bs-toggle="tab" data-bs-target="#tab-quarterly" type="button" role="tab">Trimestral</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-semiannual-btn" data-bs-toggle="tab" data-bs-target="#tab-semiannual" type="button" role="tab">Semestral</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-annual-btn" data-bs-toggle="tab" data-bs-target="#tab-annual" type="button" role="tab">Anual</button>
                        </li>
                    </ul>
                    <div class="tab-content pt-3">
                        @foreach ([
                            ['id' => 'tab-monthly', 'active' => true, 'rows' => $salesMonthly],
                            ['id' => 'tab-quarterly', 'active' => false, 'rows' => $salesQuarterly],
                            ['id' => 'tab-semiannual', 'active' => false, 'rows' => $salesSemiannual],
                            ['id' => 'tab-annual', 'active' => false, 'rows' => $salesAnnual],
                        ] as $panel)
                            <div class="tab-pane fade {{ $panel['active'] ? 'show active' : '' }}" id="{{ $panel['id'] }}" role="tabpanel">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Periodo</th>
                                                <th class="text-end">Ventas</th>
                                                <th class="text-end">Monto ventas</th>
                                                <th class="text-end">Cuotas cobradas</th>
                                                <th class="text-end">Monto rentas</th>
                                                <th class="text-end">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($panel['rows'] as $row)
                                                <tr>
                                                    <td>{{ $row['label'] }}</td>
                                                    <td class="text-end">{{ $row['sales_count'] }}</td>
                                                    <td class="text-end">USD {{ number_format($row['sales_amount'], 2) }}</td>
                                                    <td class="text-end">{{ $row['rental_count'] }}</td>
                                                    <td class="text-end">USD {{ number_format($row['rental_amount'], 2) }}</td>
                                                    <td class="text-end fw-semibold">USD {{ number_format($row['total_amount'], 2) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="6" class="text-secondary">Todavia no hay datos para este periodo.</td></tr>
                                            @endforelse
                                        </tbody>
                                        @if ($panel['rows']->isNotEmpty())
                                            <tfoot>
                                                <tr class="table-light fw-semibold">
                                                    <td>Total</td>
                                                    <td class="text-end">{{ $panel['rows']->sum('sales_count') }}</td>
                                                    <td class="text-end">USD {{ number_format($panel['rows']->sum('sales_amount'), 2) }}</td>
                                                    <td class="text-end">{{ $panel['rows']->sum('rental_count') }}</td>
                                                    <td class="text-end">USD {{ number_format($panel['rows']->sum('rental_amount'), 2) }}</td>
                                                    <td class="text-end">USD {{ number_format($panel['rows']->sum('total_amount'), 2) }}</td>
                                                </tr>
                                            </tfoot>
                                        @endif
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Presupuestos por estado</div>
                @if ($quotesByStatus->isEmpty())
                    <div class="list-group list-group-flush"><div class="list-group-item text-secondary">Todavia no hay presupuestos.</div></div>
                @else
                    <div class="chart-canvas-wrap"><canvas id="statusChart"></canvas></div>
                @endif
            </div>
        </div>
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Contactos por categoria</div>
                @if ($contactsByCategory->isEmpty())
                    <div class="list-group list-group-flush"><div class="list-group-item text-secondary">Todavia no hay contactos.</div></div>
                @else
                    <div class="chart-canvas-wrap"><canvas id="categoryChart"></canvas></div>
                @endif
            </div>
        </div>
    </div>

    @if ($showActiveRentals)
    <div class="row g-4 mt-1">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                    <span>Rentas activas</span>
                    @if ($overdueInstallmentsCount > 0)
                        <span class="badge text-bg-danger rounded-pill">{{ $overdueInstallmentsCount }} {{ $overdueInstallmentsCount === 1 ? 'cuota vencida' : 'cuotas vencidas' }}</span>
                    @endif
                </div>
                <div class="list-group list-group-flush js-active-rentals">
                    @forelse ($activeRentals as $row)
                        <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
                            <div class="flex-grow-1">
                                <a class="fw-semibold text-decoration-none" href="{{ route('quotes.show', $row['quote']) }}">{{ $row['quote']->title }}</a>
                                <div class="small text-secondary">{{ $row['quote']->contact?->full_name }}{{ $row['quote']->contact?->company ? ' - '.$row['quote']->contact->company : '' }}</div>
                                <div class="small text-secondary d-flex align-items-center gap-2 flex-wrap">
                                    @if ($row['next'])
                                        <span>Cuota {{ $row['next']->number }}/{{ $row['total_count'] }} - {{ $row['quote']->currency }} {{ number_format((float) $row['next']->amount, 2) }}</span>
                                        @if ($row['days_until_due'] < 0)
                                            <span class="badge text-bg-danger rounded-pill">Vencida hace {{ abs($row['days_until_due']) }} {{ abs($row['days_until_due']) === 1 ? 'dia' : 'dias' }}</span>
                                        @elseif ($row['days_until_due'] === 0)
                                            <span class="badge text-bg-warning rounded-pill">Vence hoy</span>
                                        @elseif ($row['days_until_due'] <= 7)
                                            <span class="badge text-bg-warning rounded-pill">Vence en {{ $row['days_until_due'] }} dias</span>
                                        @elseif ($row['next']->due_date)
                                            <span>- vence {{ $row['next']->due_date->format('d/m/Y') }}</span>
                                        @endif
                                    @else
                                        <span>Todas las cuotas cobradas ({{ $row['paid_count'] }}/{{ $row['total_count'] }})</span>
                                    @endif
                                </div>
                                <div class="spark-bar-track" style="max-width: 220px;"><div class="spark-bar-fill" style="width: {{ $row['total_count'] > 0 ? round($row['paid_count'] / $row['total_count'] * 100) : 0 }}%; background: #1baf7a;"></div></div>
                            </div>
                            @if ($row['next'])
                                <button type="button" class="btn btn-sm {{ $row['days_until_due'] < 0 ? 'btn-danger' : 'btn-success' }} js-advance-installment" data-url="{{ route('quote-installments.toggle', $row['next']) }}">Avanzar</button>
                            @else
                                <span class="badge text-bg-success rounded-pill">Completo</span>
                            @endif
                        </div>
                    @empty
                        <div class="list-group-item text-secondary">No hay rentas activas.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="row g-4 mt-1">
        <div class="{{ $isCurrentYear ? 'col-12 col-xl-4' : 'col-12' }}">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Ranking de vendedores</div>
                <div class="list-group list-group-flush">
                    @forelse ($sellerRanking as $i => $row)
                        <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-pill {{ $i === 0 ? 'text-bg-warning' : 'text-bg-light' }}">#{{ $i + 1 }}</span>
                                <div>
                                    <div class="fw-semibold">{{ $row['user']?->name ?: 'Sin usuario' }}</div>
                                    <div class="small text-secondary">{{ $row['deals'] }} {{ $row['deals'] === 1 ? 'venta' : 'ventas' }}</div>
                                </div>
                            </div>
                            <strong class="text-nowrap">USD {{ number_format($row['amount'], 2) }}</strong>
                        </div>
                    @empty
                        <div class="list-group-item text-secondary">Todavia no hay ventas cerradas.</div>
                    @endforelse
                </div>
            </div>
        </div>
        @if ($isCurrentYear)
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Ultimos clientes activos</div>
                <div class="list-group list-group-flush">
                    @forelse ($recentActiveContacts as $activity)
                        <a class="list-group-item list-group-item-action js-open-contact-modal" href="{{ route('contacts.show', $activity->contact) }}" data-contact-modal="sheet" data-contact-id="{{ $activity->contact->id }}" data-contact-name="{{ $activity->contact->full_name }}">
                            <div class="d-flex justify-content-between gap-3">
                                <strong>{{ $activity->contact?->full_name }}</strong>
                                <span class="badge text-bg-light">{{ \App\Models\ContactActivity::TYPES[$activity->type] ?? $activity->type }}</span>
                            </div>
                            <div class="small text-secondary">{{ $activity->contact?->company }}</div>
                            <div class="small text-secondary">{{ $activity->activity_at?->format('d/m/Y H:i') }}</div>
                        </a>
                    @empty
                        <div class="list-group-item text-secondary">Sin actividad reciente.</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Tareas pendientes</div>
                <div class="list-group list-group-flush">
                    @forelse ($pendingTasks as $task)
                        @php $isOverdue = $task->activity_at && $task->activity_at->isPast(); @endphp
                        <a class="list-group-item list-group-item-action js-open-contact-modal" href="{{ route('contacts.show', $task->contact) }}" data-contact-modal="sheet" data-contact-id="{{ $task->contact->id }}" data-contact-name="{{ $task->contact->full_name }}">
                            <div class="d-flex justify-content-between gap-3">
                                <strong>{{ $task->subject }}</strong>
                                @if ($isOverdue)
                                    <span class="badge text-bg-danger rounded-pill">Vencida</span>
                                @endif
                            </div>
                            <div class="small text-secondary">{{ $task->contact?->full_name }}</div>
                            <div class="small {{ $isOverdue ? 'text-danger fw-semibold' : 'text-secondary' }}">{{ $task->activity_at?->format('d/m/Y H:i') }}</div>
                        </a>
                    @empty
                        <div class="list-group-item text-secondary">Sin tareas pendientes.</div>
                    @endforelse
                </div>
            </div>
        </div>
        @endif
    </div>

    <div class="row g-4 mt-1">
        <div class="col-12 col-xl-6">
            @if ($isCurrentYear)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Ultimos presupuestos</span>
                    <a href="{{ route('quotes.index') }}" class="small text-decoration-none">Ver todos <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($recentQuotes as $quote)
                        <a class="list-group-item list-group-item-action" href="{{ route('quotes.show', $quote) }}">
                            <div class="d-flex justify-content-between gap-3">
                                <strong>{{ $quote->title }}</strong>
                                <span>{{ $quote->amount_label }}</span>
                            </div>
                            <div class="small text-secondary d-flex align-items-center gap-2 mt-1">
                                <span>{{ $quote->contact?->full_name }}{{ $quote->contact?->company ? ' - '.$quote->contact->company : '' }}</span>
                                <span class="badge badge-stage rounded-pill">{{ $quote->status_label }}</span>
                                <span class="badge rounded-pill {{ $quote->is_rental ? 'text-bg-info' : 'text-bg-light' }}">{{ $quote->type_label }}</span>
                                @if ($quote->sent_at)
                                    <span>{{ $quote->sent_at->format('d/m/Y') }}</span>
                                @endif
                            </div>
                            @if ($quote->products->isNotEmpty())
                                <div class="small text-secondary mt-1">{{ $quote->products->pluck('name')->take(3)->implode(', ') }}</div>
                            @endif
                        </a>
                    @empty
                        <div class="list-group-item text-secondary">Sin presupuestos recientes.</div>
                    @endforelse
                </div>
            </div>
            @endif
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Ventas de {{ $selectedYear }}</span>
                    <a href="{{ route('quotes.index', ['status' => 'approved', 'is_rental' => 0]) }}" class="small text-decoration-none">Ver todas <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($recentSales as $sale)
                        <a class="list-group-item list-group-item-action" href="{{ route('quotes.show', $sale) }}">
                            <div class="d-flex justify-content-between gap-3">
                                <strong>{{ $sale->title }}</strong>
                                <span>{{ $sale->amount_label }}</span>
                            </div>
                            <div class="small text-secondary d-flex align-items-center gap-2 mt-1">
                                <span>{{ $sale->contact?->full_name }}{{ $sale->contact?->company ? ' - '.$sale->contact->company : '' }}</span>
                                <span class="badge text-bg-success rounded-pill">Vendido</span>
                                @if ($sale->sent_at)
                                    <span>{{ $sale->sent_at->format('d/m/Y') }}</span>
                                @endif
                            </div>
                            @if ($sale->products->isNotEmpty())
                                <div class="small text-secondary mt-1">{{ $sale->products->pluck('name')->take(3)->implode(', ') }}</div>
                            @endif
                        </a>
                    @empty
                        <div class="list-group-item text-secondary">Sin ventas recientes.</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Productos vendidos</div>
                <div class="list-group list-group-flush">
                    @php $maxSold = $productSales->max('quantity') ?: 1; @endphp
                    @forelse ($productSales as $product)
                        <div class="list-group-item d-flex justify-content-between gap-3 align-items-center">
                            <div class="flex-grow-1">
                                <span>{{ $product->name }}</span>
                                <div class="spark-bar-track"><div class="spark-bar-fill" style="width: {{ round(((float) $product->quantity / $maxSold) * 100) }}%;"></div></div>
                            </div>
                            <strong class="text-nowrap">{{ rtrim(rtrim(number_format((float) $product->quantity, 2, '.', ''), '0'), '.') }} unidades - {{ $product->quotes_count }} ventas</strong>
                        </div>
                    @empty
                        <div class="list-group-item text-secondary">Todavia no hay productos vendidos.</div>
                    @endforelse
                </div>
            </div>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Productos en renta</div>
                <div class="list-group list-group-flush">
                    @forelse ($productRentals as $product)
                        <div class="list-group-item">
                            <div class="fw-semibold">{{ $product['name'] }}</div>
                            <div class="small text-secondary">
                                @foreach ($product['rentals'] as $rental)
                                    {{ $rental['contact'] }}: {{ rtrim(rtrim(number_format((float) $rental['quantity'], 2, '.', ''), '0'), '.') }} unidades{{ $loop->last ? '' : ', ' }}
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="list-group-item text-secondary">Todavia no hay productos en renta.</div>
                    @endforelse
                </div>
            </div>
            @if ($isCurrentYear)
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Ultimas campanas</div>
                <div class="list-group list-group-flush">
                    @forelse ($recentCampaigns as $campaign)
                        <a class="list-group-item list-group-item-action" href="{{ route('email-campaigns.show', $campaign) }}">
                            <div class="d-flex justify-content-between gap-3">
                                <strong>{{ $campaign->name }}</strong>
                                <span>{{ $campaign->status_label }}</span>
                            </div>
                            <div class="small text-secondary">{{ $campaign->sent_count }} enviados - {{ $campaign->failed_count }} errores</div>
                        </a>
                    @empty
                        <div class="list-group-item text-secondary">Sin campanas recientes.</div>
                    @endforelse
                </div>
            </div>
            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const palette = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#4a3aa7', '#e34948'];
            const ink = '#52514e';
            const grid = '#e1e0d9';
            Chart.defaults.font.family = "system-ui, -apple-system, 'Segoe UI', sans-serif";
            Chart.defaults.color = ink;
            Chart.defaults.plugins.legend.labels.usePointStyle = true;
            Chart.defaults.plugins.legend.labels.boxWidth = 8;
            Chart.defaults.plugins.legend.labels.boxHeight = 8;

            const trendLabels = @json($quotesTrend->pluck('label'));
            const trendTotal = @json($quotesTrend->pluck('total'));
            const trendWon = @json($quotesTrend->pluck('won'));

            new Chart(document.getElementById('quotesTrendChart'), {
                type: 'bar',
                data: {
                    labels: trendLabels,
                    datasets: [
                        { label: 'Presupuestos', data: trendTotal, backgroundColor: palette[0], borderRadius: 4, maxBarThickness: 28 },
                        { label: 'Vendidos', data: trendWon, backgroundColor: palette[1], borderRadius: 4, maxBarThickness: 28 },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top', align: 'end' } },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: grid } },
                    },
                },
            });

            const rentalIncomeLabels = @json($rentalIncomeTrend->pluck('label'));
            const rentalIncomeAmounts = @json($rentalIncomeTrend->pluck('amount'));

            new Chart(document.getElementById('rentalIncomeChart'), {
                type: 'bar',
                data: {
                    labels: rentalIncomeLabels,
                    datasets: [{
                        label: 'Cobrado (USD)',
                        data: rentalIncomeAmounts,
                        backgroundColor: palette[3],
                        borderRadius: 4,
                        maxBarThickness: 36,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `USD ${ctx.parsed.y.toLocaleString('es-AR', { minimumFractionDigits: 2 })}`,
                            },
                        },
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, grid: { color: grid }, ticks: { callback: (value) => 'USD ' + value.toLocaleString('es-AR') } },
                    },
                },
            });

            @if ($quotesByStatus->isNotEmpty())
                const statusLabels = @json($quotesByStatus->map(fn ($row) => \App\Models\Quote::STATUSES[$row->status] ?? $row->status));
                const statusCounts = @json($quotesByStatus->pluck('total'));
                const statusAmounts = @json($quotesByStatus->pluck('amount'));

                new Chart(document.getElementById('statusChart'), {
                    type: 'bar',
                    data: {
                        labels: statusLabels,
                        datasets: [{
                            label: 'Monto (USD)',
                            data: statusAmounts,
                            backgroundColor: statusLabels.map((_, i) => palette[i % palette.length]),
                            borderRadius: 4,
                            maxBarThickness: 26,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => {
                                        const count = statusCounts[ctx.dataIndex];
                                        return `USD ${ctx.parsed.x.toLocaleString('es-AR', { minimumFractionDigits: 2 })} (${count} presupuesto${count === 1 ? '' : 's'})`;
                                    },
                                },
                            },
                        },
                        scales: {
                            x: { beginAtZero: true, grid: { color: grid } },
                            y: { grid: { display: false } },
                        },
                    },
                });
            @endif

            @if ($contactsByCategory->isNotEmpty())
                const categoryLabels = @json($contactsByCategory->pluck('category'));
                const categoryCounts = @json($contactsByCategory->pluck('total'));

                new Chart(document.getElementById('categoryChart'), {
                    type: 'doughnut',
                    data: {
                        labels: categoryLabels,
                        datasets: [{
                            data: categoryCounts,
                            backgroundColor: categoryLabels.map((_, i) => palette[i % palette.length]),
                            borderColor: '#ffffff',
                            borderWidth: 2,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '62%',
                        plugins: { legend: { position: 'right' } },
                    },
                });
            @endif

            document.addEventListener('click', async (event) => {
                const btn = event.target.closest('.js-advance-installment');
                if (!btn) return;
                event.preventDefault();
                btn.disabled = true;

                try {
                    const toggleResponse = await fetch(btn.dataset.url, {
                        method: 'PATCH',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                    });
                    if (! toggleResponse.ok) {
                        throw new Error('No se pudo actualizar la cuota.');
                    }

                    const pageResponse = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    const html = await pageResponse.text();
                    const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('.js-active-rentals');
                    const current = document.querySelector('.js-active-rentals');
                    if (fresh && current) current.innerHTML = fresh.innerHTML;
                } catch (error) {
                    alert(error.message);
                    btn.disabled = false;
                }
            });
        });
    </script>
</x-layouts.app>
