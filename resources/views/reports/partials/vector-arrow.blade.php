@php
    $startX = max(0, min(100, (float) $vector->start_x));
    $startY = max(0, min(100, (float) $vector->start_y)) * $heightScale;
    $endX = max(0, min(100, (float) $vector->end_x));
    $endY = max(0, min(100, (float) $vector->end_y)) * $heightScale;
    $dx = $endX - $startX;
    $dy = $endY - $startY;
    $distance = hypot($dx, $dy);
    $action = strtoupper($vector->action_type ?? '');
    $subtype = strtoupper($vector->subtype ?? '');
    $angle = atan2($dy, $dx);
    $controlX = ($startX + $endX) / 2;
    $controlY = ($startY + $endY) / 2;

    if ($action === 'CROSS' && $distance > 0) {
        $curveDirection = $subtype === 'UNSUCCESS' ? -1 : 1;
        $curveAmount = min($distance * 0.22, min(100, $pitchHeight) * 0.12);
        $controlX -= ($dy / $distance) * $curveAmount * $curveDirection;
        $controlY += ($dx / $distance) * $curveAmount * $curveDirection;
        $angle = atan2($endY - $controlY, $endX - $controlX);
    }

    $baseX = $endX - 2.5 * cos($angle);
    $baseY = $endY - 2.5 * sin($angle);
    $leftX = $baseX + 1.1 * sin($angle);
    $leftY = $baseY - 1.1 * cos($angle);
    $rightX = $baseX - 1.1 * sin($angle);
    $rightY = $baseY + 1.1 * cos($angle);
    $dashLength = $strokeWidth * 2.5;
    $dashGap = $strokeWidth * 1.8;
@endphp

@if($action === 'CROSS')
    <path data-vector-id="{{ $vector->id }}" data-vector-action="{{ $action }}" d="M {{ $startX }} {{ $startY }} Q {{ $controlX }} {{ $controlY }} {{ $endX }} {{ $endY }}" fill="none" stroke="{{ $color }}" stroke-width="{{ $strokeWidth }}" stroke-linecap="round"></path>
@else
    <path data-vector-id="{{ $vector->id }}" data-vector-action="{{ $action }}" d="M {{ $startX }} {{ $startY }} L {{ $baseX }} {{ $baseY }}" fill="none" stroke="{{ $color }}" stroke-width="{{ $strokeWidth }}" stroke-linecap="round" @if($action === 'PASS') stroke-dasharray="{{ $dashLength }} {{ $dashGap }}" @endif></path>
@endif
<polygon points="{{ $endX }},{{ $endY }} {{ $leftX }},{{ $leftY }} {{ $rightX }},{{ $rightY }}" fill="{{ $color }}"></polygon>
<circle cx="{{ $startX }}" cy="{{ $startY }}" r=".8" fill="{{ $color }}"></circle>
