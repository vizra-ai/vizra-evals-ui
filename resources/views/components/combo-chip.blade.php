{{--
    The provider/model a sample actually ran against.
--}}
@props(['combo'])

@if ($combo === '-' || $combo === null || $combo === '')
    <span {{ $attributes->merge(['class' => 'font-mono text-tiny text-faint']) }}>agent default</span>
@else
    <span {{ $attributes->merge(['class' => 'tag']) }}>{{ $combo }}</span>
@endif
