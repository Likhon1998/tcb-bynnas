<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $sale->reference_number }} — {{ $mode === 'pdf' ? 'PDF' : __('Print') }}</title>
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800" rel="stylesheet" />
    <style>
        body { font-family: Manrope, system-ui, sans-serif; color: #1f2a24; margin: 0; padding: 28px; }
        h1 { margin: 0; font-size: 26px; }
        .muted { color: #66756c; font-size: 13px; }
        .header { display:flex; justify-content:space-between; gap:24px; border-bottom:2px solid #d7e3db; padding-bottom:14px; margin-bottom:20px; }
        .grid { display:grid; grid-template-columns:1fr 1fr; gap:12px 24px; margin-bottom:20px; }
        .label { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:#7d8c84; }
        .value { margin-top:4px; font-weight:700; }
        table { width:100%; border-collapse:collapse; margin-bottom:18px; }
        th, td { border:1px solid #d7e3db; padding:10px 12px; text-align:left; font-size:13px; }
        th { background:#f3f8f4; font-size:11px; text-transform:uppercase; letter-spacing:.06em; }
        .actions { margin-bottom:16px; }
        .actions button { border:0; background:#1f2a24; color:#fff; border-radius:12px; padding:10px 16px; font-weight:700; cursor:pointer; }
        .totals { text-align:right; font-weight:800; }
        @media print { .actions { display:none; } body { padding:0; } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">{{ $mode === 'pdf' ? __('Print / Save as PDF') : __('Print slip') }}</button>
    </div>

    <div class="header">
        <div>
            <div class="label">TCB Inventory</div>
            <h1>{{ $sale->reference_number }}</h1>
            <p class="muted">{{ $sale->transaction_type->label() }} {{ __('slip') }}</p>
        </div>
        <div style="text-align:right">
            <div class="label">{{ __('Status') }}</div>
            <div class="value">{{ $sale->status->label() }}</div>
            <p class="muted">{{ $sale->sale_date?->format('d M Y') }}</p>
        </div>
    </div>

    <div class="grid">
        <div><div class="label">{{ __('Location') }}</div><div class="value">{{ $sale->location?->name }}</div></div>
        <div><div class="label">{{ __('Workers / staff names') }}</div><div class="value">{{ $sale->responsible_employee ?: '—' }}</div></div>
        <div><div class="label">{{ __('Type') }}</div><div class="value">{{ $sale->transaction_type->label() }}</div></div>
        <div><div class="label">{{ __('Date') }}</div><div class="value">{{ $sale->sale_date?->format('d M Y') }}</div></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ __('Product') }}</th>
                <th>{{ __('Unit') }}</th>
                <th>{{ __('Qty') }}</th>
                <th>{{ __('Unit price') }}</th>
                <th>{{ __('Total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>{{ $item->product?->name }}<div class="muted">{{ $item->product?->sku }}</div></td>
                    <td>{{ $item->unit_name ?: '—' }}</td>
                    <td>{{ number_format((float) $item->quantity, 3) }}</td>
                    <td>{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td>{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div>{{ __('Subtotal') }}: {{ number_format((float) $sale->subtotal, 2) }}</div>
        <div>{{ __('Discount') }}: {{ number_format((float) $sale->discount_amount, 2) }}</div>
        <div>{{ __('Total') }}: {{ number_format((float) $sale->total_amount, 2) }}</div>
        @unless ($sale->transaction_type->isRevenue())
            <div class="muted">{{ __('Distribution — inventory stock out only') }}</div>
        @endunless
    </div>

    @if ($sale->notes)
        <div style="margin-top:18px">
            <div class="label">{{ __('Notes') }}</div>
            <div class="value" style="font-weight:500">{{ $sale->notes }}</div>
        </div>
    @endif

    @if ($mode === 'pdf')
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 250));</script>
    @endif
</body>
</html>