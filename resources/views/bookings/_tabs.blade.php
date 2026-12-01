@if(count($tabs) > 1)
    <ul class="nav nav-tabs mb-3">
        @foreach($tabs as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('bookings.index', ['tab' => $key]) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>
@else
    <p class="text-muted">{{ $tabs[$tab] }}</p>
@endif
