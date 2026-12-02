@props(['accent' => false])

<div {{ $attributes->merge(['class' => 'siskedo-card p-6']) }}>
    @if ($accent)
        <div class="siskedo-accent-bar h-1 -mt-6 mb-6"></div>
    @endif
    {{ $slot }}
</div>
