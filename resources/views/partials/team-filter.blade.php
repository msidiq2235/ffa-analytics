<div class="relative min-w-0" data-team-combobox>
    <label for="{{ $inputId }}" class="mb-1.5 block text-[11px] font-bold text-slate-500">{{ $label }}</label>
    <div class="relative">
        <input
            id="{{ $inputId }}"
            type="search"
            name="team"
            value="{{ request('team') }}"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            role="combobox"
            aria-autocomplete="list"
            aria-expanded="false"
            aria-controls="{{ $inputId }}-options"
            class="w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 pr-10 text-xs text-slate-700 placeholder:text-slate-400 focus:border-[#4062D6] focus:outline-none focus:ring-1 focus:ring-[#4062D6]"
        >
        <button type="button" data-team-toggle aria-label="Tampilkan pilihan tim" class="absolute inset-y-0 right-0 inline-flex w-10 items-center justify-center rounded-r-xl text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700">
            <i data-lucide="chevron-down" class="h-4 w-4"></i>
        </button>
    </div>
    <ul id="{{ $inputId }}-options" role="listbox" class="absolute z-30 mt-1 hidden max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 text-slate-700 shadow-xl">
        @foreach($clubs as $club)
            <li
                id="{{ $inputId }}-option-{{ $loop->index }}"
                role="option"
                aria-selected="false"
                tabindex="-1"
                data-team-option
                data-team-name="{{ $club->name }}"
                class="cursor-pointer px-3.5 py-2.5 text-xs text-slate-700 transition-colors hover:bg-blue-50 hover:text-[#4062D6]"
            >{{ $club->name }}</li>
        @endforeach
        <li data-team-empty class="hidden px-3.5 py-2.5 text-xs text-slate-500">Tim tidak ditemukan.</li>
    </ul>
</div>

<script>
    document.querySelectorAll('[data-team-combobox]').forEach(combobox => {
        const input = combobox.querySelector('[role="combobox"]');
        const list = combobox.querySelector('[role="listbox"]');
        const options = Array.from(list.querySelectorAll('[data-team-option]'));
        const emptyState = list.querySelector('[data-team-empty]');
        const toggle = combobox.querySelector('[data-team-toggle]');
        let activeIndex = -1;

        function closeList() {
            list.classList.add('hidden');
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            activeIndex = -1;
            options.forEach(option => option.setAttribute('aria-selected', 'false'));
        }

        function openList() {
            const query = input.value.trim().toLocaleLowerCase();
            let visibleCount = 0;
            activeIndex = -1;
            input.removeAttribute('aria-activedescendant');
            options.forEach(option => option.setAttribute('aria-selected', 'false'));

            options.forEach(option => {
                const matches = option.dataset.teamName.toLocaleLowerCase().includes(query);
                option.classList.toggle('hidden', !matches);
                if (matches) visibleCount++;
            });

            emptyState.classList.toggle('hidden', visibleCount > 0);
            list.classList.remove('hidden');
            input.setAttribute('aria-expanded', 'true');
        }

        function selectOption(option) {
            input.value = option.dataset.teamName;
            closeList();
        }

        function setActiveOption(nextIndex) {
            const visibleOptions = options.filter(option => !option.classList.contains('hidden'));
            if (!visibleOptions.length) return;

            activeIndex = (nextIndex + visibleOptions.length) % visibleOptions.length;
            options.forEach(option => option.setAttribute('aria-selected', String(option === visibleOptions[activeIndex])));
            input.setAttribute('aria-activedescendant', visibleOptions[activeIndex].id);
            visibleOptions[activeIndex].scrollIntoView({ block: 'nearest' });
        }

        input.addEventListener('focus', openList);
        input.addEventListener('input', openList);
        toggle.addEventListener('click', () => {
            if (input.getAttribute('aria-expanded') === 'true') {
                closeList();
            } else {
                input.focus();
                openList();
            }
        });

        options.forEach(option => {
            option.addEventListener('mousedown', event => event.preventDefault());
            option.addEventListener('click', () => selectOption(option));
        });

        input.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (input.getAttribute('aria-expanded') !== 'true') openList();
                setActiveOption(activeIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setActiveOption(activeIndex - 1);
            } else if (event.key === 'Enter' && activeIndex >= 0) {
                const visibleOptions = options.filter(option => !option.classList.contains('hidden'));
                if (visibleOptions[activeIndex]) {
                    event.preventDefault();
                    selectOption(visibleOptions[activeIndex]);
                }
            } else if (event.key === 'Escape') {
                closeList();
            }
        });

        input.addEventListener('blur', () => setTimeout(closeList, 120));
    });
</script>
