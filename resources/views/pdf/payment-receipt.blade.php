<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recibo de pago {{ $receiptNumber }}</title>
    <style>
        @page { margin: 22mm 18mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; line-height: 1.5; }
        .header-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #0f766e; padding-bottom: 12px; margin-bottom: 22px; }
        .header-table td { vertical-align: top; padding-bottom: 12px; }
        .group-name { font-size: 18px; font-weight: bold; color: #0f172a; margin: 0 0 2px 0; }
        .federation { font-size: 10px; color: #0f766e; margin: 0 0 6px 0; }
        .group-meta { font-size: 10px; color: #64748b; margin: 0; }
        .receipt-box { text-align: right; }
        .receipt-title { font-size: 16px; font-weight: bold; color: #0f766e; letter-spacing: 0.5px; margin: 0 0 4px 0; }
        .receipt-number { font-size: 11px; color: #475569; margin: 0 0 8px 0; }
        .status-badge { display: inline-block; background: #dcfce7; color: #166534; border: 1px solid #86efac; border-radius: 4px; padding: 3px 10px; font-size: 10px; font-weight: bold; }
        .details-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .details-table th, .details-table td { border: 1px solid #cbd5e1; padding: 9px 12px; text-align: left; }
        .details-table th { background: #f8fafc; color: #475569; width: 32%; font-weight: bold; }
        .amount-card { margin-top: 20px; border: 1px solid #99f6e4; background: #f0fdfa; border-radius: 6px; padding: 14px 18px; }
        .amount-table { width: 100%; border-collapse: collapse; }
        .amount-label { font-size: 12px; font-weight: bold; color: #115e59; }
        .amount-value { font-size: 20px; font-weight: bold; color: #0f172a; text-align: right; }
        .confirmation-text { margin-top: 20px; font-size: 11px; color: #334155; }
        .signature-table { width: 100%; border-collapse: collapse; margin-top: 32px; }
        .signature-table td { width: 50%; vertical-align: bottom; padding-top: 10px; }
        .stamp-box { border: 1px dashed #cbd5e1; height: 68px; text-align: center; padding-top: 24px; color: #94a3b8; font-size: 10px; }
        .footer { margin-top: 28px; border-top: 1px solid #e2e8f0; padding-top: 10px; font-size: 10px; color: #64748b; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 62%;">
                <p class="group-name">{{ $group['name'] }}</p>
                @if(!empty($group['federation']))
                    <p class="federation">{{ $group['federation'] }}</p>
                @endif
                <p class="group-meta">
                    @if(!empty($group['tax_id']))
                        NIF/CIF: {{ $group['tax_id'] }}<br>
                    @endif
                    @if(!empty($group['address']))
                        {{ $group['address'] }}@if(!empty($group['postal_code']) || !empty($group['city'])), {{ trim(($group['postal_code'] ?? '').' '.($group['city'] ?? '')) }}@endif<br>
                    @endif
                    @if(!empty($group['email'])){{ $group['email'] }}@endif
                    @if(!empty($group['email']) && !empty($group['phone'])) · @endif
                    @if(!empty($group['phone'])){{ $group['phone'] }}@endif
                </p>
            </td>
            <td class="receipt-box" style="width: 38%;">
                <p class="receipt-title">RECIBO DE PAGO</p>
                <p class="receipt-number">N.º {{ $receiptNumber }}</p>
                <span class="status-badge">PAGADO</span>
            </td>
        </tr>
    </table>

    <table class="details-table">
        <tr>
            <th>Miembro</th>
            <td><strong>{{ $member->full_name }}</strong> ({{ $member->role->label() }})</td>
        </tr>
        <tr>
            <th>Concepto</th>
            <td>
                <strong>{{ $charge->title }}</strong>
                <br>
                <span style="font-size: 10px; color: #64748b;">{{ $charge->type->label() }}</span>
                @if($charge->description)
                    <br>
                    <span style="font-size: 11px; color: #475569;">{{ $charge->description }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Fecha de pago</th>
            <td>{{ $assignment->paid_at?->format('d/m/Y') ?? '—' }}</td>
        </tr>
        <tr>
            <th>Método de pago</th>
            <td>{{ $assignment->payment_method?->label() ?? 'No especificado' }}</td>
        </tr>
        @if($assignment->notes)
            <tr>
                <th>Observaciones</th>
                <td>{{ $assignment->notes }}</td>
            </tr>
        @endif
    </table>

    <div class="amount-card">
        <table class="amount-table">
            <tr>
                <td class="amount-label">Importe recibido</td>
                <td class="amount-value">{{ number_format((float) $assignment->amount, 2, ',', '.') }} €</td>
            </tr>
        </table>
    </div>

    <p class="confirmation-text">
        {{ $group['name'] }} confirma haber recibido la cantidad indicada por el concepto detallado en este justificante de pago.
    </p>

    <table class="signature-table">
        <tr>
            <td style="padding-right: 16px;">
                <p style="margin: 0; font-size: 11px; color: #475569;">
                    <strong>Fecha de emisión:</strong> {{ now()->format('d/m/Y') }}
                </p>
            </td>
            <td style="padding-left: 16px;">
                <div class="stamp-box">
                    Tesorería · Sello y firma del grupo
                </div>
            </td>
        </tr>
    </table>

    <p class="footer">
        Justificante de pago emitido por la plataforma de gestión de {{ $group['name'] }} el {{ now()->format('d/m/Y H:i') }}.
    </p>
</body>
</html>
