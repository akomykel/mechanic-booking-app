@once
    <script>window.MAPS = @json(\App\Support\Maps::jsConfig());</script>
    <script src="{{ asset('js/mapkit.js') }}"></script>
@endonce
