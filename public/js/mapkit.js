/*
 * MapKit - one small wrapper around two map services:
 *   - "osm"    : OpenStreetMap tiles (Leaflet) + OSRM road routing  (free, no key)
 *   - "google" : Google Maps JavaScript API + Directions (needs a key, includes live traffic)
 * The choice comes from config/maps.php (window.MAPS is filled in by partials/mapkit.blade.php).
 *
 * MapKit.render(elementId, {
 *     points:    [{lat, lng, label, kind, title, html, color, route}],   route:true = part of the road route, in order
 *     summaryEl: id of an element that receives "road distance / driving time" text,
 *     pick:      {lat, lng, onChange(lat, lng)}                          draggable pin that can be moved by clicking
 * })  ->  Promise of {setPick(lat, lng), clearPick()}
 */
(function () {
    const cfg = Object.assign({ provider: 'osm', googleKey: '', center: [7.0731, 125.6128] }, window.MAPS || {});

    const COLORS = {
        mechanic: '#0d6efd', client: '#198754', stop: '#198754', request: '#6c757d',
        job: '#6c757d', pick: '#dc3545',
    };

    const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) =>
        ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const fmtMin = (m) => {
        m = Math.round(m);
        if (m < 1) return '< 1 min';
        const h = Math.floor(m / 60), r = m % 60;
        return (h ? h + ' h ' : '') + (r || !h ? r + ' min' : '').trim();
    };

    const colorOf = (p) => p.color || COLORS[p.kind] || '#0d6efd';

    function showSummary(box, stops, legs, source) {
        if (!box) return;
        const km = legs.reduce((a, l) => a + l.km, 0);
        const min = legs.reduce((a, l) => a + l.min, 0);
        let html = '<div><strong>Road distance:</strong> ' + km.toFixed(1) + ' km &middot; <strong>driving time:</strong> about '
            + fmtMin(min) + ' <span class="text-muted">(' + esc(source) + ')</span></div>';
        if (legs.length > 1) {
            html += '<ol class="mb-0 ps-3">' + legs.map((l, i) =>
                '<li>' + esc(stops[i].title) + ' &rarr; ' + esc(stops[i + 1].title) + ': ' + l.km.toFixed(1) + ' km &middot; ' + fmtMin(l.min) + '</li>'
            ).join('') + '</ol>';
        }
        box.innerHTML = html;
    }

    function showNote(box, text) {
        if (box) box.innerHTML = '<span class="text-muted">' + esc(text) + '</span>';
    }

    // ------------------------------------------------------------------ loading
    let loader = null;

    function loadLeaflet() {
        return new Promise((resolve, reject) => {
            if (window.L) return resolve();
            const css = document.createElement('link');
            css.rel = 'stylesheet';
            css.href = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css';
            document.head.appendChild(css);
            const s = document.createElement('script');
            s.src = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js';
            s.onload = resolve;
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    function loadGoogle() {
        return new Promise((resolve, reject) => {
            if (window.google && window.google.maps) return resolve();
            window.__mapkitReady = resolve;
            const s = document.createElement('script');
            s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(cfg.googleKey) + '&callback=__mapkitReady';
            s.async = true;
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    function load() {
        if (!loader) loader = cfg.provider === 'google' ? loadGoogle() : loadLeaflet();
        return loader;
    }

    async function render(elId, opts) {
        opts = opts || {};
        const el = document.getElementById(elId);
        if (!el) return null;
        const summary = opts.summaryEl ? document.getElementById(opts.summaryEl) : null;

        try {
            await load();
        } catch (e) {
            el.innerHTML = '<div class="p-3 text-muted small">The map could not be loaded. Check your internet connection'
                + (cfg.provider === 'google' ? ' and your Google Maps key.' : '.') + '</div>';
            return null;
        }

        return cfg.provider === 'google' ? renderGoogle(el, summary, opts) : renderLeaflet(el, summary, opts);
    }

    // ------------------------------------------------------------------ Leaflet / OpenStreetMap
    function leafletIcon(p) {
        const size = p.kind === 'job' ? 22 : 30;
        return L.divIcon({
            className: '',
            iconSize: [size, size],
            iconAnchor: [size / 2, size / 2],
            popupAnchor: [0, -size / 2],
            html: '<div style="width:' + size + 'px;height:' + size + 'px;line-height:' + (size - 4) + 'px;border-radius:50%;background:'
                + colorOf(p) + ';color:#fff;font-weight:700;font-size:12px;text-align:center;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.6)">'
                + esc(p.label) + '</div>',
        });
    }

    async function renderLeaflet(el, summary, opts) {
        const map = L.map(el).setView(cfg.center, 11);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);

        const bounds = [];
        (opts.points || []).forEach((p) => {
            const m = L.marker([p.lat, p.lng], { icon: leafletIcon(p), title: p.title || '' }).addTo(map);
            if (p.html) m.bindPopup(p.html);
            bounds.push([p.lat, p.lng]);
        });

        // ---- draggable "pick" pin (profile page)
        let pin = null;
        const handle = {
            setPick(lat, lng) {
                const pos = [lat, lng];
                if (!pin) {
                    pin = L.marker(pos, { draggable: true, icon: leafletIcon({ kind: 'pick', label: '★' }) }).addTo(map);
                    pin.on('dragend', () => {
                        const q = pin.getLatLng();
                        if (opts.pick && opts.pick.onChange) opts.pick.onChange(q.lat, q.lng);
                    });
                } else {
                    pin.setLatLng(pos);
                }
                map.setView(pos, Math.max(map.getZoom(), 16));
            },
            clearPick() {
                if (pin) { map.removeLayer(pin); pin = null; }
            },
        };

        if (opts.pick) {
            map.on('click', (e) => {
                handle.setPick(e.latlng.lat, e.latlng.lng);
                if (opts.pick.onChange) opts.pick.onChange(e.latlng.lat, e.latlng.lng);
            });
            if (opts.pick.lat != null && opts.pick.lng != null) handle.setPick(opts.pick.lat, opts.pick.lng);
        }

        if (bounds.length) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
        setTimeout(() => map.invalidateSize(), 250);

        // ---- road route (OSRM) through the points flagged route:true, in order
        const stops = (opts.points || []).filter((p) => p.route);
        if (stops.length > 1) {
            const straight = (msg) => {
                L.polyline(stops.map((p) => [p.lat, p.lng]), { color: '#6c757d', weight: 3, dashArray: '6 8' }).addTo(map);
                showNote(summary, msg);
            };
            try {
                const coords = stops.map((p) => p.lng + ',' + p.lat).join(';');
                const res = await fetch('https://router.project-osrm.org/route/v1/driving/' + coords + '?overview=full&geometries=geojson');
                const data = await res.json();
                if (data.code === 'Ok' && data.routes.length) {
                    L.geoJSON(data.routes[0].geometry, { style: { color: '#0d6efd', weight: 5, opacity: 0.75 } }).addTo(map);
                    showSummary(summary, stops, data.routes[0].legs.map((l) => ({ km: l.distance / 1000, min: l.duration / 60 })),
                        'OpenStreetMap road routing - no live traffic');
                } else {
                    straight('No road route could be found - the dashed line is a straight line.');
                }
            } catch (e) {
                straight('The routing service is unavailable right now - the dashed line is a straight line.');
            }
        }

        return handle;
    }

    // ------------------------------------------------------------------ Google Maps
    function googleIcon(p) {
        return {
            path: google.maps.SymbolPath.CIRCLE,
            scale: p.kind === 'job' ? 11 : 15,
            fillColor: colorOf(p),
            fillOpacity: 1,
            strokeColor: '#fff',
            strokeWeight: 2,
        };
    }

    function renderGoogle(el, summary, opts) {
        const map = new google.maps.Map(el, {
            center: { lat: cfg.center[0], lng: cfg.center[1] },
            zoom: 11,
            streetViewControl: false,
            mapTypeControl: false,
        });

        const bounds = new google.maps.LatLngBounds();
        const info = new google.maps.InfoWindow();

        (opts.points || []).forEach((p) => {
            const marker = new google.maps.Marker({
                position: { lat: p.lat, lng: p.lng },
                map,
                title: p.title || '',
                icon: googleIcon(p),
                label: { text: String(p.label == null ? '' : p.label), color: '#fff', fontWeight: 'bold', fontSize: '12px' },
            });
            if (p.html) marker.addListener('click', () => { info.setContent(p.html); info.open(map, marker); });
            bounds.extend(marker.getPosition());
        });

        // ---- draggable "pick" pin
        let pin = null;
        const handle = {
            setPick(lat, lng) {
                const pos = { lat, lng };
                if (!pin) {
                    pin = new google.maps.Marker({
                        position: pos, map, draggable: true, icon: googleIcon({ kind: 'pick' }),
                        label: { text: '★', color: '#fff', fontWeight: 'bold' },
                    });
                    pin.addListener('dragend', () => {
                        const q = pin.getPosition();
                        if (opts.pick && opts.pick.onChange) opts.pick.onChange(q.lat(), q.lng());
                    });
                } else {
                    pin.setPosition(pos);
                }
                map.panTo(pos);
                if (map.getZoom() < 16) map.setZoom(16);
            },
            clearPick() {
                if (pin) { pin.setMap(null); pin = null; }
            },
        };

        if (opts.pick) {
            map.addListener('click', (e) => {
                handle.setPick(e.latLng.lat(), e.latLng.lng());
                if (opts.pick.onChange) opts.pick.onChange(e.latLng.lat(), e.latLng.lng());
            });
            if (opts.pick.lat != null && opts.pick.lng != null) handle.setPick(opts.pick.lat, opts.pick.lng);
        }

        if (!bounds.isEmpty()) {
            map.fitBounds(bounds);
            google.maps.event.addListenerOnce(map, 'idle', () => { if (map.getZoom() > 15) map.setZoom(15); });
        }

        // ---- road route with live traffic (Directions API)
        const stops = (opts.points || []).filter((p) => p.route);
        if (stops.length > 1) {
            const ll = (p) => ({ lat: p.lat, lng: p.lng });
            const straight = (msg) => {
                new google.maps.Polyline({ path: stops.map(ll), map, strokeColor: '#6c757d', strokeOpacity: 0.8, strokeWeight: 3 });
                showNote(summary, msg);
            };

            new google.maps.DirectionsService().route({
                origin: ll(stops[0]),
                destination: ll(stops[stops.length - 1]),
                waypoints: stops.slice(1, -1).map((p) => ({ location: ll(p), stopover: true })),
                travelMode: google.maps.TravelMode.DRIVING,
                drivingOptions: { departureTime: new Date(), trafficModel: google.maps.TrafficModel.BEST_GUESS },
            }, (result, status) => {
                if (status === 'OK') {
                    new google.maps.DirectionsRenderer({ map, directions: result, suppressMarkers: true });
                    let traffic = false;
                    const legs = result.routes[0].legs.map((l) => {
                        if (l.duration_in_traffic) traffic = true;
                        return { km: l.distance.value / 1000, min: (l.duration_in_traffic || l.duration).value / 60 };
                    });
                    showSummary(summary, stops, legs, traffic ? 'Google Maps - with current traffic' : 'Google Maps');
                } else {
                    straight('Google could not find a road route (' + status + '). Check that the Directions API is enabled for your key.');
                }
            });
        }

        return Promise.resolve(handle);
    }

    window.MapKit = { render };
})();
