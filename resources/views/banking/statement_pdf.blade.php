<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Monthly Financial E-Statement</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 20px; }
        .title { font-size: 20px; font-weight: bold; color: #1e3a8a; }
        .meta { margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; }
        .credit { color: #16a34a; font-weight: bold; }
        .debit { color: #dc2626; font-weight: bold; }
        .footer { margin-top: 30px; font-size: 10px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">DIU Secure Bank — Monthly E-Statement</div>
        <div>Statement Period: {{ $monthLabel }}</div>
    </div>

    <div class="meta">
        <strong>Account Holder:</strong> {{ $user->name }} ({{ $user->email }})<br>
        <strong>Account Number:</strong> {{ $account->account_number }}<br>
        <strong>Current Balance:</strong> ${{ number_format($account->balance, 2) }}<br>
        <strong>Generated On:</strong> {{ now()->format('M d, Y h:i A') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Reference</th>
                <th>Description</th>
                <th>Type</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $trx)
            <tr>
                <td>{{ $trx->created_at->format('Y-m-d H:i') }}</td>
                <td>{{ $trx->reference_no }}</td>
                <td>{{ $trx->description }}</td>
                <td>{{ strtoupper($trx->type) }}</td>
                <td class="{{ $trx->type === 'credit' ? 'credit' : 'debit' }}">
                    {{ $trx->type === 'credit' ? '+' : '-' }}${{ number_format($trx->amount, 2) }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align: center;">No transactions recorded for this period.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        This is an electronically generated statement and does not require a physical signature.
    </div>
</body>
</html>