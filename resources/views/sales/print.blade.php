@php
    $appName = config('app.name', 'BYNNAS TCB');
    $logoSrc = asset('images/bynnas-tcb-logo.png');
    $markSrc = asset('images/bynnas-tcb-mark.png');
    $generatedAt = now()->translatedFormat('d M Y, H:i');
    $workerNames = $sale->workers?->pluck('name')->filter()->values() ?? collect();
    $isRevenue = $sale->transaction_type?->isRevenue() ?? true;
    $docTitle = $isRevenue ? __('Sales receipt') : __('Distribution slip');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $sale->reference_number }} — {{ $mode === 'pdf' ? 'PDF' : __('Receipt') }}</title>
    <link href="https://fonts.bunny.net/css?family=noto-sans-bengali:400,500,600,700,800|plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    <style>
        :root {
            --brand: #05361e;
            --brand-mid: #0d5c34;
            --ink: #1e2b3a;
            --muted: #6a7b8d;
            --line: #d7e0da;
            --surface: #f4f7f5;
            --accent: #c40000;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            color: var(--ink);
            font-family: "Noto Sans Bengali", "Plus Jakarta Sans", system-ui, sans-serif;
            background: #eef1ef;
        }
        .actions { max-width: 820px; margin: 0 auto 14px; }
        .actions button {
            border: 1px solid var(--brand);
            background: var(--brand);
            color: #fff;
            border-radius: 8px;
            padding: 10px 16px;
            font-weight: 700;
            cursor: pointer;
        }
        .receipt {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }
        .letterhead {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 16px 22px;
            background: #ffffff;
            border-bottom: 1px solid var(--line);
        }
        .logo {
            display: block;
            height: 56px;
            width: auto;
            max-width: min(360px, 58vw);
            object-fit: contain;
            object-position: left center;
            image-rendering: auto;
            -ms-interpolation-mode: bicubic;
        }
        .brand-right {
            text-align: right;
            flex-shrink: 0;
        }
        .doc-type {
            margin: 0;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--accent);
        }
        .doc-ref {
            margin: 4px 0 0;
            font-size: 15px;
            font-weight: 800;
            color: var(--brand);
        }
        .accent-bar {
            height: 4px;
            background: linear-gradient(90deg, var(--brand-mid), var(--brand) 55%, var(--accent));
        }
        .body { padding: 20px 22px 22px; }
        .title-row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-end;
            padding-bottom: 14px;
            border-bottom: 2px solid var(--brand);
            margin-bottom: 16px;
        }
        .eyebrow {
            margin: 0 0 4px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--accent);
        }
        h1 {
            margin: 0;
            font-size: 22px;
            color: var(--brand);
            letter-spacing: -0.02em;
        }
        .status-chip {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            background: var(--surface);
            color: var(--brand);
            border: 1px solid var(--line);
            white-space: nowrap;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 18px;
            margin-bottom: 18px;
            padding: 14px 16px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 12px;
        }
        .info-item .label {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .info-item .value {
            margin-top: 3px;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ink);
            word-break: break-word;
        }
        .section-label {
            margin: 0 0 8px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--brand);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        th, td {
            border: 1px solid var(--line);
            padding: 9px 10px;
            text-align: left;
            font-size: 12.5px;
            vertical-align: top;
        }
        th {
            background: var(--brand);
            color: #fff;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        th.num, td.num { text-align: right; font-variant-numeric: tabular-nums; }
        tbody tr:nth-child(even) td { background: #f8faf9; }
        .sku {
            margin-top: 2px;
            font-size: 11px;
            color: var(--muted);
            font-weight: 600;
        }
        .totals-wrap {
            display: flex;
            justify-content: flex-end;
            margin-top: 4px;
        }
        .totals {
            width: min(100%, 280px);
            border: 1px solid var(--line);
            border-radius: 12px;
            overflow: hidden;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 9px 14px;
            font-size: 13px;
            font-weight: 700;
            border-bottom: 1px solid var(--line);
            background: #fff;
        }
        .totals-row:last-child { border-bottom: 0; }
        .totals-row.grand {
            background: var(--brand);
            color: #fff;
            font-size: 15px;
            font-weight: 800;
        }
        .totals-row .muted-label { color: var(--muted); font-weight: 700; }
        .totals-row.grand .muted-label { color: #d7ebe0; }
        .note-box {
            margin-top: 16px;
            padding: 12px 14px;
            border-radius: 0 10px 10px 0;
            border-left: 3px solid var(--accent);
            background: #fff8f8;
        }
        .note-box .label {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--accent);
        }
        .note-box .value {
            margin-top: 4px;
            font-size: 13px;
            font-weight: 600;
            color: var(--ink);
            line-height: 1.45;
        }
        .footer {
            margin-top: 22px;
            padding-top: 14px;
            border-top: 1px dashed var(--line);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        .sign {
            text-align: center;
            padding-top: 36px;
        }
        .sign-line {
            border-top: 1px solid var(--ink);
            margin: 0 auto;
            width: 70%;
            padding-top: 8px;
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        .footnote {
            margin-top: 16px;
            text-align: center;
            font-size: 11px;
            color: var(--muted);
            font-weight: 600;
        }
        .hint {
            margin-top: 8px;
            font-size: 11px;
            color: var(--muted);
            font-weight: 600;
        }
        @media (max-width: 640px) {
            .letterhead { flex-direction: column; align-items: flex-start; }
            .brand-right { text-align: left; }
            .logo { height: 48px; max-width: 100%; }
            .info-grid { grid-template-columns: 1fr; }
            .footer { grid-template-columns: 1fr; }
        }
        @media print {
            body { padding: 0; background: #fff; }
            .actions { display: none; }
            .receipt {
                max-width: none;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }
            .logo { height: 52px; max-width: 320px; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">{{ $mode === 'pdf' ? __('Print / Save as PDF') : __('Print receipt') }}</button>
    </div>

    <article class="receipt">
        <header class="letterhead">
            <img
                class="logo"
                src="{{ $logoSrc }}"
                alt="{{ $appName }}"
                width="360"
                height="87"
                decoding="sync"
                onerror="this.onerror=null;this.src='{{ $markSrc }}';"
            >
            <div class="brand-right">
                <p class="doc-type">{{ $docTitle }}</p>
                <p class="doc-ref">{{ $sale->reference_number }}</p>
            </div>
        </header>
        <div class="accent-bar" aria-hidden="true"></div>

        <div class="body">
            <div class="title-row">
                <div>
                    <p class="eyebrow">{{ __('Receipt') }}</p>
                    <h1>{{ $sale->transaction_type->label() }}</h1>
                    <p class="hint">{{ __('Generated :datetime', ['datetime' => $generatedAt]) }}</p>
                </div>
                <span class="status-chip">{{ $sale->status->label() }}</span>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <div class="label">{{ __('Date') }}</div>
                    <div class="value">{{ $sale->sale_date?->translatedFormat('d M Y') ?: '—' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">{{ __('Location') }}</div>
                    <div class="value">{{ $sale->location?->name ?: '—' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">{{ __('Type') }}</div>
                    <div class="value">{{ $sale->transaction_type->label() }}</div>
                </div>
                <div class="info-item">
                    <div class="label">{{ __('Reference') }}</div>
                    <div class="value">{{ $sale->reference_number }}</div>
                </div>
                @if ($sale->customer_name || $sale->customer_phone)
                    <div class="info-item">
                        <div class="label">{{ __('Customer') }}</div>
                        <div class="value">
                            {{ $sale->customer_name ?: '—' }}
                            @if ($sale->customer_phone)
                                <div class="sku">{{ $sale->customer_phone }}</div>
                            @endif
                        </div>
                    </div>
                @endif
                <div class="info-item">
                    <div class="label">{{ __('Workers / staff names') }}</div>
                    <div class="value">
                        {{ $sale->responsible_employee ?: ($workerNames->isNotEmpty() ? $workerNames->implode(', ') : '—') }}
                        @if ($sale->responsible_employee && $workerNames->isNotEmpty())
                            <div class="sku">{{ $workerNames->implode(', ') }}</div>
                        @endif
                    </div>
                </div>
                <div class="info-item">
                    <div class="label">{{ __('Created by') }}</div>
                    <div class="value">{{ $sale->creator?->name ?: '—' }}</div>
                </div>
            </div>

            <p class="section-label">{{ __('Line items') }}</p>
            <table>
                <thead>
                    <tr>
                        <th style="width:2.5rem">#</th>
                        <th>{{ __('Product') }}</th>
                        <th>{{ __('Unit') }}</th>
                        <th class="num">{{ __('Qty') }}</th>
                        <th class="num">{{ __('Unit price') }}</th>
                        <th class="num">{{ __('Total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $index => $item)
                        <tr>
                            <td class="num">{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $item->product?->name ?: '—' }}</strong>
                                @if ($item->product?->sku)
                                    <div class="sku">{{ $item->product->sku }}</div>
                                @endif
                            </td>
                            <td>{{ $item->unit_name ?: $item->product?->unit?->abbreviation ?: '—' }}</td>
                            <td class="num">{{ $item->product?->formatStockBreakdown($item->quantity) ?: \App\Support\QuantityMeasure::formatPlain($item->quantity) }}</td>
                            <td class="num">{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="num"><strong>{{ number_format((float) $item->line_total, 2) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="totals-wrap">
                <div class="totals">
                    <div class="totals-row">
                        <span class="muted-label">{{ __('Subtotal') }}</span>
                        <span>{{ number_format((float) $sale->subtotal, 2) }}</span>
                    </div>
                    <div class="totals-row">
                        <span class="muted-label">{{ __('Discount') }}</span>
                        <span>{{ number_format((float) $sale->discount_amount, 2) }}</span>
                    </div>
                    <div class="totals-row grand">
                        <span class="muted-label">{{ __('Total') }}</span>
                        <span>{{ number_format((float) $sale->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>

            @unless ($isRevenue)
                <p class="hint">{{ __('Distribution — inventory stock out only') }}</p>
            @endunless

            @if ($sale->notes)
                <div class="note-box">
                    <div class="label">{{ __('Notes') }}</div>
                    <div class="value">{{ $sale->notes }}</div>
                </div>
            @endif

            <div class="footer">
                <div class="sign">
                    <div class="sign-line">{{ __('Prepared by') }}</div>
                </div>
                <div class="sign">
                    <div class="sign-line">{{ __('Received by') }}</div>
                </div>
            </div>

            <p class="footnote">
                {{ __('Totals use the unit price saved on each line.') }}
            </p>
        </div>
    </article>

    @if ($mode === 'pdf')
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 250));</script>
    @endif
</body>
</html>
