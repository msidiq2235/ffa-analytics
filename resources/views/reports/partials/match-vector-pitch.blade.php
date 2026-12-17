<svg viewBox="0 0 100 60" class="mx-auto max-h-64 w-full" role="img" aria-label="Peta vektor {{ $label }}">
    <rect x="1" y="1" width="98" height="58" fill="none" stroke="#9aafa0" stroke-width=".6"></rect>
    <line x1="50" y1="1" x2="50" y2="59" stroke="#9aafa0" stroke-width=".6"></line>
    <circle cx="50" cy="30" r="9" fill="none" stroke="#9aafa0" stroke-width=".6"></circle>
    <circle cx="50" cy="30" r=".8" fill="#7b9381"></circle>
    <rect x="1" y="15" width="21" height="30" fill="none" stroke="#9aafa0" stroke-width=".6"></rect>
    <rect x="78" y="15" width="21" height="30" fill="none" stroke="#9aafa0" stroke-width=".6"></rect>
    <rect x="1" y="22" width="8" height="16" fill="none" stroke="#9aafa0" stroke-width=".6"></rect>
    <rect x="91" y="22" width="8" height="16" fill="none" stroke="#9aafa0" stroke-width=".6"></rect>
    @foreach($vectors as $vector)
        @include('reports.partials.vector-arrow', [
            'vector' => $vector,
            'color' => $vector->display_color,
            'heightScale' => 0.6,
            'pitchHeight' => 60,
            'strokeWidth' => 0.9,
        ])
    @endforeach
</svg>
