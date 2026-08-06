@props(['message' => null])

{{--
    What just happened.

    The dashboard used to acknowledge nothing: you promoted a baseline, the page
    re-rendered, and you inferred it had worked from the numbers moving.

    An inline banner rather than a toast, matching Vizra Cloud — which has no
    toast system either. A toast would mean a JS event bus and a queue in a
    package that ships one compiled stylesheet and no bundle of its own, to say
    something that is not urgent and should stay readable.
--}}
@if ($message)
    <div class="mb-5 flex items-start gap-2.5 rounded-ctl border border-pass-edge bg-pass-soft px-4 py-3 text-ui text-ink"
         role="status">
        <span class="text-pass" aria-hidden="true">&check;</span>
        <span>{{ $message }}</span>
    </div>
@endif
