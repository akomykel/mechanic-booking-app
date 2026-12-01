@php $n = max(0, min(5, (int) round($value ?? 0))); @endphp
<span class="text-warning" title="{{ $n }} / 5">{{ str_repeat('★', $n) }}{{ str_repeat('☆', 5 - $n) }}</span>
