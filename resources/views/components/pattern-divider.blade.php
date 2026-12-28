@props([
    'variant' => 'pink', // pink, yellow, dark, purple
    'flip' => false,
])

@php
    $bgClass = match ($variant) {
        'yellow' => 'bg-hf-yellow-400 border-hf-purple-900',
        'dark', 'purple' => 'bg-hf-purple-900 border-hf-purple-900',
        default => 'bg-hf-pink-500 border-hf-purple-900',
    };

    $textColor = match ($variant) {
        'yellow' => 'text-hf-purple-900',
        'dark', 'purple' => 'text-hf-yellow-400',
        default => 'text-white',
    };

    $flipClass = $flip ? 'rotate-180' : '';
@endphp

<div {{ $attributes->merge(['class' => "w-full overflow-hidden border-y-4 border-hf-purple-900 $bgClass $flipClass shadow-hard-sm"]) }}>
    <div class="h-8 md:h-10 w-full flex items-center justify-between px-4 sm:px-8 bg-hf-pattern" style="background-size: 40px 40px;">
        <div class="flex w-full justify-between items-center {{ $textColor }} font-display text-xs sm:text-sm tracking-widest uppercase select-none">
            <span class="inline-flex items-center gap-1.5">
                HARFEST {{ harfest_year() }}
            </span>
            <span class="hidden md:inline-flex items-center gap-1.5">
                HARKAT NEGERI FEST
            </span>
            <span class="inline-flex items-center gap-1.5">
                LIVE MUSIC FESTIVAL
            </span>
            <span class="hidden lg:inline-flex items-center gap-1.5">
                GET YOUR TICKETS NOW
            </span>
        </div>
    </div>
</div>
