<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Pertandingan - {{ $player->name }}</title>
<style>
@page{margin:24px 28px 30px}
*{box-sizing:border-box}
body{font-family:Helvetica,Arial,sans-serif;font-size:10px;color:#24312b;margin:0;line-height:1.35}
.top-band{height:8px;background:#159447;margin:-24px -28px 16px}
.brand{width:100%;border-collapse:collapse;margin-bottom:12px}
.brand td{vertical-align:middle}
.brand-mark{width:38px;height:38px;border-radius:19px;background:#159447;color:#fff;text-align:center;font-size:15px;font-weight:bold;padding-top:10px}
.brand-name{padding-left:9px;font-size:10px;font-weight:bold;color:#16783d;letter-spacing:1px}
.brand-name span{display:block;color:#69766f;font-size:8px;font-weight:normal;letter-spacing:.4px;margin-top:3px}
.report-tag{text-align:right;color:#16783d;font-size:9px;font-weight:bold;letter-spacing:.8px}
.report-tag span{display:block;margin-top:4px;color:#69766f;font-size:8px;font-weight:normal;letter-spacing:0}
.player-card{width:100%;border-collapse:collapse;background:#f1f8f3;border:1px solid #d5e9db}
.player-card td{padding:10px;vertical-align:middle}
.player-number{width:74px;text-align:center;background:#159447;color:#fff;font-size:24px;font-weight:bold}
.player-name{font-size:19px;font-weight:bold;color:#173b28}
.player-meta{font-size:9px;color:#637169;margin-top:4px}
.match-details{width:100%;border-collapse:collapse;margin-top:12px}
.match-details td{width:25%;background:#f7faf8;border:1px solid #e1ebe4;padding:8px}
.match-details strong{display:block;font-size:7px;color:#748078;text-transform:uppercase;margin-bottom:3px}
.match-details span{font-size:9px;color:#263c2d;font-weight:bold}
.title{margin:14px 0 7px;background:#159447;color:#fff;padding:6px 9px;font-size:9px;font-weight:bold;letter-spacing:.5px;text-transform:uppercase}
.cards{width:100%;border-collapse:separate;border-spacing:5px 0}
.cards td{background:#f1f8f3;border:1px solid #dcebe0;text-align:center;padding:8px 4px;width:20%}
.cards .num{display:block;font-size:18px;font-weight:bold;color:#16783d}
.cards .lbl{display:block;font-size:7px;color:#64736a;text-transform:uppercase;font-weight:bold;letter-spacing:.3px;margin-top:2px}
.panel{border:1px solid #dce7df;padding:8px;background:#fff}
.panel-title{font-size:9px;font-weight:bold;color:#254631;margin-bottom:5px}
.panel-subtitle{font-size:8px;color:#748078;margin-bottom:6px}
.vector-section{page-break-before:always}
.vector-event + .vector-event{margin-top:16px;border-top:2px solid #dce7df;padding-top:10px}
.event-heading{background:#176b39;color:#fff;padding:7px 9px;margin:12px 0 8px;font-size:12px;font-weight:bold}
.event-heading span{font-size:9px;font-weight:normal;color:#e3f2e7;margin-left:5px}
.vector-subtype{margin:0 0 16px;page-break-inside:avoid}
.subtype-heading{border-bottom:1px solid #dce7df;padding:5px 2px;margin-bottom:5px;font-size:10px;font-weight:bold}
.subtype-heading .count{float:right;color:#748078;font-size:8px;font-weight:normal}
.vector-pitch{width:100%;height:300px;display:block;background:#eff8f0}
.vector-input-table{width:100%;border-collapse:collapse;margin-top:5px}
.vector-input-table th{background:#e8f4eb;color:#176b39;text-align:left;padding:6px;font-size:8px;text-transform:uppercase}
.vector-input-table td{border-bottom:1px solid #e8eee9;padding:6px;font-size:8px}
.vector-input-table tr{page-break-inside:avoid}
.report-page{page-break-before:always}
.page-heading{border-bottom:2px solid #159447;padding-bottom:7px;margin-bottom:10px}
.page-heading h2{margin:0;color:#173b28;font-size:16px}
.page-heading p{margin:3px 0 0;color:#748078;font-size:8px}
.stat-columns{width:100%;border-collapse:separate;border-spacing:6px 0}
.stat-columns td{width:50%;vertical-align:top;padding:0}
.stat-group{width:100%;border-collapse:collapse;margin:0 0 9px;page-break-inside:avoid}
.stat-group th{background:#e8f4eb;color:#176b39;text-align:left;padding:5px 7px;font-size:8px;text-transform:uppercase}
.stat-group td{border-bottom:1px solid #e8eee9;padding:5px 7px;font-size:9px}
.stat-group td:last-child{text-align:right;font-weight:bold;color:#263c2d;width:55px}
.footer{position:fixed;bottom:-17px;left:0;right:0;border-top:1px solid #dce7df;padding-top:5px;color:#849087;font-size:7px}
.footer .right{float:right}
tr{page-break-inside:avoid}
</style>
</head>
<body>
<div class="top-band"></div>
<table class="brand">
    <tr>
        <td style="width:38px"><div class="brand-mark">FFA</div></td>
        <td class="brand-name">FFA ANALYTICS<span>PLAYER PERFORMANCE REPORT</span></td>
        <td class="report-tag">LAPORAN PERTANDINGAN<span>Data dari pertandingan ini saja</span></td>
    </tr>
</table>

<table class="player-card">
    <tr>
        <td class="player-number">#{{ $player->jersey_number ?? $player->number ?? '-' }}</td>
        <td>
            <div class="player-name">{{ $player->popular_name ?: $player->name }}</div>
            <div class="player-meta">{{ $player->name }} &nbsp;|&nbsp; {{ $position ?? $player->position ?? 'Posisi tidak tersedia' }} &nbsp;|&nbsp; {{ $player->club->name ?? 'Tim tidak tersedia' }}</div>
        </td>
    </tr>
</table>

<table class="match-details">
    <tr>
        <td><strong>Pertandingan</strong><span>{{ $match->title ?? 'Pertandingan' }}</span></td>
        <td><strong>Lawan</strong><span>{{ $opponent }}</span></td>
        <td><strong>Tanggal</strong><span>{{ \Carbon\Carbon::parse($match->match_date)->format('d/m/Y') }}</span></td>
        <td><strong>Tempat</strong><span>{{ $match->venue ?? '-' }}</span></td>
    </tr>
</table>

<div class="title">Statistik Pertandingan</div>
<table class="cards">
    <tr>
        <td><span class="num">{{ $totals->goals }}</span><span class="lbl">Gol</span></td>
        <td><span class="num">{{ $totals->assists }}</span><span class="lbl">Assist</span></td>
        <td><span class="num">{{ $totals->shots_target }}</span><span class="lbl">Tembakan Tepat</span></td>
        <td><span class="num">{{ $totals->passes }}</span><span class="lbl">Umpan Berhasil</span></td>
        <td><span class="num">{{ $totals->tackles }}</span><span class="lbl">Tackle</span></td>
    </tr>
</table>

<div class="report-page">
    <div class="page-heading">
        <h2>Rincian Statistik Pertandingan</h2>
        <p>{{ $player->popular_name ?: $player->name }} &nbsp;|&nbsp; {{ $match->title ?? 'Pertandingan' }} — {{ \Carbon\Carbon::parse($match->match_date)->format('d/m/Y') }}</p>
    </div>
    <table class="stat-columns">
        @foreach(array_chunk($statisticGroups, 2, true) as $row)
            <tr>
                @foreach($row as $groupName => $metrics)
                    <td>
                        <table class="stat-group">
                            <thead><tr><th colspan="2">{{ $groupName }}</th></tr></thead>
                            <tbody>
                                @foreach($metrics as $field => $label)
                                    <tr>
                                        <td>{{ $label }}</td>
                                        <td>{{ number_format($statisticTotals[$field] ?? 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                @endforeach
                @if(count($row) < 2)<td></td>@endif
            </tr>
        @endforeach
    </table>
</div>

<div class="vector-section">
    <div class="title">Peta Vektor Pemain · Dikelompokkan per Event dan Subtype</div>
    @foreach($vectorGroups as $eventType => $eventGroup)
        <div class="vector-event">
            <div class="event-heading">
                {{ $loop->iteration }}. {{ ucfirst(strtolower($eventType)) }}
                <span>{{ $eventGroup['label'] }}</span>
            </div>
            @foreach($eventGroup['subtypes'] as $group)
                <div class="vector-subtype">
                    <div class="subtype-heading">
                        <span style="color:{{ $group['color'] }}">{{ $group['label'] }}</span>
                        <span class="count">{{ $group['count'] }} aksi</span>
                    </div>
                    @php
                        $mapWidth = 900;
                        $mapHeight = 540;
                        $mapMargin = 24;
                        $mapFormat = fn ($number) => number_format((float) $number, 2, '.', '');
                        $mapSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$mapWidth.'" height="'.$mapHeight.'" viewBox="0 0 '.$mapWidth.' '.$mapHeight.'">';
                        $mapSvg .= '<rect width="'.$mapWidth.'" height="'.$mapHeight.'" fill="#eff8f0"/>';
                        $mapSvg .= '<rect x="'.$mapMargin.'" y="'.$mapMargin.'" width="'.($mapWidth - 2 * $mapMargin).'" height="'.($mapHeight - 2 * $mapMargin).'" fill="none" stroke="#94b99d" stroke-width="3"/>';
                        $mapSvg .= '<line x1="'.($mapWidth / 2).'" y1="'.$mapMargin.'" x2="'.($mapWidth / 2).'" y2="'.($mapHeight - $mapMargin).'" stroke="#94b99d" stroke-width="3"/>';
                        $mapSvg .= '<circle cx="'.($mapWidth / 2).'" cy="'.($mapHeight / 2).'" r="72" fill="none" stroke="#94b99d" stroke-width="3"/>';
                        $mapSvg .= '<circle cx="'.($mapWidth / 2).'" cy="'.($mapHeight / 2).'" r="4" fill="#94b99d"/>';
                        $mapSvg .= '<rect x="'.$mapMargin.'" y="'.($mapHeight * .28).'" width="'.($mapWidth * .14).'" height="'.($mapHeight * .44).'" fill="none" stroke="#94b99d" stroke-width="3"/>';
                        $mapSvg .= '<rect x="'.($mapWidth - $mapMargin - $mapWidth * .14).'" y="'.($mapHeight * .28).'" width="'.($mapWidth * .14).'" height="'.($mapHeight * .44).'" fill="none" stroke="#94b99d" stroke-width="3"/>';
                        $mapSvg .= '<rect x="'.$mapMargin.'" y="'.($mapHeight * .39).'" width="'.($mapWidth * .055).'" height="'.($mapHeight * .22).'" fill="none" stroke="#94b99d" stroke-width="3"/>';
                        $mapSvg .= '<rect x="'.($mapWidth - $mapMargin - $mapWidth * .055).'" y="'.($mapHeight * .39).'" width="'.($mapWidth * .055).'" height="'.($mapHeight * .22).'" fill="none" stroke="#94b99d" stroke-width="3"/>';
                        foreach ($group['vectors'] as $vector) {
                            $startX = $mapMargin + max(0, min(100, (float) $vector->start_x)) / 100 * ($mapWidth - 2 * $mapMargin);
                            $startY = $mapMargin + max(0, min(100, (float) $vector->start_y)) / 100 * ($mapHeight - 2 * $mapMargin);
                            $endX = $mapMargin + max(0, min(100, (float) $vector->end_x)) / 100 * ($mapWidth - 2 * $mapMargin);
                            $endY = $mapMargin + max(0, min(100, (float) $vector->end_y)) / 100 * ($mapHeight - 2 * $mapMargin);
                            $dx = $endX - $startX;
                            $dy = $endY - $startY;
                            $distance = hypot($dx, $dy);
                            $action = strtoupper($vector->action_type ?? '');
                            $subtype = strtoupper($vector->subtype ?? '');
                            $angle = atan2($endY - $startY, $endX - $startX);
                            $controlX = ($startX + $endX) / 2;
                            $controlY = ($startY + $endY) / 2;

                            if ($action === 'CROSS' && $distance > 0) {
                                $curveDirection = in_array($subtype, ['UNSUCCESS', 'UNSUCCESSFUL'], true) ? -1 : 1;
                                $curveAmount = min($distance * 0.22, ($mapHeight - 2 * $mapMargin) * 0.12);
                                $controlX -= ($dy / $distance) * $curveAmount * $curveDirection;
                                $controlY += ($dx / $distance) * $curveAmount * $curveDirection;
                                $angle = atan2($endY - $controlY, $endX - $controlX);
                            }

                            $baseX = $endX - 18 * cos($angle);
                            $baseY = $endY - 18 * sin($angle);
                            $leftX = $baseX + 8 * sin($angle);
                            $leftY = $baseY - 8 * cos($angle);
                            $rightX = $baseX - 8 * sin($angle);
                            $rightY = $baseY + 8 * cos($angle);
                            $startX = $mapFormat($startX);
                            $startY = $mapFormat($startY);
                            $endX = $mapFormat($endX);
                            $endY = $mapFormat($endY);
                            $controlX = $mapFormat($controlX);
                            $controlY = $mapFormat($controlY);
                            $baseX = $mapFormat($baseX);
                            $baseY = $mapFormat($baseY);
                            $leftX = $mapFormat($leftX);
                            $leftY = $mapFormat($leftY);
                            $rightX = $mapFormat($rightX);
                            $rightY = $mapFormat($rightY);
                            if ($action === 'CROSS') {
                                $mapSvg .= '<path d="M '.$startX.' '.$startY.' Q '.$controlX.' '.$controlY.' '.$endX.' '.$endY.'" fill="none" stroke="'.$group['color'].'" stroke-width="5" stroke-linecap="round" opacity=".9"/>';
                            } else {
                                $dash = $action === 'PASS' ? ' stroke-dasharray="12.5 9"' : '';
                                $mapSvg .= '<path d="M '.$startX.' '.$startY.' L '.$baseX.' '.$baseY.'" fill="none" stroke="'.$group['color'].'" stroke-width="5" stroke-linecap="round" opacity=".9"'.$dash.'/>';
                            }
                            $mapSvg .= '<polygon points="'.$endX.','.$endY.' '.$leftX.','.$leftY.' '.$rightX.','.$rightY.'" fill="'.$group['color'].'"/>';
                            $mapSvg .= '<circle cx="'.$startX.'" cy="'.$startY.'" r="7" fill="'.$group['color'].'"/>';
                        }
                        $mapSvg .= '</svg>';
                        $mapImage = 'data:image/svg+xml;base64,'.base64_encode($mapSvg);
                    @endphp
                    <img class="vector-pitch" src="{{ $mapImage }}" alt="Peta vektor {{ $eventType }} {{ $group['label'] }}">
                    <table class="vector-input-table">
                        <thead>
                            <tr>
                                <th>Menit / Waktu</th>
                                <th>Titik Awal (X, Y)</th>
                                <th>Titik Akhir (X, Y)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($group['vectors'] as $vector)
                                <tr>
                                    <td>{{ $vector->match_minute !== null ? $vector->match_minute . ' menit' : ($vector->input_time ? \Carbon\Carbon::parse($vector->input_time)->format('H:i:s') : '-') }}</td>
                                    <td>{{ number_format($vector->start_x, 1) }}, {{ number_format($vector->start_y, 1) }}</td>
                                    <td>{{ number_format($vector->end_x, 1) }}, {{ number_format($vector->end_y, 1) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3">Belum ada input untuk subtype ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    @endforeach
</div>

<div class="footer">FFA Analytics — dibuat {{ now()->format('d/m/Y H:i') }}<span class="right">Laporan satu pertandingan</span></div>
</body>
</html>
