{{--
    The commit a run was taken against. Callers should render this only when
    `git_sha` is present rather than reserving a column of em-dashes for it.
--}}
@props(['run'])

@if ($run->git_sha === null)
    <span class="num text-faint">&mdash;</span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 font-mono text-tiny text-muted']) }}
          @if ($run->git_dirty) title="Working tree was dirty when this run started" @endif>
        {{ substr($run->git_sha, 0, 7) }}@if ($run->git_dirty)<span class="text-warn">*</span>@endif
        @if ($run->git_branch)
            <span class="text-faint">{{ $run->git_branch }}</span>
        @endif
    </span>
@endif
