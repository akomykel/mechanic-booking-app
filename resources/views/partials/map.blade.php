{{-- Usage: @include('partials.map', ['id' => 'mymap', 'points' => $points, 'missing' => [...names without a location], 'height' => 360]) --}}
@php $mapId = $id ?? 'map'; @endphp
@if(count($points) === 0)
    <div class="alert alert-light border small mb-0">
        No map yet - no saved map location was found.
        @if(!empty($missing)) Missing: {{ implode(', ', $missing) }}. @endif
        Locations are found automatically from the address; you can also set one in <a href="{{ route('profile.edit') }}">Profile / Settings</a>.
    </div>
@else
    @include('partials.mapkit')
    <div id="{{ $mapId }}" style="height: {{ $height ?? 360 }}px" class="rounded border"></div>
    <div id="{{ $mapId }}-summary" class="small mt-2"></div>
    @if(!empty($missing))
        <div class="small text-muted mt-1">Not shown (no saved location): {{ implode(', ', $missing) }}.</div>
    @endif
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            MapKit.render(@json($mapId), { points: @json($points), summaryEl: @json($mapId . '-summary') });
        });
    </script>
@endif
