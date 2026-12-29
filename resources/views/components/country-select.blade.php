@props([
    'name' => 'country',
    'value' => null,
])

@php
    use Foodineers\Global\Country;
    use Foodineers\Locale\LocaleResolver;

    $nativeName = function (Country $country): string {
        $likely = \Locale::addLikelySubtags('und_'.$country->code);
        if (! is_string($likely) || \Locale::getPrimaryLanguage($likely) === 'en') {
            return $country->rawName;
        }
        $name = \Locale::getDisplayRegion('und_'.$country->code, $likely);

        return $name === false || $name === $country->code ? $country->rawName : $name;
    };

    $allowed = LocaleResolver::countries();
    $countries = Country::all()
        ->when($allowed !== [], fn ($all) => $all->filter(
            fn (Country $country): bool => in_array(strtolower((string) $country->code), $allowed, true),
        ))
        ->sortBy(fn (Country $country): string => $country->rawName);
    $current = Country::find((string) $value);
    if ($current !== null && $allowed !== [] && ! in_array(strtolower((string) $current->code), $allowed, true)) {
        $current = null;
    }
    $currentNative = $current ? $nativeName($current) : null;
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
            <span class="country__labels">
                <span class="country__name">{{ $current->rawName ?? 'Country' }}</span>
                @if ($currentNative !== null && $currentNative !== $current->rawName)
                    <span class="country__native">/ {{ $currentNative }}</span>
                @endif
            </span>
        </span>
    </button>
    <input type="hidden" name="{{ $name }}" value="{{ strtolower((string) ($current->code ?? '')) }}">
    <div class="country__panel" hidden>
        <input type="search" class="country__filter" placeholder="Search" aria-label="Search" autocomplete="off" spellcheck="false">
        <ul id="{{ $listId }}" class="country__list" role="listbox">
            @foreach ($countries as $country)
                @php $native = $nativeName($country); @endphp
                <li
                    id="{{ $listId }}-{{ $country->code }}"
                    class="country__option"
                    role="option"
                    data-code="{{ strtolower((string) $country->code) }}"
                    data-name="{{ $country->rawName }}"
                    data-native="{{ $native }}"
                    @if ((string) $country->code === (string) ($current->code ?? '')) aria-selected="true" @else aria-selected="false" @endif
                >
                    <x-dynamic-component :component="'flag-country-'.strtolower((string) $country->code)" class="country__flag" width="20" height="15" />
                    <span class="country__labels">
                        <span>{{ $country->rawName }}</span>
                        @if ($native !== $country->rawName)
                            <span class="country__native">/ {{ $native }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
    <script>
        (function (root) {
            const toggle = root.querySelector('.country__toggle');
            const picked = toggle.querySelector('.country__picked');
            const hidden = root.querySelector('input[type="hidden"]');
            const panel = root.querySelector('.country__panel');
            const filter = root.querySelector('.country__filter');
            const list = root.querySelector('[role="listbox"]');
            const items = [...list.querySelectorAll('[role="option"]')];
            let active = null;

            function shown() {
                return items.filter((li) => !li.classList.contains('is-hidden'));
            }

            function highlight(li) {
                active = li;
                items.forEach((item) => item.classList.toggle('is-active', item === li));
                if (li) {
                    filter.setAttribute('aria-activedescendant', li.id);
                    li.scrollIntoView({ block: 'nearest' });
                } else {
                    filter.removeAttribute('aria-activedescendant');
                }
            }

            function move(step) {
                const options = shown();
                if (options.length === 0) return;
                const index = options.indexOf(active);
                const next = index < 0 ? (step > 0 ? 0 : options.length - 1) : index + step;
                if (next < 0 || next >= options.length) return;
                highlight(options[next]);
            }

            function pick(li) {
                hidden.value = li.dataset.code;
                hidden.dispatchEvent(new Event('change', { bubbles: true }));
                const flag = li.querySelector('.country__flag').cloneNode(true);
                const old = picked.querySelector('.country__flag');
                const labels = picked.querySelector('.country__labels');
                if (old) old.replaceWith(flag);
                else picked.insertBefore(flag, labels);
                labels.replaceWith(li.querySelector('.country__labels').cloneNode(true));
                items.forEach((item) => item.setAttribute('aria-selected', item === li ? 'true' : 'false'));
                close();
            }

            function showAll() {
                items.forEach((li) => li.classList.remove('is-hidden'));
            }

            function open() {
                panel.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
                filter.value = '';
                showAll();
                highlight(items.find((li) => li.getAttribute('aria-selected') === 'true') || shown()[0] || null);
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
                    const haystack = (li.dataset.name + ' ' + li.dataset.native + ' ' + li.dataset.code).toLowerCase();
                    li.classList.toggle('is-hidden', query !== '' && !haystack.includes(query));
                });
                const options = shown();
                highlight(options.includes(active) ? active : (options[0] || null));
            });
            filter.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') close();
                else if (event.key === 'ArrowDown') { event.preventDefault(); move(1); }
                else if (event.key === 'ArrowUp') { event.preventDefault(); move(-1); }
                else if (event.key === 'Enter') { event.preventDefault(); if (active) pick(active); }
            });
            list.addEventListener('click', (event) => {
                const li = event.target.closest('[role="option"]');
                if (!li) return;
                // A wrapping label forwards a click on the option to the toggle and would reopen the list.
                event.preventDefault();
                pick(li);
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
    .country__labels { display: flex; align-items: baseline; gap: .4rem; min-width: 0; overflow: hidden; }
    .country__name, .country__labels > span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .country__native { color: #71717a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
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
    .country__option:hover, .country__option.is-active { background: #f4f4f5; }
    .country__flag { width: 1.25rem; height: 1rem; flex: none; }
</style>
