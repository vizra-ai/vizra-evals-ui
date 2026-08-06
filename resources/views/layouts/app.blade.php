<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Evals' }}</title>

    {{-- Chillax and JetBrains Mono are embedded in the stylesheet, so the
         dashboard makes no third-party request and works offline. --}}
    <link rel="stylesheet" href="{{ \Vizra\EvalsUi\EvalsUi::cssUrl() }}">

    {{-- Dark-only, like Vizra Cloud. Declared so form controls, scrollbars
         and the like render dark rather than defaulting to light chrome. --}}
    <meta name="color-scheme" content="dark">

    @livewireStyles
</head>
<body class="min-h-full bg-page text-ink">
    {{--
        Same chrome as Vizra Cloud — sticky, backdrop-blurred, 56px, one
        hairline rule — so the dashboard reads as part of the same product.

        The *contents* deliberately differ. This package installs into other
        people's Laravel apps, so marketing nav (Features / Pricing / Blog)
        would be nonsense here. What a dashboard needs in its top bar is where
        it is, how to get help, and which environment it is pointed at.
    --}}
    <header class="sticky top-0 z-50 border-b border-hairline bg-raised/[0.78] backdrop-blur-[14px]">
        {{--
            56px and 1180px, both matching Vizra Cloud exactly. The two headers
            already shared the sticky/blurred/hairline treatment; these were the
            last numbers that disagreed, and a dashboard that is visibly taller
            and wider than the hosted one reads as a different product before a
            word is read.
        --}}
        {{-- `sm:px-8` matches <main> below, not the `sm:px-6` a header usually
             gets. The two are the same measure, so the logo has to sit directly
             above the page title rather than 8px to its left — a misalignment
             that is small, permanent, and visible on every screen. --}}
        <div class="mx-auto flex h-14 max-w-[1180px] items-center gap-2 px-4 sm:px-8">
            {{--
                The lockup alone.

                There used to be the word "evals" beside it, set in mono. Two
                things were wrong with that. Mono means *machine value*
                everywhere else here — run ids, scores, model names — and a
                product name is not one, so it read as a code token wedged
                against a designed wordmark. And it had become the third thing
                on screen saying the same word, after the tab row and the page
                title directly beneath it.

                Vizra Cloud dropped its own "cloud" word for the same reason
                once its switchers carried the context.
            --}}
            <a href="{{ route('evals-ui.dashboard') }}" wire:navigate
               class="flex items-center transition-opacity hover:opacity-90">
                <x-evals-ui::logo class="h-auto w-[92px] shrink-0 text-ink"/>
            </a>

            {{--
                Which environment this dashboard is pointed at — the one piece
                of context a single-tenant install genuinely has, and worth
                knowing before you read a score.

                No separator now that it stands alone: a slash implies a
                hierarchy, and there is only one thing here.

                Deliberately not a dropdown either. Cloud's chevron means "this
                switches"; there is nothing to switch to, and an affordance that
                does nothing is worse than none.
            --}}
            <span class="ml-3 hidden rounded-tag bg-inset px-2 py-1 font-mono text-tiny text-muted sm:inline"
                  title="Application environment">{{ app()->environment() }}</span>

            <div class="ml-auto flex items-center gap-2">
                {{--
                    A button dressed as a field. The real input lives in the
                    overlay, so there is only ever one place text goes — a field
                    here that hands off to another field is where the first
                    keystroke gets lost.
                --}}
                <button type="button" x-data x-on:click="$dispatch('open-search')"
                        class="hidden items-center gap-2 rounded-ctl border border-hairline bg-surface px-3 py-1.5 text-small text-faint transition-colors hover:border-hairline hover:text-muted md:flex md:w-56"
                        aria-label="Search suites and runs">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <circle cx="7" cy="7" r="4.25" stroke="currentColor" stroke-width="1.4"/>
                        <path d="M10.5 10.5L14 14" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                    </svg>
                    <span class="truncate">Search suites and runs</span>
                    <span class="ml-auto font-mono text-tiny">&#8984;K</span>
                </button>

                <a href="https://docs.vizra.ai/evals/dashboard" target="_blank" rel="noopener"
                   class="hidden px-2 py-1.5 text-small text-muted transition-colors hover:text-ink sm:inline-flex">Docs</a>

                <a href="https://github.com/vizra-ai/vizra-evals" target="_blank" rel="noopener" title="vizra/evals on GitHub"
                   class="hidden px-2 py-1.5 text-small text-muted transition-colors hover:text-ink sm:inline-flex">GitHub</a>

                {{--
                    Outlined, not solid violet.

                    Solid violet is the *primary action* treatment in Vizra
                    Cloud, and borrowing it here made a cross-sell the loudest
                    pixel on a dashboard whose real actions are "run evaluation"
                    and "set baseline". This runs inside somebody else's Laravel
                    app, in front of a developer who already has the free thing
                    working — quieter is both more honest about its priority and
                    more likely to land with that audience.

                    The accent returns on hover, so it is still clearly the way
                    to the hosted product rather than a third outbound link.
                --}}
                <a href="https://vizra.ai/cloud" target="_blank" rel="noopener"
                   class="ml-1 hidden items-center gap-1.5 rounded-ctl border border-hairline px-3.5 py-1.5 text-small font-medium text-muted transition-colors hover:border-accent hover:text-ink md:inline-flex"
                   title="Hosted evals for teams — shared history, dashboards and CI reporting">
                    Vizra Cloud
                    <svg class="h-3 w-3" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                        <path d="M4 3h5v5M9 3L3 9" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>
        </div>

        {{--
            The sections.

            Built after the screens, not before: a tab advertises a sibling
            section, and one pointing at something unbuilt is a promise the app
            cannot keep.

            Three, matching what this package actually is. Cloud additionally
            has Baselines, Usage and Settings; here a baseline is one column of
            the suites table, spend is on every run already, and the settings
            are a published PHP file.

            `pb-px` and `overflow-y-hidden` are both load-bearing. Setting only
            `overflow-x-auto` does not leave the other axis alone — `visible`
            computes to `auto` when one axis is not visible — so the active
            tab's `-mb-px`, one pixel putting its underline on the header rule,
            was enough to put a scrollbar on the navigation.
        --}}
        @php
            $sections = [
                ['label' => 'Overview', 'url' => route('evals-ui.dashboard'), 'active' => request()->routeIs('evals-ui.dashboard')],
                ['label' => 'Suites', 'url' => route('evals-ui.suites.index'), 'active' => request()->routeIs('evals-ui.suites.*')],
                ['label' => 'Runs', 'url' => route('evals-ui.runs.index'), 'active' => request()->routeIs('evals-ui.runs.*') || request()->routeIs('evals-ui.compare')],
            ];
        @endphp

        <nav class="mx-auto flex max-w-[1180px] gap-7 overflow-x-auto overflow-y-hidden px-4 pb-px pt-1 sm:px-8"
             aria-label="Sections">
            @foreach ($sections as $section)
                <a href="{{ $section['url'] }}" wire:navigate
                   @if ($section['active']) aria-current="page" @endif
                   class="-mb-px whitespace-nowrap border-b-2 pb-3 text-ui transition-colors
                          {{ $section['active']
                                ? 'border-ink text-ink'
                                : 'border-transparent text-muted hover:text-ink' }}">
                    {{ $section['label'] }}
                </a>
            @endforeach
        </nav>
    </header>

    <main class="mx-auto max-w-[1180px] px-4 py-8 sm:px-8">
        {{ $slot }}
    </main>

    {{-- Outside the header on purpose: see the note in the component. --}}
    <livewire:evals-ui.search-palette/>

    @livewireScripts
</body>
</html>
