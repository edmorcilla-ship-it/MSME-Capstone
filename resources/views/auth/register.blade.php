@extends('layouts.app', ['title' => 'Create account', 'mainClass' => 'registration-main'])

@section('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        .nav, main.registration-main { width: min(100% - 24px, 1040px); }
        main.registration-main { padding: clamp(20px, 5vh, 48px) 0; }
        .registration-card { width: min(100%, 500px); }
        .fixed-province { display: flex; align-items: center; min-height: 43px; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; background: #f3f6fb; color: #5e6b80; }
        .registration-map { width: 100%; height: clamp(200px, 40vh, 320px); border: 1px solid #cbd4e2; border-radius: 8px; }
        .registration-location-actions { display: flex; gap: 12px; margin-top: 12px; }
        .registration-location-button { flex: 1; min-width: 0; min-height: 46px; }
        .registration-submit { width: 100%; min-height: 46px; }
        @media (max-width: 480px) {
            .nav { align-items: flex-start; flex-direction: column; gap: 10px; padding: 14px 0; }
            .nav-links { width: 100%; justify-content: flex-start; }
            main.registration-main { padding: 16px 0 28px; }
            .registration-card { padding: 18px 16px; border-radius: 12px; }
            .registration-card h1 { font-size: 28px; }
            .registration-location-actions { flex-direction: column; }
            .registration-location-button { width: 100%; }
        }
    </style>
@endsection

@section('content')
    <section class="card narrow registration-card">
        <h1>Create your account</h1>
        <p>New accounts start with standard user access.</p>
        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <h2 style="margin: 24px 0 0; font-size: 16px;">Business Owner</h2>

            <label for="given_name">Given Name</label>
            <input id="given_name" name="given_name" type="text" value="{{ old('given_name') }}" pattern="[A-Za-z\s]+" title="Enter letters only" autocomplete="given-name" required autofocus>

            <label for="last_name">Last Name</label>
            <input id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" pattern="[A-Za-z\s]+" title="Enter letters only" autocomplete="family-name" required>

            <label for="suffix">Suffix <span class="muted">(Optional)</span></label>
            <select id="suffix" name="suffix">
                <option value="">No suffix</option>
                @foreach (['Jr.', 'Sr.', 'II', 'III', 'IV', 'V'] as $suffix)
                    <option value="{{ $suffix }}" @selected(old('suffix') === $suffix)>{{ $suffix }}</option>
                @endforeach
            </select>

            <label for="business_name">Business Name</label>
            <input id="business_name" name="business_name" type="text" value="{{ old('business_name') }}" autocomplete="organization" required>

            <label for="mobile_number">Mobile Number</label>
            <input id="mobile_number" name="mobile_number" type="tel" value="{{ old('mobile_number') }}" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" title="Enter exactly 11 digits" autocomplete="tel" required>

            <h2 style="margin: 24px 0 0; font-size: 16px;">Business Location</h2>

            <label id="province-label">Province</label>
            <div class="fixed-province" role="textbox" aria-labelledby="province-label" aria-readonly="true">Tarlac (fixed)</div>
            <input name="province" type="hidden" value="Tarlac">

            <label for="municipality">Municipality</label>
            <select id="municipality" name="municipality" autocomplete="address-level2" required>
                <option value="">Select a municipality</option>
                @foreach ($localities as $municipality => $barangays)
                    <option value="{{ $municipality }}" @selected(old('municipality') === $municipality)>{{ $municipality }}</option>
                @endforeach
            </select>

            <label for="barangay">Barangay</label>
            <select id="barangay" name="barangay" required disabled>
                <option value="">Select a municipality first</option>
            </select>

            <label>Pin your business location</label>
            <p class="muted" style="margin: 4px 0 10px; font-size: 13px;">Click the map to place the pin, or drag it to the correct spot.</p>
            <div id="business-location-map" class="registration-map" role="application" aria-label="Map for choosing your business location" tabindex="0"></div>
            <div class="registration-location-actions">
                <button id="use-current-location" class="secondary registration-location-button" type="button">Use my current location</button>
                <button id="use-business-location" class="registration-location-button" type="button">Use my business location</button>
            </div>
            <p id="location-status" class="muted" role="status" aria-live="polite" style="margin: 8px 0 0; font-size: 13px;">Choose a location on the map or use your current location.</p>
            <p class="muted" style="margin: 4px 0 0; font-size: 12px;">Using the business location option sends the selected Barangay and Municipality to OpenStreetMap for lookup.</p>
            <input id="latitude" name="latitude" type="hidden" value="{{ old('latitude') }}">
            <input id="longitude" name="longitude" type="hidden" value="{{ old('longitude') }}">
            <p class="muted" style="margin: 8px 0 0; font-size: 12px;">Map tiles provided by OpenStreetMap contributors.</p>

            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>

            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                <button class="password-toggle" type="button" aria-label="Show password" aria-controls="password" aria-pressed="false">
                    <svg class="password-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                    <svg class="password-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 6.1A10.8 10.8 0 0 1 12 6c6 0 9.5 6 9.5 6a16 16 0 0 1-2.1 2.8M6.2 6.2C3.8 8 2.5 12 2.5 12s3.5 6 9.5 6c1.2 0 2.3-.2 3.3-.6M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>

            <label for="password_confirmation">Confirm password</label>
            <div class="password-field">
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button class="password-toggle" type="button" aria-label="Show confirmed password" aria-controls="password_confirmation" aria-pressed="false">
                    <svg class="password-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                    <svg class="password-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 6.1A10.8 10.8 0 0 1 12 6c6 0 9.5 6 9.5 6a16 16 0 0 1-2.1 2.8M6.2 6.2C3.8 8 2.5 12 2.5 12s3.5 6 9.5 6c1.2 0 2.3-.2 3.3-.6M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>

            <div class="actions"><button class="registration-submit" type="submit">Create account</button></div>
        </form>
        <p>Already registered? <a href="{{ route('login') }}">Log in</a></p>
    </section>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (() => {
            const localities = @json($localities);
            const municipalitySelect = document.getElementById('municipality');
            const barangaySelect = document.getElementById('barangay');
            const previouslySelectedBarangay = @json(old('barangay'));

            const updateBarangays = (selectedBarangay = '') => {
                barangaySelect.replaceChildren();
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = municipalitySelect.value ? 'Select a barangay' : 'Select a municipality first';
                barangaySelect.append(placeholder);

                const barangays = localities[municipalitySelect.value] || [];
                barangays.forEach((name) => {
                    const option = document.createElement('option');
                    option.value = name;
                    option.textContent = name;
                    option.selected = name === selectedBarangay;
                    barangaySelect.append(option);
                });
                barangaySelect.disabled = barangays.length === 0;
            };

            municipalitySelect.addEventListener('change', () => updateBarangays());
            updateBarangays(previouslySelectedBarangay);

            const mapElement = document.getElementById('business-location-map');
            const latitudeInput = document.getElementById('latitude');
            const longitudeInput = document.getElementById('longitude');
            const locationButton = document.getElementById('use-current-location');
            const businessLocationButton = document.getElementById('use-business-location');
            const locationStatus = document.getElementById('location-status');
            const form = mapElement.closest('form');
            let map = null;
            let marker = null;

            const setLocation = (latitude, longitude, zoomToLocation = false) => {
                const position = [latitude, longitude];
                latitudeInput.value = latitude.toFixed(7);
                longitudeInput.value = longitude.toFixed(7);
                locationStatus.textContent = 'Business location selected.';

                if (!map) {
                    return;
                }

                if (!marker) {
                    marker = L.marker(position, { draggable: true }).addTo(map);
                    marker.on('dragend', () => {
                        const coordinates = marker.getLatLng();
                        latitudeInput.value = coordinates.lat.toFixed(7);
                        longitudeInput.value = coordinates.lng.toFixed(7);
                        locationStatus.textContent = 'Business location selected.';
                    });
                } else {
                    marker.setLatLng(position);
                }

                if (zoomToLocation) {
                    map.setView(position, 15);
                }
            };

            if (window.L) {
                map = L.map(mapElement).setView([15.48, 120.59], 10);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);
                map.on('click', (event) => setLocation(event.latlng.lat, event.latlng.lng));
            } else {
                mapElement.textContent = 'Map could not be loaded. You can still use your current location.';
                mapElement.style.display = 'grid';
                mapElement.style.placeItems = 'center';
            }

            const existingLatitude = Number(latitudeInput.value);
            const existingLongitude = Number(longitudeInput.value);
            if (latitudeInput.value && longitudeInput.value &&
                Number.isFinite(existingLatitude) && Number.isFinite(existingLongitude) &&
                existingLatitude >= -90 && existingLatitude <= 90 &&
                existingLongitude >= -180 && existingLongitude <= 180) {
                setLocation(existingLatitude, existingLongitude, true);
            }

            locationButton.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    locationStatus.textContent = 'Your browser does not support location access. Please choose a location on the map.';
                    return;
                }

                locationButton.disabled = true;
                businessLocationButton.disabled = true;
                locationStatus.textContent = 'Getting your current location...';
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        setLocation(position.coords.latitude, position.coords.longitude, true);
                        locationButton.disabled = false;
                        businessLocationButton.disabled = false;
                    },
                    (error) => {
                        const messages = {
                            1: 'Location permission was denied. Allow location access or choose a location on the map.',
                            2: 'Your current location is unavailable. Please choose a location on the map.',
                            3: 'Location request timed out. Please try again or choose a location on the map.'
                        };
                        locationStatus.textContent = messages[error.code] || 'Could not get your location. Please choose a location on the map.';
                        locationButton.disabled = false;
                        businessLocationButton.disabled = false;
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
                );
            });

            businessLocationButton.addEventListener('click', async () => {
                if (!municipalitySelect.value || !barangaySelect.value) {
                    locationStatus.textContent = 'Select a Municipality and Barangay before using your business location.';
                    return;
                }

                const query = [
                    barangaySelect.value,
                    municipalitySelect.value,
                    'Tarlac',
                    'Philippines'
                ].join(', ');
                const params = new URLSearchParams({
                    format: 'jsonv2',
                    limit: '1',
                    countrycodes: 'ph',
                    q: query
                });
                locationButton.disabled = true;
                businessLocationButton.disabled = true;
                locationStatus.textContent = 'Looking up the selected business location...';

                try {
                    let response;
                    try {
                        response = await fetch(`https://nominatim.openstreetmap.org/search?${params.toString()}`, {
                            headers: { Accept: 'application/json' },
                            referrerPolicy: 'strict-origin-when-cross-origin'
                        });
                    } catch {
                        locationStatus.textContent = 'Could not connect to OpenStreetMap. Choose a location on the map or use your current location.';
                        return;
                    }
                    if (!response.ok) {
                        locationStatus.textContent = 'OpenStreetMap could not look up this location right now. Choose a location on the map or use your current location.';
                        return;
                    }

                    let results;
                    try {
                        results = await response.json();
                    } catch {
                        locationStatus.textContent = 'OpenStreetMap returned an unreadable response. Choose a location on the map or use your current location.';
                        return;
                    }
                    if (!Array.isArray(results)) {
                        locationStatus.textContent = 'OpenStreetMap returned invalid location data. Choose a location on the map or use your current location.';
                        return;
                    }
                    if (results.length === 0) {
                        locationStatus.textContent = 'No matching business location was found. Choose a location on the map or use your current location.';
                        return;
                    }

                    const latitude = Number(results[0].lat);
                    const longitude = Number(results[0].lon);
                    if (!Number.isFinite(latitude) || !Number.isFinite(longitude) ||
                        latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
                        locationStatus.textContent = 'OpenStreetMap returned invalid location coordinates. Choose a location on the map or use your current location.';
                        return;
                    }

                    setLocation(latitude, longitude, true);
                    locationStatus.textContent = 'Approximate business location selected. Move the pin to the exact spot if needed.';
                } finally {
                    locationButton.disabled = false;
                    businessLocationButton.disabled = false;
                }
            });

            form.addEventListener('submit', (event) => {
                if (!latitudeInput.value || !longitudeInput.value) {
                    event.preventDefault();
                    locationStatus.textContent = 'Choose a business location on the map or use your current location before continuing.';
                    locationButton.focus();
                }
            });
        })();
    </script>
@endsection
