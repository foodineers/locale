@props([
    'name' => 'country',
    'value' => null,
])

@php
    use Foodineers\Global\Country;
    use Foodineers\Locale\LocaleResolver;

    $allowed = LocaleResolver::countries();
    $countries = Country::all()
        ->when($allowed !== [], fn ($all) => $all->filter(
            fn (Country $country): bool => in_array(strtolower((string) $country->code), $allowed, true),
        ))
        ->sortBy(fn (Country $country): string => $country->name);
    $current = Country::find((string) $value);
    if ($current !== null && $allowed !== [] && ! in_array(strtolower((string) $current->code), $allowed, true)) {
        $current = null;
    }
    $listId = 'country-'.uniqid();
@endphp

<div class="country">
    <button
        type="button"
        {{ $attributes->merge([
            'class' => 'country__control country__toggle',
            'aria-haspopup' => 'listbox',
            'aria-expanded' => 'false',
            'aria-controls' => $listId,
        ]) }}
    >
        <span class="country__picked">
            @if ($current)
                <x-dynamic-component :component="'flag-country-'.strtolower((string) $current->code)" class="country__flag" width="20" height="15" />
            @endif
            <span class="country__name">{{ $current->name ?? 'Country' }}</span>
        </span>
    </button>
    <input type="hidden" name="{{ $name }}" value="{{ strtolower((string) ($current->code ?? '')) }}">
    <div class="country__panel" hidden>
        <input type="search" class="country__filter" placeholder="Search" aria-label="Search" autocomplete="off" spellcheck="false">
        <ul id="{{ $listId }}" class="country__list" role="listbox">
            @foreach ($countries as $country)
                <li
                    id="{{ $listId }}-{{ $country->code }}"
                    class="country__option"
                    role="option"
                    data-code="{{ strtolower((string) $country->code) }}"
                    data-name="{{ $country->name }}"
                    @if ((string) $country->code === (string) ($current->code ?? '')) aria-selected="true" @else aria-selected="false" @endif
                >
                    <x-dynamic-component :component="'flag-country-'.strtolower((string) $country->code)" class="country__flag" width="20" height="15" />
                    <span>{{ $country->name }}</span>
                </li>
            @endforeach
        </ul>
    </div>
    <script>
        (function (root) {
            const toggle = root.querySelector('.country__toggle');
            const picked = toggle.querySelector('.country__picked');
            const pickedName = picked.querySelector('.country__name');
            const hidden = root.querySelector('input[type="hidden"]');
            const panel = root.querySelector('.country__panel');
            const filter = root.querySelector('.country__filter');
            const list = root.querySelector('[role="listbox"]');
            const items = [...list.querySelectorAll('[role="option"]')];

            function showAll() {
                items.forEach((li) => li.classList.remove('is-hidden'));
            }

            function open() {
                panel.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
                filter.value = '';
                showAll();
                filter.focus();
            }

            function close() {
                panel.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            }

            toggle.addEventListener('click', () => { if (panel.hidden) open(); else close(); });
            toggle.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
            filter.addEventListener('input', () => {
                const query = filter.value.trim().toLowerCase();
                items.forEach((li) => {
                    const haystack = (li.dataset.name + ' ' + li.dataset.code).toLowerCase();
                    li.classList.toggle('is-hidden', query !== '' && !haystack.includes(query));
                });
            });
            filter.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
            list.addEventListener('click', (event) => {
                const li = event.target.closest('[role="option"]');
                if (!li) return;
                // A wrapping label forwards a click on the option to the toggle and would reopen the list.
                event.preventDefault();
                hidden.value = li.dataset.code;
                hidden.dispatchEvent(new Event('change', { bubbles: true }));
                const flag = li.querySelector('.country__flag').cloneNode(true);
                const old = picked.querySelector('.country__flag');
                if (old) old.replaceWith(flag);
                else picked.insertBefore(flag, pickedName);
                pickedName.textContent = li.dataset.name;
                items.forEach((item) => item.setAttribute('aria-selected', item === li ? 'true' : 'false'));
                close();
            });
            document.addEventListener('mousedown', (event) => { if (!root.contains(event.target)) close(); });
        })(document.currentScript.parentElement);
    </script>
</div>

<style>
    .country { position: relative; }
    .country__control {
        display: flex; align-items: center; gap: .5rem; box-sizing: border-box; width: 100%;
        padding: .5rem .75rem; border: 1px solid #d4d4d4; border-radius: .5rem; background: #fff;
    }
    button.country__control { font: inherit; color: inherit; text-align: left; cursor: pointer; }
    .country__control:focus-within { outline: 2px solid Highlight; outline-offset: 1px; }
    .country__picked { display: flex; align-items: center; gap: .5rem; flex: 1; min-width: 0; }
    .country__name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .country__panel {
        position: absolute; z-index: 20; top: calc(100% + .25rem); left: 0; right: 0;
        background: #fff; border: 1px solid #d4d4d4; border-radius: .5rem;
        box-shadow: 0 8px 24px rgb(0 0 0 / .08);
    }
    .country__panel[hidden] { display: none; }
    .country__filter {
        display: block; box-sizing: border-box; width: 100%; margin: 0;
        border: 0; border-bottom: 1px solid #d4d4d4; border-radius: .5rem .5rem 0 0;
        padding: .5rem .75rem; font: inherit; outline: none; background: transparent;
    }
    .country__list { max-height: 16rem; margin: 0; padding: .25rem; overflow: auto; list-style: none; }
    .country__option { display: flex; align-items: center; gap: .5rem; padding: .4rem .5rem; border-radius: .35rem; cursor: pointer; }
    .country__option.is-hidden { display: none; }
    .country__option:hover { background: #f4f4f5; }
    .country__flag { width: 1.25rem; height: 1rem; flex: none; }
</style>
