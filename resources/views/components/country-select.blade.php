@props([
    'name' => 'country',
    'value' => null,
    'lock' => false,
])

@php
    use Foodineers\Global\Country;

    $countries = Country::all()->sortBy(fn (Country $country): string => $country->name);
    $current = Country::find((string) $value);
    $listId = 'country-'.uniqid();
@endphp

<div class="country">
    @if ($lock)
        <div class="country__control">
            <span class="country__picked" @unless ($current) hidden @endunless>
                @if ($current)
                    <x-dynamic-component :component="'flag-country-'.strtolower((string) $current->code)" class="country__flag" width="20" height="15" />
                @endif
                <span class="country__name">{{ $current->name ?? '' }}</span>
            </span>
            <input
                type="text"
                @if ($current) hidden @endif
                {{ $attributes->merge([
                    'class' => 'country__input',
                    'placeholder' => 'Country',
                    'aria-label' => 'Country',
                    'role' => 'combobox',
                    'aria-autocomplete' => 'list',
                    'aria-expanded' => 'false',
                    'aria-controls' => $listId,
                    'autocomplete' => 'off',
                    'spellcheck' => 'false',
                ]) }}
            >
            <button type="button" class="country__clear" aria-label="Clear" @unless ($current) hidden @endunless>&times;</button>
        </div>
    @else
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
    @endif
    <input type="hidden" name="{{ $name }}" value="{{ $current->code ?? '' }}">
    <ul id="{{ $listId }}" class="country__list" role="listbox" hidden>
        @foreach ($countries as $country)
            <li
                id="{{ $listId }}-{{ $country->code }}"
                class="country__option"
                role="option"
                data-code="{{ $country->code }}"
                data-name="{{ $country->name }}"
                @if ((string) $country->code === (string) ($current->code ?? '')) aria-selected="true" @else aria-selected="false" @endif
            >
                <x-dynamic-component :component="'flag-country-'.strtolower((string) $country->code)" class="country__flag" width="20" height="15" />
                <span>{{ $country->name }}</span>
            </li>
        @endforeach
    </ul>
    @if ($lock)
        <script>
            (function (root) {
                const control = root.querySelector('.country__control');
                const input = control.querySelector('[role="combobox"]');
                const picked = control.querySelector('.country__picked');
                const pickedName = picked.querySelector('.country__name');
                const clearBtn = control.querySelector('.country__clear');
                const hidden = root.querySelector('input[type="hidden"]');
                const list = root.querySelector('[role="listbox"]');
                const items = [...list.querySelectorAll('[role="option"]')];
                let active = -1;

                const visible = () => items.filter((li) => !li.classList.contains('is-hidden'));

                function showAll() {
                    items.forEach((li) => li.classList.remove('is-hidden'));
                    active = -1;
                    input.removeAttribute('aria-activedescendant');
                }

                function open() {
                    list.hidden = false;
                    input.setAttribute('aria-expanded', 'true');
                }

                function close() {
                    list.hidden = true;
                    input.setAttribute('aria-expanded', 'false');
                    active = -1;
                    input.removeAttribute('aria-activedescendant');
                }

                function setActive(index) {
                    const rows = visible();
                    items.forEach((li) => li.classList.remove('is-active'));
                    if (rows.length === 0) {
                        active = -1;
                        input.removeAttribute('aria-activedescendant');
                        return;
                    }
                    active = (index + rows.length) % rows.length;
                    rows[active].classList.add('is-active');
                    input.setAttribute('aria-activedescendant', rows[active].id);
                    rows[active].scrollIntoView({ block: 'nearest' });
                }

                function choose(li) {
                    input.value = '';
                    hidden.value = li.dataset.code;
                    hidden.dispatchEvent(new Event('change', { bubbles: true }));
                    const flag = li.querySelector('.country__flag').cloneNode(true);
                    const old = picked.querySelector('.country__flag');
                    if (old) old.replaceWith(flag);
                    else picked.insertBefore(flag, pickedName);
                    pickedName.textContent = li.dataset.name;
                    picked.hidden = false;
                    input.hidden = true;
                    clearBtn.hidden = false;
                    items.forEach((item) => item.setAttribute('aria-selected', item === li ? 'true' : 'false'));
                    showAll();
                    close();
                }

                function filter() {
                    const query = input.value.trim().toLowerCase();
                    items.forEach((li) => {
                        const haystack = (li.dataset.name + ' ' + li.dataset.code).toLowerCase();
                        li.classList.toggle('is-hidden', query !== '' && !haystack.includes(query));
                    });
                    active = -1;
                    input.removeAttribute('aria-activedescendant');
                }

                function search() {
                    hidden.value = '';
                    hidden.dispatchEvent(new Event('change', { bubbles: true }));
                    input.value = '';
                    input.hidden = false;
                    picked.hidden = true;
                    clearBtn.hidden = true;
                    items.forEach((item) => item.setAttribute('aria-selected', 'false'));
                    showAll();
                    open();
                    input.focus();
                }

                input.addEventListener('focus', () => { showAll(); open(); input.select(); });
                input.addEventListener('click', () => { if (list.hidden) { showAll(); open(); } });
                input.addEventListener('input', () => { hidden.value = ''; filter(); open(); });
                input.addEventListener('keydown', (event) => {
                    if (event.key === 'ArrowDown') { event.preventDefault(); open(); setActive(active + 1); }
                    else if (event.key === 'ArrowUp') { event.preventDefault(); open(); setActive(active < 0 ? -1 : active - 1); }
                    else if (event.key === 'Enter' && !list.hidden) {
                        event.preventDefault();
                        const rows = visible();
                        if (rows.length) choose(rows[active < 0 ? 0 : active]);
                    } else if (event.key === 'Escape') close();
                });
                input.addEventListener('blur', () => {
                    const query = input.value.trim().toLowerCase();
                    const match = items.find((li) => li.dataset.name.toLowerCase() === query || li.dataset.code.toLowerCase() === query);
                    if (match) choose(match);
                    else if (hidden.value === '') input.value = '';
                    close();
                });
                clearBtn.addEventListener('click', search);
                list.addEventListener('mousedown', (event) => {
                    const li = event.target.closest('[role="option"]');
                    if (!li) return;
                    event.preventDefault();
                    choose(li);
                });
                document.addEventListener('mousedown', (event) => { if (!root.contains(event.target)) close(); });
            })(document.currentScript.parentElement);
        </script>
    @else
        <script>
            (function (root) {
                const toggle = root.querySelector('.country__toggle');
                const picked = toggle.querySelector('.country__picked');
                const pickedName = picked.querySelector('.country__name');
                const hidden = root.querySelector('input[type="hidden"]');
                const list = root.querySelector('[role="listbox"]');
                const items = [...list.querySelectorAll('[role="option"]')];

                function close() {
                    list.hidden = true;
                    toggle.setAttribute('aria-expanded', 'false');
                }

                toggle.addEventListener('click', () => {
                    const willOpen = list.hidden;
                    list.hidden = !willOpen;
                    toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                });
                toggle.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
                list.addEventListener('click', (event) => {
                    const li = event.target.closest('[role="option"]');
                    if (!li) return;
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
    @endif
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
    .country__picked[hidden], .country__input[hidden], .country__clear[hidden] { display: none; }
    .country__input {
        flex: 1; min-width: 0; width: 100%; border: 0; padding: 0; outline: none; background: transparent; font: inherit;
    }
    .country__name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .country__clear {
        flex: none; margin-left: auto; border: 0; background: none; padding: 0 .15rem; cursor: pointer; line-height: 1; font: inherit; font-size: 1.25rem;
    }
    .country__clear:focus { outline: none; }
    .country__list {
        position: absolute; z-index: 20; top: calc(100% + .25rem); left: 0; right: 0;
        max-height: 16rem; margin: 0; padding: .25rem; overflow: auto; list-style: none;
        background: #fff; border: 1px solid #d4d4d4; border-radius: .5rem;
        box-shadow: 0 8px 24px rgb(0 0 0 / .08);
    }
    .country__option { display: flex; align-items: center; gap: .5rem; padding: .4rem .5rem; border-radius: .35rem; cursor: pointer; }
    .country__option.is-hidden { display: none; }
    .country__option.is-active, .country__option:hover { background: #f4f4f5; }
    .country__flag { width: 1.25rem; height: 1rem; flex: none; }
</style>
