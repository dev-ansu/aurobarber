<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DRE Mensal — {{ $dre['period_label'] }} — {{ $barbershop->name }}</title>
    <style>
        @page { size: A4; margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #111827;
            background: #f3f4f6;
            font-size: 12px;
            line-height: 1.45;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 20px;
            background: #111827;
            color: #f9fafb;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .2);
        }
        .toolbar-title { font-size: 13px; font-weight: 600; }
        .toolbar-actions { display: flex; gap: 8px; }
        .btn {
            border: 0;
            border-radius: 6px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-primary { background: #10b981; color: #052e16; }
        .btn-secondary { background: #374151; color: #f9fafb; }
        .sheet {
            max-width: 210mm;
            margin: 20px auto;
            background: #ffffff;
            padding: 14mm;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, .08);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #111827;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .shop-name { font-size: 18px; font-weight: 700; margin: 0; }
        .doc-title { font-size: 14px; font-weight: 600; color: #1d4ed8; margin: 3px 0 0; }
        .meta { text-align: right; font-size: 11px; color: #4b5563; }
        .meta strong { color: #111827; }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }
        .kpi {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 10px;
            background: #f9fafb;
            break-inside: avoid;
        }
        .kpi-label { font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; }
        .kpi-value { font-size: 15px; font-weight: 700; margin-top: 4px; }
        .kpi-sub { font-size: 10px; color: #6b7280; margin-top: 2px; }
        .text-green { color: #047857; }
        .text-red { color: #b91c1c; }
        .text-amber { color: #b45309; }
        .text-blue { color: #1d4ed8; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th {
            background: #f3f4f6;
            color: #374151;
            text-align: left;
            padding: 8px 10px;
            border-bottom: 1px solid #d1d5db;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
        }
        td {
            padding: 7px 10px;
            border-bottom: 1px solid #e5e7eb;
        }
        tr { break-inside: avoid; }
        .right { text-align: right; }
        .nowrap { white-space: nowrap; }
        .row-section { background: #f9fafb; font-weight: 700; }
        .row-sub td:first-child { padding-left: 26px; color: #4b5563; font-size: 11px; }
        .row-sub td { font-size: 11px; color: #4b5563; }
        .row-total {
            background: #eff6ff;
            font-weight: 700;
            font-size: 13px;
            border-top: 2px solid #111827;
            border-bottom: 2px solid #111827;
        }
        .footer {
            margin-top: 20px;
            padding-top: 8px;
            border-top: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #6b7280;
        }
        @media print {
            body { background: #ffffff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .sheet { margin: 0; padding: 0; max-width: none; box-shadow: none; border-radius: 0; }
        }
    </style>
</head>
<body>
    @php
        $prev = $dre['previous'];
        $gross = (float) $dre['gross_revenue'];
        $money = fn ($v): string => 'R$ ' . number_format((float) $v, 2, ',', '.');
        $pct = fn ($v): string => number_format((float) $v, 1, ',', '.') . '%';
        $share = fn ($v): string => $gross > 0 ? $pct(((float) $v / $gross) * 100) : '0,0%';
        $startFmt = \Carbon\Carbon::parse($dre['start_date'])->format('d/m/Y');
        $endFmt = \Carbon\Carbon::parse($dre['end_date'])->format('d/m/Y');
    @endphp

    <div class="toolbar no-print">
        <div class="toolbar-title">Documento de Impressão — DRE Mensal ({{ $dre['period_label'] }})</div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir / Salvar PDF</button>
            <button type="button" class="btn btn-secondary" onclick="window.close()">Fechar</button>
        </div>
    </div>

    <main class="sheet">
        <header class="header">
            <div>
                <h1 class="shop-name">{{ $barbershop->name }}</h1>
                <p class="doc-title">DRE Mensal Simplificado — {{ $dre['period_label'] }}</p>
            </div>
            <div class="meta">
                <div><strong>Competência:</strong> {{ $startFmt }} a {{ $endFmt }}</div>
                <div><strong>Emitido em:</strong> {{ $generatedAt }}</div>
            </div>
        </header>

        <section class="kpi-grid">
            <div class="kpi">
                <div class="kpi-label">Receita Bruta</div>
                <div class="kpi-value text-green">{{ $money($dre['gross_revenue']) }}</div>
                <div class="kpi-sub">100,0% da receita</div>
            </div>
            <div class="kpi">
                <div class="kpi-label">Margem de Contribuição</div>
                <div class="kpi-value">{{ $money($dre['contribution_margin']) }}</div>
                <div class="kpi-sub">{{ $pct($dre['contribution_margin_pct']) }} da receita</div>
            </div>
            <div class="kpi">
                <div class="kpi-label">Despesas Operacionais</div>
                <div class="kpi-value text-red">− {{ $money($dre['operating_expenses_total']) }}</div>
                <div class="kpi-sub">{{ $dre['paid_payables_count'] }} conta(s) paga(s)</div>
            </div>
            <div class="kpi">
                <div class="kpi-label">Lucro Líquido Real</div>
                <div class="kpi-value {{ $dre['net_profit'] >= 0 ? 'text-blue' : 'text-red' }}">{{ $money($dre['net_profit']) }}</div>
                <div class="kpi-sub">Margem líquida {{ $pct($dre['net_margin_pct']) }}</div>
            </div>
        </section>

        <table>
            <thead>
                <tr>
                    <th>Demonstrativo de Resultado</th>
                    <th class="right">{{ $dre['period_label'] }}</th>
                    <th class="right">% Receita</th>
                    @if ($prev)
                        <th class="right">{{ $prev['label'] }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                <tr class="row-section">
                    <td>(+) Receita Bruta Total</td>
                    <td class="right nowrap text-green">{{ $money($dre['gross_revenue']) }}</td>
                    <td class="right nowrap">100,0%</td>
                    @if ($prev)
                        <td class="right nowrap">{{ $money($prev['gross_revenue']) }}</td>
                    @endif
                </tr>
                <tr class="row-sub">
                    <td>Atendimentos (Serviços + Produtos consumidos)</td>
                    <td class="right nowrap">{{ $money($dre['revenue_by_origin']['appointment'] ?? 0) }}</td>
                    <td class="right nowrap">{{ $share($dre['revenue_by_origin']['appointment'] ?? 0) }}</td>
                    @if ($prev)<td class="right">—</td>@endif
                </tr>
                <tr class="row-sub">
                    <td>Produtos (Vendas de Balcão)</td>
                    <td class="right nowrap">{{ $money($dre['revenue_by_origin']['product'] ?? 0) }}</td>
                    <td class="right nowrap">{{ $share($dre['revenue_by_origin']['product'] ?? 0) }}</td>
                    @if ($prev)<td class="right">—</td>@endif
                </tr>
                <tr class="row-sub">
                    <td>Clube de Assinatura</td>
                    <td class="right nowrap">{{ $money($dre['revenue_by_origin']['club'] ?? 0) }}</td>
                    <td class="right nowrap">{{ $share($dre['revenue_by_origin']['club'] ?? 0) }}</td>
                    @if ($prev)<td class="right">—</td>@endif
                </tr>
                <tr class="row-sub">
                    <td>Entradas Avulsas</td>
                    <td class="right nowrap">{{ $money($dre['revenue_by_origin']['manual'] ?? 0) }}</td>
                    <td class="right nowrap">{{ $share($dre['revenue_by_origin']['manual'] ?? 0) }}</td>
                    @if ($prev)<td class="right">—</td>@endif
                </tr>

                <tr>
                    <td><strong>(−) Comissões da Equipe</strong></td>
                    <td class="right nowrap text-amber">− {{ $money($dre['commissions_total']) }}</td>
                    <td class="right nowrap">{{ $share($dre['commissions_total']) }}</td>
                    @if ($prev)
                        <td class="right nowrap">− {{ $money($prev['commissions_total']) }}</td>
                    @endif
                </tr>
                <tr>
                    <td><strong>(−) Custo de Produtos Vendidos (CMV)</strong></td>
                    <td class="right nowrap text-amber">− {{ $money($dre['cmv_total']) }}</td>
                    <td class="right nowrap">{{ $share($dre['cmv_total']) }}</td>
                    @if ($prev)
                        <td class="right nowrap">− {{ $money($prev['cmv_total']) }}</td>
                    @endif
                </tr>

                <tr class="row-section">
                    <td>(=) Margem de Contribuição</td>
                    <td class="right nowrap">{{ $money($dre['contribution_margin']) }}</td>
                    <td class="right nowrap">{{ $pct($dre['contribution_margin_pct']) }}</td>
                    @if ($prev)
                        <td class="right nowrap">{{ $money($prev['gross_revenue'] - $prev['commissions_total'] - $prev['cmv_total']) }}</td>
                    @endif
                </tr>

                <tr class="row-section">
                    <td>(−) Despesas Operacionais (Contas Pagas)</td>
                    <td class="right nowrap text-red">− {{ $money($dre['operating_expenses_total']) }}</td>
                    <td class="right nowrap">{{ $share($dre['operating_expenses_total']) }}</td>
                    @if ($prev)
                        <td class="right nowrap">− {{ $money($prev['operating_expenses_total']) }}</td>
                    @endif
                </tr>
                @forelse ($dre['expenses_by_category'] as $row)
                    <tr class="row-sub">
                        <td>{{ $row['category'] }} ({{ $row['count'] }})</td>
                        <td class="right nowrap">− {{ $money($row['total']) }}</td>
                        <td class="right nowrap">{{ $pct($row['share_of_revenue_pct']) }}</td>
                        @if ($prev)<td class="right">—</td>@endif
                    </tr>
                @empty
                    <tr class="row-sub">
                        <td colspan="{{ $prev ? 4 : 3 }}">Nenhuma despesa operacional paga registrada nesta competência.</td>
                    </tr>
                @endforelse

                <tr class="row-total">
                    <td>(=) Lucro Líquido Real</td>
                    <td class="right nowrap {{ $dre['net_profit'] >= 0 ? 'text-blue' : 'text-red' }}">{{ $money($dre['net_profit']) }}</td>
                    <td class="right nowrap">{{ $pct($dre['net_margin_pct']) }}</td>
                    @if ($prev)
                        <td class="right nowrap">{{ $money($prev['net_profit']) }}</td>
                    @endif
                </tr>
            </tbody>
        </table>

        <footer class="footer">
            <span>{{ $barbershop->name }}</span>
            <span>Gerado via AuroBarber em {{ $generatedAt }}</span>
        </footer>
    </main>
</body>
</html>
