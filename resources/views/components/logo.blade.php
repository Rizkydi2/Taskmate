@props(['ukuran' => 'h-10 w-10'])

<span>
    <img src="{{ asset('images/ikontaskmate.png') }}"
     alt="Logo TaskMate"
     width="256" height="256"
     decoding="async"
     {{ $attributes->merge(['class' => "$ukuran shrink-0 object-contain"]) }}>
</span>