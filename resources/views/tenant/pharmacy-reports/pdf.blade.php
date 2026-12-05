<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0B1F3A; font-size: 11px; }
        h1 { color: #0D9488; font-size: 18px; margin: 0 0 8px; }
        .meta { color: #64748b; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #dbe3ef; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #F4F7FB; font-weight: bold; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">
        Generated {{ optional($generatedAt)->format('d-m-Y H:i') }}
        @if(!empty($filters))
            · Filters: {{ collect($filters)->filter(fn ($v) => $v !== null && $v !== '')->map(fn ($v, $k) => $k.'='.(is_scalar($v) ? $v : json_encode($v)))->implode(', ') }}
        @endif
    </div>
    <table>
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
                    @foreach($row as $cell)
                        <td>{{ is_null($cell) ? '' : (is_scalar($cell) ? $cell : json_encode($cell)) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ max(1, count($headers)) }}">No records</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
