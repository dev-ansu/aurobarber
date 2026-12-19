<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contas Recebidas — {{ $barbershop->name }}</title>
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
        .doc-title { font-size: 14px; font-weight: 600; color: #047857; margin: 3px 0 0; }
        .meta { text-align: right; font-size: 11px; color: #4b5563; }
        .meta strong { color: #111827; }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 16px;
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
        .methods-strip {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
            margin-bottom: 16px;
        }
        .method-box {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 8px;
            text-align: center;
        }
        .method-box span { display: block; font-size: 10px; color: #6b7280; }
        .method-box strong { display: block; font-size: 12px; margin-top: 2px; }
        h3 { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #374151; margin: 14px 0 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th {
            background: #f3f4f6;
            color: #374151;
            text-align: left;
            padding: 7px 8px;
            border-bottom: 1px solid #d1d5db;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
        }
        td {
            padding: 6px 8px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }
        tr { break-inside: avoid; }
        .right { text-align: right; }
        .nowrap { white-space: nowrap; }
        tfoot td {
            background: #f3f4f6;
            font-weight: 700;
            font-size: 12px;
            border-top: 2px solid #111827;
            padding: 8px;
        }
        .footer {
            margin-top: 18px;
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
        $money = fn ($v): string => 'R$ ' . number_format((float) $v, 2, ',', '.');
        $startFmt = \Carbon\Carbon::parse($report['start_date'])->format('d/m/Y');
        $endFmt = \Carbon\Carbon::parse($report['end_date'])->format('d/m/Y');
    @endphp

    <div class="toolbar no-print">
        <div class="toolbar-title">Documento de Impressão — Contas Recebidas ({{ $startFmt }} a {{ $endFmt }})</div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir / Salvar PDF</button>
            <button type="button" class="btn btn-secondary" onclick="window.close()">Fechar</button>
        </div>
    </div>

    <main class="sheet">
        <header class="header">
            <div>
                <h1 class="shop-name">{{ $barbershop->name }}</h1>
                <p class="doc-title">Relatório de Contas Recebidas &amp; Receitas</p>
            </div>
            <div class="meta">
                <div><strong>Período:</strong> {{ $startFmt }} a {{ $endFmt }}</div>
                <div><strong>Emitido em:</strong> {{ $generatedAt }}</div>
                <div><strong>Registros:</strong> {{ $report['entries_count'] }}</div>
            </div>
        </header>

        <section class="kpi-grid">
            <div class="kpi">
                <div class="kpi-label">Total Recebido</div>
                <div class="kpi-value text-green">{{ $money($report['total_received']) }}</div>
                <div class="kpi-sub">Ticket médio {{ $money($report['average_ticket']) }}</div>
            </div>
            <div class="kpi">
                <div class="kpi-label">Comissões da Equipe</div>
                <div class="kpi-value text-amber">− {{ $money($report['commissions_total']) }}</div>
                <div class="kpi-sub">Geradas no período</div>
            </div>
            <div class="kpi">
                <div class="kpi-label">Contas Pagas</div>
                <div class="kpi-value text-red">− {{ $money($report['paid_payables_total']) }}</div>
                <div class="kpi-sub">{{ $report['paid_payables_count'] }} conta(s) quitada(s)</div>
            </div>
            <div class="kpi">
                <div class="kpi-label">Saldo Líquido Estimado</div>
                <div class="kpi-value {{ $report['net_result'] >= 0 ? 'text-green' : 'text-red' }}">{{ $money($report['net_result']) }}</div>
                <div class="kpi-sub">Recebido − Comissões − Pagas</div>
            </div>
        </section>

        <h3>Distribuição por Forma de Pagamento</h3>
        <section class="methods-strip">
            @foreach ([
                'pix' => 'PIX',
                'dinheiro' => 'Dinheiro',
                'debito' => 'Débito',
                'credito' => 'Crédito',
                'outros' => 'Outros',
            ] as $key => $label)
                <div class="method-box">
                    <span>{{ $label }}</span>
                    <strong>{{ $money($report['by_method'][$key] ?? 0) }}</strong>
                </div>
            @endforeach
        </section>

        <h3>Extrato Detalhado de Recebimentos</h3>
        <table>
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Origem</th>
                    <th>Cliente / Fonte</th>
                    <th>Descrição</th>
                    <th>Profissional</th>
                    <th>Pagamento</th>
                    <th class="right">Valor</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['entries'] as $entry)
                    <tr>
                        <td class="nowrap">{{ $entry['date_formatted'] }}</td>
                        <td class="nowrap">{{ $entry['origin_label'] }}</td>
                        <td>{{ $entry['client_or_source'] }}</td>
                        <td>{{ $entry['description'] }}</td>
                        <td class="nowrap">{{ $entry['professional_name'] }}</td>
                        <td class="nowrap">{{ $entry['payment_method_label'] }}</td>
                        <td class="right nowrap text-green"><strong>{{ $money($entry['amount']) }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center; color:#6b7280; padding:18px;">
                            Nenhum recebimento encontrado para os filtros selecionados neste período.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if ($report['entries_count'] > 0)
                <tfoot>
                    <tr>
                        <td colspan="6" class="right">Total Recebido no Período</td>
                        <td class="right nowrap text-green">{{ $money($report['total_received']) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <footer class="footer">
            <span>{{ $barbershop->name }}</span>
            <span>Gerado via AuroBarber em {{ $generatedAt }}</span>
        </footer>
    </main>
</body>
</html>
