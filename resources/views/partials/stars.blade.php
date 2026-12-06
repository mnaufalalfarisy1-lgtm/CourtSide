@php
    $value = (int) round((float) ($rating ?? 0));
@endphp
<span class="text-warning" aria-label="Rating {{ $value }} dari 5">{{ str_repeat('★', $value) }}<span class="text-secondary opacity-25">{{ str_repeat('★', 5 - $value) }}</span></span>
