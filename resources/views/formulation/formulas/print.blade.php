<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Formula — {{ $formula->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        h1 { font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #333; padding: 6px; text-align: left; }
        th { background: #eee; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <p class="no-print"><button onclick="window.print()">Print</button></p>
    <h1>{{ $formula->name }} (v{{ $formula->version }})</h1>
    <p>Feed type: {{ $formula->feed_type }} | Status: {{ $formula->status }} | Cost: {{ $formula->calculated_cost_per_unit }}</p>
    <h3>Ingredient composition</h3>
    <table>
        <thead><tr><th>Ingredient</th><th>Inclusion %</th></tr></thead>
        <tbody>
        @foreach($formula->ingredients as $line)
            <tr>
                <td>{{ optional($line->rawMaterial)->name }}</td>
                <td>{{ $line->inclusion_percent !== null ? number_format($line->inclusion_percent, 2) : '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <h3>Nutrient summary</h3>
    <table>
        <thead><tr><th>Nutrient</th><th>Target min</th><th>Target max</th><th>Result</th></tr></thead>
        <tbody>
        @php $totals = $formula->nutrient_totals ?? []; @endphp
        @foreach($formula->constraints as $c)
            <tr>
                <td>{{ optional($nutrients->get($c->nutrient_id))->name ?? $c->nutrient_id }}</td>
                <td>{{ $c->min_value }}</td>
                <td>{{ $c->max_value }}</td>
                <td>{{ isset($totals[$c->nutrient_id]) ? number_format($totals[$c->nutrient_id], 4) : '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
