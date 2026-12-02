@php
    $moneyHeaders = [
        'subtotal', 'gst', 'grand total', 'paid', 'outstanding', 'mrp', 'purchase rate',
        'rate', 'stock value', 'amount', 'debit', 'credit', 'balance', 'total purchases',
        'total payments',
    ];
@endphp
<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                @foreach($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
        @forelse($rows as $row)
            <tr>
                @foreach($row as $i => $cell)
                    @php
                        $header = strtolower((string) ($headers[$i] ?? ''));
                        $isMoney = collect($moneyHeaders)->contains(fn ($h) => str_contains($header, $h));
                    @endphp
                    <td>
                        @if(is_null($cell) || $cell === '')
                            —
                        @elseif($isMoney && is_numeric($cell))
                            ₹{{ number_format((float) $cell, 2) }}
                        @elseif(is_numeric($cell))
                            {{ $cell }}
                        @else
                            {{ is_scalar($cell) ? $cell : json_encode($cell) }}
                        @endif
                    </td>
                @endforeach
            </tr>
        @empty
            <tr class="sehat-empty-row">
                <td colspan="{{ max(1, count($headers)) }}" class="text-center text-muted">No records found</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $rows->links() }}</div>
