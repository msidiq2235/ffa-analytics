@php
    $statisticColumns = [];
    foreach ($groups as $statistics) {
        $statisticColumns = array_merge($statisticColumns, $statistics);
    }
@endphp

<section data-stat-section="{{ $sectionKey }}">
    <div class="mb-3 flex items-center justify-between gap-3">
        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">{{ $sectionTitle }}</h3>
        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[9px] font-bold text-slate-500">{{ $players->count() }} pemain</span>
    </div>

    @if($players->isNotEmpty())
        <div class="hidden overflow-x-auto rounded-xl border border-slate-100 2xl:block">
            <table class="w-full min-w-max text-left">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th rowspan="2" class="whitespace-nowrap px-4 py-3 text-[9px] font-extrabold uppercase tracking-wider text-slate-400">Pemain</th>
                        <th rowspan="2" class="whitespace-nowrap px-3 py-3 text-center text-[9px] font-extrabold uppercase tracking-wider text-slate-400">No.</th>
                        <th rowspan="2" class="whitespace-nowrap px-3 py-3 text-center text-[9px] font-extrabold uppercase tracking-wider text-slate-400">Posisi</th>
                        @foreach($groups as $groupName => $statistics)
                            <th colspan="{{ count($statistics) }}" class="whitespace-nowrap border-l border-slate-200 px-3 py-2 text-center text-[9px] font-extrabold uppercase tracking-wider text-slate-500">{{ $groupName }}</th>
                        @endforeach
                    </tr>
                    <tr>
                        @foreach($statisticColumns as $field => $label)
                            <th class="whitespace-nowrap border-l border-slate-100 px-3 py-2 text-center text-[9px] font-bold text-slate-400">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach($players as $player)
                        @php $playerStats = $stats[$player->id] ?? null; @endphp
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-4 py-3 text-[11px] font-bold text-slate-700">{{ $player->name }}</td>
                            <td class="px-3 py-3 text-center text-[11px] font-semibold text-slate-500">{{ $player->jersey_number ?? '-' }}</td>
                            <td class="px-3 py-3 text-center">
                                <span class="rounded-md bg-slate-100 px-2 py-1 text-[9px] font-bold text-slate-600">{{ $player->pivot->position ?? '-' }}</span>
                            </td>
                            @foreach($statisticColumns as $field => $label)
                                @php $value = (int) ($playerStats->{$field} ?? 0); @endphp
                                <td data-stat-field="{{ $field }}" data-stat-value="{{ $value }}" class="px-3 py-3 text-center text-[11px] font-semibold text-slate-700">{{ $value }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-3 2xl:hidden">
            @foreach($players as $player)
                @php $playerStats = $stats[$player->id] ?? null; @endphp
                <article class="rounded-xl border border-slate-100 bg-white p-3">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h4 class="truncate text-[12px] font-extrabold text-slate-700">{{ $player->name }}</h4>
                            <p class="mt-1 text-[10px] font-medium text-slate-400">#{{ $player->jersey_number ?? '-' }} · {{ $player->pivot->position ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="space-y-3">
                        @foreach($groups as $groupName => $statistics)
                            <div>
                                <h5 class="mb-1.5 text-[9px] font-extrabold uppercase tracking-wider text-slate-400">{{ $groupName }}</h5>
                                <dl class="grid grid-cols-2 gap-x-3 gap-y-1.5">
                                    @foreach($statistics as $field => $label)
                                        @php $value = (int) ($playerStats->{$field} ?? 0); @endphp
                                        <div data-stat-field="{{ $field }}" data-stat-value="{{ $value }}" class="flex items-start justify-between gap-2 text-[10px]">
                                            <dt class="text-slate-500">{{ $label }}</dt>
                                            <dd class="shrink-0 font-bold text-slate-700">{{ $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-8 text-center text-[11px] font-semibold text-slate-500">
            {{ $emptyMessage }}
        </div>
    @endif
</section>
