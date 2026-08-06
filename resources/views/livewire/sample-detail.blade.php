@php
    // Land on the first non-passing sample — that's the one worth reading.
    $initial = $samples->search(fn ($sample) => $sample->status !== 'passed');
    $initial = $initial === false ? 0 : $initial;
@endphp

<div class="border-t border-hairline bg-inset px-4 pb-5 pt-4">
    <div class="rounded-card border border-hairline bg-surface p-5" x-data="{ active: {{ $initial }} }">
        <div class="mb-4 flex flex-wrap items-center gap-2.5">
            <span class="seg">
                @foreach ($samples as $sample)
                    <button type="button" x-on:click="active = {{ $loop->index }}"
                            :class="active === {{ $loop->index }} ? 'seg-item-active' : ''"
                            class="seg-item num !text-tiny {{ $sample->status === 'passed' ? '' : ($sample->status === 'error' ? '!text-warn' : '!text-fail') }}"
                            wire:key="tab-{{ $sample->id }}">
                        Sample {{ $sample->sample_index + 1 }} {{ $sample->status === 'passed' ? '✓' : '✕' }}
                    </button>
                @endforeach
            </span>

            @foreach ($samples as $sample)
                <span x-show="active === {{ $loop->index }}" @if ($loop->index !== $initial) x-cloak @endif
                      class="num ml-auto flex flex-wrap items-center gap-1 font-mono text-tiny text-faint"
                      wire:key="meta-{{ $sample->id }}">
                    @if ($sample->combo_key && $sample->combo_key !== '-'){{ $sample->combo_key }} &middot;@endif
                    @if ($sample->usage){{ number_format($sample->usage['prompt_tokens'] ?? 0) }}&rarr;{{ number_format($sample->usage['completion_tokens'] ?? 0) }} tok &middot;@endif
                    @if ($sample->cost !== null)${{ number_format($sample->cost, 4) }} &middot;@endif
                    <x-evals-ui::duration :ms="$sample->duration_ms"/>
                    @if ($sample->finish_reason)&middot; {{ $sample->finish_reason }}@endif
                    <x-evals-ui::score-badge :score="$sample->score" :meter="false" class="ml-1.5"/>
                </span>
            @endforeach
        </div>

        @foreach ($samples as $sample)
            <div x-show="active === {{ $loop->index }}" @if ($loop->index !== $initial) x-cloak @endif wire:key="s-{{ $sample->id }}">
                <div class="grid gap-3.5 lg:grid-cols-2">
                    <div class="space-y-3">
                        <x-evals-ui::code-block label="Input" :content="$sample->input" :lines="6"/>
                        @if ($sample->expected !== null)
                            <x-evals-ui::code-block label="Expected" :content="$sample->expected" :lines="4"/>
                        @endif
                        @if ($sample->error !== null)
                            <div>
                                <div class="eyebrow mb-1 !text-fail">Error</div>
                                <div class="rounded-row border border-fail-edge bg-fail-soft p-3 font-mono text-tiny">{{ $sample->error }}</div>
                            </div>
                        @endif
                    </div>
                    <div class="space-y-3">
                        @if ($sample->response_text !== null)
                            <div class="min-w-0">
                                <div class="eyebrow mb-1 flex items-center gap-1.5 {{ $sample->status === 'failed' ? '!text-fail' : '' }}">
                                    Response
                                    @if ($sample->status === 'failed')<span class="inline-block h-[5px] w-[5px] rounded-full bg-fail"></span>@endif
                                </div>
                                <div class="rounded-row {{ $sample->status === 'failed' ? 'bg-fail-soft' : 'bg-inset' }} p-3 text-ui leading-relaxed">
                                    <pre class="overflow-x-auto whitespace-pre-wrap break-words font-sans">{{ $sample->response_text }}</pre>
                                </div>
                            </div>
                        @endif
                        @if ($sample->structured_output !== null)
                            <x-evals-ui::code-block label="Structured output" :content="$sample->structured_output" :lines="8"/>
                        @endif
                        @if ($sample->tool_calls !== null && $sample->tool_calls !== [])
                            <x-evals-ui::code-block label="Tool calls" :content="$sample->tool_calls" :lines="8"/>
                        @endif
                    </div>
                </div>

                @if ($sample->assertionResults->isNotEmpty())
                    <div class="mt-4 flex flex-col gap-1">
                        <div class="eyebrow mb-1">Assertions</div>
                        @foreach ($sample->assertionResults as $assertion)
                            @php $failed = $assertion->status === 'failed'; @endphp
                            <div class="flex flex-col overflow-hidden rounded-row bg-inset" wire:key="a-{{ $assertion->id }}">
                                <div class="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 px-3 py-2.5 sm:grid-cols-[minmax(0,1fr)_minmax(0,180px)_minmax(0,180px)_56px]">
                                    <span class="flex min-w-0 items-center gap-2 text-ui">
                                        <span class="{{ $failed ? 'text-fail' : ($assertion->status === 'skipped' ? 'text-faint' : 'text-pass') }}">{{ $failed ? '✕' : ($assertion->status === 'skipped' ? '–' : '✓') }}</span>
                                        <span class="truncate font-mono text-small">{{ $assertion->name }}</span>
                                        <span class="flex-none text-micro text-faint">{{ $assertion->type === 'judge' ? 'judge' : 'deterministic' }}@if ($assertion->is_gate) &middot; gate @endif</span>
                                    </span>
                                    <span class="hidden truncate font-mono text-tiny text-muted sm:block" title="{{ $assertion->expected }}">{{ $assertion->expected ?? '—' }}</span>
                                    <span class="hidden truncate font-mono text-tiny text-faint sm:block" title="{{ $assertion->actual }}">{{ $assertion->actual ?? '—' }}</span>
                                    <span class="num text-right text-small {{ $failed ? 'text-fail' : 'text-pass' }}">
                                        @if ($assertion->score !== null){{ number_format($assertion->score, 2) }}@if ($assertion->weight != 1.0)<span class="text-faint">&times;{{ $assertion->weight }}</span>@endif @else &mdash;@endif
                                    </span>
                                </div>

                                @if (($assertion->message && $failed) || $assertion->judge_reasoning)
                                    <div class="px-3 pb-2.5">
                                        @if ($assertion->message && $failed)
                                            <div class="mb-1 text-tiny text-muted">{{ $assertion->message }}</div>
                                        @endif
                                        @if ($assertion->judge_reasoning)
                                            <details class="group/judge">
                                                <summary class="cursor-pointer select-none font-mono text-micro text-faint transition-colors hover:text-ink">
                                                    <span class="group-open/judge:hidden">judge reasoning</span><span class="hidden group-open/judge:inline">hide reasoning</span>
                                                </summary>
                                                <div class="mt-1.5 flex gap-3">
                                                    <span class="w-0.5 flex-none rounded-full bg-hairline"></span>
                                                    <p class="m-0 max-w-[92ch] text-ui leading-relaxed">{{ $assertion->judge_reasoning }}</p>
                                                </div>
                                            </details>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
