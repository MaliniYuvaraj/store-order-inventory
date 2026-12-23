<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $order->order_number }} — {{ $storeName }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f4f6f9;
            color: #1e293b;
            margin: 0;
            padding: 24px;
        }
        .sheet {
            max-width: 760px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 28px 32px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
        }
        .toolbar {
            max-width: 760px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }
        .btn {
            border: 0;
            border-radius: 7px;
            padding: 9px 16px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .btn-primary { background: #1d4ed8; color: #fff; }
        .btn-outline { background: #fff; color: #334155; border: 1px solid #cbd5e1; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            margin-bottom: 18px;
        }
        th, td {
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        th { background: #f1f5f9; font-size: 12.5px; text-transform: uppercase; letter-spacing: 0.02em; color: #475569; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .totals {
            margin-left: auto;
            width: 310px;
            font-size: 14px;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
        }
        .totals-row.grand {
            border-top: 2px solid #0f172a;
            margin-top: 6px;
            padding-top: 8px;
            font-size: 17px;
            font-weight: 700;
        }
        .footer {
            margin-top: 26px;
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
            font-size: 12.5px;
            color: #64748b;
            text-align: center;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { border: 0; box-shadow: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('billing.index') }}" class="btn btn-outline">&larr; Back to Billing</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1 style="margin:0 0 4px;font-size:22px;">{{ $storeName }}</h1>
                <div style="font-size:13px;color:#475569;">
                    @if($storeAddress) {{ $storeAddress }}<br> @endif
                    @if($storePhone) Phone: {{ $storePhone }} @endif
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:12px;text-transform:uppercase;color:#64748b;font-weight:600;">Tax Invoice</div>
                <div style="font-size:18px;font-weight:700;">{{ $order->order_number }}</div>
                <div style="font-size:13px;color:#475569;">{{ $order->created_at?->format('d M Y, h:i A') }}</div>
            </div>
        </div>

        <div class="meta-grid">
            <div>
                <div style="font-size:12px;color:#64748b;font-weight:600;text-transform:uppercase;">Billed To</div>
                <div style="font-weight:700;margin-top:3px;">{{ $order->customer->name }}</div>
                <div style="color:#475569;">{{ $order->customer->email }}</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:12px;color:#64748b;font-weight:600;text-transform:uppercase;">Order Details</div>
                <div style="margin-top:3px;">Counter: <strong>{{ $order->counter_name ?? 'Counter-1' }}</strong></div>
                <div>Status: <strong style="text-transform:capitalize;">{{ $order->status }}</strong></div>
                <div style="font-size:12px;color:#64748b;margin-top:2px;">
                    @if($order->confirmation_sent_at)
                        Confirmation emailed: {{ $order->confirmation_sent_at->format('d M Y, h:i A') }}
                    @else
                        Confirmation email queued
                    @endif
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th class="num">Qty</th>
                    <th class="num">Unit Price</th>
                    <th class="num">Tax %</th>
                    <th class="num">Tax Amt</th>
                    <th class="num">Line Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $item->product_name }}</strong>
                            <div style="font-size:12px;color:#64748b;">{{ $item->product_code }}</div>
                        </td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ $currencySymbol }}{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="num">{{ number_format((float) $item->tax_percentage, 2) }}%</td>
                        <td class="num">{{ $currencySymbol }}{{ number_format((float) $item->line_tax, 2) }}</td>
                        <td class="num"><strong>{{ $currencySymbol }}{{ number_format((float) $item->line_total, 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="totals-row">
                <span>Subtotal</span>
                <span>{{ $currencySymbol }}{{ number_format((float) $order->subtotal, 2) }}</span>
            </div>
            <div class="totals-row">
                <span>Total Tax</span>
                <span>{{ $currencySymbol }}{{ number_format((float) $order->tax_amount, 2) }}</span>
            </div>
            <div class="totals-row grand">
                <span>Grand Total</span>
                <span>{{ $currencySymbol }}{{ number_format((float) $order->grand_total, 2) }}</span>
            </div>
            @if($order->amount_paid !== null)
                <div class="totals-row" style="margin-top:8px;color:#475569;">
                    <span>Amount Paid</span>
                    <span>{{ $currencySymbol }}{{ number_format((float) $order->amount_paid, 2) }}</span>
                </div>
                <div class="totals-row" style="color:#475569;">
                    <span>Balance Returned</span>
                    <span>{{ $currencySymbol }}{{ number_format((float) $order->balance_returned, 2) }}</span>
                </div>
                @if($changeBreakdown)
                    <div style="font-size:12px;color:#64748b;text-align:right;margin-top:2px;">
                        {{ $changeBreakdown['formatted'] }}
                    </div>
                @endif
            @endif
        </div>

        <div class="footer">
            Thank you for shopping at {{ $storeName }}!
        </div>
    </div>
</body>
</html>
