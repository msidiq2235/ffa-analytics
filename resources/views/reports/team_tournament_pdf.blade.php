<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Performa Tim - {{ $club->name }} - {{ $matchType->tournament_name }}</title>
    <style>
        @page { margin: 24px; }
        * { box-sizing: border-box; }
        body { font-family: Helvetica, Arial, sans-serif; color: #24312b; font-size: 9px; }
        h1 { margin: 0; color: #176b39; font-size: 18px; }
        h2 { margin: 18px 0 7px; color: #176b39; font-size: 12px; }
        .subtitle { margin: 4px 0 14px; color: #64736a; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #e8f4eb; color: #176b39; text-align: left; font-size: 8px; }
        th, td { border: 1px solid #dce7df; padding: 5px 6px; }
        .summary { margin: 0 -3px 15px; }
        .summary td { width: 16.66%; border: 0; padding: 3px; }
        .card { border: 1px solid #dce7df; background: #f4faf5; padding: 8px; text-align: center; }
        .card strong { display: block; color: #176b39; font-size: 15px; }
        .card span { display: block; margin-top: 3px; color: #64736a; font-size: 7px; text-transform: uppercase; }
        .number { text-align: center; }
        .muted { color: #758279; }
    </style>
</head>
<body>
    <h1>Performa Tim</h1>
    <p class="subtitle">{{ $club->name }} &nbsp;|&nbsp; Turnamen: {{ $matchType->tournament_name }}</p>

    <table class="summary">
        <tr>
            <td><div class="card"><strong>{{ $summary['matches'] }}</strong><span>Pertandingan</span></div></td>
            <td><div class="card"><strong>{{ $summary['wins'] }}</strong><span>Menang</span></div></td>
            <td><div class="card"><strong>{{ $summary['draws'] }}</strong><span>Seri</span></div></td>
            <td><div class="card"><strong>{{ $summary['losses'] }}</strong><span>Kalah</span></div></td>
            <td><div class="card"><strong>{{ $summary['goals_for'] }}</strong><span>Gol dicetak</span></div></td>
            <td><div class="card"><strong>{{ $summary['goals_against'] }}</strong><span>Gol kebobolan</span></div></td>
        </tr>
    </table>

    <h2>Daftar Pertandingan</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Tim</th>
                <th>Lawan</th>
                <th>Lokasi</th>
                <th>Skor Akhir</th>
                <th>Hasil</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($matchRows as $row)
                <tr>
                    <td>{{ $row[0] }}</td>
                    <td>{{ $row[2] }}</td>
                    <td>{{ $row[3] }}</td>
                    <td>{{ $row[4] }}</td>
                    <td class="number">{{ $row[5] }}</td>
                    <td>{{ $row[6] }}</td>
                    <td>{{ $row[7] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Rekap Statistik Pemain</h2>
    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Pemain</th>
                <th>Posisi</th>
                <th>Penampilan</th>
                @foreach($featuredStatistics as $label)
                    <th>{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($playerRows as $row)
                <tr>
                    <td class="number">{{ $row['player']->jersey_number ?? $row['player']->number ?? '-' }}</td>
                    <td>{{ $row['player']->popular_name ?: $row['player']->name }}</td>
                    <td>{{ $row['position'] }}</td>
                    <td class="number">{{ $row['appearances'] }}</td>
                    @foreach($featuredStatistics as $field => $label)
                        <td class="number">{{ $row['statistics'][$field] ?? 0 }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td class="muted" colspan="{{ 4 + count($featuredStatistics) }}">Belum ada pemain yang terdaftar pada pertandingan turnamen ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
