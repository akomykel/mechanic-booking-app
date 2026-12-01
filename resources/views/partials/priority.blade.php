@php
    $colors = ['low' => 'bg-secondary', 'normal' => 'bg-info text-dark', 'high' => 'bg-warning text-dark', 'urgent' => 'bg-danger'];
@endphp
<span class="badge {{ $colors[$value] ?? 'bg-secondary' }}">{{ \App\Models\Booking::PRIORITIES[$value] ?? ucfirst((string) $value) }}</span>
