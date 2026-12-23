<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Confirmation — {{ $order->order_number }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; max-width: 640px; margin: 0 auto; padding: 24px;">
    <h2 style="margin: 0 0 4px 0; color: #111827;">{{ $storeName }}</h2>
    @if($storeAddress)
        <p style="margin: 0 0 16px 0; font-size: 13px; color: #6b7280;">{{ $storeAddress }}</p>
    @endif

    <p>Hello <strong>{{ $order->customer->name }}</strong>,</p>
    <p>Thank you for shopping with us! Your order <strong>{{ $order->order_number }}</strong> has been confirmed.</p>

    <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px;">
        <thead>
            <tr style="background: #f3f4f6; text-align: left;">
                <th style="padding: 8px; border: 1px solid #e5e7eb;">Product</th>
                <th style="padding: 8px; border: 1px solid #e5e7eb; text-align: right;">Qty</th>
                <th style="padding: 8px; border: 1px solid #e5e7eb; text-align: right;">Unit Price</th>
                <th style="padding: 8px; border: 1px solid #e5e7eb; text-align: right;">Tax %</th>
                <th style="padding: 8px; border: 1px solid #e5e7eb; text-align: right;">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td style="padding: 8px; border: 1px solid #e5e7eb;">
                        {{ $item->product_name }}
                        <span style="color: #6b7280; font-size: 12px;">({{ $item->product_code }})</span>
                    </td>
                    <td style="padding: 8px; border: 1px solid #e5e7eb; text-align: right;">{{ $item->quantity }}</td>
                    <td style="padding: 8px; border: 1px solid #e5e7eb; text-align: right;">{{ $currency }}{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td style="padding: 8px; border: 1px solid #e5e7eb; text-align: right;">{{ number_format((float) $item->tax_percentage, 2) }}%</td>
                    <td style="padding: 8px; border: 1px solid #e5e7eb; text-align: right;">{{ $currency }}{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="width: 100%; font-size: 14px; margin-top: 12px;">
        <tr>
            <td style="text-align: right; padding: 4px 8px;">Subtotal:</td>
            <td style="text-align: right; padding: 4px 8px; width: 140px;">{{ $currency }}{{ number_format((float) $order->subtotal, 2) }}</td>
        </tr>
        <tr>
            <td style="text-align: right; padding: 4px 8px;">Tax:</td>
            <td style="text-align: right; padding: 4px 8px;">{{ $currency }}{{ number_format((float) $order->tax_amount, 2) }}</td>
        </tr>
        <tr>
            <td style="text-align: right; padding: 6px 8px; font-weight: bold; font-size: 16px;">Grand Total:</td>
            <td style="text-align: right; padding: 6px 8px; font-weight: bold; font-size: 16px;">{{ $currency }}{{ number_format((float) $order->grand_total, 2) }}</td>
        </tr>
        @if($order->amount_paid !== null)
            <tr>
                <td style="text-align: right; padding: 4px 8px; color: #4b5563;">Amount Paid:</td>
                <td style="text-align: right; padding: 4px 8px; color: #4b5563;">{{ $currency }}{{ number_format((float) $order->amount_paid, 2) }}</td>
            </tr>
            <tr>
                <td style="text-align: right; padding: 4px 8px; color: #4b5563;">Balance Returned:</td>
                <td style="text-align: right; padding: 4px 8px; color: #4b5563;">{{ $currency }}{{ number_format((float) $order->balance_returned, 2) }}</td>
            </tr>
        @endif
    </table>

    <p style="margin-top: 24px; font-size: 12px; color: #6b7280;">
        Billing Counter: {{ $order->counter_name ?? 'Counter-1' }} | Date: {{ $order->created_at?->format('d M Y, h:i A') }}<br>
        Note: This confirmation is simulated via Laravel's queued job and log mailer for the mini-system assignment.
    </p>
</body>
</html>
