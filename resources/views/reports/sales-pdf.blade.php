<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reporte de Ventas {{ $year }}</title>
<style>
    @page { margin: 16mm 12mm; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #17212b; font-size: 10px; }
    header { border-bottom: 3px solid #0f766e; padding-bottom: 8px; margin-bottom: 14px; }
    header h1 { margin: 0; font-size: 18px; color: #0f766e; }
    header .meta { font-size: 9px; color: #64748b; margin-top: 4px; }
    table.summary { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
    table.summary td { width: 25%; background: #f0fdfa; border: 1px solid #ccfbf1; padding: 8px 10px; }
    table.summary .label { font-size: 8px; text-transform: uppercase; letter-spacing: .04em; color: #0f766e; font-weight: bold; display: block; }
    table.summary .value { font-size: 14px; font-weight: bold; margin-top: 3px; display: block; }
    .month-block { margin-bottom: 16px; }
    .month-title { font-size: 12px; background: #134e4a; color: #fff; padding: 5px 8px; border-radius: 3px; }
    .month-title .total { float: right; }
    .subtitle { font-size: 9px; font-weight: bold; color: #0f766e; margin: 8px 0 3px; }
    table.data { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    table.data th, table.data td { border: 1px solid #e2e8f0; padding: 3px 5px; text-align: left; font-size: 9px; }
    table.data th { background: #eef2f4; text-transform: uppercase; font-size: 8px; color: #475569; }
    td.num, th.num { text-align: right; white-space: nowrap; }
    footer { margin-top: 18px; font-size: 8px; color: #94a3b8; text-align: center; }
</style>
</head>
<body>
<header>
    <h1>CRM Netcamara &mdash; Reporte de Ventas {{ $year }}</h1>
    <div class="meta">Generado el {{ $generatedAt->format('d/m/Y H:i') }} &middot; Ventas por fecha de envio &middot; Rentas por vencimiento de cuota</div>
</header>

<table class="summary">
    <tr>
        <td><span class="label">Ventas</span><span class="value">{{ $totalDeals }} presupuestos</span></td>
        <td><span class="label">Monto ventas</span><span class="value">USD {{ number_format($totalSales, 2, ',', '.') }}</span></td>
        <td><span class="label">Rentas cobradas</span><span class="value">USD {{ number_format($totalRentals, 2, ',', '.') }}</span></td>
        <td><span class="label">Total anual</span><span class="value">USD {{ number_format($totalSales + $totalRentals, 2, ',', '.') }}</span></td>
    </tr>
</table>

@forelse ($months as $month)
    <div class="month-block">
        <div class="month-title">{{ $month['label'] }} {{ $year }}<span class="total">USD {{ number_format($month['sales_amount'] + $month['rentals_amount'], 2, ',', '.') }}</span></div>

        @if ($month['sales']->isNotEmpty())
            <div class="subtitle">Ventas ({{ $month['sales']->count() }} presupuestos) - USD {{ number_format($month['sales_amount'], 2, ',', '.') }}</div>
            <table class="data">
                <thead><tr><th>Fecha</th><th>Presupuesto</th><th>Cliente</th><th>Producto(s)</th><th class="num">Monto</th></tr></thead>
                <tbody>
                    @foreach ($month['sales'] as $quote)
                        <tr>
                            <td>{{ $quote->sent_at->format('d/m') }}</td>
                            <td>{{ $quote->title }}</td>
                            <td>{{ $quote->contact?->full_name ?: 'Sin contacto' }}{{ $quote->contact?->company ? ' ('.$quote->contact->company.')' : '' }}</td>
                            <td>{{ $quote->products->pluck('name')->implode(', ') }}</td>
                            <td class="num">USD {{ number_format((float) $quote->amount, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if ($month['rentals']->isNotEmpty())
            <div class="subtitle">Rentas cobradas ({{ $month['rentals']->count() }} cuotas) - USD {{ number_format($month['rentals_amount'], 2, ',', '.') }}</div>
            <table class="data">
                <thead><tr><th>Vencimiento</th><th>Presupuesto</th><th>Cliente</th><th>Cuota</th><th class="num">Monto</th></tr></thead>
                <tbody>
                    @foreach ($month['rentals'] as $installment)
                        <tr>
                            <td>{{ $installment->due_date->format('d/m') }}</td>
                            <td>{{ $installment->quote->title }}</td>
                            <td>{{ $installment->quote->contact?->full_name ?: 'Sin contacto' }}</td>
                            <td>{{ $installment->number }}</td>
                            <td class="num">USD {{ number_format((float) $installment->amount, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@empty
    <p>No hay datos de ventas ni rentas cobradas para {{ $year }}.</p>
@endforelse

<footer>CRM Netcamara &mdash; Reporte generado automaticamente desde el dashboard</footer>
</body>
</html>
