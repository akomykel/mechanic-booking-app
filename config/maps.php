<?php

return [

    /*
     | Which map service to use:
     |   'osm'    - OpenStreetMap + OSRM road routing. FREE, no account or key needed (default).
     |   'google' - Google Maps. Needs GOOGLE_MAPS_API_KEY (see README) and gives traffic-aware driving times.
     | If 'google' is chosen but no key is set, the app quietly falls back to 'osm'.
     */
    'provider' => env('MAPS_PROVIDER', 'osm'),

    'google_key' => env('GOOGLE_MAPS_API_KEY'),

    // Used to find addresses (geocoding) - keeps results inside your country.
    'country_code' => env('MAPS_COUNTRY_CODE', 'ph'),
    'country_name' => env('MAPS_COUNTRY_NAME', 'Philippines'),

    // Where maps are centred when there is nothing to show yet (default: Davao City).
    'center' => [(float) env('MAPS_CENTER_LAT', 7.0731), (float) env('MAPS_CENTER_LNG', 125.6128)],
];
