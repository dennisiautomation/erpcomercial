@php $portaGersen = \App\Support\PortaGersen::marca(); /* Porta Gersen: null = sessão comum, tudo como sempre */ @endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PDV - {{ $portaGersen['nome'] ?? 'ERP Comercial' }}</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">
    <style>
        :root {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-tertiary: #334155;
            --bg-input: #1e293b;
            --border: #475569;
            --border-focus: #3b82f6;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #8290a6;
            --accent-blue: #3b82f6;
            --accent-green: #22c55e;
            --accent-red: #ef4444;
            --accent-yellow: #eab308;
            --accent-purple: #a855f7;
            --accent-cyan: #06b6d4;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; overflow: hidden; }
        body {
            background: var(--bg-primary);
            color: var(--text-primary);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        /* ===== TOP BAR ===== */
        .pdv-topbar {
            background: var(--bg-secondary);
            height: 52px;
            display: flex;
            align-items: center;
            padding: 0 16px;
            gap: 16px;
            border-bottom: 1px solid var(--border);
            user-select: none;
        }
        .topbar-brand {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            font-size: 1.05rem;
            color: var(--accent-blue);
            white-space: nowrap;
        }
        .topbar-brand i { font-size: 1.3rem; }
        .topbar-info {
            display: flex;
            align-items: center;
            gap: 20px;
            font-size: 0.82rem;
            color: var(--text-secondary);
        }
        .topbar-info .label { color: var(--text-muted); margin-right: 4px; }
        .topbar-info .value { color: var(--text-primary); font-weight: 600; }
        .topbar-spacer { flex: 1; }
        /* "Sai de" — estoque da venda (22/10/2026) */
        .topbar-info select.estoque-saida {
            background: rgba(245,158,11,0.15); color: var(--text-primary); border: 1px solid rgba(245,158,11,0.5);
            border-radius: 6px; padding: 2px 6px; font-size: 0.82rem; font-weight: 600;
        }
        .topbar-info select.estoque-saida option { color: #111; }
        .topbar-fiscal {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
        }
        .topbar-fiscal.fiscal-on { background: rgba(34,197,94,0.15); color: var(--accent-green); }
        .topbar-fiscal.fiscal-off { background: rgba(239,68,68,0.15); color: var(--accent-red); }
        .topbar-fiscal .dot {
            width: 7px; height: 7px; border-radius: 50%;
            display: inline-block;
        }
        .topbar-fiscal.fiscal-on .dot { background: var(--accent-green); }
        .topbar-fiscal.fiscal-off .dot { background: var(--accent-red); }
        .topbar-clock {
            font-size: 1.1rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: var(--text-primary);
            letter-spacing: 0.5px;
        }

        /* ===== MAIN LAYOUT ===== */
        .pdv-main {
            display: flex;
            height: calc(100vh - 52px - 36px);
        }

        /* ===== LEFT PANEL (65%) ===== */
        .pdv-left {
            flex: 0 0 65%;
            display: flex;
            flex-direction: column;
            padding: 12px 12px 8px 12px;
            overflow: hidden;
        }

        /* Search */
        .search-container {
            display: flex;
            gap: 8px;
            margin-bottom: 10px;
        }
        .search-input-wrap {
            flex: 1;
            position: relative;
        }
        .search-input-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 1.2rem;
        }
        #searchInput {
            width: 100%;
            background: var(--bg-secondary);
            border: 2px solid var(--border);
            color: var(--text-primary);
            font-size: 1.2rem;
            padding: 12px 14px 12px 42px;
            border-radius: 10px;
            transition: border-color 0.2s;
        }
        #searchInput:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(59,130,246,0.35);
        }
        #searchInput::placeholder { color: var(--text-muted); }

        .search-results-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: 0 0 10px 10px;
            max-height: 320px;
            overflow-y: auto;
            z-index: 100;
            display: none;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5);
        }
        .search-results-dropdown.show { display: block; }
        .search-result-item {
            padding: 10px 14px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(71,85,105,0.3);
            transition: background 0.1s;
        }
        .search-result-item:hover { background: var(--bg-tertiary); }
        .search-result-item .prod-name { font-weight: 500; }
        .search-result-item .prod-code { font-size: 0.78rem; color: var(--text-muted); }
        .search-result-item .prod-price { font-weight: 700; color: var(--accent-green); font-size: 1.05rem; }

        /* Items list */
        .items-container {
            flex: 1;
            overflow-y: auto;
            border-radius: 10px;
            background: var(--bg-secondary);
            border: 1px solid var(--border);
        }
        .items-container::-webkit-scrollbar { width: 6px; }
        .items-container::-webkit-scrollbar-track { background: transparent; }
        .items-container::-webkit-scrollbar-thumb { background: var(--bg-tertiary); border-radius: 3px; }

        .items-table {
            width: 100%;
            border-collapse: collapse;
        }
        .items-table thead th {
            background: var(--bg-tertiary);
            padding: 10px 12px;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #cbd5e1;
            position: sticky;
            top: 0;
            z-index: 2;
            font-weight: 600;
        }
        .items-table tbody td {
            padding: 10px 12px;
            border-bottom: 1px solid rgba(71,85,105,0.2);
            font-size: 0.95rem;
            vertical-align: middle;
        }
        .items-table tbody tr {
            transition: background 0.15s;
        }
        .items-table tbody tr:hover { background: rgba(59,130,246,0.06); }
        .items-table tbody tr.selected { background: rgba(59,130,246,0.12); }
        .items-table .col-seq { width: 40px; text-align: center; color: var(--text-muted); }
        .items-table .col-code { width: 90px; color: var(--text-muted); font-size: 0.82rem; }
        .items-table .col-desc { }
        .items-table .col-qty { width: 120px; text-align: center; }
        .items-table .col-price { width: 100px; text-align: right; }
        .items-table .col-total { width: 110px; text-align: right; font-weight: 700; color: var(--accent-green); }
        .items-table .col-actions { width: 50px; text-align: center; }

        .qty-control {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            background: var(--bg-primary);
            border-radius: 8px;
            padding: 2px;
        }
        .qty-control button {
            width: 30px;
            height: 30px;
            border: none;
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s;
        }
        .qty-control button:hover { background: var(--accent-blue); }
        .qty-control input {
            width: 50px;
            text-align: center;
            background: transparent;
            border: none;
            color: var(--text-primary);
            font-weight: 700;
            font-size: 1rem;
        }
        .qty-control input:focus { outline: none; box-shadow: inset 0 0 0 2px var(--accent-blue); border-radius: 4px; }

        .btn-remove-item {
            background: none;
            border: none;
            color: var(--accent-red);
            cursor: pointer;
            font-size: 1.1rem;
            padding: 4px;
            border-radius: 6px;
            transition: background-color 0.15s, border-color 0.15s, color 0.15s, box-shadow 0.15s, transform 0.15s;
        }
        .btn-remove-item:hover { background: rgba(239,68,68,0.15); }

        .items-empty {
            padding: 60px 20px;
            text-align: center;
            color: var(--text-muted);
        }
        .items-empty i { font-size: 3rem; display: block; margin-bottom: 12px; opacity: 0.3; }
        .items-empty p { font-size: 1rem; }
        .items-empty .shortcut { font-size: 0.82rem; margin-top: 8px; }
        .items-empty kbd {
            background: var(--bg-tertiary);
            color: var(--text-secondary);
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.78rem;
            border: 1px solid var(--border);
        }

        /* ===== RIGHT PANEL (35%) ===== */
        .pdv-right {
            flex: 0 0 35%;
            display: flex;
            flex-direction: column;
            padding: 12px;
            background: var(--bg-secondary);
            border-left: 1px solid var(--border);
            overflow-y: auto;
        }

        /* Cliente section */
        .cliente-section {
            margin-bottom: 10px;
        }
        .cliente-display {
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.85rem;
            min-height: 40px;
        }
        .cliente-display .cliente-name {
            color: var(--text-primary);
            font-weight: 500;
        }
        .cliente-display .cliente-doc {
            color: var(--text-muted);
            font-size: 0.78rem;
        }
        .cliente-display .btn-cliente-clear {
            background: none;
            border: none;
            color: var(--accent-red);
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 4px;
        }
        .cliente-display .btn-cliente-clear:hover { background: rgba(239,68,68,0.15); }
        .no-cliente { color: var(--text-muted); font-style: italic; }

        /* Summary */
        .summary-section {
            background: var(--bg-primary);
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 12px;
            border: 1px solid var(--border);
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 4px 0;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }
        .summary-row .summary-val { color: var(--text-primary); font-weight: 600; }
        .summary-row.discount .summary-val { color: var(--accent-red); }
        .summary-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0 4px;
            margin-top: 8px;
            border-top: 2px solid var(--border);
        }
        .summary-total .label { font-size: 1.1rem; font-weight: 700; color: var(--text-secondary); }
        .summary-total .amount {
            font-size: 2.4rem;
            font-weight: 800;
            color: var(--accent-green);
            font-variant-numeric: tabular-nums;
            line-height: 1;
        }
        .items-count {
            font-size: 0.78rem;
            color: var(--text-muted);
            text-align: right;
            margin-top: 2px;
        }

        /* Payment buttons */
        .payment-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            margin-bottom: 10px;
        }
        .btn-pay {
            padding: 12px 8px;
            border: 2px solid var(--border);
            background: var(--bg-primary);
            color: var(--text-secondary);
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.82rem;
            font-weight: 600;
            text-align: center;
            transition: background-color 0.15s, border-color 0.15s, color 0.15s, box-shadow 0.15s, transform 0.15s;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }
        .btn-pay i { font-size: 1.4rem; }
        .btn-pay:hover {
            border-color: var(--accent-blue);
            background: rgba(59,130,246,0.08);
            color: var(--text-primary);
        }
        .btn-pay.active {
            border-color: var(--accent-blue);
            background: rgba(59,130,246,0.15);
            color: var(--accent-blue);
        }
        .btn-pay.pay-dinheiro i { color: var(--accent-green); }
        .btn-pay.pay-credito i { color: var(--accent-yellow); }
        .btn-pay.pay-debito i { color: var(--accent-cyan); }
        .btn-pay.pay-pix i { color: var(--accent-purple); }
        .btn-pay.pay-boleto i { color: var(--accent-orange, #fd7e14); }
        .btn-pay.pay-crediario i { color: var(--accent-red, #dc3545); }
        .btn-pay.rf-forma.active { outline: 3px solid var(--accent-green, #22c55e); outline-offset: -3px; }
        .btn-pay.pay-credishop, .btn-pay.pay-largo { grid-column: span 2; }
        .btn-pay.pay-credishop i { color: var(--accent-purple, #6f42c1); }
        .btn-pay.pay-transferencia i { color: var(--accent-blue, #0d6efd); }
        .btn-pay.pay-vale i { color: var(--accent-teal, #20c997); }

        /* Split payments list */
        .split-payments {
            margin-bottom: 10px;
        }
        .split-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 6px 10px;
            background: var(--bg-primary);
            border-radius: 6px;
            margin-bottom: 4px;
            font-size: 0.85rem;
        }
        .split-item .split-forma {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }
        .split-item .split-valor { font-weight: 700; color: var(--accent-green); }
        .split-item .btn-split-remove {
            background: none;
            border: none;
            color: var(--accent-red);
            cursor: pointer;
            font-size: 0.9rem;
            padding: 0 4px;
        }
        .split-remaining {
            font-size: 0.82rem;
            color: var(--accent-yellow);
            text-align: center;
            padding: 4px;
            font-weight: 600;
        }

        /* Troco */
        .troco-display {
            background: rgba(34,197,94,0.1);
            border: 1px solid rgba(34,197,94,0.3);
            border-radius: 8px;
            padding: 8px;
            text-align: center;
            margin-bottom: 10px;
            display: none;
        }
        .troco-display .troco-label { font-size: 0.78rem; color: var(--text-muted); }
        .troco-display .troco-value { font-size: 1.6rem; font-weight: 800; color: var(--accent-green); }

        /* Finalizar button */
        .btn-doc {
            background: var(--bg-tertiary, #2a2a35);
            color: var(--text-muted, #9a9ab0);
            border: 1px solid var(--border-color, #3a3a48);
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.15s, border-color 0.15s, color 0.15s, box-shadow 0.15s, transform 0.15s;
        }

        .btn-doc.active {
            background: var(--accent-blue, #3b82f6);
            border-color: var(--accent-blue, #3b82f6);
            color: #fff;
        }

        .btn-doc-escolha {
            flex: 1;
            padding: 16px 8px;
            background: var(--bg-tertiary, #2a2a35);
            color: var(--text-primary, #f1f5f9);
            border: 2px solid var(--border-color, #3a3a48);
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s, border-color 0.15s, color 0.15s, box-shadow 0.15s, transform 0.15s;
        }

        .btn-doc-escolha:hover {
            border-color: var(--accent-blue, #3b82f6);
        }

        .btn-doc-escolha.btn-doc-default {
            border-color: var(--accent-green, #22c55e);
            box-shadow: 0 0 0 3px rgba(34,197,94,0.18);
        }

        .btn-finalizar {
            width: 100%;
            padding: 16px;
            background: var(--accent-green);
            color: #000;
            border: none;
            border-radius: 12px;
            font-size: 1.2rem;
            font-weight: 800;
            cursor: pointer;
            transition: background-color 0.15s, border-color 0.15s, color 0.15s, box-shadow 0.15s, transform 0.15s;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-top: auto;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-finalizar:hover { background: #16a34a; transform: translateY(-1px); box-shadow: 0 4px 15px rgba(34,197,94,0.3); }
        .btn-finalizar:disabled { background: var(--bg-tertiary); color: var(--text-muted); cursor: not-allowed; transform: none; box-shadow: none; }
        .btn-finalizar kbd {
            background: rgba(0,0,0,0.2);
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
        }

        /* Action buttons row */
        .action-buttons {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }
        .btn-action {
            flex: 1;
            min-width: 70px;
            padding: 8px 4px;
            background: var(--bg-primary);
            border: 1px solid var(--border);
            color: var(--text-muted);
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.75rem;
            text-align: center;
            transition: background-color 0.15s, border-color 0.15s, color 0.15s, box-shadow 0.15s, transform 0.15s;
            font-weight: 500;
        }
        .btn-action:hover { background: var(--bg-tertiary); color: var(--text-primary); border-color: var(--accent-blue); }
        .btn-action kbd {
            display: block;
            font-size: 0.6875rem;
            color: var(--text-muted);
            margin-top: 2px;
        }
        .btn-action.danger:hover { border-color: var(--accent-red); color: var(--accent-red); }

        /* ===== BOTTOM BAR ===== */
        .pdv-bottombar {
            background: var(--bg-secondary);
            height: 36px;
            display: flex;
            align-items: center;
            padding: 0 16px;
            gap: 16px;
            font-size: 0.75rem;
            color: var(--text-muted);
            border-top: 1px solid var(--border);
            user-select: none;
        }
        .pdv-bottombar kbd {
            background: var(--bg-tertiary);
            color: var(--text-secondary);
            padding: 1px 6px;
            border-radius: 3px;
            font-size: 0.6875rem;
            border: 1px solid var(--border);
        }

        /* ===== NO CAIXA OVERLAY ===== */
        .no-caixa-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.92);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        .no-caixa-box {
            background: var(--bg-secondary);
            padding: 48px;
            border-radius: 20px;
            text-align: center;
            border: 1px solid var(--border);
            max-width: 440px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
        }
        .no-caixa-box i { font-size: 4rem; color: var(--accent-yellow); display: block; margin-bottom: 16px; }
        .no-caixa-box h3 { font-size: 1.4rem; margin-bottom: 8px; }
        .no-caixa-box p { color: var(--text-secondary); margin-bottom: 24px; }
        .no-caixa-box .btn-open-caixa {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 32px;
            background: var(--accent-blue);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s, border-color 0.15s, color 0.15s, box-shadow 0.15s, transform 0.15s;
            text-decoration: none;
        }
        .no-caixa-box .btn-open-caixa:hover { background: #2563eb; transform: translateY(-1px); }
        .no-caixa-box .btn-back {
            display: block;
            margin-top: 16px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.88rem;
        }
        .no-caixa-box .btn-back:hover { color: var(--text-secondary); }

        /* ===== MODALS (dark theme) ===== */
        .modal-content {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 1px solid var(--border);
            border-radius: 16px;
        }
        .modal-header {
            border-bottom: 1px solid var(--border);
            padding: 16px 20px;
        }
        .modal-body { padding: 20px; }
        .modal-footer { border-top: 1px solid var(--border); padding: 12px 20px; }
        .modal .form-control, .modal .form-select {
            background: var(--bg-primary);
            border: 1px solid var(--border);
            color: var(--text-primary);
            border-radius: 8px;
        }
        .modal .form-control:focus, .modal .form-select:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(59,130,246,0.35);
        }
        .modal .form-label { color: var(--text-secondary); font-weight: 500; font-size: 0.88rem; }
        .btn-close { filter: invert(1) grayscale(1) brightness(2); }

        .modal-valor-input {
            font-size: 2rem;
            font-weight: 700;
            text-align: center;
            padding: 16px;
        }

        .modal-btn-primary {
            background: var(--accent-blue);
            border: none;
            color: #fff;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
        }
        .modal-btn-primary:hover { background: #2563eb; }
        .modal-btn-secondary {
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
        }
        .modal-btn-secondary:hover { background: var(--border); color: var(--text-primary); }
        .modal-btn-danger {
            background: var(--accent-red);
            border: none;
            color: #fff;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }
        .modal-btn-danger:hover { background: #dc2626; }

        .modal-btn-green {
            background: var(--accent-green);
            border: none;
            color: #000;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
        }
        .modal-btn-green:hover { background: #16a34a; }

        /* Client search in modal */
        .client-search-results {
            max-height: 200px;
            overflow-y: auto;
            margin-top: 4px;
        }
        .client-search-item {
            padding: 8px 12px;
            cursor: pointer;
            border-bottom: 1px solid rgba(71,85,105,0.2);
            transition: background 0.1s;
        }
        .client-search-item:hover { background: var(--bg-tertiary); }

        /* Alerts */
        .pdv-alert {
            position: fixed;
            top: 60px;
            right: 16px;
            z-index: 10000;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: slideIn 0.3s ease-out;
            box-shadow: 0 8px 30px rgba(0,0,0,0.3);
        }
        .pdv-alert.success { background: rgba(34,197,94,0.15); border: 1px solid var(--accent-green); color: var(--accent-green); }
        .pdv-alert.error { background: rgba(239,68,68,0.15); border: 1px solid var(--accent-red); color: var(--accent-red); }
        .pdv-alert.warning { background: rgba(234,179,8,0.15); border: 1px solid var(--accent-yellow); color: var(--accent-yellow); }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* Print receipt iframe */
        #printFrame { display: none; }

        /* Loading spinner */
        .spinner-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.7);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 99999;
        }
        .spinner-overlay.show { display: flex; }
        .spinner-box {
            text-align: center;
            color: var(--text-primary);
        }
        .spinner-box .spinner-border { width: 3rem; height: 3rem; }
        .spinner-box p { margin-top: 12px; font-weight: 600; }

        /* ===== FOCO VISÍVEL (teclado) ===== */
        :focus-visible { outline: 2px solid var(--accent-blue); outline-offset: 2px; border-radius: 6px; }
        #searchInput:focus-visible, .qty-control input:focus-visible, .modal .form-control:focus-visible, .modal .form-select:focus-visible { outline: none; }

        /* ===== Cafeteria (30/10/2026): atalhos e adicionais ===== */
        .atalhos-panel {
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: 10px;
            margin-bottom: 10px;
            padding: 8px;
            max-height: 38vh;
            display: flex;
            flex-direction: column;
        }
        .atalhos-panel.recolhido .atalhos-grid, .atalhos-panel.recolhido .atalhos-tabs { display: none; }
        .atalhos-head { display: flex; align-items: center; gap: 8px; font-size: .8rem; color: var(--text-secondary); }
        .atalhos-head .btn-toggle { margin-left: auto; background: transparent; border: 1px solid var(--border); color: var(--text-secondary); border-radius: 6px; font-size: .75rem; padding: 2px 8px; }
        .atalhos-tabs { display: flex; gap: 6px; overflow-x: auto; padding: 6px 0; flex: none; }
        .atalhos-tabs button { flex: none; background: var(--bg-tertiary); border: 1px solid var(--border); color: var(--text-primary); border-radius: 999px; padding: 4px 12px; font-size: .8rem; }
        .atalhos-tabs button.active { background: var(--accent-blue); border-color: var(--accent-blue); color: #fff; }
        .atalhos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(118px, 1fr)); gap: 6px; overflow-y: auto; }
        .atalho-btn { background: var(--bg-tertiary); border: 1px solid var(--border); color: var(--text-primary); border-radius: 8px; padding: 8px; text-align: left; min-height: 64px; display: flex; flex-direction: column; justify-content: space-between; }
        .atalho-btn:hover, .atalho-btn:focus-visible { border-color: var(--accent-blue); outline: none; }
        .atalho-btn .nome { font-size: .82rem; font-weight: 600; line-height: 1.2; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .atalho-btn .preco { font-size: .78rem; color: var(--accent-green); margin-top: 4px; }
        .atalho-btn .tem-opcoes { font-size: .7rem; color: var(--text-secondary); }
        .item-opcoes { display: block; font-size: .75rem; color: var(--text-secondary); margin-top: 2px; }
        #modalOpcoes .modal-content { background: var(--bg-secondary); color: var(--text-primary); border: 1px solid var(--border); }
        #modalOpcoes .grupo-opcoes + .grupo-opcoes { margin-top: 14px; }
        #modalOpcoes .grupo-titulo { font-weight: 600; margin-bottom: 6px; }
        #modalOpcoes .grupo-titulo small { font-weight: 400; color: var(--text-secondary); }
        #modalOpcoes .grupo-titulo.faltando small { color: var(--accent-yellow); }
        #modalOpcoes .opcoes-lista { display: flex; flex-wrap: wrap; gap: 6px; }
        #modalOpcoes .opcao-btn { background: var(--bg-tertiary); border: 1px solid var(--border); color: var(--text-primary); border-radius: 8px; padding: 8px 12px; min-width: 110px; text-align: left; }
        #modalOpcoes .opcao-btn.sel { border-color: var(--accent-green); background: rgba(34,197,94,.15); }
        #modalOpcoes .opcao-btn small { display: block; color: var(--text-secondary); }

        @media (prefers-reduced-motion: reduce) {
            .pdv-alert { animation: none; }
            .btn-finalizar:hover, .no-caixa-box .btn-open-caixa:hover { transform: none; }
        }

        /* ===== CELULAR E TABLET EM PÉ (< 768px): empilha os painéis ===== */
        @media (max-width: 767.98px) {
            html, body { height: auto; overflow: auto; }
            .pdv-topbar { height: auto; flex-wrap: wrap; padding: 8px 12px; gap: 6px 12px; }
            .topbar-info { flex-wrap: wrap; gap: 4px 12px; }
            .pdv-main { flex-direction: column; height: auto; min-height: calc(100vh - 52px); }
            .pdv-left { flex: none; padding: 10px 10px 0; overflow: visible; }
            .items-container { flex: none; max-height: 42vh; min-height: 160px; overflow: auto; }
            .items-table .col-code { display: none; }
            .items-table .col-qty { width: 104px; }
            .pdv-right { flex: none; border-left: 0; border-top: 1px solid var(--border); overflow: visible; }
            #searchInput { font-size: 1rem; padding: 10px 12px 10px 40px; }
            .summary-total .amount { font-size: 1.9rem; }
            .btn-finalizar { position: sticky; bottom: 8px; z-index: 5; }
            /* legenda de atalhos F1-F12 não se aplica ao toque */
            .pdv-bottombar { display: none; }
        }
    </style>
</head>
<body>

{{-- ===== TOP BAR ===== --}}
<div class="pdv-topbar">
    <div class="topbar-brand">
@if($portaGersen)
        {{-- Porta Gersen: marca do Gersen para quem entrou por lá --}}
        <img src="{{ $portaGersen['logo'] }}" alt="{{ $portaGersen['nome'] }}" style="height:36px;width:auto;display:block;margin-right:4px;">
@endif
        <i class="bi bi-cart3"></i>
        <span>PDV</span>
    </div>
    <div class="topbar-info">
        <span><span class="label">Unidade:</span> <span class="value">{{ $unidade->nome ?? '-' }}</span></span>
        <span><span class="label">Operador:</span> <span class="value">{{ auth()->user()->name }}</span></span>
        @if($caixa)
            <span><span class="label">Caixa:</span> <span class="value">#{{ $caixa->numero_caixa }}</span></span>
        @endif
        @if($escolherEstoque)
            {{-- Configurações da Loja → "Estoque na venda (PDV)". A venda inteira sai do estoque escolhido. --}}
            <span title="De qual estoque desta loja a venda sai">
                <span class="label">Sai de:</span>
                <select id="estoqueSaida" class="estoque-saida" onchange="PDV.trocarEstoqueSaida(this)">
                    @foreach($estoquesLoja as $est)
                        <option value="{{ $est->id }}" @selected($est->id === $estoquesLoja->first()->id)>{{ $est->nome }}{{ $est->permite_venda ? ' (venda)' : '' }}</option>
                    @endforeach
                </select>
            </span>
        @endif
    </div>
    <div class="topbar-spacer"></div>

    {{-- Fiscal Indicator: mesma regra da emissão (fiscal ligado + emite NFC-e). O campo antigo
         tipo_cupom_pdv só vale quando emite_nfce não existe — antes o aviso olhava só para ele e
         dizia "Não Fiscal" numa loja que emitia NFC-e (MISS MERLINDA, 07/12/2026). --}}
    @if($configFiscal && $configFiscal->emissao_fiscal_ativa && ($configFiscal->emite_nfce ?? ($configFiscal->tipo_cupom_pdv === 'fiscal')))
        <div class="topbar-fiscal fiscal-on"><span class="dot"></span> NFC-e Ativa</div>
    @else
        <div class="topbar-fiscal fiscal-off"><span class="dot"></span> Não Fiscal</div>
    @endif

    <button type="button" class="topbar-fiscal" style="background:rgba(99,102,241,.18); color:var(--text-primary); border:0; cursor:pointer;" onclick="PDV.abrirReimprimir()" title="Reimprimir recibo ou cupom de uma venda">
        <i class="bi bi-printer"></i> Reimprimir
    </button>

    {{-- Os vídeos tocam só na aba Treinamento; aqui é só o caminho até ela (19/10/2026) --}}
    <a href="{{ route('app.treinamento.index') }}" class="topbar-fiscal" style="background:rgba(99,102,241,.18); color:var(--text-primary); text-decoration:none;" title="Vídeos de como usar o ERP">
        <i class="bi bi-play-btn"></i> Treinamento
    </a>
@if($portaGersen)
    {{-- Porta Gersen: volta para a tela de sistemas do Gersen --}}
    <a href="{{ $portaGersen['sistemas'] }}" class="topbar-fiscal" data-porta-gersen="sistemas" style="background:rgba(255,255,255,.12); color:var(--text-primary); text-decoration:none;" title="Voltar para a tela de sistemas">
        <i class="bi bi-grid-fill"></i> Sistemas
    </a>
@endif

    @if(\App\Services\Ajuda\AjudaLiberacao::paraUsuario(auth()->user()))
        {{-- Agente de ajuda (21/11/2026): no PDV o botão fica aqui, não no canto (cobriria o Finalizar) --}}
        <button type="button" class="topbar-fiscal" style="background:rgba(99,102,241,.18); color:var(--text-primary); border:0; cursor:pointer;" onclick="window.ERPAjuda && ERPAjuda.abrir()" title="Tirar dúvida ou relatar um problema">
            <i class="bi bi-chat-dots"></i> Ajuda
        </button>
    @endif

    <div class="topbar-clock" id="clock">--:--:--</div>
</div>

{{-- ===== MODAL REIMPRIMIR (09/09/2026) — recibo/cupom de qualquer venda do dia, para quando a impressora falha ===== --}}
<div class="modal fade" id="modalReimprimir" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-printer me-2"></i>Reimprimir recibo / cupom</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <label for="reimprimirData" class="form-label mb-0">Dia</label>
                    <input type="date" class="form-control" id="reimprimirData" style="max-width:190px;" onchange="PDV.carregarReimprimir()">
                    <small style="color:var(--text-muted);">vendas desta loja no dia escolhido</small>
                </div>
                <div class="client-search-results" id="reimprimirLista" style="max-height:60vh; overflow:auto;"></div>
            </div>
        </div>
    </div>
</div>

{{-- ===== NO CAIXA OVERLAY ===== --}}
@if(!$caixa)
<div class="no-caixa-overlay" id="noCaixaOverlay">
    <div class="no-caixa-box">
        <i class="bi bi-lock"></i>
        <h3>Caixa Fechado</h3>
        <p>E necessario abrir o caixa para iniciar as vendas.</p>
        <a href="{{ route('app.caixa.abrir') }}" class="btn-open-caixa">
            <i class="bi bi-unlock"></i> Abrir Caixa
        </a>
        @if(\App\Http\Middleware\CheckPermission::modoPdv(auth()->user()))
            {{-- Modo "só PDV": o dashboard não existe para este usuário, e mandá-lo
                 para lá só produziria um redirect de volta ao PDV. A saída é sair. --}}
            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn-back"
                        style="background:none;border:0;padding:0;width:100%;cursor:pointer;">
                    <i class="bi bi-box-arrow-right"></i> Sair do sistema
                </button>
            </form>
        @else
            <a href="{{ route('app.dashboard') }}" class="btn-back">
                <i class="bi bi-arrow-left"></i> Voltar ao Dashboard
            </a>
        @endif
    </div>
</div>
@endif

{{-- ===== MAIN CONTENT ===== --}}
<div class="pdv-main">
    {{-- LEFT PANEL --}}
    <div class="pdv-left">
        <div class="search-container">
            <div class="search-input-wrap">
                <i class="bi bi-upc-scan"></i>
                <input type="text" id="searchInput"
                    placeholder="Buscar produto por código de barras, código interno ou descrição..."
                    autocomplete="off" {{ !$caixa ? 'disabled' : '' }}>
                <div class="search-results-dropdown" id="searchDropdown"></div>
            </div>
        </div>

        @if($configLoja->pdv_atalhos)
            {{-- Atalhos (cafeteria, 30/10/2026): F5 mostra/esconde --}}
            <div class="atalhos-panel" id="atalhosPanel">
                <div class="atalhos-head">
                    <i class="bi bi-grid-3x3-gap"></i>
                    <span id="atalhosTitulo">Atalhos</span>
                    <button type="button" class="btn-toggle" onclick="PDV.toggleAtalhos()" title="Mostrar/esconder (F5)"><kbd>F5</kbd> <span id="atalhosToggleTxt">esconder</span></button>
                </div>
                <div class="atalhos-tabs" id="atalhosTabs" role="tablist"></div>
                <div class="atalhos-grid" id="atalhosGrid"><div class="text-muted small p-2">Carregando…</div></div>
            </div>
        @endif

        <div class="items-container">
            <table class="items-table">
                <thead>
                    <tr>
                        <th class="col-seq">#</th>
                        <th class="col-code">CODIGO</th>
                        <th class="col-desc">DESCRICAO</th>
                        <th class="col-qty">QTD</th>
                        <th class="col-price">UNITARIO</th>
                        <th class="col-total">TOTAL</th>
                        <th class="col-actions"></th>
                    </tr>
                </thead>
                <tbody id="itemsBody">
                </tbody>
            </table>
            <div class="items-empty" id="itemsEmpty">
                <i class="bi bi-cart-x"></i>
                <p>Nenhum item adicionado</p>
                <div class="shortcut">Pressione <kbd>F1</kbd> ou leia um código de barras para iniciar</div>
            </div>
        </div>
    </div>

    {{-- RIGHT PANEL --}}
    <div class="pdv-right">
        {{-- Cliente --}}
        <div class="cliente-section">
            <div class="cliente-display" id="clienteDisplay">
                <span class="no-cliente" id="noCliente">
                    <i class="bi bi-person-plus me-1"></i> Sem cliente (F2)
                </span>
                <span class="cliente-name" id="clienteName" style="display:none;"></span>
                <span class="cliente-doc" id="clienteDoc" style="display:none;"></span>
                <button class="btn-cliente-clear" id="clienteClear" style="display:none;" title="Remover cliente">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        {{-- CPF/CNPJ na nota (avulso — vai no cupom fiscal sem cadastrar cliente) --}}
        <div class="cliente-section">
            <input type="text" id="cpfNota" maxlength="18" autocomplete="off"
                   placeholder="CPF/CNPJ na nota (opcional)"
                   style="width:100%; background:var(--bg-primary); border:1px solid var(--border); color:var(--text-primary); border-radius:8px; font-size:0.85rem; padding:8px 12px;">
        </div>

        {{-- Vendedor — sempre visível; a venda, comissão e (se ligado na Config
             da Loja) o caixa são atribuídos a quem estiver selecionado --}}
        <div class="cliente-section">
            <select id="vendedorSelect" class="form-select" title="Vendedor da venda (F3)"
                    style="background:var(--bg-primary); border:1px solid var(--border); color:var(--text-primary); border-radius:8px; font-size:0.85rem; padding:8px 12px;">
                <option value="">Vendedor: {{ auth()->user()->name }} (padrão)</option>
                @foreach(($operadores ?? collect()) as $op)
                    <option value="{{ $op->id }}">{{ $op->name }} ({{ $op->perfil }})</option>
                @endforeach
            </select>
        </div>

        {{-- Summary --}}
        <div class="summary-section">
            <div class="summary-row">
                <span>Subtotal</span>
                <span class="summary-val" id="summarySubtotal">R$ 0,00</span>
            </div>
            <div class="summary-row discount" id="discountRow" style="display:none;">
                <span>Desconto</span>
                <span class="summary-val" id="summaryDiscount">- R$ 0,00</span>
            </div>
            <div class="summary-row" id="creditoRow" style="display:none; color:var(--accent-teal, #20c997);">
                <span>Crédito da troca <small id="creditoCodigo" style="opacity:.75;"></small></span>
                <span class="summary-val" id="summaryCredito" style="color:var(--accent-teal, #20c997);">- R$ 0,00</span>
            </div>
            <div class="summary-row" id="acrescimoRow" style="display:none; color:var(--accent-yellow, #ffc107);">
                <span>Acréscimo cartão</span>
                <span class="summary-val" id="summaryAcrescimo" style="color:var(--accent-yellow, #ffc107);">+ R$ 0,00</span>
            </div>
            <div class="summary-row" id="restanteRow" style="display:none;">
                <span>A pagar</span>
                <span class="summary-val" id="summaryRestante">R$ 0,00</span>
            </div>
            <div class="summary-total">
                <span class="label">TOTAL</span>
                <span class="amount" id="summaryTotal">R$ 0,00</span>
                <div id="tabelaPrecoBadge" style="display:none; font-size:0.72rem; font-weight:600; color:var(--accent-yellow, #ffc107); text-align:right;"></div>
            </div>
            <div class="items-count" id="itemsCount">0 itens</div>
        </div>

        {{-- Payment buttons --}}
        {{-- Botões vindos de Configurações → Formas de pagamento (14/11/2026).
             data-forma = código gravado (o JS e o servidor seguem decidindo por ele);
             data-chave/data-nome = qual botão foi, para a venda guardar o nome. --}}
        <div class="payment-grid">
            @foreach($formasPagamento as $fp)
            <button class="btn-pay{{ $fp->largura === 2 ? ' pay-largo' : '' }}" data-forma="{{ $fp->codigoGravado() }}" data-chave="{{ $fp->chave }}" data-nome="{{ $fp->nome }}" title="{{ $fp->nome }}">
                <i class="bi {{ $fp->icone }}" style="color: {{ $fp->cor ?: 'inherit' }}" aria-hidden="true"></i> {{ $fp->nome }}
            </button>
            @endforeach
        </div>

        {{-- Split payments --}}
        <div class="split-payments" id="splitPayments" style="display:none;">
            <div id="splitList"></div>
            <div class="split-remaining" id="splitRemaining"></div>
        </div>

        {{-- Troco --}}
        <div class="troco-display" id="trocoDisplay">
            <div class="troco-label">TROCO</div>
            <div class="troco-value" id="trocoValue">R$ 0,00</div>
        </div>

        {{-- Action buttons --}}
        <div class="action-buttons">
            <button class="btn-action" onclick="PDV.openDesconto()" title="Desconto geral">
                <i class="bi bi-percent"></i> Desconto
                <kbd>F4</kbd>
            </button>
            <button class="btn-action" onclick="PDV.openTroca()" title="Troca / devolução de uma venda">
                <i class="bi bi-arrow-repeat"></i> Troca
                <kbd>F6</kbd>
            </button>
            <button class="btn-action" onclick="PDV.openSangria()" title="Sangria">
                <i class="bi bi-arrow-down-circle"></i> Sangria
                <kbd>F7</kbd>
            </button>
            <button class="btn-action" onclick="PDV.openSuprimento()" title="Suprimento">
                <i class="bi bi-arrow-up-circle"></i> Suprim.
                <kbd>F8</kbd>
            </button>
            @php $botaoFiado = $formasPagamento->first(fn ($fp) => $fp->codigoGravado() === \App\Services\FiadoService::FORMA); @endphp
            @if($botaoFiado)
            <button class="btn-action" id="btnReceberFiado" onclick="PDV.openReceberFiado()" title="Cliente veio pagar o que comprou no {{ $botaoFiado->nome }}">
                <i class="bi bi-cash-coin"></i> Receber {{ \Illuminate\Support\Str::limit($botaoFiado->nome, 12, '') }}
            </button>
            @endif
            <button class="btn-action danger" onclick="PDV.cancelarItem()" title="Cancelar item selecionado">
                <i class="bi bi-x-circle"></i> Cancelar
                <kbd>F9</kbd>
            </button>
        </div>

        {{-- Finalizar --}}
        {{-- Documento na finalização: automático (parametrizado) ou escolha manual --}}
        <div id="docChoice" style="display:flex; gap:4px; margin-bottom:6px;">
            <button type="button" class="btn-doc active" data-doc="" title="Segue a parametrização das Configurações da Loja"
                    style="flex:1; font-size:0.72rem; padding:4px 2px;">Auto</button>
            <button type="button" class="btn-doc" data-doc="recibo" title="Força recibo (não fiscal)"
                    style="flex:1; font-size:0.72rem; padding:4px 2px;">Recibo</button>
            <button type="button" class="btn-doc" data-doc="cupom_fiscal" title="Força cupom fiscal (NFC-e)"
                    style="flex:1; font-size:0.72rem; padding:4px 2px;">Cupom Fiscal</button>
        </div>
        <button class="btn-finalizar" id="btnFinalizar" disabled onclick="PDV.finalizarVenda()">
            <i class="bi bi-check-circle"></i> FINALIZAR VENDA <kbd>F12</kbd>
        </button>
    </div>
</div>

{{-- ===== BOTTOM BAR ===== --}}
<div class="pdv-bottombar">
    <span><kbd>F1</kbd> Buscar</span>
    <span><kbd>F2</kbd> Cliente</span>
    <span><kbd>F3</kbd> Vendedor</span>
    <span><kbd>F4</kbd> Desconto</span>
    @if($configLoja->pdv_atalhos)
        <span><kbd>F5</kbd> Atalhos</span>
    @endif
    <span><kbd>F6</kbd> Troca</span>
    <span><kbd>F7</kbd> Sangria</span>
    <span><kbd>F8</kbd> Suprimento</span>
    <span><kbd>F9</kbd> Cancelar Item</span>
    <span><kbd>F10</kbd> Fechar Caixa</span>
    <span><kbd>F12</kbd> Finalizar</span>
    <div style="flex:1"></div>
    <span><kbd>ESC</kbd> Limpar/Fechar</span>
</div>

{{-- ===== MODALS ===== --}}

{{-- Modal: adicionais do produto (cafeteria, 30/10/2026) --}}
<div class="modal fade" id="modalOpcoes" tabindex="-1" aria-labelledby="modalOpcoesTitulo">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-secondary">
                <h5 class="modal-title" id="modalOpcoesTitulo">Opções</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body" id="modalOpcoesCorpo"></div>
            <div class="modal-footer border-secondary d-flex justify-content-between">
                <div><span class="text-secondary small">Item</span> <strong id="modalOpcoesTotal">R$ 0,00</strong></div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="btnConfirmarOpcoes" onclick="PDV.confirmarOpcoes()"><i class="bi bi-check-lg me-1"></i> Lançar <kbd class="ms-1">Enter</kbd></button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Pagamento (valor input for dinheiro) --}}
<div class="modal fade" id="modalPagamento" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPagamentoTitle">Pagamento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Forma de Pagamento</label>
                    <div class="fw-bold fs-5" id="modalPagamentoForma"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Valor Total da Venda</label>
                    <div class="fw-bold fs-5 text-success" id="modalPagamentoTotal"></div>
                </div>
                <div class="mb-3" id="valorRecebidoWrap">
                    <label for="valorRecebido" class="form-label">Valor Recebido</label>
                    <input type="number" class="form-control modal-valor-input" id="valorRecebido"
                        step="0.01" min="0" placeholder="0,00">
                </div>
                {{-- Acréscimo da forma (regra `por_parte`): a conta aparece enquanto o
                     caixa digita, para ele falar o número certo na maquininha. --}}
                <div id="acrescimoFormaResumo" style="display:none; margin-bottom:1rem; padding:.6rem .75rem;
                     border-radius:.5rem; background:rgba(255,193,7,.12);
                     border:1px solid rgba(255,193,7,.35); font-size:.9rem;"></div>
                <div class="mb-3" id="parcelasWrap" style="display:none;">
                    <label for="parcelasSelect" class="form-label">Parcelas</label>
                    <select class="form-select" id="parcelasSelect"
                            style="background:var(--bg-primary); color:var(--text-primary); border-color:var(--border-color, #3a3a48);"></select>
                    <div id="jurosResumo" style="display:none; margin-top:.5rem; padding:.6rem .75rem;
                         border-radius:.5rem; background:rgba(255,193,7,.12);
                         border:1px solid rgba(255,193,7,.35); font-size:.9rem;"></div>
                </div>
                {{-- Fiado / direto com a loja (16/11/2026): cliente, vencimento e parcelas --}}
                <div id="fiadoWrap" style="display:none;" class="mb-3">
                    <div id="fiadoCliente" style="padding:.6rem .75rem; border-radius:.5rem; background:rgba(13,110,253,.12);
                         border:1px solid rgba(13,110,253,.35); font-size:.9rem; margin-bottom:.75rem;"></div>
                    <div class="row g-2">
                        <div class="col-7">
                            <label for="fiadoVencimento" class="form-label">1º vencimento</label>
                            <input type="date" class="form-control" id="fiadoVencimento"
                                   style="background:var(--bg-primary); color:var(--text-primary); border-color:var(--border-color, #3a3a48);">
                        </div>
                        <div class="col-5">
                            <label for="fiadoParcelas" class="form-label">Parcelas</label>
                            <select class="form-select" id="fiadoParcelas"
                                    style="background:var(--bg-primary); color:var(--text-primary); border-color:var(--border-color, #3a3a48);">
                                @for($i = 1; $i <= \App\Services\FiadoService::MAX_PARCELAS; $i++)
                                    <option value="{{ $i }}">{{ $i }}x</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <div id="fiadoResumo" style="font-size:.85rem; color:var(--text-muted); margin-top:.4rem;"></div>
                </div>
                <div id="modalTrocoWrap" style="display:none;" class="text-center mt-3">
                    <div style="color:var(--text-muted); font-size:0.85rem;">TROCO</div>
                    <div style="font-size:2rem; font-weight:800; color:var(--accent-green);" id="modalTroco">R$ 0,00</div>
                </div>
                <div class="form-check mt-3" id="splitCheck">
                    <input class="form-check-input" type="checkbox" id="isSplitPayment">
                    <label class="form-check-label" for="isSplitPayment" style="color:var(--text-secondary);">
                        Pagamento dividido (split)
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="modal-btn-green" id="btnConfirmarPagamento" onclick="PDV.confirmarPagamento()">
                    <i class="bi bi-check-lg"></i> Confirmar
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Cliente --}}
<div class="modal fade" id="modalCliente" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Selecionar Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" class="form-control" id="clienteSearchInput"
                    placeholder="Buscar por nome ou CPF/CNPJ..." autocomplete="off">
                <div class="client-search-results" id="clienteSearchResults"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn-secondary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Desconto --}}
<div class="modal fade" id="modalDesconto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-percent me-2"></i>Desconto na Venda</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="descontoTipo" class="form-label">Tipo de Desconto</label>
                    <select class="form-select" id="descontoTipo">
                        <option value="valor">Valor (R$)</option>
                        <option value="percentual">Percentual (%)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="descontoInput" class="form-label">Valor</label>
                    <input type="number" class="form-control modal-valor-input" id="descontoInput"
                        step="0.01" min="0" placeholder="0,00">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="modal-btn-primary" onclick="PDV.aplicarDesconto()">Aplicar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Receber fiado (16/11/2026) --}}
@if($botaoFiado ?? null)
<div class="modal fade" id="modalReceberFiado" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cash-coin me-2" style="color:var(--accent-green)"></i>Receber {{ $botaoFiado->nome }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="rfBusca">
                    <label for="rfBuscaInput" class="form-label">Cliente</label>
                    <input type="text" class="form-control" id="rfBuscaInput" placeholder="Nome ou CPF do cliente..." autocomplete="off">
                    <div class="client-search-results" id="rfResultados"></div>
                </div>
                <div id="rfConta" style="display:none;">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-bold" id="rfNome"></div>
                            <div style="font-size:.8rem; color:var(--text-muted);" id="rfDoc"></div>
                        </div>
                        <button type="button" class="modal-btn-secondary" style="padding:4px 10px; font-size:.8rem;" onclick="PDV.rfTrocarCliente()">Trocar</button>
                    </div>
                    <div class="text-center mb-2">
                        <div style="font-size:.8rem; color:var(--text-muted);">DEVE</div>
                        <div style="font-size:1.8rem; font-weight:800; color:var(--accent-red, #dc3545);" id="rfDevendo">R$ 0,00</div>
                        <div style="font-size:.8rem;" id="rfVencido"></div>
                    </div>
                    <div id="rfContas" style="max-height:120px; overflow:auto; font-size:.82rem; margin-bottom:.75rem;"></div>
                    <div class="mb-3">
                        <label for="rfValor" class="form-label">Valor que o cliente está pagando</label>
                        <input type="number" class="form-control modal-valor-input" id="rfValor" step="0.01" min="0.01" placeholder="0,00">
                        <div style="font-size:.78rem; color:var(--text-muted); margin-top:.25rem;">Pode ser só uma parte — abate as contas mais antigas primeiro.</div>
                    </div>
                    <label class="form-label">Como pagou</label>
                    <div class="d-flex flex-wrap gap-2 mb-3" id="rfFormas">
                        @foreach(app(\App\Services\FiadoService::class)->formasDeRecebimento((int) (session('empresa_id') ?? auth()->user()->empresa_id)) as $fr)
                            <button type="button" class="btn-pay rf-forma" data-chave="{{ $fr->chave }}" style="flex:1 1 30%; min-height:48px; padding:6px;">
                                <i class="bi {{ $fr->icone }}" style="color: {{ $fr->cor ?: 'inherit' }}"></i> {{ $fr->nome }}
                            </button>
                        @endforeach
                    </div>
                    <input type="text" class="form-control" id="rfObs" maxlength="255" placeholder="Observação (opcional)">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="modal-btn-green" id="rfConfirmar" onclick="PDV.confirmarReceberFiado()" disabled>
                    <i class="bi bi-check-lg"></i> Receber
                </button>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Modal: Sangria --}}
<div class="modal fade" id="modalSangria" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-down-circle me-2" style="color:var(--accent-red)"></i>Sangria</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="sangriaValor" class="form-label">Valor</label>
                    <input type="number" class="form-control modal-valor-input" id="sangriaValor"
                        step="0.01" min="0.01" placeholder="0,00">
                </div>
                <div class="mb-3">
                    <label for="sangriaDescricao" class="form-label">Descrição / Motivo</label>
                    <input type="text" class="form-control" id="sangriaDescricao" placeholder="Ex: Pagamento fornecedor">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="modal-btn-danger" onclick="PDV.enviarSangria()">
                    <i class="bi bi-arrow-down-circle"></i> Registrar Sangria
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Suprimento --}}
<div class="modal fade" id="modalSuprimento" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-up-circle me-2" style="color:var(--accent-cyan)"></i>Suprimento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="suprimentoValor" class="form-label">Valor</label>
                    <input type="number" class="form-control modal-valor-input" id="suprimentoValor"
                        step="0.01" min="0.01" placeholder="0,00">
                </div>
                <div class="mb-3">
                    <label for="suprimentoDescricao" class="form-label">Descrição / Motivo</label>
                    <input type="text" class="form-control" id="suprimentoDescricao" placeholder="Ex: Troco adicional">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="modal-btn-primary" onclick="PDV.enviarSuprimento()">
                    <i class="bi bi-arrow-up-circle"></i> Registrar Suprimento
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Troca / Devolução (F6) — 03/09/2026 --}}
<div class="modal fade" id="modalTroca" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-repeat me-2" style="color:var(--accent-teal, #20c997)"></i><span id="trocaTitulo">Troca / Devolução</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
                {{-- Passo 1: achar a venda --}}
                <div id="trocaPasso1">
                    <label for="trocaBusca" class="form-label">Qual venda? <small style="color:var(--text-muted);">número da venda, código do cupom (V123) ou nome do cliente — vale venda de qualquer dia e de qualquer loja</small></label>
                    <div class="d-flex gap-2">
                        <input type="text" class="form-control" id="trocaBusca" placeholder="Ex.: 158, V158 ou Maria" autocomplete="off">
                        <button type="button" class="modal-btn-primary" onclick="PDV.buscarVendasTroca()" aria-label="Buscar vendas"><i class="bi bi-search" aria-hidden="true"></i></button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2" style="margin-top:8px;">
                        <small style="color:var(--text-muted);">A peça não foi vendida por este sistema?</small>
                        <button type="button" class="modal-btn-secondary" onclick="PDV.trocaSemVenda()"><i class="bi bi-upc-scan"></i> Peça sem venda — bipar o código</button>
                    </div>
                    <div class="client-search-results" id="trocaResultados" style="margin-top:10px;"></div>
                </div>

                {{-- Passo 2: o que volta --}}
                <div id="trocaPasso2" style="display:none;">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                        <div>
                            <div style="font-weight:700; font-size:1.05rem;"><span id="trocaVendaTitulo">Venda</span> <small id="trocaVendaInfo" style="color:var(--text-muted); font-weight:400;"></small></div>
                            <div id="trocaVendaCliente" style="font-size:.85rem; color:var(--text-secondary);"></div>
                        </div>
                        <button type="button" class="modal-btn-secondary" onclick="PDV.trocaVoltar()"><i class="bi bi-arrow-left"></i> Outra venda</button>
                    </div>
                    <div id="trocaPolitica" style="display:none; padding:8px 12px; border-radius:8px; font-size:.83rem; margin-bottom:10px;"></div>

                    <table class="table table-sm mb-2" style="color:var(--text-primary); font-size:.88rem;">
                        <thead><tr style="color:var(--text-muted); font-size:.75rem; text-transform:uppercase;">
                            <th>Item</th><th class="text-end">Vendido</th><th class="text-end" style="width:110px;">Devolver</th><th class="text-end">Valor</th><th class="text-center" title="A peça volta para a prateleira?">Estoque</th>
                        </tr></thead>
                        <tbody id="trocaItens"></tbody>
                    </table>

                    {{-- Peça que NÃO está nesta venda (09/09/2026): entra pelo preço de venda atual.
                         Busca também pelo NOME (10/11/2026): a lista aparece embaixo do campo. --}}
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1" id="trocaSemCupomWrap">
                        <input type="text" class="form-control form-control-sm" id="trocaBipar" placeholder="Peça que NÃO está nesta venda: bipe o código ou digite o nome" autocomplete="off" style="max-width:400px;">
                        <button type="button" class="modal-btn-secondary" onclick="PDV.trocaBiparItem()" title="Adicionar peça sem cupom desta venda"><i class="bi bi-upc-scan"></i> Adicionar</button>
                        <small style="color:var(--text-muted);">peça sem cupom entra pelo preço de venda de hoje</small>
                    </div>
                    <div id="trocaBiparLista" style="display:none; max-width:560px; max-height:240px; overflow-y:auto; border:1px solid var(--border); border-radius:8px; background:var(--bg-secondary);" class="mb-2"></div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-5">
                            <label for="trocaMotivo" class="form-label">Motivo</label>
                            <select class="form-select" id="trocaMotivo"></select>
                        </div>
                        <div class="col-md-7">
                            <label for="trocaMotivoTexto" class="form-label">Detalhe <small style="color:var(--text-muted);">(opcional)</small></label>
                            <input type="text" class="form-control" id="trocaMotivoTexto" maxlength="500" placeholder="Ex.: veio pequeno, cliente quer o M">
                        </div>
                    </div>

                    <div id="trocaEstoqueWrap" style="display:none;" class="mb-2">
                        <label for="trocaEstoque" class="form-label">Em qual estoque a peça entra</label>
                        <select class="form-select" id="trocaEstoque"></select>
                    </div>

                    <div id="trocaSobraWrap" class="mb-2" style="display:none;">
                        <label class="form-label">O cliente não vai levar nada agora. A sobra…</label>
                        <div class="d-flex gap-2 flex-wrap">
                            <label class="form-check" style="padding:8px 12px; border:1px solid var(--border-color, #3a3a48); border-radius:8px; cursor:pointer;">
                                <input class="form-check-input" type="radio" name="trocaSobra" value="vale" checked> vira <strong>crédito na loja (vale)</strong>
                            </label>
                            <label class="form-check" id="trocaSobraDinheiroOpt" style="padding:8px 12px; border:1px solid var(--border-color, #3a3a48); border-radius:8px; cursor:pointer;">
                                <input class="form-check-input" type="radio" name="trocaSobra" value="dinheiro"> é <strong>devolvida em dinheiro</strong> pela gaveta
                            </label>
                        </div>
                    </div>

                    <div id="trocaGerenteWrap" style="display:none; padding:10px 12px; border:1px solid var(--accent-yellow); border-radius:8px; margin-bottom:10px;">
                        <div style="font-size:.85rem; color:var(--accent-yellow); margin-bottom:6px;"><i class="bi bi-shield-lock me-1"></i><span id="trocaGerenteMotivo">Fora da política da loja</span> — autorização de um gerente:</div>
                        <div class="row g-2">
                            <div class="col-md-6"><input type="email" class="form-control" id="trocaGerenteEmail" placeholder="E-mail do gerente" autocomplete="off"></div>
                            <div class="col-md-6"><input type="password" class="form-control" id="trocaGerenteSenha" placeholder="Senha do gerente" autocomplete="new-password"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2" style="padding-top:8px; border-top:1px solid var(--border-color, #3a3a48);">
                        <div>
                            <div style="font-size:.78rem; color:var(--text-muted);">VALOR A DEVOLVER</div>
                            <div style="font-size:1.6rem; font-weight:800; color:var(--accent-teal, #20c997);" id="trocaTotal">R$ 0,00</div>
                            <div id="trocaParcelasAviso" style="display:none; font-size:.78rem; color:var(--accent-yellow);"></div>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="button" class="modal-btn-secondary" id="btnTrocaDevolver" onclick="PDV.trocaModo('devolucao')"><i class="bi bi-box-arrow-in-left"></i> Só devolver</button>
                            <button type="button" class="modal-btn-green" id="btnTrocaTrocar" onclick="PDV.registrarTroca('troca')"><i class="bi bi-upc-scan"></i> Trocar agora (bipar o que leva)</button>
                            <button type="button" class="modal-btn-green" id="btnTrocaConfirmarDevolucao" style="display:none;" onclick="PDV.registrarTroca('devolucao')"><i class="bi bi-check-lg"></i> Confirmar devolução</button>
                        </div>
                    </div>
                </div>

                {{-- Passo 3: resultado da devolução --}}
                <div id="trocaPasso3" style="display:none; text-align:center; padding:12px 0;">
                    <i class="bi bi-check-circle" style="font-size:3rem; color:var(--accent-green); display:block; margin-bottom:8px;"></i>
                    <h5>Devolução registrada</h5>
                    <div id="trocaResultado" style="font-size:.95rem; margin:10px 0 16px;"></div>
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="modal-btn-primary" onclick="PDV.imprimirComprovanteTroca()"><i class="bi bi-printer"></i> Imprimir comprovante</button>
                        <button type="button" class="modal-btn-secondary" data-bs-dismiss="modal">Fechar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Vale (código do crédito de troca) --}}
<div class="modal fade" id="modalVale" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-ticket-perforated me-2" style="color:var(--accent-teal, #20c997)"></i>Vale</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label for="valeCodigo" class="form-label">Código do vale <small style="color:var(--text-muted);">(impresso no comprovante da troca)</small></label>
                <input type="text" class="form-control modal-valor-input" id="valeCodigo" placeholder="VT-XXXX-XXXX" autocomplete="off" style="text-transform:uppercase; font-size:1.1rem;">
                <div id="valeInfo" style="display:none; margin-top:10px; font-size:.85rem;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="modal-btn-green" onclick="PDV.confirmarVale()"><i class="bi bi-check-lg"></i> Usar vale</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: sobra do crédito da troca (só quando a loja permite dinheiro) --}}
<div class="modal fade" id="modalSobraTroca" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
        <div class="modal-content">
            <div class="modal-body text-center" style="padding: 28px;">
                <div style="font-size:1.05rem; font-weight:700; margin-bottom:6px;"><i class="bi bi-cash-coin me-1"></i> Sobram <span id="sobraTrocaValor"></span> do crédito</div>
                <div style="font-size:.85rem; color:var(--text-muted); margin-bottom:16px;">O cliente devolveu mais do que está levando. O que fazer com a diferença?</div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn-doc-escolha" onclick="PDV.decidirSobraTroca(true)">
                        <i class="bi bi-cash-stack d-block fs-3 mb-1"></i> Devolver em dinheiro
                        <div style="font-size:0.72rem; opacity:0.75;">sai da gaveta agora</div>
                    </button>
                    <button type="button" class="btn-doc-escolha" onclick="PDV.decidirSobraTroca(false)">
                        <i class="bi bi-ticket-perforated d-block fs-3 mb-1"></i> Deixar no vale
                        <div style="font-size:0.72rem; opacity:0.75;">cliente usa depois</div>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Dinheiro a menos (07/10/2026): o caixa corrige o valor ou completa com outra forma --}}
<div class="modal fade" id="modalDinheiroMenor" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 470px;">
        <div class="modal-content">
            <div class="modal-body text-center" style="padding: 28px;">
                <div style="font-size:1.05rem; font-weight:700; margin-bottom:6px;"><i class="bi bi-exclamation-triangle me-1" style="color:var(--accent-orange)"></i> Dinheiro a menos</div>
                <div style="font-size:.9rem; color:var(--text-secondary); margin-bottom:4px;">Recebido <strong id="dinheiroMenorRecebido"></strong> de <strong id="dinheiroMenorDevido"></strong></div>
                <div style="font-size:1.6rem; font-weight:800; color:var(--accent-red); margin-bottom:16px;">Faltam <span id="dinheiroMenorFalta"></span></div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn-doc-escolha" onclick="PDV.corrigirDinheiroMenor()">
                        <i class="bi bi-pencil-square d-block fs-3 mb-1"></i> Corrigir valor
                        <div style="font-size:0.72rem; opacity:0.75;">voltar e digitar de novo</div>
                    </button>
                    <button type="button" class="btn-doc-escolha" onclick="PDV.completarDinheiroMenor()">
                        <i class="bi bi-credit-card d-block fs-3 mb-1"></i> Completar com outra forma
                        <div style="font-size:0.72rem; opacity:0.75;">o dinheiro fica lançado; falta o resto</div>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Sucesso venda --}}
{{-- Pergunta de documento na finalização (modo Auto sem regra automática) --}}
<div class="modal fade" id="modalDocumento" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
        <div class="modal-content">
            <div class="modal-body text-center" style="padding: 28px;">
                <div style="font-size:1.1rem; font-weight:700; margin-bottom:16px;">
                    <i class="bi bi-printer me-1"></i> Qual documento imprimir?
                </div>
                <div class="d-flex gap-2">
                    <button type="button" id="btnDocCupom" class="btn-doc-escolha" onclick="PDV.confirmarDocumento('cupom_fiscal')">
                        <i class="bi bi-receipt-cutoff d-block fs-3 mb-1"></i> Cupom Fiscal
                        <div style="font-size:0.72rem; opacity:0.75;">NFC-e na SEFAZ</div>
                    </button>
                    <button type="button" id="btnDocRecibo" class="btn-doc-escolha" onclick="PDV.confirmarDocumento('recibo')">
                        <i class="bi bi-file-text d-block fs-3 mb-1"></i> Recibo
                        <div style="font-size:0.72rem; opacity:0.75;">Não fiscal</div>
                    </button>
                </div>
                <div style="font-size:0.7rem; color:var(--text-muted, #9a9ab0); margin-top:12px;">
                    Enter confirma o destacado · para não perguntar, escolha Recibo/Cupom antes de finalizar
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalSucesso" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="text-align:center;">
            <div class="modal-body" style="padding:40px;">
                <i class="bi bi-check-circle" style="font-size:4rem; color:var(--accent-green); display:block; margin-bottom:16px;"></i>
                <h3 style="margin-bottom:8px;">Venda Finalizada!</h3>
                <div style="font-size:0.95rem; color:var(--text-secondary); margin-bottom:4px;">Venda #<span id="sucessoNumero"></span></div>
                <div style="font-size:2rem; font-weight:800; color:var(--accent-green); margin-bottom:20px;" id="sucessoTotal"></div>
                <div id="sucessoTroco" style="display:none; margin-bottom:16px;">
                    <div style="font-size:0.85rem; color:var(--text-muted);">TROCO</div>
                    <div style="font-size:1.5rem; font-weight:700; color:var(--accent-yellow);" id="sucessoTrocoValor"></div>
                </div>
                <div id="sucessoNfceErro" style="display:none; margin-bottom:16px; padding:10px 14px; border:1px solid var(--accent-yellow); border-radius:8px; color:var(--accent-yellow); font-size:0.82rem; text-align:left; line-height:1.4;"></div>
                <div id="sucessoVale" style="display:none; margin-bottom:16px; padding:10px 14px; border:1px solid var(--accent-teal, #20c997); border-radius:8px; color:var(--text-primary); font-size:0.85rem; text-align:left; line-height:1.5;"></div>
                <div class="d-flex gap-2 justify-content-center flex-wrap">
                    <button class="modal-btn-primary" onclick="PDV.imprimirCupom()">
                        <i class="bi bi-printer"></i> Imprimir Cupom
                    </button>
                    <button class="modal-btn-secondary" id="btnImprimirTroca" style="display:none;" onclick="PDV.imprimirComprovanteTroca()">
                        <i class="bi bi-arrow-repeat"></i> Comprovante da troca
                    </button>
                    <button class="modal-btn-green" onclick="PDV.novaVenda()">
                        <i class="bi bi-plus-lg"></i> Nova Venda
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Loading overlay --}}
<div class="spinner-overlay" id="loadingOverlay">
    <div class="spinner-box">
        <div class="spinner-border text-primary" role="status"></div>
        <p>Processando venda...</p>
    </div>
</div>

{{-- ===== SESSÃO EXPIRADA (09/09/2026) =====
     Até aqui a sessão caía e o PDV não dizia nada: a busca voltava 401, o erro
     morria num console.error e a tela seguia com cara de logada. Em 08/09 foram
     192 buscas assim num dia só — a operadora digitou "taxa de entrega" mais de
     20 vezes achando que o produto tinha sumido. Ver armadilha 74. --}}
<div class="no-caixa-overlay" id="sessaoExpiradaOverlay" style="display:none;">
    <div class="no-caixa-box">
        <i class="bi bi-shield-exclamation" style="color:var(--accent-red, #ef4444);"></i>
        <h3>Sua sessão expirou</h3>
        <p>
            Por segurança o sistema desconectou depois de um tempo parado.
            <strong>Nada do que está na tela foi gravado</strong> — entre de novo e refaça esta venda.
        </p>
        <a href="{{ route('login') }}" class="btn-open-caixa">
            <i class="bi bi-box-arrow-in-right"></i> Entrar de novo
        </a>
    </div>
</div>

{{-- Print frame --}}
<iframe id="printFrame"></iframe>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script>
const PDV = {
    itens: [],
    // "Sai de" (22/10/2026): null = a loja não escolhe, a venda sai do estoque de venda
    estoqueSaidaId: {{ $escolherEstoque ? (int) $estoquesLoja->first()->id : 'null' }},
    clienteId: null,
    clienteNome: null,
    clienteTipoPreco: 'varejo',
    descontoValor: 0,
    descontoPercentual: 0,
    pagamentos: [],
    // Tabelas de preço por forma de pagamento (Configurações da Loja)
    precosCache: {},
    tabelaAtiva: 'dinheiro_pix',
    // Documento na finalização: null = automático (parametrização da loja)
    documentoEscolhido: null,
    configLoja: {!! json_encode([
        'regra_split'             => $configLoja->regra_preco_split ?? 'cartao_maior',
        // Preço cadastrado = preço do cartão (25/10/2026): a tabela "sem forma
        // escolhida" e a de boleto/crediário passa a ser a do cartão.
        'preco_base'              => $configLoja->preco_base ?? 'avista',
        'desconto_avista'         => (float) ($configLoja->desconto_avista_percentual ?? 0),
        // Desconto máximo permitido (06/11/2026): null = sem limite, 0 = sem desconto.
        // Prévia na tela; quem barra de verdade é o servidor.
        'desconto_max'            => $configLoja->desconto_max_percentual !== null ? (float) $configLoja->desconto_max_percentual : null,
        // Acréscimo por parte (regra `por_parte`, 04/09/2026): o front precisa dos
        // percentuais para mostrar a conta ANTES de confirmar. Quem grava é o
        // servidor, que refaz o cálculo — isto aqui é prévia.
        'percentual_debito'       => (float) ($configLoja->percentual_debito ?? 0),
        'percentual_credito'      => (float) ($configLoja->percentual_credito ?? 0),
        'max_parcelas'            => (int) ($configLoja->max_parcelas ?? 6),
        'juros_por_parcela'       => (object) ($configLoja->juros_por_parcela ?? []),
        // Quem decide e o service, no PHP — o front so consome, para a regra
        // nao viver em dois lugares e divergir.
        'mostrar_valor_parcelas'  => app(\App\Services\JurosParcelamentoService::class)
                                        ->mostrarValorParcelas($configLoja),
        'exists'                  => $configLoja->exists,
        'cupom_automatico_cartao' => (bool) ($configLoja->cupom_automatico_cartao ?? false),
        'cpf_emite_fiscal'        => (bool) ($configLoja->cpf_emite_fiscal ?? false),
        'padrao_impressao'        => $configLoja->padrao_impressao ?? 'recibo',
        'troca_sobra'             => $configLoja->troca_sobra ?? 'vale',
        'fiscal_ativo'            => (bool) ($configFiscal
            && $configFiscal->emissao_fiscal_ativa
            && ($configFiscal->emite_nfce ?? ($configFiscal->tipo_cupom_pdv === 'fiscal'))),
    ]) !!},
    estoquesLoja: {!! json_encode($estoquesLoja ?? []) !!},
    // Cafeteria (30/10/2026): produtos vistos na busca/atalhos (tipo, opções) e janela de adicionais
    atalhosAtivos: {{ $configLoja->pdv_atalhos ? 'true' : 'false' }},
    produtosCache: {},
    atalhosCategorias: [],
    atalhoCategoriaAtual: 0,
    opcoesPendente: null,
    pagamentoAtual: null,
    // Troca (F6): crédito da devolução aplicado na venda nova
    creditoTroca: null,
    valeSobraDinheiro: null,
    lastTrocaHtml: '',
    valeAtual: null,
    _trocaSituacao: null,
    selectedItemIndex: -1,
    barcodeBuffer: '',
    barcodeTimeout: null,
    lastCupomHtml: '',
    searchTimeout: null,
    searchSeq: 0,
    ultimaLeitura: null,

    // ===== INIT =====
    init() {
        this.updateClock();
        setInterval(() => this.updateClock(), 1000);
        this.bindKeyboardShortcuts();

        // Máscara do "CPF na nota" — aceita CNPJ alfanumérico (NT 2025.001)
        document.getElementById('cpfNota')?.addEventListener('input', function () {
            const a = this.value.replace(/[^0-9A-Za-z]/g, '').toUpperCase();
            if (/[A-Z]/.test(a) || a.length > 11) {
                const c = a.slice(0, 14);
                const base = c.slice(0, 12), dv = c.slice(12).replace(/[^0-9]/g, '');
                let v = base.slice(0, 2);
                if (base.length > 2) v += '.' + base.slice(2, 5);
                if (base.length > 5) v += '.' + base.slice(5, 8);
                if (base.length > 8) v += '/' + base.slice(8, 12);
                if (dv.length) v += '-' + dv;
                this.value = v;
            } else {
                let v = a.slice(0, 11);
                v = v.replace(/(\d{3})(\d)/, '$1.$2');
                v = v.replace(/(\d{3})(\d)/, '$1.$2');
                v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
                this.value = v;
            }
        });

        // Modal de pagamento fechado sem confirmar: volta à tabela das formas confirmadas
        document.getElementById('modalPagamento')?.addEventListener('hidden.bs.modal', () => {
            this.repriceItens();
        });

        // Escolha manual do documento (Auto / Recibo / Cupom Fiscal)
        document.querySelectorAll('#docChoice .btn-doc').forEach(btn => {
            btn.addEventListener('click', () => {
                this.documentoEscolhido = btn.dataset.doc || null;
                document.querySelectorAll('#docChoice .btn-doc').forEach(b =>
                    b.classList.toggle('active', b === btn));
            });
        });

        // Modal "Qual documento imprimir?": Enter confirma o destacado
        document.getElementById('modalDocumento')?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.confirmarDocumento(this._docPadrao || 'cupom_fiscal');
            }
        });
        this.bindSearchInput();
        this.bindPaymentButtons();
        this.bindBarcodeDetection();
        this.renderItems();
        if (this.atalhosAtivos) this.carregarAtalhos();
        document.getElementById('modalOpcoes')?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); this.confirmarOpcoes(); }
        });
        document.getElementById('modalOpcoes')?.addEventListener('hidden.bs.modal', () => {
            this.opcoesPendente = null;
            document.getElementById('searchInput')?.focus();
        });
    },

    updateClock() {
        const now = new Date();
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        document.getElementById('clock').textContent = `${h}:${m}:${s}`;
    },

    // ===== FORMATTING =====
    formatMoney(val) {
        return 'R$ ' + parseFloat(val || 0).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    },

    // ===== KEYBOARD SHORTCUTS =====
    bindKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Don't intercept when typing in inputs (except F-keys)
            const inInput = ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName);

            switch(e.key) {
                case 'F1':
                    e.preventDefault();
                    document.getElementById('searchInput').focus();
                    break;
                case 'F2':
                    e.preventDefault();
                    this.openCliente();
                    break;
                case 'F3':
                    e.preventDefault();
                    document.getElementById('vendedorSelect')?.focus();
                    break;
                case 'F4':
                    e.preventDefault();
                    this.openDesconto();
                    break;
                case 'F5':
                    // Só toma o F5 (recarregar) quando a loja ligou os atalhos
                    if (this.atalhosAtivos) {
                        e.preventDefault();
                        this.toggleAtalhos();
                    }
                    break;
                case 'F6':
                    e.preventDefault();
                    this.openTroca();
                    break;
                case 'F7':
                    e.preventDefault();
                    this.openSangria();
                    break;
                case 'F8':
                    e.preventDefault();
                    this.openSuprimento();
                    break;
                case 'F9':
                    e.preventDefault();
                    this.cancelarItem();
                    break;
                case 'F10':
                    e.preventDefault();
                    window.location.href = '{{ route("app.caixa.fechar") }}';
                    break;
                case 'F12':
                    e.preventDefault();
                    this.finalizarVenda();
                    break;
                case 'Escape':
                    e.preventDefault();
                    this.closeDropdown();
                    // Close any open modal
                    const openModal = document.querySelector('.modal.show');
                    if (openModal) {
                        bootstrap.Modal.getInstance(openModal)?.hide();
                    }
                    break;
                case 'ArrowUp':
                    if (!inInput && this.itens.length > 0) {
                        e.preventDefault();
                        this.selectedItemIndex = Math.max(0, this.selectedItemIndex - 1);
                        this.highlightItem();
                    }
                    break;
                case 'ArrowDown':
                    if (!inInput && this.itens.length > 0) {
                        e.preventDefault();
                        this.selectedItemIndex = Math.min(this.itens.length - 1, this.selectedItemIndex + 1);
                        this.highlightItem();
                    }
                    break;
                case 'Delete':
                    if (!inInput && this.selectedItemIndex >= 0) {
                        e.preventDefault();
                        this.removeItem(this.selectedItemIndex);
                    }
                    break;
            }
        });
    },

    highlightItem() {
        document.querySelectorAll('#itemsBody tr').forEach((tr, i) => {
            tr.classList.toggle('selected', i === this.selectedItemIndex);
        });
    },

    // ===== BARCODE DETECTION =====
    bindBarcodeDetection() {
        document.addEventListener('keypress', (e) => {
            const inInput = e.target === document.getElementById('searchInput');
            // Caixinha de quantidade do item: o bipe NÃO pode digitar o código nela (a
            // quantidade virava o número do código). Rajada rápida + Enter = leitor.
            const emQtd = !!(e.target.closest && e.target.closest('.qty-control') && e.target.tagName === 'INPUT');
            if (e.target.tagName === 'INPUT' && !inInput && !emQtd) return;

            // Barcode scanners type fast
            if (this.barcodeTimeout) clearTimeout(this.barcodeTimeout);

            if (e.key === 'Enter' && this.barcodeBuffer.length >= 4) {
                const code = this.barcodeBuffer;
                this.barcodeBuffer = '';
                // O Enter final do leitor não pode apertar o botão que estiver com foco
                // (abria o pagamento no meio da bipagem) nem confirmar a caixinha de quantidade.
                e.preventDefault();
                if (emQtd) { e.target.value = e.target.defaultValue; }
                if (emQtd || ['BUTTON', 'A'].includes(e.target.tagName)) e.target.blur();
                this.searchAndAddByCode(code);
                if (inInput) {
                    document.getElementById('searchInput').value = '';
                }
                return;
            }

            if (e.key.length === 1) {
                this.barcodeBuffer += e.key;
            }

            this.barcodeTimeout = setTimeout(() => {
                this.barcodeBuffer = '';
            }, 100);
        });
    },

    // A busca por texto tem espera de 300 ms; o bipe (Enter) adiciona na hora e limpa o campo,
    // mas a busca pendente ainda disparava e REABRIA a lista com o produto recém-lido — um
    // toque nela somava +1. Cancela a pendente e invalida a que já está no ar.
    cancelarBuscaPendente() {
        clearTimeout(this.searchTimeout);
        this.searchTimeout = null;
        this.searchSeq = (this.searchSeq || 0) + 1;
        this.closeDropdown();
    },

    async searchAndAddByCode(code) {
        this.cancelarBuscaPendente();
        // Releitura do leitor (modo contínuo/apresentação, ou os dois caminhos do mesmo Enter):
        // o mesmo código em menos de 300 ms é UM bipe só.
        const agora = Date.now();
        const repetida = this.ultimaLeitura && this.ultimaLeitura.code === code && agora - this.ultimaLeitura.t < 300;
        this.ultimaLeitura = { code, t: agora }; // janela deslizante: leitor em modo contínuo continua contando como um só
        if (repetida) return;
        try {
            const resp = await fetch(`/app/pdv/produto/${encodeURIComponent(code)}?grade=1`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const produtos = await resp.json();
            this.cachePrecos(produtos);
            if (produtos.length === 1 && produtos[0].grade) {
                // Produto com tamanhos e cores: abre os botões para o caixa escolher
                this.escolherVariacao(produtos[0]);
            } else if (produtos.length === 1) {
                this.addProduto(produtos[0]);
            } else if (produtos.length > 1) {
                document.getElementById('searchInput').value = code;
                this.showSearchResults(produtos);
            } else {
                this.showAlert('Produto nao encontrado: ' + code, 'warning');
            }
        } catch (err) {
            this.showAlert('Erro ao buscar produto', 'error');
        }
    },

    // ===== SEARCH =====
    bindSearchInput() {
        const input = document.getElementById('searchInput');
        input.addEventListener('input', (e) => {
            const val = e.target.value.trim();
            if (this.searchTimeout) clearTimeout(this.searchTimeout);
            if (val.length < 2) {
                this.closeDropdown();
                return;
            }
            this.searchTimeout = setTimeout(() => this.searchProdutos(val), 300);
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const val = input.value.trim();
                if (val.length >= 1) {
                    this.searchAndAddByCode(val);
                    input.value = '';
                    this.closeDropdown();
                }
            }
            if (e.key === 'Escape') {
                input.value = '';
                this.closeDropdown();
            }
        });

        // Close dropdown on click outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.search-input-wrap')) {
                this.closeDropdown();
            }
        });
    },

    async searchProdutos(term) {
        const seq = this.searchSeq = (this.searchSeq || 0) + 1;
        try {
            const resp = await fetch(`/app/pdv/produto/${encodeURIComponent(term)}?grade=1`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const produtos = await resp.json();
            this.cachePrecos(produtos);
            // Resposta velha (o campo já foi limpo/mudou, ou um bipe cancelou): não reabre a lista
            if (seq !== this.searchSeq || document.getElementById('searchInput').value.trim() !== term) return;
            this.showSearchResults(produtos);
        } catch (err) {
            console.error('Search error:', err);
        }
    },

    cachePrecos(produtos) {
        // Qualquer resposta que não seja lista de produtos (401 devolve
        // `{message:"Unauthenticated."}`) parava aqui com TypeError, e o erro
        // morria no catch da busca — tela muda. Ver armadilha 74.
        if (! Array.isArray(produtos)) return;
        produtos.forEach(p => {
            if (p && p.precos) this.precosCache[p.id] = p.precos;
            if (p && p.id) this.produtosCache[p.id] = p;
            if (p && Array.isArray(p.variacoes)) p.variacoes.forEach(v => { if (v.precos) this.precosCache[v.id] = v.precos; this.produtosCache[v.id] = v; });
        });
    },

    showSearchResults(produtos) {
        const dropdown = document.getElementById('searchDropdown');
        // Resposta que não é lista (401/erro) não vira "nenhum produto": o
        // aviso de sessão é quem fala nesse caso — armadilha 74.
        if (! Array.isArray(produtos)) { this.closeDropdown(); return; }
        if (produtos.length === 0) {
            dropdown.innerHTML = '<div style="padding:16px; text-align:center; color:var(--text-muted);">Nenhum produto encontrado</div>';
            dropdown.classList.add('show');
            return;
        }

        this._gradesDaBusca = {};
        dropdown.innerHTML = produtos.map(p => {
            if (! p.grade) return null;
            this._gradesDaBusca[p.grade] = p;
            return `
            <div class="search-result-item" data-grade="${p.grade}" onclick="PDV.escolherVariacao(PDV._gradesDaBusca[${p.grade}])">
                <div>
                    <div class="prod-name">${this.escHtml(p.descricao)}</div>
                    <div class="prod-code">${p.variacoes.length} opções${(p.nomes || []).length ? ' de ' + this.escHtml(p.nomes.slice(0, 2).join(' e ').toLowerCase()) : ''} — toque para escolher${p.promocao ? ' <span style="color:var(--accent-green);font-weight:600">· PROMOÇÃO</span>' : ''}</div>
                </div>
                <div class="prod-price">${p.preco_varia ? '<small style="font-weight:400">a partir de</small> ' : ''}${this.formatMoney(p.preco_venda)}</div>
            </div>`;
        }).map((html, i) => html !== null ? html : (p => `
            <div class="search-result-item" onclick="PDV.addProdutoById(${p.id}, '${(p.descricao||'').replace(/'/g, "\\'")}', ${p.preco_venda}, '${p.codigo_interno||''}', '${p.codigo_barras||''}')">
                <div>
                    <div class="prod-name">${p.descricao}</div>
                    <div class="prod-code">${p.codigo_interno || ''} ${p.codigo_barras ? '| ' + p.codigo_barras : ''}${p.promocao ? ' <span style="color:var(--accent-green);font-weight:600">· PROMOÇÃO</span>' : ''}</div>
                </div>
                <div class="prod-price">${this.formatMoney(p.preco_venda)}</div>
            </div>
        `)(produtos[i])).join('');
        dropdown.classList.add('show');
    },

    // ===== GRADE — TAMANHOS E CORES (16/11/2026) =====
    // A busca devolveu UM produto com várias variações: o caixa toca no tamanho/cor.
    // Cada botão é um produto comum do ERP — depois do toque a venda segue igual.
    escolherVariacao(grupo) {
        if (! grupo || ! Array.isArray(grupo.variacoes) || grupo.variacoes.length === 0) return;
        this.closeDropdown();
        document.getElementById('gradeEscolha')?.remove();

        const el = (tag, cls, txt) => { const n = document.createElement(tag); if (cls) n.className = cls; if (txt !== undefined) n.textContent = txt; return n; };
        const num = (q) => String(Math.round(q * 1000) / 1000).replace('.', ',');
        const wrap = el('div', 'modal fade show d-block');
        wrap.id = 'gradeEscolha';
        wrap.style.background = 'rgba(0,0,0,.5)';
        wrap.tabIndex = -1;
        wrap.setAttribute('role', 'dialog');
        wrap.setAttribute('aria-modal', 'true');
        wrap.setAttribute('aria-label', 'Escolher ' + (grupo.nomes || []).join(' e ').toLowerCase());
        const dialog = el('div', 'modal-dialog modal-dialog-centered modal-dialog-scrollable');
        const content = el('div', 'modal-content');
        const header = el('div', 'modal-header');
        const titulo = el('h6', 'modal-title', grupo.descricao);
        const fecharBtn = el('button', 'btn-close');
        fecharBtn.type = 'button';
        fecharBtn.setAttribute('aria-label', 'Fechar');
        header.append(titulo, fecharBtn);
        const body = el('div', 'modal-body');
        // sem .text-muted: no tema escuro do PDV ela some no fundo da janela
        const dica = el('p', 'small mb-3', 'Escolha ' + ((grupo.nomes || []).join(' e ').toLowerCase() || 'a opção') + '. O número é o saldo nesta loja.');
        dica.style.opacity = '.8';
        body.append(dica);

        const fechar = () => { wrap.remove(); document.removeEventListener('keydown', tecla, true); document.getElementById('searchInput')?.focus(); };
        const tecla = (e) => { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); fechar(); } };
        const escolher = (v) => {
            fechar();
            document.getElementById('searchInput').value = '';
            this.addProduto(v);
        };

        // Uma linha por valor da 1ª opção (P, M, G…); dentro dela, um botão por combinação do resto.
        const variasOpcoes = (grupo.nomes || []).length > 1;
        const linhas = new Map();
        grupo.variacoes.forEach(v => {
            const chave = variasOpcoes ? (v.opcoes[0] || '—') : '';
            if (! linhas.has(chave)) linhas.set(chave, []);
            linhas.get(chave).push(v);
        });
        linhas.forEach((variacoes, chave) => {
            const linha = el('div', 'd-flex flex-wrap align-items-center gap-2 mb-2');
            if (variasOpcoes) { const r = el('strong', '', chave); r.style.minWidth = '3rem'; linha.append(r); }
            variacoes.forEach(v => {
                const semSaldo = v.estoque <= 0;
                const b = el('button', 'btn ' + (semSaldo ? 'btn-outline-secondary' : 'btn-outline-primary'));
                b.type = 'button';
                b.dataset.variacao = v.id;
                b.style.minWidth = '5.5rem';
                const rotulo = (variasOpcoes ? v.opcoes.slice(1) : v.opcoes).filter(Boolean).join(' / ') || v.descricao;
                b.append(el('span', 'd-block fw-semibold', rotulo));
                const detalhe = el('span', 'd-block small' + (semSaldo ? ' text-danger' : ''), semSaldo ? 'sem saldo' : num(v.estoque) + ' em estoque');
                b.append(detalhe);
                if (grupo.preco_varia) b.append(el('span', 'd-block small', this.formatMoney(v.preco_venda)));
                b.setAttribute('aria-label', (variasOpcoes ? chave + ' ' : '') + rotulo + ', ' + detalhe.textContent);
                b.addEventListener('click', () => escolher(v));
                linha.append(b);
            });
            body.append(linha);
        });

        fecharBtn.addEventListener('click', fechar);
        wrap.addEventListener('click', (e) => { if (e.target === wrap) fechar(); });
        document.addEventListener('keydown', tecla, true);
        content.append(header, body);
        dialog.append(content);
        wrap.append(dialog);
        document.body.append(wrap);
        body.querySelector('button')?.focus();
    },

    closeDropdown() {
        document.getElementById('searchDropdown').classList.remove('show');
    },

    // ===== "SAI DE" — ESTOQUE DA VENDA (22/10/2026) =====
    trocarEstoqueSaida(sel) {
        this.estoqueSaidaId = parseInt(sel.value, 10) || null;
        const nome = sel.options[sel.selectedIndex]?.textContent.trim() || '';
        this.showAlert(this.itens.length
            ? `A venda inteira vai sair de: ${this.escHtml(nome)}`
            : `Próximas vendas saem de: ${this.escHtml(nome)}`, 'success');
        document.getElementById('searchInput')?.focus();
    },

    // ===== ADD ITEMS =====
    addProdutoById(id, descricao, preco, codigoInterno, codigoBarras) {
        this.addProduto(this.produtosCache[id] || { id, descricao, preco_venda: preco, codigo_interno: codigoInterno, codigo_barras: codigoBarras });
        document.getElementById('searchInput').value = '';
        this.closeDropdown();
        document.getElementById('searchInput').focus();
    },

    async addProduto(produto, opcoes = null) {
        // Produto com grupos de opções: escolhe antes de entrar na venda
        if (produto.tem_opcoes && opcoes === null) {
            return this.abrirOpcoes(produto);
        }
        opcoes = opcoes || [];

        let estoqueData = null;
        // Produzido não tem saldo próprio (baixa os insumos): sem aviso de estoque
        if (produto.tipo !== 'produzido') try {
            const r = await fetch(`/app/pdv/estoque/${produto.id}` + (this.estoqueSaidaId ? `?estoque_id=${this.estoqueSaidaId}` : ''), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            estoqueData = await r.json();
        } catch (err) { /* segue mesmo se falhar */ }

        let unidadeOrigemId = null;

        // Com "Sai de": a peça pode estar em OUTRO estoque desta loja — avisa onde,
        // em vez de oferecer venda de outra unidade.
        const outrosEstoques = (this.estoqueSaidaId && estoqueData && estoqueData.estoques)
            ? estoqueData.estoques.filter(e => e.estoque_id !== this.estoqueSaidaId && e.saldo > 0)
            : [];

        if (estoqueData && estoqueData.estoque_atual <= 0 && outrosEstoques.length > 0) {
            const nomeAtual = document.querySelector('#estoqueSaida option:checked')?.textContent.trim() || 'este estoque';
            const lista = outrosEstoques.map(e => `${this.escHtml(e.nome)}: ${e.saldo}`).join(' · ');
            this.showAlert(`Sem estoque em ${this.escHtml(nomeAtual)}. Tem em ${lista} — troque o "Sai de" no topo.`, 'warning');
        // Estoque local zerado mas tem em outra unidade da empresa?
        } else if (estoqueData && estoqueData.estoque_atual <= 0
            && estoqueData.pode_vender_remoto
            && estoqueData.outras_unidades.length > 0) {
            const escolha = await this.escolherUnidadeRemota(produto, estoqueData.outras_unidades);
            if (escolha === null) return; // usuário cancelou
            unidadeOrigemId = escolha;
        } else if (estoqueData && estoqueData.estoque_atual <= 0) {
            // Estoque local zerado e política não permite venda remota (ou nenhuma outra unidade tem)
            const outras = estoqueData.outras_unidades || [];
            if (outras.length > 0) {
                const lista = outras.map(u => `${u.nome}: ${u.saldo}`).join(' · ');
                this.showAlert(`Sem estoque local. Disponível em outras: ${lista}`, 'warning');
            } else {
                this.showAlert('Sem estoque para: ' + produto.descricao, 'warning');
            }
        }

        const chaveOpcoes = opcoes.map(o => o.id).sort((a, b) => a - b).join(',');
        const existing = this.itens.find(i => i.produto_id === produto.id && i.unidade_origem_id === unidadeOrigemId
            && (i.chave_opcoes || '') === chaveOpcoes);
        if (existing) {
            existing.quantidade += 1;
            existing.total = round((existing.preco_unitario * existing.quantidade) - existing.desconto_valor, 2);
        } else {
            const precos = produto.precos || this.precosCache[produto.id] || null;
            this.itens.push({
                produto_id: produto.id,
                opcoes: opcoes,
                chave_opcoes: chaveOpcoes,
                preco_base: parseFloat(produto.preco_venda),
                descricao: produto.descricao,
                codigo_interno: produto.codigo_interno || '',
                codigo_barras: produto.codigo_barras || '',
                preco_unitario: parseFloat(produto.preco_venda),
                precos: precos,
                quantidade: 1,
                desconto_valor: 0,
                total: parseFloat(produto.preco_venda),
                unidade_origem_id: unidadeOrigemId,
                unidade_origem_nome: unidadeOrigemId
                    ? (estoqueData.outras_unidades.find(u => u.unidade_id === unidadeOrigemId)?.nome || '')
                    : null,
            });
        }
        this.selectedItemIndex = this.itens.length - 1;
        this.repriceItens();
    },

    // ===== ADICIONAIS (cafeteria, 30/10/2026) =====
    precoDasOpcoes(opcoes, mod) {
        return round((opcoes || []).reduce((s, o) =>
            s + parseFloat((o.precos && o.precos[mod] !== undefined) ? o.precos[mod] : o.preco), 0), 2);
    },

    async abrirOpcoes(produto) {
        let dados = null;
        try {
            const r = await fetch(`/app/pdv/produto/${produto.id}/opcoes`, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            if (r.ok) dados = await r.json();
        } catch (err) { /* cai no aviso abaixo */ }
        if (!dados || !Array.isArray(dados.grupos)) {
            this.showAlert('Não consegui carregar as opções de ' + this.escHtml(produto.descricao) + '. Tente de novo.', 'error');
            return;
        }
        if (dados.grupos.length === 0) {
            return this.addProduto(produto, []);
        }
        this.opcoesPendente = { produto, grupos: dados.grupos, escolhidas: {} };
        dados.grupos.forEach(g => { this.opcoesPendente.escolhidas[g.id] = []; });
        document.getElementById('modalOpcoesTitulo').textContent = produto.descricao;
        this.renderOpcoes();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalOpcoes')).show();
    },

    renderOpcoes() {
        const p = this.opcoesPendente;
        if (!p) return;
        const esc = (t) => this.escHtml(t);
        const mod = this.modalidadeAtual();
        document.getElementById('modalOpcoesCorpo').innerHTML = p.grupos.map(g => {
            const sel = p.escolhidas[g.id] || [];
            const falta = sel.length < g.minimo;
            return `<div class="grupo-opcoes">
                <div class="grupo-titulo ${falta ? 'faltando' : ''}">${esc(g.nome)} <small>${esc(g.regra)}</small></div>
                <div class="opcoes-lista">${g.opcoes.map(o => {
                    const preco = parseFloat((o.precos && o.precos[mod] !== undefined) ? o.precos[mod] : o.preco);
                    return `<button type="button" class="opcao-btn ${sel.includes(o.id) ? 'sel' : ''}" onclick="PDV.escolherOpcao(${g.id}, ${o.id})">
                        ${esc(o.descricao)}<small>${preco > 0 ? '+ ' + this.formatMoney(preco) : 'sem custo'}</small></button>`;
                }).join('')}</div>
            </div>`;
        }).join('');
        const base = parseFloat((p.produto.precos && p.produto.precos[mod] !== undefined) ? p.produto.precos[mod] : p.produto.preco_venda);
        document.getElementById('modalOpcoesTotal').textContent = this.formatMoney(round(base + this.precoDasOpcoes(this.opcoesEscolhidasLista(), mod), 2));
        const completo = p.grupos.every(g => (p.escolhidas[g.id] || []).length >= g.minimo);
        document.getElementById('btnConfirmarOpcoes').disabled = !completo;
    },

    escolherOpcao(grupoId, opcaoId) {
        const p = this.opcoesPendente;
        if (!p) return;
        const g = p.grupos.find(x => x.id === grupoId);
        let sel = p.escolhidas[grupoId] || [];
        if (sel.includes(opcaoId)) {
            sel = sel.filter(id => id !== opcaoId);
        } else if (g.maximo <= 1) {
            sel = [opcaoId];                       // escolha única: troca
        } else if (sel.length < g.maximo) {
            sel = [...sel, opcaoId];
        } else {
            this.showAlert(`No máximo ${g.maximo} em ${this.escHtml(g.nome)}.`, 'warning');
        }
        p.escolhidas[grupoId] = sel;
        this.renderOpcoes();
    },

    opcoesEscolhidasLista() {
        const p = this.opcoesPendente;
        if (!p) return [];
        const lista = [];
        p.grupos.forEach(g => (p.escolhidas[g.id] || []).forEach(id => {
            const o = g.opcoes.find(x => x.id === id);
            if (o) lista.push({ id: o.id, descricao: o.descricao, preco: o.preco, precos: o.precos });
        }));
        return lista;
    },

    confirmarOpcoes() {
        const p = this.opcoesPendente;
        if (!p) return;
        const falta = p.grupos.find(g => (p.escolhidas[g.id] || []).length < g.minimo);
        if (falta) {
            this.showAlert(`Escolha ${this.escHtml(falta.nome)}.`, 'warning');
            return;
        }
        const produto = p.produto;
        const opcoes = this.opcoesEscolhidasLista();
        bootstrap.Modal.getInstance(document.getElementById('modalOpcoes'))?.hide();
        this.addProduto(produto, opcoes);
    },

    // ===== ATALHOS (cafeteria, 30/10/2026) =====
    async carregarAtalhos() {
        const grid = document.getElementById('atalhosGrid');
        if (!grid) return;
        try {
            const r = await fetch('{{ route("app.pdv.atalhos") }}', { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            const dados = await r.json();
            this.atalhosCategorias = Array.isArray(dados.categorias) ? dados.categorias : [];
            this.atalhosCategorias.forEach(c => this.cachePrecos(c.produtos));
            document.getElementById('atalhosTitulo').textContent = dados.origem === 'mais_vendidos'
                ? 'Atalhos · mais vendidos (30 dias)' : 'Atalhos';
        } catch (err) {
            this.atalhosCategorias = [];
        }
        try {
            if (localStorage.getItem('pdv_atalhos_recolhido') === '1') this.toggleAtalhos(true);
        } catch (e) { /* sem storage: fica aberto */ }
        this.renderAtalhos();
    },

    renderAtalhos() {
        const tabs = document.getElementById('atalhosTabs');
        const grid = document.getElementById('atalhosGrid');
        if (!grid) return;
        const esc = (t) => this.escHtml(t);
        if (this.atalhosCategorias.length === 0) {
            tabs.innerHTML = '';
            grid.innerHTML = '<div class="text-muted small p-2">Nenhum atalho ainda. Marque "Mostrar nos atalhos do PDV" no cadastro do produto.</div>';
            return;
        }
        if (this.atalhoCategoriaAtual >= this.atalhosCategorias.length) this.atalhoCategoriaAtual = 0;
        tabs.innerHTML = this.atalhosCategorias.length > 1 ? this.atalhosCategorias.map((c, i) =>
            `<button type="button" role="tab" class="${i === this.atalhoCategoriaAtual ? 'active' : ''}" onclick="PDV.atalhoCategoria(${i})">${esc(c.nome)}</button>`
        ).join('') : '';
        const mod = this.modalidadeAtual();
        grid.innerHTML = this.atalhosCategorias[this.atalhoCategoriaAtual].produtos.map(p => {
            const preco = (p.precos && p.precos[mod] !== undefined) ? p.precos[mod] : p.preco_venda;
            return `<button type="button" class="atalho-btn" onclick="PDV.lancarAtalho(${p.id})" ${!{{ $caixa ? 'true' : 'false' }} ? 'disabled' : ''}>
                <span class="nome">${esc(p.descricao)}</span>
                <span><span class="preco">${this.formatMoney(preco)}</span>${p.tem_opcoes ? ' <span class="tem-opcoes">+ opções</span>' : ''}</span>
            </button>`;
        }).join('');
    },

    atalhoCategoria(i) {
        this.atalhoCategoriaAtual = i;
        this.renderAtalhos();
    },

    lancarAtalho(id) {
        const p = this.produtosCache[id];
        if (p) this.addProduto(p);
    },

    toggleAtalhos(forcarRecolher = null) {
        const painel = document.getElementById('atalhosPanel');
        if (!painel) return;
        const recolher = forcarRecolher === null ? !painel.classList.contains('recolhido') : forcarRecolher;
        painel.classList.toggle('recolhido', recolher);
        document.getElementById('atalhosToggleTxt').textContent = recolher ? 'mostrar' : 'esconder';
        try { localStorage.setItem('pdv_atalhos_recolhido', recolher ? '1' : '0'); } catch (e) { /* ok */ }
    },

    // ===== TABELAS DE PREÇO POR FORMA DE PAGAMENTO =====
    modalidadeDaForma(forma) {
        // "modalidade:<tabela>" = vale de troca: compra na tabela da venda de origem
        // (TabelaPrecoService::modalidadeDoVale, 01/11/2026)
        if (String(forma).startsWith('modalidade:')) return String(forma).slice(11);
        return ({
            dinheiro: 'dinheiro_pix', pix: 'dinheiro_pix',
            cartao_debito: 'debito', cartao_credito: 'credito',
            credishop: 'credito', // cartão de crédito de rede própria (03/11/2026)
        })[forma] || this.modalidadeDoCadastro();
    },

    // Espelha TabelaPrecoService::modalidadeDoCadastro: a tabela que vale o preço
    // cadastrado no produto (Dinheiro/PIX na regra de sempre, cartão na regra 'cartao').
    modalidadeDoCadastro() {
        return this.configLoja.preco_base === 'cartao' ? 'credito' : 'dinheiro_pix';
    },

    // Modalidade aplicável às formas escolhidas (+ uma forma em análise no modal)
    modalidadeAtual(formaExtra = null) {
        // Cliente de atacado leva o preco de atacado em qualquer forma de pagamento
        if (this.clienteTipoPreco === 'atacado') return 'atacado';

        // Regra `por_parte` (04/09/2026): o item fica SEMPRE no preço à vista e o
        // acréscimo do cartão é cobrado sobre o valor pago em cada forma. Espelha
        // TabelaPrecoService::modalidadeDosPagamentos — a regra tem que ser a
        // mesma dos dois lados, senão a tela mostra um total e o servidor grava outro.
        if (this.cobraPorParte()) return 'dinheiro_pix';

        // O vale (botão Vale ou crédito da troca) entra com a tabela da venda de onde
        // a peça voltou — o servidor faz a mesma conta (01/11/2026). Sem isso, na
        // regra do cartão, a tela fechava no preço do dinheiro e o servidor cobrava o
        // do cartão: "Pagamento insuficiente" (STILO VINTE).
        const formas = this.pagamentos.map(p => (p.forma === 'vale' && p.modalidade) ? 'modalidade:' + p.modalidade : p.forma);
        if (this.creditoTroca && this.creditoTroca.saldo > 0 && this.creditoTroca.modalidade) {
            formas.unshift('modalidade:' + this.creditoTroca.modalidade);
        }
        if (formaExtra) formas.push(formaExtra === 'vale' && this.valeAtual && this.valeAtual.modalidade ? 'modalidade:' + this.valeAtual.modalidade : formaExtra);
        if (formas.length === 0) return this.modalidadeDoCadastro();

        const mods = formas.map(f => this.modalidadeDaForma(f));
        if (formas.length === 1) return mods[0];

        const regra = this.configLoja.regra_split;
        if (regra === 'sempre_menor') return 'dinheiro_pix';
        if (regra === 'sempre_maior') return 'credito';
        // cartao_maior: a maior tabela entre as formas presentes
        const peso = { dinheiro_pix: 0, debito: 1, credito: 2 };
        return mods.sort((a, b) => peso[b] - peso[a])[0];
    },

    // ===== ACRÉSCIMO DO CARTÃO POR PARTE (regra `por_parte`) =====
    // Espelha TabelaPrecoService::acrescimoDaForma/acrescimoSobre. O valor que o
    // caixa digita é SEMPRE o preço à vista; o acréscimo entra por cima e a tela
    // mostra quanto passa na maquininha. Quem grava é o servidor.
    cobraPorParte() {
        return this.configLoja.regra_split === 'por_parte';
    },

    percentualAcrescimoForma(forma) {
        if (!this.cobraPorParte()) return 0;
        // Cliente de atacado leva o preço de atacado no item, mas o acréscimo é
        // do meio de pagamento — continua valendo.
        if (forma === 'cartao_debito') return Math.max(0, parseFloat(this.configLoja.percentual_debito) || 0);
        if (forma === 'cartao_credito' || forma === 'credishop') return Math.max(0, parseFloat(this.configLoja.percentual_credito) || 0);
        return 0;
    },

    acrescimoDe(valorBase, forma) {
        const pct = this.percentualAcrescimoForma(forma);
        if (pct <= 0 || valorBase <= 0) return 0;
        return round(round(valorBase, 2) * (pct / 100), 2);
    },

    /**
     * O caixa pensa (e digita) no valor que PASSA NA MAQUININHA; o servidor
     * calcula sobre o valor à vista. Estas duas funções fazem a tradução.
     *
     * ⚠️ A volta (`baseDoValorCobrado`) só é usada quando o caixa EDITA o campo.
     * Quando ele aceita o valor sugerido, o front manda a base original que já
     * tinha em mãos — sem dividir, sem risco de sobrar centavo no arredondamento.
     */
    valorCobradoDe(valorBase, forma) {
        return round(round(valorBase, 2) + this.acrescimoDe(valorBase, forma), 2);
    },

    baseDoValorCobrado(valorCobrado, forma) {
        const pct = this.percentualAcrescimoForma(forma);
        if (pct <= 0) return round(valorCobrado, 2);

        const alvo = round(valorCobrado, 2);
        const chute = round(alvo / (1 + pct / 100), 2);

        // ⚠️ Nem todo valor de maquininha é alcançável: com 10%, R$ 0,60 exigiria
        // uma mercadoria de R$ 0,5454... — 0,55 dá 0,61 e 0,54 dá 0,59. A divisão
        // sozinha erra 1 centavo em ~14% dos valores, então olhamos os vizinhos e
        // ficamos com a base cujo valor cobrado chega MAIS PERTO do que o caixa
        // digitou (empate: a menor, para nunca cobrar a mais do que ele disse).
        let melhor = chute;
        let melhorErro = Infinity;

        for (const base of [round(chute - 0.01, 2), chute, round(chute + 0.01, 2)]) {
            if (base < 0) continue;
            const erro = Math.abs(this.valorCobradoDe(base, forma) - alvo);
            if (erro < melhorErro - 0.0001) { melhor = base; melhorErro = erro; }
        }

        return melhor;
    },

    /**
     * O valor que a maquininha vai receber de fato para o que o caixa digitou.
     * Igual ao digitado quase sempre; difere em 1 centavo quando o número não é
     * alcançável por `mercadoria × (1 + %)`.
     */
    valorCobradoAlcancavel(valorDigitado, forma) {
        return this.valorCobradoDe(this.baseDoValorCobrado(valorDigitado, forma), forma);
    },

    /** Soma do acréscimo dos pagamentos JÁ registrados (o `valor` deles é à vista). */
    acrescimoFormasTotal() {
        return round(this.pagamentos.reduce(
            (soma, p) => soma + this.acrescimoDe(p.valor, p.forma), 0
        ), 2);
    },

    /**
     * Abre a conta do que está no campo: o número digitado É o da maquininha,
     * então o resumo mostra de que ele é feito, e não o contrário.
     */
    renderResumoAcrescimoForma(forma) {
        const box = document.getElementById('acrescimoFormaResumo');
        if (!box) return;

        const pct = this.percentualAcrescimoForma(forma);
        const cobrado = parseFloat(document.getElementById('valorRecebido')?.value) || 0;

        if (pct <= 0 || cobrado <= 0) {
            box.style.display = 'none';
            return;
        }

        const base = this.baseDoValorCobrado(cobrado, forma);
        const real = this.valorCobradoDe(base, forma);
        const acrescimo = round(real - base, 2);
        const rotulo = forma === 'cartao_debito' ? 'débito' : 'crédito';

        // ~9% dos valores não são alcançáveis por `mercadoria × (1 + %)` com duas
        // casas (R$ 500,00 a 10% cairia em 499,99). Em vez de esconder, a tela
        // mostra o número que a maquininha vai receber de fato.
        const ajustou = Math.abs(real - cobrado) >= 0.005;

        box.style.display = 'block';
        box.innerHTML = `
            <div>Passa na maquininha: <strong>${this.formatMoney(real)}</strong></div>
            <div>Mercadoria: ${this.formatMoney(base)}</div>
            <div>Acréscimo ${rotulo} (${pct.toFixed(2).replace('.', ',')}%): + ${this.formatMoney(acrescimo)}</div>
            ${ajustou ? `<div style="opacity:.85; margin-top:.25rem;">Ajustado de ${this.formatMoney(cobrado)} — o acréscimo de ${pct.toFixed(2).replace('.', ',')}% não fecha nesse valor exato.</div>` : ''}`;
    },

    // Reaplica a tabela de preço da modalidade vigente em todos os itens
    repriceItens(formaExtra = null) {
        const mod = this.modalidadeAtual(formaExtra);
        this.itens.forEach(item => {
            if (item.precos && item.precos[mod] !== undefined) {
                item.preco_unitario = parseFloat(item.precos[mod]);
            } else if (item.opcoes && item.opcoes.length) {
                item.preco_unitario = item.preco_base;
            }
            // Adicionais somam ao item, cada um na tabela da forma de pagamento
            if (item.opcoes && item.opcoes.length) {
                item.preco_unitario = round(item.preco_unitario + this.precoDasOpcoes(item.opcoes, mod), 2);
            }
            item.total = round((item.preco_unitario * item.quantidade) - item.desconto_valor, 2);
        });
        this.tabelaAtiva = mod;
        this.renderItems();
        this.updateSummary();
        this.updateTabelaBadge();
    },

    updateTabelaBadge() {
        const badge = document.getElementById('tabelaPrecoBadge');
        if (!badge) return;
        // Na regra por parte o item não muda de tabela — quem informa o acréscimo
        // é a linha própria do resumo, não este badge (que falaria de uma tabela
        // que não está sendo aplicada).
        const labels = this.cobraPorParte()
            ? { dinheiro_pix: null, debito: null, credito: null, atacado: 'Tabela: Atacado' }
            : (this.configLoja.preco_base === 'cartao'
                // Preço cadastrado = cartão: o que muda o preço é o desconto do PIX
                ? { dinheiro_pix: 'Dinheiro/PIX: ' + String(this.configLoja.desconto_avista).replace('.', ',') + '% de desconto',
                    debito: null, credito: null, atacado: 'Tabela: Atacado' }
                : { dinheiro_pix: null, debito: 'Tabela: Débito', credito: 'Tabela: Crédito', atacado: 'Tabela: Atacado' });
        const texto = labels[this.tabelaAtiva];
        badge.style.display = texto ? 'block' : 'none';
        badge.textContent = texto || '';
    },

    // Modal de escolha de unidade remota (estoque vem de outra loja).
    // Estrutura criada via DOM (não innerHTML) para garantir escape de
    // produto.descricao e u.nome — dados vêm do banco da empresa.
    escolherUnidadeRemota(produto, outrasUnidades) {
        return new Promise(resolve => {
            const wrap = document.createElement('div');
            wrap.className = 'modal fade show d-block';
            wrap.style.background = 'rgba(0,0,0,.5)';
            wrap.tabIndex = -1;

            const dialog = document.createElement('div');
            dialog.className = 'modal-dialog modal-dialog-centered';
            wrap.appendChild(dialog);

            const content = document.createElement('div');
            content.className = 'modal-content';
            dialog.appendChild(content);

            // Header
            const header = document.createElement('div');
            header.className = 'modal-header bg-warning bg-opacity-25';
            const title = document.createElement('h6');
            title.className = 'modal-title';
            title.innerHTML = '<i class="bi bi-arrow-left-right me-2"></i>';
            title.appendChild(document.createTextNode('Vender de outra loja?'));
            header.appendChild(title);
            content.appendChild(header);

            // Body
            const body = document.createElement('div');
            body.className = 'modal-body';
            const p1 = document.createElement('p');
            p1.className = 'mb-2';
            const strong = document.createElement('strong');
            strong.textContent = produto.descricao;
            p1.appendChild(strong);
            p1.appendChild(document.createTextNode(' está zerado nesta loja.'));
            body.appendChild(p1);

            const p2 = document.createElement('p');
            p2.className = 'text-muted small mb-3';
            p2.textContent = 'Selecione a unidade de origem — uma transferência automática será criada.';
            body.appendChild(p2);

            const grid = document.createElement('div');
            grid.className = 'd-grid gap-2';
            outrasUnidades.forEach(u => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-outline-primary text-start';
                btn.dataset.unidade = String(u.unidade_id);

                const flex = document.createElement('div');
                flex.className = 'd-flex justify-content-between';
                const left = document.createElement('span');
                left.innerHTML = '<i class="bi bi-shop me-2"></i>';
                left.appendChild(document.createTextNode(u.nome));
                const right = document.createElement('strong');
                right.textContent = `${u.saldo} disp.`;
                flex.appendChild(left);
                flex.appendChild(right);
                btn.appendChild(flex);
                grid.appendChild(btn);
            });
            body.appendChild(grid);
            content.appendChild(body);

            // Footer
            const footer = document.createElement('div');
            footer.className = 'modal-footer';
            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'btn btn-outline-secondary';
            cancelBtn.textContent = 'Cancelar';
            footer.appendChild(cancelBtn);
            content.appendChild(footer);

            document.body.appendChild(wrap);

            const cleanup = () => wrap.remove();
            cancelBtn.onclick = () => { cleanup(); resolve(null); };
            grid.querySelectorAll('[data-unidade]').forEach(btn => {
                btn.onclick = () => {
                    const id = parseInt(btn.dataset.unidade, 10);
                    cleanup();
                    resolve(id);
                };
            });
        });
    },

    // Escapa string p/ uso em template literal HTML — proteção XSS básica.
    escHtml(s) {
        if (s == null) return '';
        return String(s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    },

    // ===== RENDER ITEMS =====
    renderItems() {
        const tbody = document.getElementById('itemsBody');
        const empty = document.getElementById('itemsEmpty');

        if (this.itens.length === 0) {
            tbody.innerHTML = '';
            empty.style.display = 'block';
            return;
        }

        empty.style.display = 'none';
        const esc = (s) => this.escHtml(s);
        tbody.innerHTML = this.itens.map((item, idx) => `
            <tr class="${idx === this.selectedItemIndex ? 'selected' : ''}" onclick="PDV.selectItem(${idx})">
                <td class="col-seq">${idx + 1}</td>
                <td class="col-code">${esc(item.codigo_interno || item.codigo_barras || '-')}</td>
                <td class="col-desc">
                    ${esc(item.descricao)}
                    ${item.opcoes && item.opcoes.length ? `<span class="item-opcoes">+ ${item.opcoes.map(o => esc(o.descricao)).join(' + ')}</span>` : ''}
                    ${item.unidade_origem_id ? `<span class="badge bg-warning text-dark ms-1" title="Estoque da unidade ${esc(item.unidade_origem_nome)}"><i class="bi bi-arrow-left-right"></i> ${esc(item.unidade_origem_nome)}</span>` : ''}
                </td>
                <td class="col-qty">
                    <div class="qty-control">
                        <button onclick="event.stopPropagation(); PDV.changeQty(${idx}, -1)">-</button>
                        <input type="number" value="${item.quantidade}" step="1" min="0.001"
                            onchange="PDV.setQty(${idx}, this.value)" onclick="event.stopPropagation(); this.select()">
                        <button onclick="event.stopPropagation(); PDV.changeQty(${idx}, 1)">+</button>
                    </div>
                </td>
                <td class="col-price">${this.formatMoney(item.preco_unitario)}</td>
                <td class="col-total">${this.formatMoney(item.total)}</td>
                <td class="col-actions">
                    <button class="btn-remove-item" onclick="event.stopPropagation(); PDV.removeItem(${idx})" title="Remover item">
                        <i class="bi bi-trash3"></i>
                    </button>
                </td>
            </tr>
        `).join('');

        // Auto-scroll to last item
        const container = document.querySelector('.items-container');
        container.scrollTop = container.scrollHeight;
    },

    selectItem(idx) {
        this.selectedItemIndex = idx;
        this.highlightItem();
    },

    changeQty(idx, delta) {
        const item = this.itens[idx];
        item.quantidade = Math.max(0.001, round(item.quantidade + delta, 3));
        item.total = round((item.preco_unitario * item.quantidade) - item.desconto_valor, 2);
        this.renderItems();
        this.updateSummary();
    },

    setQty(idx, val) {
        const item = this.itens[idx];
        const qty = parseFloat(val);
        if (isNaN(qty) || qty <= 0) return;
        item.quantidade = round(qty, 3);
        item.total = round((item.preco_unitario * item.quantidade) - item.desconto_valor, 2);
        this.renderItems();
        this.updateSummary();
    },

    removeItem(idx) {
        this.itens.splice(idx, 1);
        if (this.selectedItemIndex >= this.itens.length) {
            this.selectedItemIndex = this.itens.length - 1;
        }
        this.renderItems();
        this.updateSummary();
    },

    cancelarItem() {
        if (this.selectedItemIndex >= 0 && this.selectedItemIndex < this.itens.length) {
            this.removeItem(this.selectedItemIndex);
        }
    },

    // ===== SUMMARY =====
    updateSummary() {
        const subtotal = this.itens.reduce((sum, i) => sum + i.total, 0);
        let desconto = this.descontoValor;
        if (this.descontoPercentual > 0) {
            desconto = round(subtotal * (this.descontoPercentual / 100), 2);
        }
        const total = Math.max(0, round(subtotal - desconto, 2));

        // Acréscimo do cartão por parte: o TOTAL na tela tem que ser o que o
        // cliente vai pagar. Sem isso a tela diria R$ 300 e o cupom sairia R$ 330.
        const acrescimoFormas = this.acrescimoFormasTotal();
        const acrescimoRow = document.getElementById('acrescimoRow');
        if (acrescimoRow) {
            if (acrescimoFormas > 0) {
                acrescimoRow.style.display = 'flex';
                document.getElementById('summaryAcrescimo').textContent = '+ ' + this.formatMoney(acrescimoFormas);
            } else {
                acrescimoRow.style.display = 'none';
            }
        }

        document.getElementById('summarySubtotal').textContent = this.formatMoney(subtotal);
        document.getElementById('summaryTotal').textContent = this.formatMoney(round(total + acrescimoFormas, 2));
        document.getElementById('itemsCount').textContent = this.itens.length + (this.itens.length === 1 ? ' item' : ' itens');

        const discountRow = document.getElementById('discountRow');
        if (desconto > 0) {
            discountRow.style.display = 'flex';
            document.getElementById('summaryDiscount').textContent = '- ' + this.formatMoney(desconto);
        } else {
            discountRow.style.display = 'none';
        }

        // Crédito da troca (F6): abate do total; o que passar fica no vale
        const creditoRow = document.getElementById('creditoRow');
        const restanteRow = document.getElementById('restanteRow');
        if (this.creditoTroca) {
            const credito = this.creditoAplicado();
            creditoRow.style.display = 'flex';
            document.getElementById('creditoCodigo').textContent = this.creditoTroca.codigo;
            document.getElementById('summaryCredito').textContent = '- ' + this.formatMoney(credito);
            restanteRow.style.display = 'flex';
            document.getElementById('summaryRestante').textContent = this.formatMoney(Math.max(0, round(total - credito, 2)));
        } else {
            creditoRow.style.display = 'none';
            restanteRow.style.display = 'none';
        }

        const btn = document.getElementById('btnFinalizar');
        btn.disabled = this.itens.length === 0;
    },

    creditoAplicado() {
        if (!this.creditoTroca) return 0;
        return round(Math.min(this.creditoTroca.saldo, this.getTotal()), 2);
    },

    getSubtotal() {
        return this.itens.reduce((sum, i) => sum + i.total, 0);
    },

    getDesconto() {
        if (this.descontoPercentual > 0) {
            return round(this.getSubtotal() * (this.descontoPercentual / 100), 2);
        }
        return this.descontoValor;
    },

    getTotal() {
        return Math.max(0, round(this.getSubtotal() - this.getDesconto(), 2));
    },

    // ===== PAYMENT =====
    bindPaymentButtons() {
        // Só os botões de venda (o modal "Receber fiado" usa o mesmo visual)
        document.querySelectorAll('.payment-grid .btn-pay').forEach(btn => {
            btn.addEventListener('click', () => {
                const forma = btn.dataset.forma;
                if (forma === 'vale') { this.openVale(); return; }
                this.openPagamento(forma, btn.dataset.chave, btn.dataset.nome);
            });
        });
    },

    // Botão configurado (14/11/2026): pela chave quando veio do clique; pelo
    // código quando veio de atalho/fluxo interno (dinheiro menor, vale) — aí vale
    // o botão do sistema com aquela chave, ou o primeiro com aquele código.
    botaoDaForma(forma, chave) {
        const lista = [...document.querySelectorAll('.payment-grid .btn-pay')];
        return (chave && lista.find(b => b.dataset.chave === chave))
            || lista.find(b => b.dataset.chave === forma)
            || lista.find(b => b.dataset.forma === forma)
            || null;
    },

    openPagamento(forma, chave, nome) {
        const botao = this.botaoDaForma(forma, chave);
        if (!botao) {
            this.showAlert('Esta forma de pagamento está desligada em Configurações → Formas de pagamento.', 'warning');
            return;
        }
        chave = botao.dataset.chave;
        nome = botao.dataset.nome || nome;
        if (this.itens.length === 0) {
            this.showAlert('Adicione itens antes de selecionar pagamento', 'warning');
            return;
        }

        // Preço depende da forma: reaplica a tabela antes de mostrar o total
        this.repriceItens(forma);

        const total = this.getTotal();
        const jaAdicionado = this.pagamentos.reduce((s, p) => s + p.valor, 0) + this.creditoAplicado();
        const restante = round(total - jaAdicionado, 2);
        const temParcial = this.pagamentos.length > 0 || this.creditoAplicado() > 0;

        if (restante <= 0 && temParcial) {
            this.showAlert('Pagamento ja completo. Finalize a venda.', 'warning');
            return;
        }

        // Fiado / direto com a loja (16/11/2026): sem cliente não vende.
        // Escolhido o cliente, o modal de pagamento reabre sozinho.
        if (forma === 'crediario' && !this.clienteId) {
            this._fiadoPendente = { forma, chave, nome };
            this.showAlert('Venda no ' + (nome || 'Crediário') + ' precisa do cliente. Escolha o cliente.', 'warning');
            this.openCliente();
            return;
        }
        this._fiadoPendente = null;

        this.pagamentoAtual = forma;
        this.pagamentoChave = chave;
        this.pagamentoNome = nome;

        const formaLabels = {
            'dinheiro': 'Dinheiro',
            'cartao_credito': 'Cartao de Credito',
            'cartao_debito': 'Cartao de Debito',
            'pix': 'PIX',
            'boleto': 'Boleto',
            'crediario': 'Crediario',
            'transferencia': 'Transferencia',
            'vale': 'Vale',
            'credishop': 'Credishop'
        };

        document.getElementById('modalPagamentoTitle').textContent = 'Pagamento - ' + (nome || formaLabels[forma] || forma);
        document.getElementById('modalPagamentoForma').textContent = nome || formaLabels[forma] || forma;

        // O que o caixa precisa dizer em voz alta é o valor COBRADO nesta forma
        // (com o acréscimo do cartão, quando houver) — não o preço à vista.
        // `baseSugerida` fica guardada para o confirmar não precisar dividir de
        // volta quando o caixa aceita o número que já veio na tela.
        const baseSugerida = temParcial ? restante : total;
        const cobradoSugerido = this.valorCobradoDe(baseSugerida, forma);
        this.pagamentoBaseSugerida = baseSugerida;
        this.pagamentoCobradoSugerido = cobradoSugerido;

        document.getElementById('modalPagamentoTotal').textContent = this.formatMoney(cobradoSugerido);

        const valorInput = document.getElementById('valorRecebido');

        // For dinheiro, show valor recebido field for troco calc
        // For others, auto-fill the remaining
        if (forma === 'dinheiro') {
            document.getElementById('valorRecebidoWrap').style.display = 'block';
            valorInput.value = '';
            document.getElementById('modalTrocoWrap').style.display = 'none';
        } else if (forma === 'vale' && this.valeAtual) {
            // Vale: no máximo o saldo, no máximo o que falta pagar. Vale não tem
            // acréscimo, então aqui cobrado === base.
            document.getElementById('valorRecebidoWrap').style.display = 'block';
            valorInput.value = Math.min(this.valeAtual.saldo, baseSugerida).toFixed(2);
            document.getElementById('modalTrocoWrap').style.display = 'none';
        } else {
            document.getElementById('valorRecebidoWrap').style.display = 'block';
            valorInput.value = cobradoSugerido.toFixed(2);
            document.getElementById('modalTrocoWrap').style.display = 'none';
        }

        // Rótulo do campo diz em que moeda o caixa está digitando
        const labelValor = document.querySelector('#valorRecebidoWrap label');
        if (labelValor) {
            labelValor.textContent = forma === 'crediario'
                ? 'Valor no ' + (nome || 'Crediário') + ' (fica devendo)'
                : (this.acrescimoDe(baseSugerida, forma) > 0
                    ? 'Valor que passa na maquininha'
                    : 'Valor Recebido');
        }

        // Show/hide split checkbox
        document.getElementById('splitCheck').style.display = temParcial ? 'none' : 'block';
        document.getElementById('isSplitPayment').checked = temParcial;

        // Acréscimo por parte: mostra a conta assim que a forma é escolhida, e ao
        // sair do campo o número exibido vira o que a maquininha vai receber —
        // o caixa digita na máquina exatamente o que está na tela.
        this.renderResumoAcrescimoForma(forma);

        valorInput.onblur = () => {
            const digitadoAgora = parseFloat(valorInput.value) || 0;
            if (digitadoAgora <= 0 || this.acrescimoDe(this.baseDoValorCobrado(digitadoAgora, forma), forma) <= 0) return;

            const real = this.valorCobradoAlcancavel(digitadoAgora, forma);
            if (Math.abs(real - digitadoAgora) >= 0.005) {
                valorInput.value = real.toFixed(2);
                this.renderResumoAcrescimoForma(forma);
                this.atualizarParcelas();
            }
        };

        // Fiado: cliente, situação dele, 1º vencimento (hoje + 30) e parcelas
        const fiadoWrap = document.getElementById('fiadoWrap');
        if (forma === 'crediario') {
            fiadoWrap.style.display = 'block';
            const venc = new Date(); venc.setDate(venc.getDate() + 30);
            const hoje = new Date();
            const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
            const vencInput = document.getElementById('fiadoVencimento');
            vencInput.value = iso(venc);
            vencInput.min = iso(hoje);
            document.getElementById('fiadoParcelas').value = '1';
            const resumo = () => this.renderResumoFiado();
            vencInput.onchange = resumo;
            document.getElementById('fiadoParcelas').onchange = resumo;
            if (!this._fiadoResumoBound) { valorInput.addEventListener('input', () => this.renderResumoFiado()); this._fiadoResumoBound = true; }
            this.carregarSituacaoFiado(nome);
            resumo();
        } else {
            fiadoWrap.style.display = 'none';
        }

        // Parcelas: só para cartão de crédito
        const parcelasWrap = document.getElementById('parcelasWrap');
        if (forma === 'cartao_credito') {
            parcelasWrap.style.display = 'block';
            document.getElementById('parcelasSelect').onchange = () => this.renderResumoJuros();
            this.atualizarParcelas(1);
        } else {
            parcelasWrap.style.display = 'none';
            document.getElementById('jurosResumo').style.display = 'none';
        }

        // Split já registrado: o resumo lateral acompanha o acréscimo acumulado
        this.updateSummary();

        // Troco calculation for dinheiro
        valorInput.oninput = () => {
            if (forma === 'dinheiro') {
                const recebido = parseFloat(valorInput.value) || 0;
                const valorEsperado = baseSugerida;
                const troco = recebido - valorEsperado;
                if (troco > 0) {
                    document.getElementById('modalTrocoWrap').style.display = 'block';
                    document.getElementById('modalTroco').textContent = this.formatMoney(troco);
                } else {
                    document.getElementById('modalTrocoWrap').style.display = 'none';
                }
            }
            // Mudou o valor? O acréscimo do cartão acompanha na hora.
            this.renderResumoAcrescimoForma(forma);

            // Mudou o valor a parcelar? As parcelas e o juros acompanham.
            if (forma === 'cartao_credito') {
                this.atualizarParcelas();
            }
        };

        const modal = new bootstrap.Modal(document.getElementById('modalPagamento'));
        modal.show();

        setTimeout(() => valorInput.focus(), 300);
    },

    // ===== JUROS DE PARCELAMENTO (cartão de crédito) =====
    // Espelha JurosParcelamentoService: a tabela da loja diz quanto a venda
    // encarece em cada quantidade de parcelas. Aqui é só a prévia que o caixa
    // vê — quem grava o valor final é o servidor, que refaz esta conta.
    percentualJuros(parcelas) {
        const tabela = this.configLoja.juros_por_parcela || {};
        return Math.max(0, parseFloat(tabela[parcelas] || 0));
    },

    simularParcelas(valor, parcelas) {
        const percentual = this.percentualJuros(parcelas);
        valor = round(valor, 2);

        const total = percentual > 0 ? round(valor * (1 + percentual / 100), 2) : valor;

        return {
            parcelas,
            valorParcela: round(total / parcelas, 2),
            total,
            juros: round(total - valor, 2),
            percentual,
            temJuros: percentual > 0,
        };
    },

    /**
     * Valor que está sendo parcelado: o que o caixa digitou, ou o restante da venda.
     *
     * 🔑 É o valor JÁ COBRADO na forma (com o acréscimo do cartão), porque é sobre
     * ele que a maquininha parcela — e é a mesma ordem que o servidor usa
     * (acréscimo da forma, depois juros). Antes daqui a tela simulava sobre o
     * preço à vista e mostrava parcela menor do que a cobrada.
     */
    baseParcelamento() {
        const digitado = parseFloat(document.getElementById('valorRecebido')?.value) || 0;
        if (digitado > 0) return digitado;

        const total = this.getTotal();
        const jaAdicionado = this.pagamentos.reduce((s, p) => s + p.valor, 0);
        const restanteBase = this.pagamentos.length > 0 ? round(total - jaAdicionado, 2) : total;

        return this.valorCobradoDe(restanteBase, this.pagamentoAtual || 'cartao_credito');
    },

    atualizarParcelas(forcarSelecao = null) {
        const sel = document.getElementById('parcelasSelect');
        if (!sel) return;

        const escolhido = forcarSelecao || parseInt(sel.value || '1', 10);
        const max = this.configLoja.max_parcelas || 6;
        const base = this.baseParcelamento();

        sel.innerHTML = '';
        for (let n = 1; n <= max; n++) {
            const sim = this.simularParcelas(base, n);
            const opt = document.createElement('option');
            opt.value = n;
            // Loja que nao ligou o valor da parcela (e nao cobra juros) ve o
            // select de sempre: '2x', '3x'. Mudar a tela de quem nao pediu nada
            // e o unico jeito desta entrega vazar para os outros clientes.
            opt.textContent = !this.configLoja.mostrar_valor_parcelas
                ? (n === 1 ? 'À vista (1x)' : n + 'x')
                : n === 1
                    ? 'À vista (1x) — ' + this.formatMoney(sim.total)
                    : n + 'x de ' + this.formatMoney(sim.valorParcela)
                      + (sim.temJuros ? ' · total ' + this.formatMoney(sim.total) : ' sem juros');
            sel.appendChild(opt);
        }

        sel.value = Math.min(escolhido, max) || 1;
        this.renderResumoJuros();
    },

    renderResumoJuros() {
        const box = document.getElementById('jurosResumo');
        if (!box) return;

        const parcelas = parseInt(document.getElementById('parcelasSelect')?.value || '1', 10);
        const sim = this.simularParcelas(this.baseParcelamento(), parcelas);

        if (!sim.temJuros) {
            box.style.display = 'none';
            return;
        }

        box.style.display = 'block';
        box.innerHTML = `
            <div><strong>${parcelas}x de ${this.formatMoney(sim.valorParcela)}</strong></div>
            <div>Juros (${sim.percentual.toFixed(2).replace('.', ',')}%): + ${this.formatMoney(sim.juros)}</div>
            <div>Total com juros: <strong>${this.formatMoney(sim.total)}</strong></div>`;
    },

    confirmarPagamento() {
        const forma = this.pagamentoAtual;
        const valorInput = document.getElementById('valorRecebido');
        const digitado = parseFloat(valorInput.value) || 0;
        const isSplit = document.getElementById('isSplitPayment').checked || this.pagamentos.length > 0 || this.creditoAplicado() > 0;
        const total = this.getTotal();
        const jaAdicionado = this.pagamentos.reduce((s, p) => s + p.valor, 0) + this.creditoAplicado();
        const restante = round(total - jaAdicionado, 2);

        if (digitado <= 0) {
            this.showAlert('Informe o valor do pagamento', 'warning');
            return;
        }

        // O campo está em valor de MAQUININHA; o pagamento é gravado em valor à
        // vista (o servidor refaz o acréscimo). Se o caixa aceitou o número
        // sugerido, reaproveita a base exata — dividir de volta poderia sobrar
        // um centavo. Se ele digitou outro, aí sim converte.
        const aceitouSugestao = Math.abs(digitado - (this.pagamentoCobradoSugerido || 0)) < 0.005;
        const valor = aceitouSugestao
            ? round(this.pagamentoBaseSugerida || 0, 2)
            : this.baseDoValorCobrado(digitado, forma);

        if (forma === 'vale') {
            if (!this.valeAtual) { this.showAlert('Informe o código do vale', 'warning'); return; }
            if (digitado > this.valeAtual.saldo + 0.01) {
                this.showAlert('O vale tem saldo de ' + this.formatMoney(this.valeAtual.saldo), 'warning');
                return;
            }
        }

        // Dinheiro a MENOS sem split (07/10/2026): antes passava direto — a venda
        // nascia com o total cheio e o caixa só com o que foi digitado (MISS
        // MERLINDA, 5 vendas, R$ 540 sem rastro). Agora o caixa decide: corrige
        // o valor ou completa com outra forma.
        if (forma === 'dinheiro' && !isSplit && valor < restante - 0.01) {
            this.mostrarDinheiroMenor(digitado, restante);
            return;
        }

        // For dinheiro, accept any value >= total for troco
        // For other methods, value should not exceed remaining
        if (forma !== 'dinheiro' && valor > restante + 0.01) {
            this.showAlert('Valor excede o restante da venda', 'warning');
            return;
        }

        let parcelas = forma === 'cartao_credito'
            ? parseInt(document.getElementById('parcelasSelect')?.value || '1', 10)
            : 1;
        let extraFiado = {};
        if (forma === 'crediario') {
            if (!this.clienteId) { this.showAlert('Escolha o cliente antes (F2).', 'warning'); return; }
            const venc = document.getElementById('fiadoVencimento').value;
            if (!venc) { this.showAlert('Informe a data do 1º vencimento.', 'warning'); return; }
            if (this._fiadoSituacao && this._fiadoSituacao.saldo.disponivel !== null && valor > this._fiadoSituacao.saldo.disponivel + 0.005) {
                this.showAlert('Passa do limite do cliente: pode comprar até ' + this.formatMoney(this._fiadoSituacao.saldo.disponivel) + ' no ' + (this.pagamentoNome || 'Crediário') + '.', 'error');
                return;
            }
            parcelas = parseInt(document.getElementById('fiadoParcelas').value || '1', 10);
            extraFiado = { vencimento: venc };
        }

        const extra = forma === 'vale' && this.valeAtual ? { vale_codigo: this.valeAtual.codigo, modalidade: this.valeAtual.modalidade || null } : {};
        // Qual botão foi (14/11/2026): o servidor grava o nome na venda
        extra.chave = this.pagamentoChave || forma;
        extra.nome = this.pagamentoNome || null;
        Object.assign(extra, extraFiado);

        if (isSplit) {
            // Split payment - add to list
            this.pagamentos.push({ forma, valor: Math.min(valor, restante), parcelas, ...extra });
            this.renderSplitPayments();

            // O crédito da troca conta como pago — sem ele, PIX 75 + crédito 105 numa
            // venda de 180 fechava o modal com "Restam R$ 105" e não finalizava (09/09/2026)
            const novoRestante = round(total - this.pagamentos.reduce((s, p) => s + p.valor, 0) - this.creditoAplicado(), 2);
            if (novoRestante <= 0.01) {
                // All paid, proceed to finalize
                bootstrap.Modal.getInstance(document.getElementById('modalPagamento'))?.hide();
                this.finalizarVenda();
            } else {
                bootstrap.Modal.getInstance(document.getElementById('modalPagamento'))?.hide();
                this.showAlert(`Pagamento adicionado. Restam ${this.formatMoney(novoRestante)}`, 'warning');
            }
        } else {
            // Single payment
            this.pagamentos = [{ forma, valor, parcelas, ...extra }];
            bootstrap.Modal.getInstance(document.getElementById('modalPagamento'))?.hide();

            // Calculate troco for display
            if (forma === 'dinheiro' && digitado > total) {
                const troco = round(digitado - total, 2);
                document.getElementById('trocoDisplay').style.display = 'block';
                document.getElementById('trocoValue').textContent = this.formatMoney(troco);
            } else {
                document.getElementById('trocoDisplay').style.display = 'none';
            }

            this.renderSplitPayments();
            this.finalizarVenda();
        }
    },

    renderSplitPayments() {
        const container = document.getElementById('splitPayments');
        const list = document.getElementById('splitList');
        const remaining = document.getElementById('splitRemaining');

        if (this.pagamentos.length === 0) {
            container.style.display = 'none';
            return;
        }

        container.style.display = 'block';
        const formaLabels = {
            'dinheiro': 'Dinheiro', 'cartao_credito': 'Credito',
            'cartao_debito': 'Debito', 'pix': 'PIX',
            'boleto': 'Boleto', 'crediario': 'Crediario',
            'transferencia': 'Transf.', 'vale': 'Vale', 'credishop': 'Credishop'
        };

        const esc = (t) => String(t).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        list.innerHTML = this.pagamentos.map((p, idx) => `
            <div class="split-item">
                <span class="split-forma">
                    <i class="bi bi-check-circle" style="color:var(--accent-green)"></i>
                    ${esc(p.nome || formaLabels[p.forma] || p.forma)}
                </span>
                <span>
                    <span class="split-valor">${this.formatMoney(this.valorCobradoDe(p.valor, p.forma))}</span>
                    <button class="btn-split-remove" onclick="PDV.removeSplitPayment(${idx})" title="Remover">
                        <i class="bi bi-x"></i>
                    </button>
                </span>
            </div>
        `).join('');

        // Crédito da troca (F6) entra como a primeira linha do split — é dinheiro
        // que já abateu a venda, e sem essa linha o "Faltam" abaixo mentia
        // (09/09/2026: "Faltam R$ 105" numa venda já toda paga).
        const credito = this.creditoAplicado();
        if (credito > 0) {
            list.insertAdjacentHTML('afterbegin', `
            <div class="split-item">
                <span class="split-forma">
                    <i class="bi bi-arrow-repeat" style="color:var(--accent-teal, #20c997)"></i>
                    Crédito da troca
                </span>
                <span><span class="split-valor">${this.formatMoney(credito)}</span></span>
            </div>`);
        }

        // "Faltam" é o que resta de MERCADORIA, em preço à vista: o acréscimo só
        // existe depois que a próxima forma for escolhida (o modal mostra então
        // quanto passa na maquininha).
        const total = this.getTotal();
        const pago = this.pagamentos.reduce((s, p) => s + p.valor, 0) + credito;
        const rest = round(total - pago, 2);

        if (rest > 0.01) {
            remaining.textContent = `Faltam: ${this.formatMoney(rest)}`;
            remaining.style.display = 'block';
        } else {
            remaining.style.display = 'none';
        }

        // Highlight active payment button
        document.querySelectorAll('.btn-pay').forEach(btn => {
            btn.classList.toggle('active', this.pagamentos.some(p => (p.chave || p.forma) === btn.dataset.chave));
        });
    },

    removeSplitPayment(idx) {
        this.pagamentos.splice(idx, 1);
        this.repriceItens();
        this.renderSplitPayments();
        document.getElementById('trocoDisplay').style.display = 'none';
    },

    // ===== DOCUMENTO NA FINALIZAÇÃO =====
    // Escolha manual > regras automáticas (cartão/CPF) > perguntar ao operador
    decidirDocumento() {
        const cfg = this.configLoja;
        if (!cfg.fiscal_ativo) return 'recibo';

        const formas = this.pagamentos.map(p => p.forma);
        const temCartao = formas.includes('cartao_credito') || formas.includes('cartao_debito') || formas.includes('credishop');

        if (cfg.exists && cfg.cupom_automatico_cartao && temCartao) return 'auto';
        // "CPF na nota": vale o cliente da venda OU o CPF/CNPJ digitado no campo avulso — a mesma
        // conta do servidor (cliente_id || cpf_cnpj_nota). Antes só o cliente contava e, com o CPF
        // digitado, o PDV perguntava o documento em vez de emitir direto (07/12/2026).
        const temDocumento = !!this.clienteId || !!(document.getElementById('cpfNota')?.value || '').replace(/\D/g, '');
        if (cfg.exists && cfg.cpf_emite_fiscal && temDocumento) return 'auto';

        return 'perguntar';
    },

    mostrarPerguntaDocumento() {
        this._docPadrao = this.configLoja.exists ? this.configLoja.padrao_impressao : 'cupom_fiscal';
        document.getElementById('btnDocCupom').classList.toggle('btn-doc-default', this._docPadrao === 'cupom_fiscal');
        document.getElementById('btnDocRecibo').classList.toggle('btn-doc-default', this._docPadrao === 'recibo');
        new bootstrap.Modal(document.getElementById('modalDocumento')).show();
    },

    confirmarDocumento(doc) {
        bootstrap.Modal.getInstance(document.getElementById('modalDocumento'))?.hide();
        this.finalizarVenda(doc);
    },

    // ===== FINALIZAR VENDA =====
    async finalizarVenda(docConfirmado = null) {
        if (this.itens.length === 0) {
            this.showAlert('Adicione itens a venda', 'warning');
            return;
        }

        const total = this.getTotal();
        const credito = this.creditoAplicado();

        // If no payment selected, prompt (crédito da troca cobrindo tudo dispensa)
        if (this.pagamentos.length === 0 && credito < total - 0.01) {
            this.showAlert(credito > 0
                ? `O crédito cobre ${this.formatMoney(credito)}. Escolha a forma para os ${this.formatMoney(total - credito)} restantes.`
                : 'Selecione uma forma de pagamento', 'warning');
            return;
        }

        const totalPago = this.pagamentos.reduce((s, p) => s + p.valor, 0) + credito;
        // A MENOS nunca passa — em nenhuma forma (07/10/2026: dinheiro era isento
        // da checagem "para permitir troco", mas troco é a MAIS, não a menos).
        if (totalPago < total - 0.01) {
            this.showAlert(`Pagamento insuficiente. Faltam ${this.formatMoney(total - totalPago)}`, 'warning');
            return;
        }

        // Sobra do crédito da troca: se a loja permite dinheiro, o caixa decide
        if (this.creditoTroca && this.creditoTroca.saldo > total + 0.009
            && this.configLoja.troca_sobra === 'dinheiro' && this.valeSobraDinheiro === null) {
            document.getElementById('sobraTrocaValor').textContent = this.formatMoney(round(this.creditoTroca.saldo - total, 2));
            this._docAposSobra = docConfirmado;
            new bootstrap.Modal(document.getElementById('modalSobraTroca')).show();
            return;
        }

        // Documento desta venda: escolha manual, regra automática ou pergunta
        const documento = docConfirmado || this.documentoEscolhido || this.decidirDocumento();
        if (documento === 'perguntar') {
            this.mostrarPerguntaDocumento();
            return;
        }

        // Show loading
        document.getElementById('loadingOverlay').classList.add('show');

        try {
            const payload = {
                tabela_precos: 1,
                juros_parcelamento: 1,
                documento: documento === 'auto' ? null : documento,
                itens: this.itens.map(i => ({
                    produto_id: i.produto_id,
                    quantidade: i.quantidade,
                    // Com adicionais vai o preço do produto SEM eles: o servidor soma
                    preco_unitario: (i.opcoes && i.opcoes.length)
                        ? round(i.preco_unitario - this.precoDasOpcoes(i.opcoes, this.tabelaAtiva), 2)
                        : i.preco_unitario,
                    desconto_valor: i.desconto_valor,
                    unidade_origem_id: i.unidade_origem_id || null,
                    opcoes: (i.opcoes || []).map(o => o.id),
                })),
                estoque_id: this.estoqueSaidaId,
                pagamentos: credito > 0
                    ? [{ forma: 'vale', valor: credito, parcelas: 1, vale_codigo: this.creditoTroca.codigo }, ...this.pagamentos]
                    : this.pagamentos,
                vale_sobra_dinheiro: this.valeSobraDinheiro ? 1 : 0,
                troca_devolucao_id: this.creditoTroca ? this.creditoTroca.devolucaoId : null,
                cliente_id: this.clienteId,
                cpf_cnpj_nota: document.getElementById('cpfNota')?.value || null,
                vendedor_id: document.getElementById('vendedorSelect')?.value || null,
                desconto_valor: this.descontoValor,
                desconto_percentual: this.descontoPercentual,
            };

            const resp = await fetch('{{ route("app.pdv.venda") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            const data = await resp.json();

            document.getElementById('loadingOverlay').classList.remove('show');

            if (!resp.ok || data.error) {
                this.showAlert(data.error || 'Erro ao registrar venda', 'error');
                return;
            }

            // Success
            this.lastCupomHtml = data.cupom || '';

            document.getElementById('sucessoNumero').textContent = data.venda?.numero || '';
            document.getElementById('sucessoTotal').textContent = this.formatMoney(data.venda?.total || 0);

            if (data.venda?.troco > 0) {
                document.getElementById('sucessoTroco').style.display = 'block';
                document.getElementById('sucessoTrocoValor').textContent = this.formatMoney(data.venda.troco);
            } else {
                document.getElementById('sucessoTroco').style.display = 'none';
            }

            // Vale / crédito da troca usado nesta venda
            const valeBox = document.getElementById('sucessoVale');
            if (data.vale) {
                let txt = `<i class="bi bi-ticket-perforated"></i> Vale <strong>${data.vale.codigo}</strong>: usado ${this.formatMoney(data.vale.valor_usado)}.`;
                if (data.vale.sobra_devolvida > 0) {
                    txt += `<br><strong>${this.formatMoney(data.vale.sobra_devolvida)} devolvidos em dinheiro</strong> ao cliente (saíram do caixa).`;
                } else if (data.vale.saldo_restante > 0) {
                    txt += `<br>Ainda restam <strong>${this.formatMoney(data.vale.saldo_restante)}</strong> no vale — o cliente usa numa próxima compra.`;
                } else {
                    txt += ' Vale totalmente utilizado.';
                }
                valeBox.innerHTML = txt;
                valeBox.style.display = 'block';
            } else {
                valeBox.style.display = 'none';
            }
            document.getElementById('btnImprimirTroca').style.display = this.lastTrocaHtml ? 'inline-flex' : 'none';

            // limpa o CPF na nota após uso (não vaza para a próxima venda)
            const cpfNotaPos = document.getElementById('cpfNota');
            if (cpfNotaPos) cpfNotaPos.value = '';

            // Cupom fiscal falhou? A venda sai como recibo — avisar o motivo
            const nfceErroBox = document.getElementById('sucessoNfceErro');
            if (data.nfce_erro) {
                nfceErroBox.innerHTML = '<strong><i class="bi bi-exclamation-triangle"></i> Cupom fiscal (NFC-e) não emitido — saiu recibo.</strong><br>'
                    + String(data.nfce_erro).replace(/\n/g, '<br>');
                nfceErroBox.style.display = 'block';
            } else {
                nfceErroBox.style.display = 'none';
            }

            const modal = new bootstrap.Modal(document.getElementById('modalSucesso'));
            modal.show();

        } catch (err) {
            document.getElementById('loadingOverlay').classList.remove('show');
            this.showAlert('Erro de conexao: ' + err.message, 'error');
        }
    },

    // ===== REIMPRESSÃO (09/09/2026) =====
    abrirReimprimir() {
        const inp = document.getElementById('reimprimirData');
        if (!inp.value) {
            const d = new Date();
            inp.value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        }
        new bootstrap.Modal(document.getElementById('modalReimprimir')).show();
        this.carregarReimprimir();
    },

    async carregarReimprimir() {
        const box = document.getElementById('reimprimirLista');
        const data = document.getElementById('reimprimirData').value;
        box.innerHTML = '<div style="padding:12px; color:var(--text-muted);">Carregando…</div>';
        try {
            const resp = await fetch(`{{ route("app.pdv.reimprimir.vendas") }}?data=${encodeURIComponent(data)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const lista = await resp.json();
            if (!resp.ok || !Array.isArray(lista)) { box.innerHTML = '<div style="padding:12px; color:var(--accent-red);">Não foi possível listar as vendas</div>'; return; }
            if (!lista.length) { box.innerHTML = '<div style="padding:12px; color:var(--text-muted);">Nenhuma venda nesta loja neste dia.</div>'; return; }
            const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            box.innerHTML = lista.map(v => `
                <div class="d-flex justify-content-between align-items-center gap-2" style="padding:10px 12px; border-bottom:1px solid var(--border-color, #3a3a48);">
                    <div>
                        <div><strong>Venda #${v.numero}</strong> <small style="color:var(--text-muted);">${v.hora}</small>${v.status === 'devolvida' ? ' <small style="color:var(--accent-yellow);">(devolvida)</small>' : ''}</div>
                        <div style="font-size:.82rem; color:var(--text-secondary);">${esc(v.cliente || 'Consumidor')}${v.vendedor ? ' · ' + esc(v.vendedor) : ''}</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <strong>${this.formatMoney(v.total)}</strong>
                        <button type="button" class="modal-btn-secondary" onclick="PDV.reimprimir(${v.id}, 'recibo')"><i class="bi bi-receipt"></i> Recibo</button>
                        ${v.tem_fiscal ? `<button type="button" class="modal-btn-primary" onclick="PDV.reimprimir(${v.id}, 'fiscal')"><i class="bi bi-file-earmark-check"></i> Cupom fiscal</button>` : ''}
                    </div>
                </div>`).join('');
        } catch (err) {
            box.innerHTML = '<div style="padding:12px; color:var(--accent-red);">Erro de conexão</div>';
        }
    },

    reimprimir(vendaId, tipo) {
        const frame = document.getElementById('printFrame');
        frame.removeAttribute('srcdoc');
        frame.onload = () => { try { frame.contentWindow.print(); } catch (e) { this.showAlert('Não foi possível abrir a impressão', 'error'); } };
        frame.src = `/app/pdv/venda/${vendaId}/recibo?tipo=${tipo}&_=${Date.now()}`;
    },

    imprimirCupom() {
        if (!this.lastCupomHtml) return;
        const frame = document.getElementById('printFrame');
        frame.removeAttribute('src');
        frame.srcdoc = this.lastCupomHtml;
        frame.onload = () => {
            frame.contentWindow.print();
        };
    },

    novaVenda() {
        bootstrap.Modal.getInstance(document.getElementById('modalSucesso'))?.hide();
        this.itens = [];
        this.clienteId = null;
        this.clienteNome = null;
        this.clienteTipoPreco = 'varejo';
        this.descontoValor = 0;
        this.descontoPercentual = 0;
        this.pagamentos = [];
        this.pagamentoAtual = null;
        this.creditoTroca = null;
        this.valeSobraDinheiro = null;
        this.valeAtual = null;
        this.lastTrocaHtml = '';
        this.selectedItemIndex = -1;
        this.lastCupomHtml = '';
        this.tabelaAtiva = 'dinheiro_pix';
        this.updateTabelaBadge();
        this.documentoEscolhido = null;
        document.querySelectorAll('#docChoice .btn-doc').forEach(b =>
            b.classList.toggle('active', !b.dataset.doc));
        const cpfNotaEl = document.getElementById('cpfNota');
        if (cpfNotaEl) cpfNotaEl.value = '';

        // Vendedor volta ao operador logado — evita comissão indo pro vendedor errado
        const vendedorEl = document.getElementById('vendedorSelect');
        if (vendedorEl) vendedorEl.value = '';

        // Reset UI
        this.renderItems();
        this.updateSummary();
        this.renderSplitPayments();
        document.getElementById('trocoDisplay').style.display = 'none';
        document.querySelectorAll('.btn-pay').forEach(b => b.classList.remove('active'));

        // Reset cliente display
        document.getElementById('noCliente').style.display = 'inline';
        document.getElementById('clienteName').style.display = 'none';
        document.getElementById('clienteDoc').style.display = 'none';
        document.getElementById('clienteClear').style.display = 'none';

        document.getElementById('searchInput').focus();
    },

    // ===== CLIENTE =====
    openCliente() {
        const modal = new bootstrap.Modal(document.getElementById('modalCliente'));
        modal.show();
        setTimeout(() => document.getElementById('clienteSearchInput').focus(), 300);

        const input = document.getElementById('clienteSearchInput');
        input.value = '';
        document.getElementById('clienteSearchResults').innerHTML = '';

        // Debounced search
        input.oninput = () => {
            const term = input.value.trim();
            if (term.length < 2) {
                document.getElementById('clienteSearchResults').innerHTML = '';
                return;
            }
            clearTimeout(this._clienteSearchTimeout);
            this._clienteSearchTimeout = setTimeout(() => this.searchClientes(term), 300);
        };
    },

    async searchClientes(term) {
        try {
            const resp = await fetch(`/app/pdv/cliente/${encodeURIComponent(term)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const clientes = await resp.json();
            const results = document.getElementById('clienteSearchResults');

            if (clientes.length === 0) {
                results.innerHTML = '<div style="padding:12px; text-align:center; color:var(--text-muted);">Nenhum cliente encontrado</div>';
                return;
            }

            results.innerHTML = clientes.map(c => `
                <div class="client-search-item" onclick="PDV.selecionarCliente(${c.id}, '${(c.nome_razao_social||'').replace(/'/g, "\\'")}', '${c.cpf_cnpj||''}', '${c.tipo_preco||'varejo'}')">
                    <div style="font-weight:500;">${c.nome_razao_social}</div>
                    <div style="font-size:0.82rem; color:var(--text-muted);">${c.cpf_cnpj || 'Sem documento'}</div>
                </div>
            `).join('');
        } catch (err) {
            console.error('Client search error:', err);
        }
    },

    selecionarCliente(id, nome, doc, tipoPreco = 'varejo') {
        this.clienteId = id;
        this.clienteNome = nome;
        this.clienteTipoPreco = tipoPreco;

        document.getElementById('noCliente').style.display = 'none';
        document.getElementById('clienteName').textContent = nome;
        document.getElementById('clienteName').style.display = 'inline';
        if (doc) {
            document.getElementById('clienteDoc').textContent = doc;
            document.getElementById('clienteDoc').style.display = 'inline';
        }
        document.getElementById('clienteClear').style.display = 'inline-block';

        bootstrap.Modal.getInstance(document.getElementById('modalCliente'))?.hide();

        // Trocar de cliente muda a tabela de preco dos itens ja lancados
        this.repriceItens();

        if (tipoPreco === 'atacado') {
            const semAtacado = this.itens.filter(i => !i.precos || i.precos.atacado === undefined);
            this.showAlert('Cliente: ' + nome + ' — preco de ATACADO aplicado', 'success');
            if (semAtacado.length) {
                this.showAlert(semAtacado.length + ' item(ns) sem preco de atacado cadastrado — seguem no preco normal', 'warning');
            }
        } else {
            this.showAlert('Cliente: ' + nome, 'success');
        }

        // Estava pagando no fiado sem cliente: volta para o pagamento
        if (this._fiadoPendente) {
            const p = this._fiadoPendente;
            this._fiadoPendente = null;
            this._aposFechar('modalCliente', () => this.openPagamento(p.forma, p.chave, p.nome));
        }
    },

    // ===== FIADO / DIRETO COM A LOJA (16/11/2026) =====
    async carregarSituacaoFiado(nome) {
        const box = document.getElementById('fiadoCliente');
        this._fiadoSituacao = null;
        box.innerHTML = '<i class="bi bi-person"></i> ' + this.escHtml(this.clienteNome || '') + ' — consultando...';
        try {
            const resp = await fetch('/app/fiado/cliente/' + this.clienteId + '/situacao', { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            if (!resp.ok) throw new Error();
            const d = await resp.json();
            this._fiadoSituacao = d;
            const s = d.saldo;
            let html = '<i class="bi bi-person"></i> <strong>' + this.escHtml(d.cliente.nome) + '</strong><br>';
            html += 'Já deve: <strong>' + this.formatMoney(s.devendo) + '</strong>';
            if (s.vencido > 0) html += ' · <span style="color:var(--accent-red,#dc3545)">vencido ' + this.formatMoney(s.vencido) + '</span>';
            html += '<br>' + (s.limite !== null
                ? 'Limite ' + this.formatMoney(s.limite) + ' · pode comprar <strong>' + this.formatMoney(s.disponivel) + '</strong>'
                : 'Sem limite definido no cadastro');
            box.innerHTML = html;
        } catch (e) {
            box.innerHTML = '<i class="bi bi-person"></i> ' + this.escHtml(this.clienteNome || '');
        }
    },

    renderResumoFiado() {
        const valor = parseFloat(document.getElementById('valorRecebido').value) || 0;
        const n = parseInt(document.getElementById('fiadoParcelas').value || '1', 10);
        const venc = document.getElementById('fiadoVencimento').value;
        const el = document.getElementById('fiadoResumo');
        if (!venc || valor <= 0) { el.textContent = ''; return; }
        const [a, m, d] = venc.split('-').map(Number);
        const fmt = (i) => {
            const dt = new Date(a, m - 1 + i, 1);
            const ult = new Date(dt.getFullYear(), dt.getMonth() + 1, 0).getDate();
            return String(Math.min(d, ult)).padStart(2, '0') + '/' + String(dt.getMonth() + 1).padStart(2, '0');
        };
        const parc = round(valor / n, 2);
        el.textContent = n === 1
            ? 'Vence em ' + fmt(0) + '/' + a + ' — ' + this.formatMoney(valor)
            : n + 'x de ' + this.formatMoney(parc) + ' — ' + Array.from({ length: n }, (_, i) => fmt(i)).join(', ');
    },

    openReceberFiado() {
        this._rf = { cliente: null, chave: null };
        document.getElementById('rfBusca').style.display = 'block';
        document.getElementById('rfConta').style.display = 'none';
        document.getElementById('rfResultados').innerHTML = '';
        document.getElementById('rfConfirmar').disabled = true;
        document.getElementById('rfObs').value = '';
        document.querySelectorAll('.rf-forma').forEach(b => {
            b.classList.remove('active');
            b.onclick = () => {
                document.querySelectorAll('.rf-forma').forEach(x => x.classList.remove('active'));
                b.classList.add('active');
                this._rf.chave = b.dataset.chave;
                document.getElementById('rfConfirmar').disabled = !this._rf.cliente;
            };
        });
        const input = document.getElementById('rfBuscaInput');
        input.value = '';
        input.oninput = () => {
            const term = input.value.trim();
            clearTimeout(this._rfTimer);
            if (term.length < 2) { document.getElementById('rfResultados').innerHTML = ''; return; }
            this._rfTimer = setTimeout(() => this.rfBuscar(term), 300);
        };
        new bootstrap.Modal(document.getElementById('modalReceberFiado')).show();
        setTimeout(() => input.focus(), 300);
        // Cliente já escolhido na venda: abre direto nele
        if (this.clienteId) this.rfEscolher(this.clienteId);
    },

    async rfBuscar(term) {
        const resp = await fetch('/app/pdv/cliente/' + encodeURIComponent(term), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const lista = await resp.json();
        const box = document.getElementById('rfResultados');
        box.innerHTML = lista.length === 0
            ? '<div style="padding:12px; text-align:center; color:var(--text-muted);">Nenhum cliente encontrado</div>'
            : lista.map(c => `<div class="client-search-item" data-id="${c.id}">
                    <div style="font-weight:500;">${this.escHtml(c.nome_razao_social || '')}</div>
                    <div style="font-size:0.82rem; color:var(--text-muted);">${this.escHtml(c.cpf_cnpj || 'Sem documento')}</div></div>`).join('');
        box.querySelectorAll('.client-search-item').forEach(el => el.onclick = () => this.rfEscolher(parseInt(el.dataset.id, 10)));
    },

    async rfEscolher(id) {
        const resp = await fetch('/app/fiado/cliente/' + id + '/situacao', { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
        if (!resp.ok) { this.showAlert('Não foi possível consultar o cliente', 'error'); return; }
        const d = await resp.json();
        this._rf.cliente = d;
        document.getElementById('rfBusca').style.display = 'none';
        document.getElementById('rfConta').style.display = 'block';
        document.getElementById('rfNome').textContent = d.cliente.nome;
        document.getElementById('rfDoc').textContent = d.cliente.cpf_cnpj || '';
        document.getElementById('rfDevendo').textContent = this.formatMoney(d.saldo.devendo);
        document.getElementById('rfVencido').innerHTML = d.saldo.vencido > 0
            ? '<span style="color:var(--accent-red,#dc3545)">Vencido: ' + this.formatMoney(d.saldo.vencido) + '</span>' : '';
        document.getElementById('rfContas').innerHTML = d.contas.length === 0
            ? '<div style="text-align:center; color:var(--text-muted);">Este cliente não deve nada.</div>'
            : d.contas.map(c => `<div style="display:flex; justify-content:space-between; gap:8px; padding:3px 0; border-bottom:1px solid var(--border-color,#3a3a48);">
                    <span>${this.escHtml(c.descricao)}<br><small style="color:${c.vencida ? 'var(--accent-red,#dc3545)' : 'var(--text-muted)'}">vence ${c.vencimento}${c.vencida ? ' — vencida' : ''}</small></span>
                    <strong>${this.formatMoney(c.aberto)}</strong></div>`).join('');
        const valor = document.getElementById('rfValor');
        valor.value = d.saldo.devendo > 0 ? d.saldo.devendo.toFixed(2) : '';
        valor.max = d.saldo.devendo;
        document.getElementById('rfConfirmar').disabled = !(d.saldo.devendo > 0 && this._rf.chave);
        if (d.saldo.devendo > 0) setTimeout(() => { valor.focus(); valor.select(); }, 100);
    },

    rfTrocarCliente() {
        this._rf.cliente = null;
        document.getElementById('rfConta').style.display = 'none';
        document.getElementById('rfBusca').style.display = 'block';
        document.getElementById('rfConfirmar').disabled = true;
        document.getElementById('rfBuscaInput').focus();
    },

    async confirmarReceberFiado() {
        const rf = this._rf || {};
        if (!rf.cliente) { this.showAlert('Escolha o cliente', 'warning'); return; }
        if (!rf.chave) { this.showAlert('Escolha como o cliente pagou', 'warning'); return; }
        const valor = parseFloat(document.getElementById('rfValor').value) || 0;
        if (valor <= 0) { this.showAlert('Informe o valor pago', 'warning'); return; }
        if (valor > rf.cliente.saldo.devendo + 0.005) { this.showAlert('O valor é maior do que o cliente deve (' + this.formatMoney(rf.cliente.saldo.devendo) + ')', 'warning'); return; }
        const btn = document.getElementById('rfConfirmar');
        btn.disabled = true;
        try {
            const resp = await fetch('/app/fiado/cliente/' + rf.cliente.cliente.id + '/receber', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ valor, chave: rf.chave, observacoes: document.getElementById('rfObs').value || null }),
            });
            const data = await resp.json();
            if (!resp.ok || !data.success) {
                this.showAlert(data.error || data.message || 'Erro ao receber', 'error');
                btn.disabled = false;
                return;
            }
            bootstrap.Modal.getInstance(document.getElementById('modalReceberFiado'))?.hide();
            this.showAlert('Recebido ' + this.formatMoney(data.recebimento.valor) + '. Ainda deve ' + this.formatMoney(data.recebimento.saldo_depois) + '.', 'success');
            const frame = document.getElementById('printFrame');
            frame.srcdoc = data.recibo_html;
            frame.onload = () => frame.contentWindow.print();
        } catch (e) {
            this.showAlert('Erro de conexao', 'error');
            btn.disabled = false;
        }
    },

    // ===== DESCONTO =====
    openDesconto() {
        if (this.itens.length === 0) {
            this.showAlert('Adicione itens antes de aplicar desconto', 'warning');
            return;
        }
        if (this.configLoja.desconto_max === 0) {
            this.showAlert('Esta loja nao permite desconto nas vendas', 'warning');
            return;
        }
        document.getElementById('descontoInput').value = '';
        document.getElementById('descontoTipo').value = 'valor';
        const modal = new bootstrap.Modal(document.getElementById('modalDesconto'));
        modal.show();
        setTimeout(() => document.getElementById('descontoInput').focus(), 300);
    },

    aplicarDesconto() {
        const tipo = document.getElementById('descontoTipo').value;
        const val = parseFloat(document.getElementById('descontoInput').value) || 0;

        // Desconto máximo da loja (06/11/2026) — prévia; o servidor também barra
        const max = this.configLoja.desconto_max;
        if (val > 0 && max !== null && max !== undefined) {
            const sub = this.getSubtotal();
            const pct = tipo === 'percentual' ? val : (sub > 0 ? (val / sub) * 100 : 0);
            if (pct > max + 0.005) {
                this.showAlert(`Desconto acima do maximo permitido pela loja (${max}%)`, 'warning');
                return;
            }
        }

        if (val <= 0) {
            this.descontoValor = 0;
            this.descontoPercentual = 0;
        } else if (tipo === 'percentual') {
            if (val > 100) {
                this.showAlert('Percentual nao pode exceder 100%', 'warning');
                return;
            }
            this.descontoPercentual = val;
            this.descontoValor = 0;
        } else {
            if (val > this.getSubtotal()) {
                this.showAlert('Desconto nao pode exceder o subtotal', 'warning');
                return;
            }
            this.descontoValor = val;
            this.descontoPercentual = 0;
        }

        this.updateSummary();
        bootstrap.Modal.getInstance(document.getElementById('modalDesconto'))?.hide();
        if (val > 0) {
            this.showAlert(`Desconto de ${tipo === 'percentual' ? val + '%' : this.formatMoney(val)} aplicado`, 'success');
        }
    },

    // ===== TROCA / DEVOLUÇÃO (F6) — 03/09/2026 =====
    openTroca() {
        if (this.creditoTroca) {
            this.showAlert('Já há uma troca em andamento (crédito de ' + this.formatMoney(this.creditoTroca.saldo) + '). Finalize a venda ou inicie uma nova.', 'warning');
            return;
        }
        this._trocaSituacao = null;
        document.getElementById('trocaPasso1').style.display = 'block';
        document.getElementById('trocaPasso2').style.display = 'none';
        document.getElementById('trocaPasso3').style.display = 'none';
        document.getElementById('trocaTitulo').textContent = 'Troca / Devolução';
        const busca = document.getElementById('trocaBusca');
        busca.value = '';
        document.getElementById('trocaResultados').innerHTML = '';
        busca.onkeydown = (e) => { if (e.key === 'Enter') { e.preventDefault(); this.buscarVendasTroca(); } };
        new bootstrap.Modal(document.getElementById('modalTroca')).show();
        setTimeout(() => busca.focus(), 300);
        // lista as últimas vendas já de cara
        this.buscarVendasTroca();
    },

    async buscarVendasTroca() {
        const q = document.getElementById('trocaBusca').value.trim();
        const box = document.getElementById('trocaResultados');
        box.innerHTML = '<div style="padding:12px; text-align:center; color:var(--text-muted);">Buscando...</div>';
        try {
            const resp = await fetch('{{ route("app.pdv.troca.vendas") }}?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            const vendas = await resp.json();
            if (!resp.ok) { box.innerHTML = '<div style="padding:12px; color:var(--accent-red);">' + (vendas.error || 'Erro ao buscar') + '</div>'; return; }
            if (!vendas.length) { box.innerHTML = '<div style="padding:12px; text-align:center; color:var(--text-muted);">Nenhuma venda concluída encontrada</div>'; return; }
            box.innerHTML = vendas.map(v => `
                <div class="client-search-item" onclick="PDV.carregarVendaTroca(${v.id})">
                    <div class="d-flex justify-content-between">
                        <div style="font-weight:600;">Venda #${v.numero} <small style="color:var(--text-muted); font-weight:400;">${v.data}</small></div>
                        <div style="font-weight:700;">${this.formatMoney(v.total)}</div>
                    </div>
                    <div style="font-size:0.82rem; color:var(--text-muted);">${v.cliente || 'Consumidor'} · ${v.itens} item(ns)${v.mesma_loja ? '' : ' · <span style="color:var(--accent-yellow);">' + (v.loja || 'outra loja') + '</span>'}</div>
                </div>`).join('');
        } catch (err) {
            box.innerHTML = '<div style="padding:12px; color:var(--accent-red);">Erro de conexão</div>';
        }
    },

    async carregarVendaTroca(id) {
        try {
            const resp = await fetch('/app/pdv/troca/venda/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            const s = await resp.json();
            if (!resp.ok) { this.showAlert(s.error || 'Erro ao carregar a venda', 'error'); return; }
            this._trocaSituacao = s;
            this.renderTrocaVenda();
        } catch (err) {
            this.showAlert('Erro de conexão: ' + err.message, 'error');
        }
    },

    /* Peça sem venda nenhuma no sistema (09/09/2026): abre o passo 2 vazio, só com o
       campo de bipar. Regras da loja (sobra, gerente para dinheiro) valem igual. */
    async trocaSemVenda() {
        try {
            const resp = await fetch('{{ route("app.pdv.troca.sem-venda") }}', { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            const s = await resp.json();
            if (!resp.ok) { this.showAlert(s.error || 'Erro ao abrir a troca', 'error'); return; }
            this._trocaSituacao = s;
            this.renderTrocaVenda();
            setTimeout(() => document.getElementById('trocaBipar').focus(), 150);
        } catch (err) {
            this.showAlert('Erro de conexão: ' + err.message, 'error');
        }
    },

    trocaVoltar() {
        document.getElementById('trocaPasso1').style.display = 'block';
        document.getElementById('trocaPasso2').style.display = 'none';
        document.getElementById('trocaBusca').focus();
    },

    renderTrocaVenda() {
        const s = this._trocaSituacao;
        document.getElementById('trocaPasso1').style.display = 'none';
        document.getElementById('trocaPasso2').style.display = 'block';
        if (s.venda) {
            document.getElementById('trocaVendaTitulo').textContent = 'Venda #' + s.venda.numero;
            document.getElementById('trocaVendaInfo').textContent = `${s.venda.data} · ${this.formatMoney(s.venda.total)}${s.venda.loja ? ' · ' + s.venda.loja : ''}`;
            document.getElementById('trocaVendaCliente').textContent = s.venda.cliente ? 'Cliente: ' + s.venda.cliente : 'Consumidor (sem cadastro)';
        } else {
            document.getElementById('trocaVendaTitulo').textContent = 'Peça sem venda neste sistema';
            document.getElementById('trocaVendaInfo').textContent = 'bipe o código de cada peça que volta';
            document.getElementById('trocaVendaCliente').textContent = 'Entra pelo preço de venda de hoje';
        }

        // Itens
        document.getElementById('trocaItens').innerHTML = s.itens.map(i => `
            <tr data-item="${i.venda_item_id}" data-unit="${i.valor_unitario}" data-max="${i.disponivel}" ${i.disponivel <= 0 ? 'style="opacity:.45;"' : ''}>
                <td>${i.descricao}${i.devolvida > 0 ? ` <small style="color:var(--accent-yellow);">(${i.devolvida} já devolvido)</small>` : ''}</td>
                <td class="text-end">${i.quantidade}</td>
                <td class="text-end"><input type="number" class="form-control form-control-sm text-end troca-qtd" min="0" max="${i.disponivel}" step="1" value="${i.disponivel > 0 ? i.disponivel : 0}" ${i.disponivel <= 0 ? 'disabled' : ''} oninput="PDV.recalcularTroca()" style="width:90px; display:inline-block;"></td>
                <td class="text-end">${this.formatMoney(i.valor_unitario)}</td>
                <td class="text-center"><input type="checkbox" class="form-check-input troca-estoque" ${i.e_servico ? 'disabled' : 'checked'} title="${i.e_servico ? 'Serviço não volta ao estoque' : 'Desmarque se a peça está avariada e não volta à prateleira'}"></td>
            </tr>`).join('');

        // Peça sem cupom: Enter no campo bipa (o leitor manda Enter); digitar o
        // nome abre a lista embaixo do campo (10/11/2026) — ↑/↓ escolhe, Enter
        // adiciona, Esc fecha a lista (sem fechar a janela da troca)
        const bipar = document.getElementById('trocaBipar');
        bipar.value = '';
        this.trocaFecharLista();
        bipar.onkeydown = (e) => {
            const aberta = this._trocaLista && this._trocaLista.length > 0;
            if (e.key === 'Enter') {
                e.preventDefault(); e.stopPropagation();
                if (aberta && this._trocaListaSel >= 0) { this.trocaEscolherDaLista(this._trocaListaSel); return; }
                this.trocaBiparItem();
            } else if (aberta && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
                e.preventDefault(); e.stopPropagation();
                const n = this._trocaLista.length;
                this._trocaListaSel = e.key === 'ArrowDown'
                    ? (this._trocaListaSel + 1) % n
                    : (this._trocaListaSel <= 0 ? n - 1 : this._trocaListaSel - 1);
                this.trocaDesenharLista();
            } else if (e.key === 'Escape' && document.getElementById('trocaBiparLista').style.display !== 'none') {
                e.preventDefault(); e.stopPropagation();
                this.trocaFecharLista();
            }
        };
        bipar.oninput = () => {
            clearTimeout(this._trocaBuscaTimer);
            const termo = bipar.value.trim();
            if (termo.length < 2) { this.trocaFecharLista(); return; }
            // O leitor digita e manda Enter em milissegundos: o Enter cancela este timer
            this._trocaBuscaTimer = setTimeout(() => this.trocaBuscarPorNome(termo), 300);
        };

        // Motivos
        document.getElementById('trocaMotivo').innerHTML = Object.entries(s.motivos).map(([k, v]) => `<option value="${k}">${v}</option>`).join('');
        document.getElementById('trocaMotivoTexto').value = '';

        // Estoques da loja (só quando há mais de um)
        const estoques = this.estoquesLoja || [];
        const estWrap = document.getElementById('trocaEstoqueWrap');
        if (estoques.length > 1) {
            // Loja com mais de um estoque: quem recebe ESCOLHE (05/11/2026) — nada vem marcado
            document.getElementById('trocaEstoque').innerHTML = '<option value="">Escolha o estoque…</option>'
                + estoques.map(e => `<option value="${e.id}">${e.nome}</option>`).join('');
            estWrap.style.display = 'block';
        } else {
            estWrap.style.display = 'none';
        }

        // Política
        const pol = document.getElementById('trocaPolitica');
        if (!s.venda) {
            pol.style.display = 'block';
            pol.style.background = 'rgba(34,197,94,.12)'; pol.style.color = 'var(--accent-green)';
            pol.innerHTML = '<i class="bi bi-upc-scan me-1"></i> Sem venda de origem: a peça entra pelo preço de venda atual e as regras da loja valem como em qualquer troca.';
        } else if (!s.pode_trocar) {
            pol.style.display = 'block';
            pol.style.background = 'rgba(239,68,68,.15)'; pol.style.color = 'var(--accent-red)';
            pol.innerHTML = '<i class="bi bi-x-circle me-1"></i> Esta venda não tem itens disponíveis para troca.';
        } else if (s.politica.fora_prazo) {
            pol.style.display = 'block';
            pol.style.background = 'rgba(255,193,7,.12)'; pol.style.color = 'var(--accent-yellow)';
            pol.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i> Venda de <strong>${s.politica.dias_desde_venda} dias</strong> — fora do prazo de troca da loja (${s.politica.prazo_dias} dias).` + (s.politica.exige_gerente_fora_prazo ? ' Precisa da autorização de um gerente.' : (s.politica.usuario_e_gerente ? ' Você é gerente: pode autorizar.' : ''));
        } else {
            pol.style.display = 'block';
            pol.style.background = 'rgba(34,197,94,.12)'; pol.style.color = 'var(--accent-green)';
            pol.innerHTML = `<i class="bi bi-check-circle me-1"></i> Dentro do prazo de troca (${s.politica.dias_desde_venda} de ${s.politica.prazo_dias > 0 ? s.politica.prazo_dias : '∞'} dias).`;
        }

        // Sobra (só na devolução)
        document.getElementById('trocaSobraWrap').style.display = 'none';
        document.getElementById('trocaSobraDinheiroOpt').style.display = s.politica.permite_dinheiro ? 'inline-block' : 'none';
        document.querySelector('input[name="trocaSobra"][value="vale"]').checked = true;
        document.querySelectorAll('input[name="trocaSobra"]').forEach(r => r.onchange = () => this.atualizarGerenteTroca());

        // Modo inicial: troca
        this._trocaTipo = 'troca';
        document.getElementById('btnTrocaTrocar').style.display = s.pode_trocar ? 'inline-flex' : 'none';
        document.getElementById('btnTrocaDevolver').style.display = s.pode_trocar ? 'inline-flex' : 'none';
        document.getElementById('btnTrocaConfirmarDevolucao').style.display = 'none';
        document.getElementById('trocaGerenteEmail').value = '';
        document.getElementById('trocaGerenteSenha').value = '';

        this.recalcularTroca();
        this.atualizarGerenteTroca();
    },

    trocaModo(tipo) {
        this._trocaTipo = tipo;
        const dev = tipo === 'devolucao';
        document.getElementById('trocaSobraWrap').style.display = dev ? 'block' : 'none';
        document.getElementById('btnTrocaTrocar').style.display = dev ? 'none' : 'inline-flex';
        document.getElementById('btnTrocaDevolver').style.display = dev ? 'none' : 'inline-flex';
        document.getElementById('btnTrocaConfirmarDevolucao').style.display = dev ? 'inline-flex' : 'none';
        document.getElementById('trocaTitulo').textContent = dev ? 'Devolução (sem levar nada agora)' : 'Troca / Devolução';
        this.atualizarGerenteTroca();
    },

    atualizarGerenteTroca() {
        const s = this._trocaSituacao; if (!s) return;
        const motivos = [];
        if (s.politica.exige_gerente_fora_prazo) motivos.push('fora do prazo');
        const sobra = document.querySelector('input[name="trocaSobra"]:checked')?.value;
        if (this._trocaTipo === 'devolucao' && sobra === 'dinheiro' && s.politica.exige_gerente_dinheiro) motivos.push('devolução em dinheiro');
        const wrap = document.getElementById('trocaGerenteWrap');
        wrap.style.display = motivos.length ? 'block' : 'none';
        document.getElementById('trocaGerenteMotivo').textContent = motivos.length ? motivos.join(' + ') : '';
    },

    /* Peça que NÃO está na venda encontrada (09/09/2026): bipada no F6, entra na
       mesma lista pelo preço de venda atual, marcada "sem cupom desta venda".
       Regras de prazo/gerente são as da troca normal (decisão do Dennis). */
    async trocaBiparItem() {
        const inp = document.getElementById('trocaBipar');
        const code = (inp.value || '').trim();
        clearTimeout(this._trocaBuscaTimer);
        if (!code || !this._trocaSituacao) return;
        const lista = await this.trocaBuscarProdutos(code);
        if (lista === null) return;
        // Código de barras / código interno exato entra direto (o leitor);
        // um produto só também entra; mais de um abre a lista para escolher
        const exato = lista.filter(p => p.codigo_barras === code || p.codigo_interno === code);
        const p = exato.length === 1 ? exato[0] : (exato.length === 0 && lista.length === 1 ? lista[0] : null);
        if (p) {
            this.trocaAdicionarSemCupom(p);
            inp.value = '';
            this.trocaFecharLista();
            inp.focus();
            return;
        }
        this.trocaMostrarLista(exato.length > 1 ? exato : lista);
    },

    // Busca pelo nome enquanto digita (10/11/2026) — mesma busca do PDV
    // (código exato, ou palavras da descrição em qualquer ordem)
    async trocaBuscarPorNome(termo) {
        const lista = await this.trocaBuscarProdutos(termo);
        if (lista === null) return;
        // Resposta velha (o texto mudou ou a peça já entrou): descarta
        if ((document.getElementById('trocaBipar').value || '').trim() !== termo) return;
        this.trocaMostrarLista(lista);
    },

    async trocaBuscarProdutos(termo) {
        const seq = this._trocaBuscaSeq = (this._trocaBuscaSeq || 0) + 1;
        try {
            const resp = await fetch(`/app/pdv/produto/${encodeURIComponent(termo)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const lista = await resp.json();
            if (seq !== this._trocaBuscaSeq) return null;
            if (!resp.ok || !Array.isArray(lista)) { this.showAlert('Não foi possível buscar o produto', 'error'); return null; }
            return lista;
        } catch (err) {
            if (seq === this._trocaBuscaSeq) this.showAlert('Não foi possível buscar o produto', 'error');
            return null;
        }
    },

    trocaMostrarLista(lista) {
        this._trocaLista = lista;
        this._trocaListaSel = lista.length > 0 ? 0 : -1;
        this.trocaDesenharLista();
    },

    trocaDesenharLista() {
        const box = document.getElementById('trocaBiparLista');
        const lista = this._trocaLista || [];
        const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        if (lista.length === 0) {
            box.innerHTML = '<div style="padding:10px 14px; color:var(--text-muted);">Nenhum produto encontrado</div>';
        } else {
            box.innerHTML = lista.map((p, i) => `
                <div class="search-result-item" data-i="${i}" style="${i === this._trocaListaSel ? 'background:var(--bg-tertiary);' : ''}" onmousedown="event.preventDefault(); PDV.trocaEscolherDaLista(${i})">
                    <div>
                        <div class="prod-name">${esc(p.descricao)}</div>
                        <div class="prod-code">${esc(p.codigo_interno || '')} ${p.codigo_barras ? '| ' + esc(p.codigo_barras) : ''}</div>
                    </div>
                    <div class="prod-price">${this.formatMoney(parseFloat(p.preco_venda) || 0)}</div>
                </div>`).join('');
            const sel = box.querySelector(`[data-i="${this._trocaListaSel}"]`);
            if (sel) sel.scrollIntoView({ block: 'nearest' });
        }
        box.style.display = 'block';
    },

    trocaEscolherDaLista(i) {
        const p = (this._trocaLista || [])[i];
        if (!p) return;
        this.trocaAdicionarSemCupom(p);
        const inp = document.getElementById('trocaBipar');
        inp.value = '';
        this.trocaFecharLista();
        inp.focus();
    },

    trocaFecharLista() {
        clearTimeout(this._trocaBuscaTimer);
        this._trocaBuscaSeq = (this._trocaBuscaSeq || 0) + 1; // resposta em voo não reabre a lista
        this._trocaLista = [];
        this._trocaListaSel = -1;
        const box = document.getElementById('trocaBiparLista');
        if (box) { box.style.display = 'none'; box.innerHTML = ''; }
    },

    trocaAdicionarSemCupom(p) {
        const tbody = document.getElementById('trocaItens');
        const existente = tbody.querySelector(`tr[data-produto="${p.id}"]`);
        if (existente) {
            const q = existente.querySelector('.troca-qtd');
            q.value = (parseFloat(q.value) || 0) + 1;
            this.recalcularTroca();
            return;
        }
        const preco = round(parseFloat(p.preco_venda) || 0, 2);
        const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const tr = document.createElement('tr');
        tr.dataset.produto = p.id;
        tr.dataset.unit = preco;
        tr.dataset.max = 9999;
        tr.innerHTML = `
            <td>${esc(p.descricao)} <span style="display:inline-block; padding:1px 7px; border-radius:10px; font-size:.7rem; font-weight:700; background:rgba(255,193,7,.18); color:var(--accent-yellow);" title="Peça bipada sem estar nesta venda — entra pelo preço de venda de hoje">sem cupom desta venda</span></td>
            <td class="text-end" style="color:var(--text-muted);">—</td>
            <td class="text-end"><input type="number" class="form-control form-control-sm text-end troca-qtd" min="0" max="9999" step="1" value="1" oninput="PDV.recalcularTroca()" style="width:90px; display:inline-block;"></td>
            <td class="text-end">${this.formatMoney(preco)}</td>
            <td class="text-center"><input type="checkbox" class="form-check-input troca-estoque" checked title="Desmarque se a peça está avariada e não volta à prateleira"></td>`;
        tbody.appendChild(tr);
        this.recalcularTroca();
    },

    recalcularTroca() {
        let total = 0;
        document.querySelectorAll('#trocaItens tr').forEach(tr => {
            const inp = tr.querySelector('.troca-qtd'); if (!inp) return;
            const max = parseFloat(tr.dataset.max) || 0;
            let q = parseFloat(inp.value) || 0;
            if (q > max) { q = max; inp.value = max; }
            if (q < 0) { q = 0; inp.value = 0; }
            total += q * (parseFloat(tr.dataset.unit) || 0);
        });
        total = round(total, 2);
        document.getElementById('trocaTotal').textContent = this.formatMoney(total);
        const s = this._trocaSituacao;
        const aviso = document.getElementById('trocaParcelasAviso');
        if (s && s.parcelas_abertas > 0) {
            aviso.style.display = 'block';
            aviso.innerHTML = `<i class="bi bi-info-circle"></i> Esta venda tem ${this.formatMoney(s.parcelas_abertas)} em parcelas abertas (crediário/boleto): o valor devolvido abate essas parcelas antes de virar crédito.`;
        } else {
            aviso.style.display = 'none';
        }
        return total;
    },

    async registrarTroca(tipo) {
        const s = this._trocaSituacao; if (!s) return;
        const itens = [];
        document.querySelectorAll('#trocaItens tr').forEach(tr => {
            const inp = tr.querySelector('.troca-qtd'); if (!inp) return;
            const q = parseFloat(inp.value) || 0;
            if (q <= 0) return;
            const semCupom = tr.dataset.produto ? parseInt(tr.dataset.produto, 10) : null;
            itens.push({
                venda_item_id: semCupom ? null : parseInt(tr.dataset.item, 10),
                produto_id: semCupom,
                quantidade: q,
                retorna_estoque: tr.querySelector('.troca-estoque')?.checked ? 1 : 0,
                estoque_id: document.getElementById('trocaEstoqueWrap').style.display !== 'none' ? (parseInt(document.getElementById('trocaEstoque').value, 10) || null) : null,
            });
        });
        if (!itens.length) { this.showAlert('Marque a quantidade de pelo menos um item para devolver', 'warning'); return; }
        if (document.getElementById('trocaEstoqueWrap').style.display !== 'none'
            && itens.some(i => i.retorna_estoque) && !document.getElementById('trocaEstoque').value) {
            this.showAlert('Escolha em qual estoque a peça devolvida entra', 'warning');
            document.getElementById('trocaEstoque').focus();
            return;
        }

        const payload = {
            venda_id: s.venda ? s.venda.id : null,
            tipo,
            itens,
            motivo: document.getElementById('trocaMotivo').value,
            motivo_texto: document.getElementById('trocaMotivoTexto').value.trim() || null,
            sobra_destino: tipo === 'devolucao' ? (document.querySelector('input[name="trocaSobra"]:checked')?.value || 'vale') : 'vale',
            gerente_email: document.getElementById('trocaGerenteEmail').value.trim() || null,
            gerente_senha: document.getElementById('trocaGerenteSenha').value || null,
        };

        document.getElementById('loadingOverlay').classList.add('show');
        try {
            const resp = await fetch('{{ route("app.pdv.troca.registrar") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await resp.json();
            document.getElementById('loadingOverlay').classList.remove('show');
            if (!resp.ok || data.error) {
                const msg = data.error || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Erro ao registrar a troca');
                this.showAlert(msg, 'error');
                return;
            }

            this.lastTrocaHtml = data.comprovante || '';
            document.getElementById('trocaGerenteSenha').value = '';

            if (tipo === 'troca') {
                if (data.vale && data.vale.saldo > 0) {
                    this.creditoTroca = { codigo: data.vale.codigo, saldo: data.vale.saldo, devolucaoId: data.devolucao.id, validade: data.vale.validade, modalidade: data.vale.modalidade || null };
                    bootstrap.Modal.getInstance(document.getElementById('modalTroca'))?.hide();
                    this.repriceItens(); // o crédito decide a tabela (01/11/2026)
                    this.showAlert(`${data.devolucao.venda_numero ? 'Troca da venda #' + data.devolucao.venda_numero : 'Troca de peça sem venda'}: crédito de ${this.formatMoney(data.vale.saldo)}. Bipe o que o cliente leva.`, 'success');
                    document.getElementById('searchInput').focus();
                } else {
                    // Tudo abatido em parcelas abertas: não há crédito para a venda nova
                    document.getElementById('trocaPasso2').style.display = 'none';
                    document.getElementById('trocaPasso3').style.display = 'block';
                    document.getElementById('trocaResultado').innerHTML = `Devolvido ${this.formatMoney(data.devolucao.valor_estornado)}, abatido das parcelas em aberto da venda. Não sobrou crédito — a venda nova é paga normalmente.`;
                }
            } else {
                document.getElementById('trocaPasso2').style.display = 'none';
                document.getElementById('trocaPasso3').style.display = 'block';
                let r = `Devolvido <strong>${this.formatMoney(data.devolucao.valor_estornado)}</strong>${data.devolucao.venda_numero ? ' da venda #' + data.devolucao.venda_numero : ' (peça sem venda no sistema)'}.`;
                if (data.devolucao.valor_abatido_parcelas > 0) r += `<br>${this.formatMoney(data.devolucao.valor_abatido_parcelas)} abatidos das parcelas em aberto.`;
                if (data.vale) r += `<br><div style="margin-top:8px; font-size:1.2rem;">Vale <strong>${data.vale.codigo}</strong> — ${this.formatMoney(data.vale.saldo)}${data.vale.validade ? ' · válido até ' + data.vale.validade : ''}</div>`;
                else if (data.devolucao.forma_sobra === 'dinheiro') r += `<br><div style="margin-top:8px; font-size:1.2rem;"><strong>${this.formatMoney(data.devolucao.valor_sobra)} devolvidos em dinheiro</strong> — saída registrada no caixa.</div>`;
                document.getElementById('trocaResultado').innerHTML = r;
                this.imprimirComprovanteTroca();
            }
        } catch (err) {
            document.getElementById('loadingOverlay').classList.remove('show');
            this.showAlert('Erro de conexão: ' + err.message, 'error');
        }
    },

    imprimirComprovanteTroca() {
        if (!this.lastTrocaHtml) return;
        const frame = document.getElementById('printFrame');
        frame.srcdoc = this.lastTrocaHtml;
        frame.onload = () => frame.contentWindow.print();
    },

    decidirSobraTroca(dinheiro) {
        this.valeSobraDinheiro = !!dinheiro;
        bootstrap.Modal.getInstance(document.getElementById('modalSobraTroca'))?.hide();
        this.finalizarVenda(this._docAposSobra || null);
    },

    // ===== DINHEIRO A MENOS (07/10/2026) =====
    // Fecha um modal e só então roda `fn` — abrir o próximo em cima de um que
    // ainda está sumindo deixa o body sem `modal-open` e a tela sem rolagem.
    _aposFechar(modalId, fn) {
        const el = document.getElementById(modalId);
        const inst = el ? bootstrap.Modal.getInstance(el) : null;
        if (inst && el.classList.contains('show')) {
            el.addEventListener('hidden.bs.modal', fn, { once: true });
            inst.hide();
        } else {
            inst?.hide();
            fn();
        }
    },

    mostrarDinheiroMenor(recebido, devido) {
        recebido = round(recebido, 2); devido = round(devido, 2);
        this._dinheiroMenor = { recebido, devido, chave: this.pagamentoChave, nome: this.pagamentoNome };
        document.getElementById('dinheiroMenorRecebido').textContent = this.formatMoney(recebido);
        document.getElementById('dinheiroMenorDevido').textContent = this.formatMoney(devido);
        document.getElementById('dinheiroMenorFalta').textContent = this.formatMoney(round(devido - recebido, 2));
        this._aposFechar('modalPagamento', () => new bootstrap.Modal(document.getElementById('modalDinheiroMenor')).show());
    },

    // "Corrigir valor": volta ao modal de dinheiro com o número digitado, para ajustar
    corrigirDinheiroMenor() {
        const d = this._dinheiroMenor; this._dinheiroMenor = null;
        this._aposFechar('modalDinheiroMenor', () => {
            this.openPagamento('dinheiro', d?.chave, d?.nome);
            const input = document.getElementById('valorRecebido');
            if (d && input) {
                input.value = d.recebido.toFixed(2);
                input.oninput?.();
                setTimeout(() => { input.focus(); input.select(); }, 320);
            }
        });
    },

    // "Completar com outra forma": o dinheiro entra como primeira parte do split
    // e o caixa escolhe a forma do resto (F-teclas / botões), como num split normal
    completarDinheiroMenor() {
        const d = this._dinheiroMenor; this._dinheiroMenor = null;
        this._aposFechar('modalDinheiroMenor', () => {
            if (!d) return;
            this.pagamentos.push({ forma: 'dinheiro', valor: d.recebido, parcelas: 1, chave: d.chave || 'dinheiro', nome: d.nome || null });
            this.renderSplitPayments();
            document.getElementById('trocoDisplay').style.display = 'none';
            this.showAlert(`Dinheiro ${this.formatMoney(d.recebido)} lançado. Faltam ${this.formatMoney(round(d.devido - d.recebido, 2))} — escolha a outra forma.`, 'warning');
        });
    },

    // ===== VALE (crédito de troca como pagamento) =====
    openVale() {
        if (this.itens.length === 0) {
            this.showAlert('Adicione itens antes de selecionar pagamento', 'warning');
            return;
        }
        this.valeAtual = null;
        const input = document.getElementById('valeCodigo');
        input.value = '';
        document.getElementById('valeInfo').style.display = 'none';
        input.onkeydown = (e) => { if (e.key === 'Enter') { e.preventDefault(); this.confirmarVale(); } };
        new bootstrap.Modal(document.getElementById('modalVale')).show();
        setTimeout(() => input.focus(), 300);
    },

    async confirmarVale() {
        const codigo = document.getElementById('valeCodigo').value.trim();
        if (!codigo) { this.showAlert('Digite ou bipe o código do vale', 'warning'); return; }
        const info = document.getElementById('valeInfo');
        try {
            const resp = await fetch('/app/pdv/vale/' + encodeURIComponent(codigo), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            const data = await resp.json();
            if (!resp.ok) {
                info.style.display = 'block';
                info.style.color = 'var(--accent-red)';
                info.textContent = data.error || 'Vale inválido';
                return;
            }
            this.valeAtual = data;
            bootstrap.Modal.getInstance(document.getElementById('modalVale'))?.hide();
            this.showAlert(`Vale ${data.codigo}: saldo ${this.formatMoney(data.saldo)}${data.cliente ? ' · ' + data.cliente : ''}`, 'success');
            this.openPagamento('vale');
        } catch (err) {
            this.showAlert('Erro de conexão: ' + err.message, 'error');
        }
    },

    // ===== SANGRIA =====
    openSangria() {
        document.getElementById('sangriaValor').value = '';
        document.getElementById('sangriaDescricao').value = '';
        const modal = new bootstrap.Modal(document.getElementById('modalSangria'));
        modal.show();
        setTimeout(() => document.getElementById('sangriaValor').focus(), 300);
    },

    async enviarSangria() {
        const valor = parseFloat(document.getElementById('sangriaValor').value) || 0;
        const descricao = document.getElementById('sangriaDescricao').value.trim();

        if (valor <= 0) { this.showAlert('Informe o valor da sangria', 'warning'); return; }
        if (!descricao) { this.showAlert('Informe a descricao', 'warning'); return; }

        try {
            const resp = await fetch('{{ route("app.caixa.sangria") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ valor, descricao }),
            });
            const data = await resp.json();
            bootstrap.Modal.getInstance(document.getElementById('modalSangria'))?.hide();
            if (data.success) {
                this.showAlert('Sangria registrada com sucesso!', 'success');
            } else {
                this.showAlert(data.error || 'Erro ao registrar sangria', 'error');
            }
        } catch (err) {
            this.showAlert('Erro de conexao', 'error');
        }
    },

    // ===== SUPRIMENTO =====
    openSuprimento() {
        document.getElementById('suprimentoValor').value = '';
        document.getElementById('suprimentoDescricao').value = '';
        const modal = new bootstrap.Modal(document.getElementById('modalSuprimento'));
        modal.show();
        setTimeout(() => document.getElementById('suprimentoValor').focus(), 300);
    },

    async enviarSuprimento() {
        const valor = parseFloat(document.getElementById('suprimentoValor').value) || 0;
        const descricao = document.getElementById('suprimentoDescricao').value.trim();

        if (valor <= 0) { this.showAlert('Informe o valor do suprimento', 'warning'); return; }
        if (!descricao) { this.showAlert('Informe a descricao', 'warning'); return; }

        try {
            const resp = await fetch('{{ route("app.caixa.suprimento") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ valor, descricao }),
            });
            const data = await resp.json();
            bootstrap.Modal.getInstance(document.getElementById('modalSuprimento'))?.hide();
            if (data.success) {
                this.showAlert('Suprimento registrado com sucesso!', 'success');
            } else {
                this.showAlert(data.error || 'Erro ao registrar suprimento', 'error');
            }
        } catch (err) {
            this.showAlert('Erro de conexao', 'error');
        }
    },

    // ===== ALERTS =====
    showAlert(msg, type = 'success') {
        const icons = { success: 'bi-check-circle', error: 'bi-x-circle', warning: 'bi-exclamation-triangle' };
        const div = document.createElement('div');
        div.className = `pdv-alert ${type}`;
        div.innerHTML = `<i class="bi ${icons[type] || icons.success}"></i> ${msg}`;
        document.body.appendChild(div);
        setTimeout(() => {
            div.style.opacity = '0';
            div.style.transition = 'opacity 0.3s';
            setTimeout(() => div.remove(), 300);
        }, 3000);
    },
};

// Utility
function round(val, decimals = 2) {
    return Math.round(val * Math.pow(10, decimals)) / Math.pow(10, decimals);
}

// Cliente clear button
document.getElementById('clienteClear')?.addEventListener('click', () => {
    PDV.clienteId = null;
    PDV.clienteNome = null;
    PDV.clienteTipoPreco = 'varejo';
    PDV.repriceItens();
    document.getElementById('noCliente').style.display = 'inline';
    document.getElementById('clienteName').style.display = 'none';
    document.getElementById('clienteDoc').style.display = 'none';
    document.getElementById('clienteClear').style.display = 'none';
});

// ===== SESSÃO: avisar quando cair, e não deixar cair com o PDV aberto =====
// (09/09/2026 — armadilha 74)
const Sessao = {
    // Renova a sessão a cada 10 min. SESSION_LIFETIME é 120, e qualquer request
    // autenticado zera a contagem: 6 pings por hora resolvem o dia inteiro.
    INTERVALO_MS: 10 * 60 * 1000,
    caiu: false,

    iniciar() {
        setInterval(() => this.ping(), this.INTERVALO_MS);
        // Voltar para a aba depois de um tempo fora: renova na hora, sem
        // esperar o próximo ciclo — é quando a sessão está mais perto de vencer.
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') this.ping();
        });
    },

    async ping() {
        // Só enquanto a tela está à vista: máquina de balcão com o navegador
        // minimizado a noite inteira não deve ficar logada para sempre.
        if (document.visibilityState !== 'visible' || this.caiu) return;
        try {
            await fetch('{{ route("app.pdv.ping") }}', {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                cache: 'no-store',
            });
        } catch (e) { /* sem rede: o próximo ciclo tenta de novo */ }
    },

    expirou() {
        if (this.caiu) return;   // um 401 basta; não empilhar aviso
        this.caiu = true;
        const ov = document.getElementById('sessaoExpiradaOverlay');
        if (ov) ov.style.display = 'flex';
    },
};

// Uma trava só, no lugar por onde TUDO passa: busca, código de barras, estoque,
// F6, vale, sangria, suprimento e o POST da venda. Sem isto, cada chamada
// engolia o 401 no próprio catch e a tela ficava muda.
(function () {
    const fetchOriginal = window.fetch;
    window.fetch = async function (...args) {
        const resp = await fetchOriginal.apply(this, args);
        // 419 = token CSRF morto junto com a sessão; para o operador é o mesmo caso.
        if (resp.status === 401 || resp.status === 419) Sessao.expirou();
        return resp;
    };
})();

// Init
document.addEventListener('DOMContentLoaded', () => {
    PDV.init();
    Sessao.iniciar();
});
</script>

{{-- O aviso de "número trocado" morreu com o campo de número (11/09/2026): não
     existe mais número pedido pela tela para ser ocupado no meio do caminho. --}}
<x-erp.ajuda-chat :flutuante="false" />
</body>
</html>
