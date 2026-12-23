<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $storeName }} — Billing</title>
    <style>
        :root {
            --slate-900: #0f172a;
            --slate-800: #1e293b;
            --slate-700: #334155;
            --slate-600: #475569;
            --slate-500: #64748b;
            --slate-300: #cbd5e1;
            --slate-200: #e2e8f0;
            --slate-100: #f1f5f9;
            --slate-50: #f8fafc;
            --blue-600: #1d4ed8;
            --blue-700: #1e40af;
            --blue-50: #eff6ff;
            --green-600: #15803d;
            --green-700: #166534;
            --green-50: #f0fdf4;
            --amber-700: #b45309;
            --amber-500: #d97706;
            --amber-200: #fde68a;
            --amber-50: #fffbeb;
            --red-700: #b91c1c;
            --red-200: #fecaca;
            --red-50: #fef2f2;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f4f6f9;
            color: var(--slate-800);
            line-height: 1.45;
        }

        .topbar {
            background: var(--slate-800);
            color: #fff;
            padding: 14px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .topbar-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .topbar-title h1 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        .topbar-badge {
            font-size: 11px;
            background: rgba(255, 255, 255, 0.12);
            color: #e2e8f0;
            padding: 3px 8px;
            border-radius: 999px;
        }

        .topbar-controls {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .nav-tabs {
            display: flex;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            padding: 3px;
            gap: 2px;
        }

        .nav-tab {
            border: 0;
            background: transparent;
            color: #cbd5e1;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .nav-tab:hover { color: #fff; }
        .nav-tab.active {
            background: #fff;
            color: var(--slate-900);
            font-weight: 600;
        }

        .counter-select {
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 13px;
        }

        .counter-select option { color: var(--slate-900); }

        .container {
            max-width: 1180px;
            margin: 22px auto;
            padding: 0 20px 40px;
        }

        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        .grid-main {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 310px;
            gap: 20px;
            align-items: start;
        }

        @media (max-width: 900px) {
            .grid-main { grid-template-columns: 1fr; }
        }

        .card {
            background: #fff;
            border: 1px solid var(--slate-200);
            border-radius: 10px;
            padding: 18px 20px;
            margin-bottom: 18px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .card-title {
            margin: 0 0 12px;
            font-size: 14px;
            font-weight: 700;
            color: var(--slate-900);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .low-stock-card {
            background: var(--amber-50);
            border: 1.5px solid var(--amber-500);
            border-radius: 10px;
            padding: 16px 18px;
            margin-bottom: 18px;
        }

        .low-stock-card .card-title {
            color: var(--amber-700);
            margin-bottom: 10px;
        }

        .low-stock-list {
            list-style: none;
            margin: 0;
            padding: 0;
            font-size: 13px;
        }

        .low-stock-list li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            padding: 7px 0;
            border-bottom: 1px dashed var(--amber-200);
            color: #78350f;
        }

        .low-stock-list li:last-child { border-bottom: 0; }

        .stock-pill {
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .stock-pill.critical { background: var(--red-50); color: var(--red-700); border: 1px solid var(--red-200); }
        .stock-pill.low { background: #fef3c7; color: var(--amber-700); border: 1px solid var(--amber-200); }
        .stock-pill.ok { background: var(--green-50); color: var(--green-700); border: 1px solid #bbf7d0; }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        @media (max-width: 640px) {
            .form-row { grid-template-columns: 1fr; }
        }

        label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: var(--slate-600);
            margin-bottom: 5px;
        }

        input[type="text"],
        input[type="email"],
        input[type="number"],
        select {
            width: 100%;
            border: 1px solid var(--slate-300);
            border-radius: 7px;
            padding: 9px 11px;
            font-size: 14px;
            color: var(--slate-900);
            background: #fff;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        input:focus, select:focus {
            border-color: var(--blue-600);
            box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.12);
        }

        .hint {
            font-size: 12px;
            margin-top: 4px;
            color: var(--slate-500);
            min-height: 16px;
        }

        .hint.found { color: var(--green-700); font-weight: 500; }
        .hint.new { color: var(--blue-700); }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        thead th {
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: var(--slate-600);
            background: var(--slate-100);
            padding: 9px 10px;
            border-bottom: 1px solid var(--slate-200);
        }

        tbody td {
            padding: 9px 10px;
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        .num { text-align: right; font-variant-numeric: tabular-nums; }

        .btn {
            border: 0;
            border-radius: 7px;
            padding: 9px 16px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            text-decoration: none;
            transition: background 0.15s ease, opacity 0.15s ease;
        }

        .btn:disabled { opacity: 0.6; cursor: not-allowed; }
        .btn-primary { background: var(--blue-600); color: #fff; }
        .btn-primary:hover:not(:disabled) { background: var(--blue-700); }
        .btn-success { background: var(--green-600); color: #fff; font-size: 15px; padding: 13px 26px; width: 100%; }
        .btn-success:hover:not(:disabled) { background: var(--green-700); }
        .btn-outline { background: #fff; color: var(--slate-700); border: 1px solid var(--slate-300); }
        .btn-outline:hover:not(:disabled) { background: var(--slate-50); }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .btn-icon {
            background: transparent;
            border: 1px solid transparent;
            color: var(--slate-500);
            padding: 5px 8px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            line-height: 1;
        }
        .btn-icon:hover { background: var(--red-50); color: var(--red-700); }

        .table-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 12px;
            gap: 10px;
            flex-wrap: wrap;
        }

        .payment-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 240px;
            gap: 20px;
            align-items: start;
        }

        @media (max-width: 720px) {
            .payment-grid { grid-template-columns: 1fr; }
        }

        .summary-box {
            background: var(--blue-50);
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 14px 16px;
        }

        .summary-line {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            font-size: 14px;
            font-variant-numeric: tabular-nums;
        }

        .summary-line.total {
            border-top: 1px solid #93c5fd;
            margin-top: 6px;
            padding-top: 8px;
            font-size: 16px;
            font-weight: 700;
            color: var(--slate-900);
        }

        .balance-box {
            margin-top: 12px;
            background: #fff;
            border: 1px solid var(--slate-200);
            border-radius: 7px;
            padding: 10px 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            font-size: 13px;
        }

        .balance-box strong { color: var(--slate-900); }
        .balance-box .breakdown { color: var(--slate-600); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; }
        .balance-box.short { background: var(--red-50); border-color: var(--red-200); color: var(--red-700); }

        .generate-wrap {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding-top: 6px;
        }

        .generate-note {
            font-size: 12px;
            color: var(--slate-500);
            text-align: center;
        }

        .alert {
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 16px;
            font-size: 13.5px;
            display: none;
        }
        .alert.show { display: block; }
        .alert-error { background: var(--red-50); border: 1px solid var(--red-200); color: var(--red-700); }
        .alert-success { background: var(--green-50); border: 1px solid #bbf7d0; color: var(--green-700); }

        .bill-preview {
            background: #fff;
            border: 1.5px solid var(--green-600);
            border-radius: 10px;
            padding: 18px 20px;
            margin-bottom: 18px;
            display: none;
        }
        .bill-preview.show { display: block; }

        .bill-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--slate-200);
            padding-bottom: 12px;
            margin-bottom: 12px;
        }

        .chip-row {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 8px;
        }

        .chip {
            border: 1px solid var(--slate-300);
            background: var(--slate-50);
            color: var(--slate-700);
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 12px;
            cursor: pointer;
        }
        .chip:hover { background: var(--blue-50); border-color: var(--blue-600); color: var(--blue-700); }

        .order-card {
            border: 1px solid var(--slate-200);
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 12px;
            background: var(--slate-50);
        }

        .order-card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 8px;
        }

        .stock-warn {
            font-size: 11px;
            color: var(--red-700);
            margin-top: 3px;
        }

        .muted { color: var(--slate-500); font-size: 12.5px; }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-title">
            <h1>Store Billing &mdash; New Order</h1>
            <span class="topbar-badge">{{ $storeName }}</span>
        </div>
        <div class="topbar-controls">
            <nav class="nav-tabs" aria-label="Primary">
                <button type="button" class="nav-tab active" data-tab="billing">New Order</button>
                <button type="button" class="nav-tab" data-tab="history">Order History</button>
                <button type="button" class="nav-tab" data-tab="inventory">Inventory</button>
            </nav>
            <select id="counterSelect" class="counter-select" title="Active Billing Counter">
                <option value="Counter-1">Counter-1</option>
                <option value="Counter-2">Counter-2</option>
                <option value="Counter-3">Counter-3</option>
            </select>
        </div>
    </header>

    <main class="container">
        <!-- TAB 1: NEW ORDER / BILLING -->
        <section id="tab-billing" class="tab-panel active">
            <div id="billingAlert" class="alert" role="alert"></div>

            <!-- Created Bill Preview Banner -->
            <div id="billPreview" class="bill-preview">
                <div class="bill-header">
                    <div>
                        <h3 style="margin:0;color:var(--green-700);" id="billPreviewTitle">Bill Generated</h3>
                        <div class="muted" id="billPreviewMeta"></div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <a id="billPrintLink" href="#" target="_blank" class="btn btn-primary btn-sm">Open Printable Bill / PDF</a>
                        <button type="button" id="billDismissBtn" class="btn btn-outline btn-sm">Start Next Order</button>
                    </div>
                </div>
                <div id="billPreviewBody"></div>
            </div>

            <div class="grid-main">
                <div>
                    <!-- Customer Card -->
                    <div class="card">
                        <h2 class="card-title">Customer</h2>
                        <div class="form-row">
                            <div>
                                <label for="customerEmail">Email</label>
                                <input type="email" id="customerEmail" placeholder="e.g. thomas@example.com" autocomplete="off">
                                <div id="emailHint" class="hint">Existing emails auto-fill the customer name.</div>
                            </div>
                            <div>
                                <label for="customerName">Name</label>
                                <input type="text" id="customerName" placeholder="auto-filled if email exists" autocomplete="off">
                                <div id="nameHint" class="hint"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Products Card -->
                    <div class="card">
                        <h2 class="card-title">
                            <span>Products</span>
                            <span class="muted">Line totals include tax</span>
                        </h2>
                        <div style="overflow-x:auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="min-width:220px;">Product</th>
                                        <th style="width:92px;" class="num">Qty</th>
                                        <th style="width:95px;" class="num">Price</th>
                                        <th style="width:78px;" class="num">Tax %</th>
                                        <th style="width:110px;" class="num">Line Total</th>
                                        <th style="width:42px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="orderLinesBody"></tbody>
                            </table>
                        </div>
                        <div class="table-actions">
                            <span class="muted">Prices &amp; tax are always verified server-side on order creation.</span>
                            <button type="button" id="addProductBtn" class="btn btn-primary btn-sm">+ Add Product</button>
                        </div>
                    </div>

                    <!-- Payment Card -->
                    <div class="card">
                        <h2 class="card-title">Payment</h2>
                        <div class="payment-grid">
                            <div>
                                <div class="summary-box">
                                    <div class="summary-line">
                                        <span>Subtotal</span>
                                        <strong id="summarySubtotal">{{ $currencySymbol }}0.00</strong>
                                    </div>
                                    <div class="summary-line">
                                        <span>Tax</span>
                                        <strong id="summaryTax">{{ $currencySymbol }}0.00</strong>
                                    </div>
                                    <div class="summary-line total">
                                        <span>Grand Total</span>
                                        <span id="summaryGrandTotal">{{ $currencySymbol }}0.00</span>
                                    </div>
                                    <div style="margin-top:12px;">
                                        <label for="amountPaid">Amount Given by Customer ({{ $currencySymbol }})</label>
                                        <input type="number" id="amountPaid" min="0" step="0.01" placeholder="e.g. 250">
                                    </div>
                                </div>
                                <div id="balanceBox" class="balance-box">
                                    <strong>Balance to Return: <span id="balanceAmount">{{ $currencySymbol }}0.00</span></strong>
                                    <span id="balanceBreakdown" class="breakdown">&mdash;</span>
                                </div>
                            </div>
                            <div class="generate-wrap">
                                <button type="button" id="generateBillBtn" class="btn btn-success">Generate Bill</button>
                                <div class="generate-note">
                                    &rarr; Shows bill on page<br>
                                    &rarr; Queues confirmation email (log mailer)
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Sidebar -->
                <aside>
                    <div class="low-stock-card">
                        <h2 class="card-title">
                            <span>&#9888; Low Stock Alert</span>
                            <span class="stock-pill low" id="lowStockThresholdBadge">&lt; {{ $lowStockThreshold }}</span>
                        </h2>
                        <ul id="lowStockList" class="low-stock-list"></ul>
                    </div>
                </aside>
            </div>
        </section>

        <!-- TAB 2: ORDER HISTORY -->
        <section id="tab-history" class="tab-panel">
            <div class="card">
                <h2 class="card-title">Customer Order History</h2>
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
                    <div style="flex:1;min-width:240px;">
                        <label for="historyEmailInput">Customer Email</label>
                        <input type="email" id="historyEmailInput" placeholder="e.g. thomas@example.com">
                    </div>
                    <button type="button" id="historySearchBtn" class="btn btn-primary">Fetch Order History</button>
                </div>
                <div class="chip-row">
                    <span class="muted" style="align-self:center;">Try:</span>
                    <button type="button" class="chip" data-email="thomas@example.com">thomas@example.com</button>
                    <button type="button" class="chip" data-email="priya@example.com">priya@example.com</button>
                    <button type="button" class="chip" data-email="arjun@example.com">arjun@example.com</button>
                </div>
                <div id="historyAlert" class="alert" style="margin-top:14px;"></div>
                <div id="historyResults" style="margin-top:16px;"></div>
            </div>
        </section>

        <!-- TAB 3: INVENTORY -->
        <section id="tab-inventory" class="tab-panel">
            <div class="card">
                <h2 class="card-title">
                    <span>Product Catalog &amp; Shared Stock</span>
                    <button type="button" id="refreshInventoryBtn" class="btn btn-outline btn-sm">Refresh Stock</button>
                </h2>
                <div id="inventoryAlert" class="alert"></div>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Product Name</th>
                                <th class="num">Unit Price</th>
                                <th class="num">Tax %</th>
                                <th class="num">Stock on Hand</th>
                                <th>Status</th>
                                <th style="width:190px;" class="num">Quick Restock</th>
                            </tr>
                        </thead>
                        <tbody id="inventoryTableBody"></tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <script>
        const CONFIG = {
            currency: @json($currencySymbol),
            lowStockThreshold: @json($lowStockThreshold),
            denominations: @json($denominations),
            products: @json($productsJson),
        };

        const state = {
            products: CONFIG.products,
            lowStockThreshold: CONFIG.lowStockThreshold,
            lines: [],
            lookupTimer: null,
            nextLineKey: 1,
        };

        const els = {
            counterSelect: document.getElementById('counterSelect'),
            customerEmail: document.getElementById('customerEmail'),
            customerName: document.getElementById('customerName'),
            emailHint: document.getElementById('emailHint'),
            nameHint: document.getElementById('nameHint'),
            orderLinesBody: document.getElementById('orderLinesBody'),
            addProductBtn: document.getElementById('addProductBtn'),
            summarySubtotal: document.getElementById('summarySubtotal'),
            summaryTax: document.getElementById('summaryTax'),
            summaryGrandTotal: document.getElementById('summaryGrandTotal'),
            amountPaid: document.getElementById('amountPaid'),
            balanceBox: document.getElementById('balanceBox'),
            balanceAmount: document.getElementById('balanceAmount'),
            balanceBreakdown: document.getElementById('balanceBreakdown'),
            generateBillBtn: document.getElementById('generateBillBtn'),
            lowStockList: document.getElementById('lowStockList'),
            lowStockThresholdBadge: document.getElementById('lowStockThresholdBadge'),
            billingAlert: document.getElementById('billingAlert'),
            billPreview: document.getElementById('billPreview'),
            billPreviewTitle: document.getElementById('billPreviewTitle'),
            billPreviewMeta: document.getElementById('billPreviewMeta'),
            billPreviewBody: document.getElementById('billPreviewBody'),
            billPrintLink: document.getElementById('billPrintLink'),
            billDismissBtn: document.getElementById('billDismissBtn'),
            historyEmailInput: document.getElementById('historyEmailInput'),
            historySearchBtn: document.getElementById('historySearchBtn'),
            historyAlert: document.getElementById('historyAlert'),
            historyResults: document.getElementById('historyResults'),
            inventoryTableBody: document.getElementById('inventoryTableBody'),
            inventoryAlert: document.getElementById('inventoryAlert'),
            refreshInventoryBtn: document.getElementById('refreshInventoryBtn'),
        };

        const formatMoney = (value) => `${CONFIG.currency}${Number(value).toFixed(2)}`;
        const toPaise = (value) => Math.round(Number(value || 0) * 100);
        const fromPaise = (paise) => (paise / 100).toFixed(2);
        const escapeHtml = (str) => String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

        function findProduct(productId) {
            return state.products.find((p) => Number(p.id) === Number(productId)) || null;
        }

        function showAlert(el, type, html) {
            el.className = `alert show ${type === 'error' ? 'alert-error' : 'alert-success'}`;
            el.innerHTML = html;
        }

        function clearAlert(el) {
            el.className = 'alert';
            el.innerHTML = '';
        }

        function calculateBreakdown(balancePaise) {
            const whole = Math.floor(balancePaise / 100);
            const remainderPaise = balancePaise % 100;
            let rem = whole;
            const parts = [];
            for (const denom of CONFIG.denominations) {
                if (rem >= denom) {
                    const count = Math.floor(rem / denom);
                    rem -= count * denom;
                    parts.push(`${count}×${CONFIG.currency}${denom}`);
                }
            }
            let text = parts.length ? parts.join(' + ') : `${CONFIG.currency}0`;
            if (remainderPaise > 0) {
                text += ` (+ ${CONFIG.currency}${fromPaise(remainderPaise)} change)`;
            }
            return text;
        }

        function renderLowStock() {
            els.lowStockThresholdBadge.textContent = `< ${state.lowStockThreshold}`;
            const low = state.products
                .filter((p) => p.stock_on_hand < state.lowStockThreshold)
                .sort((a, b) => a.stock_on_hand - b.stock_on_hand || a.name.localeCompare(b.name));

            if (!low.length) {
                els.lowStockList.innerHTML = '<li style="color:var(--green-700);">All products are above the low-stock threshold.</li>';
                return;
            }

            els.lowStockList.innerHTML = low.map((p) => {
                const cls = p.stock_on_hand <= 3 ? 'critical' : 'low';
                const label = p.stock_on_hand === 0 ? 'Out of stock' : `${p.stock_on_hand} units left`;
                return `<li><span><strong>${escapeHtml(p.name)}</strong></span><span class="stock-pill ${cls}">${label}</span></li>`;
            }).join('');
        }

        function renderInventory() {
            els.inventoryTableBody.innerHTML = state.products.map((p) => {
                const isCritical = p.stock_on_hand <= 3;
                const isLow = p.stock_on_hand < state.lowStockThreshold;
                const pill = isCritical
                    ? '<span class="stock-pill critical">Critical</span>'
                    : (isLow ? '<span class="stock-pill low">Low Stock</span>' : '<span class="stock-pill ok">In Stock</span>');

                return `
                    <tr>
                        <td><code>${escapeHtml(p.code)}</code></td>
                        <td><strong>${escapeHtml(p.name)}</strong></td>
                        <td class="num">${formatMoney(p.price)}</td>
                        <td class="num">${Number(p.tax_percentage).toFixed(2)}%</td>
                        <td class="num"><strong>${p.stock_on_hand}</strong></td>
                        <td>${pill}</td>
                        <td class="num">
                            <div style="display:inline-flex;gap:6px;align-items:center;">
                                <input type="number" min="1" value="10" data-restock-input="${p.id}" style="width:68px;padding:4px 7px;font-size:12.5px;">
                                <button type="button" class="btn btn-outline btn-sm" data-restock-btn="${p.id}">+ Add</button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function buildProductOptions(selectedId) {
            let options = '<option value="">-- Select product --</option>';
            for (const p of state.products) {
                const selected = Number(p.id) === Number(selectedId) ? 'selected' : '';
                const stockText = p.stock_on_hand === 0 ? 'OUT' : `${p.stock_on_hand} left`;
                options += `<option value="${p.id}" ${selected}>${escapeHtml(p.name)} — ${formatMoney(p.price)} (${stockText})</option>`;
            }
            return options;
        }

        function renderOrderLines() {
            els.orderLinesBody.innerHTML = state.lines.map((line) => {
                const product = findProduct(line.product_id);
                const qty = Math.max(1, parseInt(line.quantity, 10) || 1);
                let priceText = '—';
                let taxText = '—';
                let totalText = '—';
                let warnHtml = '';

                if (product) {
                    const unitPaise = toPaise(product.price);
                    const taxBps = toPaise(product.tax_percentage);
                    const subPaise = unitPaise * qty;
                    const taxPaise = Math.round((subPaise * taxBps) / 10000);
                    priceText = formatMoney(product.price);
                    taxText = `${Number(product.tax_percentage).toFixed(0)}%`;
                    totalText = formatMoney(fromPaise(subPaise + taxPaise));
                    if (qty > product.stock_on_hand) {
                        warnHtml = `<div class="stock-warn">Only ${product.stock_on_hand} available</div>`;
                    }
                }

                return `
                    <tr data-line-key="${line.key}">
                        <td>
                            <select data-field="product_id" data-key="${line.key}">
                                ${buildProductOptions(line.product_id)}
                            </select>
                            ${warnHtml}
                        </td>
                        <td class="num">
                            <input type="number" min="1" step="1" value="${qty}" data-field="quantity" data-key="${line.key}" style="text-align:right;">
                        </td>
                        <td class="num">${priceText}</td>
                        <td class="num">${taxText}</td>
                        <td class="num"><strong>${totalText}</strong></td>
                        <td class="num">
                            <button type="button" class="btn-icon" title="Remove row" data-remove-key="${line.key}">&times;</button>
                        </td>
                    </tr>
                `;
            }).join('');

            recalculateTotals();
        }

        function recalculateTotals() {
            let subtotalPaise = 0;
            let taxPaise = 0;

            for (const line of state.lines) {
                const product = findProduct(line.product_id);
                if (!product) continue;
                const qty = Math.max(1, parseInt(line.quantity, 10) || 1);
                const unitPaise = toPaise(product.price);
                const taxBps = toPaise(product.tax_percentage);
                const lineSubPaise = unitPaise * qty;
                const lineTaxPaise = Math.round((lineSubPaise * taxBps) / 10000);
                subtotalPaise += lineSubPaise;
                taxPaise += lineTaxPaise;
            }

            const grandPaise = subtotalPaise + taxPaise;
            els.summarySubtotal.textContent = `${CONFIG.currency}${fromPaise(subtotalPaise)}`;
            els.summaryTax.textContent = `${CONFIG.currency}${fromPaise(taxPaise)}`;
            els.summaryGrandTotal.textContent = `${CONFIG.currency}${fromPaise(grandPaise)}`;

            const paidRaw = els.amountPaid.value.trim();
            if (paidRaw === '') {
                els.balanceBox.className = 'balance-box';
                els.balanceAmount.textContent = `${CONFIG.currency}0.00`;
                els.balanceBreakdown.textContent = 'Enter amount given to calculate change';
                return;
            }

            const paidPaise = toPaise(paidRaw);
            const diffPaise = paidPaise - grandPaise;
            if (diffPaise < 0) {
                els.balanceBox.className = 'balance-box short';
                els.balanceAmount.textContent = `Short by ${CONFIG.currency}${fromPaise(Math.abs(diffPaise))}`;
                els.balanceBreakdown.textContent = 'Insufficient payment';
            } else {
                els.balanceBox.className = 'balance-box';
                els.balanceAmount.textContent = `${CONFIG.currency}${fromPaise(diffPaise)}`;
                els.balanceBreakdown.textContent = calculateBreakdown(diffPaise);
            }
        }

        function addLine(productId = '', quantity = 1) {
            state.lines.push({
                key: state.nextLineKey++,
                product_id: productId,
                quantity,
            });
            renderOrderLines();
        }

        async function refreshProducts() {
            const res = await fetch('/api/products');
            if (!res.ok) return;
            const json = await res.json();
            state.products = json.data || [];
            state.lowStockThreshold = json.low_stock_threshold ?? state.lowStockThreshold;
            renderLowStock();
            renderInventory();
            renderOrderLines();
        }

        async function lookupCustomer(email) {
            const trimmed = email.trim().toLowerCase();
            if (!trimmed || !trimmed.includes('@')) {
                els.emailHint.className = 'hint';
                els.emailHint.textContent = 'Existing emails auto-fill the customer name.';
                els.nameHint.textContent = '';
                els.customerName.readOnly = false;
                return;
            }

            try {
                const res = await fetch(`/api/customers/lookup?email=${encodeURIComponent(trimmed)}`);
                if (!res.ok) return;
                const json = await res.json();
                if (json.exists && json.customer) {
                    els.customerName.value = json.customer.name;
                    els.emailHint.className = 'hint found';
                    els.emailHint.textContent = 'Existing customer found — name auto-filled.';
                    els.nameHint.className = 'hint found';
                    els.nameHint.textContent = 'Linked to existing customer record.';
                } else {
                    els.emailHint.className = 'hint new';
                    els.emailHint.textContent = 'New customer — please enter their name.';
                    els.nameHint.className = 'hint';
                    els.nameHint.textContent = 'Will be saved when the order is created.';
                }
            } catch (e) {
                // ignore transient lookup error
            }
        }

        function renderBillPreview(order) {
            els.billPreviewTitle.textContent = `Bill Generated — ${order.order_number}`;
            els.billPreviewMeta.textContent = `Customer: ${order.customer.name} (${order.customer.email}) • ${order.counter_name} • Email confirmation queued`;
            els.billPrintLink.href = order.bill_url;

            const rows = order.items.map((item) => `
                <tr>
                    <td>${escapeHtml(item.product_name)} <span class="muted">(${escapeHtml(item.product_code)})</span></td>
                    <td class="num">${item.quantity}</td>
                    <td class="num">${formatMoney(item.unit_price)}</td>
                    <td class="num">${Number(item.tax_percentage).toFixed(0)}%</td>
                    <td class="num"><strong>${formatMoney(item.line_total)}</strong></td>
                </tr>
            `).join('');

            const paymentHtml = order.amount_paid !== null
                ? `<div class="muted" style="margin-top:8px;">Paid: <strong>${formatMoney(order.amount_paid)}</strong> &bull; Balance Returned: <strong>${formatMoney(order.balance_returned)}</strong> (${escapeHtml(order.change_breakdown?.formatted || '')})</div>`
                : '';

            els.billPreviewBody.innerHTML = `
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="num">Qty</th>
                            <th class="num">Unit Price</th>
                            <th class="num">Tax</th>
                            <th class="num">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:10px;">
                    ${paymentHtml || '<div></div>'}
                    <div style="text-align:right;font-size:14px;">
                        Subtotal: <strong>${formatMoney(order.subtotal)}</strong> &nbsp;|&nbsp;
                        Tax: <strong>${formatMoney(order.tax_amount)}</strong> &nbsp;|&nbsp;
                        Grand Total: <strong style="font-size:16px;color:var(--slate-900);">${formatMoney(order.grand_total)}</strong>
                    </div>
                </div>
            `;
            els.billPreview.classList.add('show');
            els.billPreview.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        async function submitOrder() {
            clearAlert(els.billingAlert);
            const email = els.customerEmail.value.trim();
            const name = els.customerName.value.trim();
            const items = state.lines
                .filter((l) => l.product_id)
                .map((l) => ({ product_id: Number(l.product_id), quantity: parseInt(l.quantity, 10) || 1 }));

            if (!email) {
                showAlert(els.billingAlert, 'error', 'Please enter a customer email address.');
                els.customerEmail.focus();
                return;
            }
            if (!items.length) {
                showAlert(els.billingAlert, 'error', 'Please select at least one product before generating the bill.');
                return;
            }

            const payload = {
                customer_email: email,
                customer_name: name || null,
                counter_name: els.counterSelect.value,
                items,
            };
            if (els.amountPaid.value.trim() !== '') {
                payload.amount_paid = Number(els.amountPaid.value);
            }

            els.generateBillBtn.disabled = true;
            els.generateBillBtn.textContent = 'Generating Bill...';

            try {
                const res = await fetch('/api/orders', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();

                if (!res.ok) {
                    const messages = [];
                    if (json.errors) {
                        Object.values(json.errors).forEach((arr) => arr.forEach((m) => messages.push(escapeHtml(m))));
                    } else if (json.message) {
                        messages.push(escapeHtml(json.message));
                    }
                    showAlert(els.billingAlert, 'error', messages.join('<br>') || 'Unable to create order.');
                    return;
                }

                renderBillPreview(json.data);
                showAlert(els.billingAlert, 'success', `Order <strong>${escapeHtml(json.data.order_number)}</strong> created and stock updated. Confirmation email queued.`);

                // Reset cart & payment fields, refresh stock levels and Low Stock Alert live
                els.amountPaid.value = '';
                state.lines = [];
                await refreshProducts();
                addLine('', 1);
            } catch (e) {
                showAlert(els.billingAlert, 'error', 'Network error while submitting the order. Please try again.');
            } finally {
                els.generateBillBtn.disabled = false;
                els.generateBillBtn.textContent = 'Generate Bill';
            }
        }

        async function fetchOrderHistory(email) {
            clearAlert(els.historyAlert);
            els.historyResults.innerHTML = '';
            const trimmed = email.trim();
            if (!trimmed) {
                showAlert(els.historyAlert, 'error', 'Please enter a customer email address.');
                return;
            }

            const res = await fetch(`/api/customers/orders?email=${encodeURIComponent(trimmed)}`);
            const json = await res.json();

            if (!res.ok) {
                showAlert(els.historyAlert, 'error', escapeHtml(json.message || 'Customer not found.'));
                return;
            }

            const orders = json.orders || [];
            const header = `
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:12px 14px;background:var(--blue-50);border:1px solid #bfdbfe;border-radius:8px;margin-bottom:14px;">
                    <div>
                        <strong>${escapeHtml(json.customer.name)}</strong>
                        <span class="muted">(${escapeHtml(json.customer.email)})</span>
                    </div>
                    <div style="font-size:13.5px;">
                        Orders: <strong>${json.total_orders}</strong> &nbsp;|&nbsp;
                        Total Spent: <strong>${formatMoney(json.total_spent)}</strong>
                    </div>
                </div>
            `;

            if (!orders.length) {
                els.historyResults.innerHTML = header + '<p class="muted">No orders placed yet for this customer.</p>';
                return;
            }

            const cards = orders.map((order) => {
                const dateStr = new Date(order.created_at).toLocaleString();
                const emailStatus = order.confirmation_sent_at
                    ? `<span class="stock-pill ok">Email Sent</span>`
                    : `<span class="stock-pill low">Email Queued</span>`;
                const rows = order.items.map((item) => `
                    <tr>
                        <td>${escapeHtml(item.product_name)}</td>
                        <td class="num">${item.quantity}</td>
                        <td class="num">${formatMoney(item.unit_price)}</td>
                        <td class="num">${Number(item.tax_percentage).toFixed(0)}%</td>
                        <td class="num">${formatMoney(item.line_total)}</td>
                    </tr>
                `).join('');

                return `
                    <div class="order-card">
                        <div class="order-card-head">
                            <div>
                                <strong>${escapeHtml(order.order_number)}</strong>
                                <span class="muted"> &bull; ${escapeHtml(dateStr)} &bull; ${escapeHtml(order.counter_name || 'Counter-1')}</span>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;">
                                ${emailStatus}
                                <a href="${order.bill_url}" target="_blank" class="btn btn-outline btn-sm">Bill</a>
                            </div>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th class="num">Qty</th>
                                    <th class="num">Price</th>
                                    <th class="num">Tax</th>
                                    <th class="num">Line Total</th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>
                        <div style="text-align:right;margin-top:8px;font-size:13.5px;">
                            Subtotal: ${formatMoney(order.subtotal)} &nbsp;|&nbsp;
                            Tax: ${formatMoney(order.tax_amount)} &nbsp;|&nbsp;
                            <strong>Grand Total: ${formatMoney(order.grand_total)}</strong>
                        </div>
                    </div>
                `;
            }).join('');

            els.historyResults.innerHTML = header + cards;
        }

        // Event bindings
        document.querySelectorAll('.nav-tab').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.nav-tab').forEach((b) => b.classList.remove('active'));
                document.querySelectorAll('.tab-panel').forEach((p) => p.classList.remove('active'));
                btn.classList.add('active');
                document.getElementById(`tab-${btn.dataset.tab}`).classList.add('active');
                if (btn.dataset.tab === 'inventory') refreshProducts();
            });
        });

        els.customerEmail.addEventListener('input', (e) => {
            clearTimeout(state.lookupTimer);
            state.lookupTimer = setTimeout(() => lookupCustomer(e.target.value), 300);
        });
        els.customerEmail.addEventListener('blur', (e) => lookupCustomer(e.target.value));

        els.addProductBtn.addEventListener('click', () => addLine('', 1));
        els.amountPaid.addEventListener('input', recalculateTotals);
        els.generateBillBtn.addEventListener('click', submitOrder);
        els.billDismissBtn.addEventListener('click', () => {
            els.billPreview.classList.remove('show');
            clearAlert(els.billingAlert);
            els.customerEmail.value = '';
            els.customerName.value = '';
            els.emailHint.className = 'hint';
            els.emailHint.textContent = 'Existing emails auto-fill the customer name.';
            els.nameHint.textContent = '';
            els.customerEmail.focus();
        });

        els.orderLinesBody.addEventListener('change', (e) => {
            const field = e.target.dataset.field;
            const key = Number(e.target.dataset.key);
            if (!field || !key) return;
            const line = state.lines.find((l) => l.key === key);
            if (!line) return;
            line[field] = field === 'quantity' ? Math.max(1, parseInt(e.target.value, 10) || 1) : e.target.value;
            renderOrderLines();
        });

        els.orderLinesBody.addEventListener('input', (e) => {
            if (e.target.dataset.field !== 'quantity') return;
            const key = Number(e.target.dataset.key);
            const line = state.lines.find((l) => l.key === key);
            if (!line) return;
            line.quantity = Math.max(1, parseInt(e.target.value, 10) || 1);
            recalculateTotals();
        });

        els.orderLinesBody.addEventListener('click', (e) => {
            const removeBtn = e.target.closest('[data-remove-key]');
            if (!removeBtn) return;
            const key = Number(removeBtn.dataset.removeKey);
            if (state.lines.length === 1) {
                state.lines[0].product_id = '';
                state.lines[0].quantity = 1;
            } else {
                state.lines = state.lines.filter((l) => l.key !== key);
            }
            renderOrderLines();
        });

        els.historySearchBtn.addEventListener('click', () => fetchOrderHistory(els.historyEmailInput.value));
        els.historyEmailInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') fetchOrderHistory(els.historyEmailInput.value);
        });
        document.querySelectorAll('.chip[data-email]').forEach((chip) => {
            chip.addEventListener('click', () => {
                els.historyEmailInput.value = chip.dataset.email;
                fetchOrderHistory(chip.dataset.email);
            });
        });

        els.refreshInventoryBtn.addEventListener('click', refreshProducts);
        els.inventoryTableBody.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-restock-btn]');
            if (!btn) return;
            const productId = btn.dataset.restockBtn;
            const input = document.querySelector(`[data-restock-input="${productId}"]`);
            const quantity = parseInt(input?.value || '0', 10);
            if (quantity < 1) return;

            btn.disabled = true;
            clearAlert(els.inventoryAlert);
            try {
                const res = await fetch(`/api/products/${productId}/restock`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ quantity, note: 'Restocked from Inventory tab' }),
                });
                const json = await res.json();
                if (!res.ok) {
                    showAlert(els.inventoryAlert, 'error', escapeHtml(json.message || 'Restock failed.'));
                    return;
                }
                showAlert(els.inventoryAlert, 'success', escapeHtml(json.message));
                await refreshProducts();
            } finally {
                btn.disabled = false;
            }
        });

        // Initial render
        renderLowStock();
        renderInventory();
        addLine('', 1);
    </script>
</body>
</html>
