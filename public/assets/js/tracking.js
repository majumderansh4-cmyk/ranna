(function () {
    'use strict';

    const root = document.getElementById('trackingRoot');
    if (!root) return;

    const mapEl = document.getElementById('trackingMap');
    const statusEl = document.querySelector('[data-track-status]');
    const labelEl = document.querySelector('[data-track-label]');
    const partnerEl = document.querySelector('[data-track-partner]');
    const updatedEl = document.querySelector('[data-track-updated]');

    const orderId = root.dataset.orderId;
    const assignmentId = root.dataset.assignmentId || '';
    const trackingUrl = root.dataset.trackingUrl;
    const pusherKey = root.dataset.pusherKey;
    const cluster = root.dataset.pusherCluster || 'ap2';
    const scheme = root.dataset.pusherScheme || 'https';
    const destination = root.dataset.destinationLat && root.dataset.destinationLng
        ? [parseFloat(root.dataset.destinationLat), parseFloat(root.dataset.destinationLng)]
        : null;

    let map = null;
    let marker = null;
    let destinationMarker = null;
    let lastLocation = null;

    function initMap() {
        if (!mapEl || typeof L === 'undefined') return;

        const start = destination || [22.5726, 88.3639];
        map = L.map(mapEl, { scrollWheelZoom: false }).setView(start, 14);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);

        if (destination) {
            destinationMarker = L.marker(destination).addTo(map).bindPopup('Delivery address');
        }

        const initialLat = root.dataset.lat;
        const initialLng = root.dataset.lng;

        if (initialLat && initialLng) {
            setLocation(parseFloat(initialLat), parseFloat(initialLng));
        }
    }

    function setLocation(lat, lng) {
        if (!map) return;

        lastLocation = [lat, lng];

        const icon = L.divIcon({
            className: '',
            html: '<div style="background:#14532d;color:#fff;border-radius:999px;width:38px;height:38px;display:grid;place-items:center;font-size:18px;box-shadow:0 6px 16px rgba(0,0,0,.3);border:3px solid #fff">🛵</div>',
            iconSize: [38, 38],
            iconAnchor: [19, 19],
        });

        if (!marker) {
            marker = L.marker([lat, lng], { icon }).addTo(map).bindPopup('Delivery partner');
        } else {
            marker.setLatLng([lat, lng]);
        }

        const points = [[lat, lng]];
        if (destination) points.push(destination);
        if (points.length > 1) {
            map.fitBounds(L.latLngBounds(points).pad(0.35));
        } else {
            map.setView([lat, lng], 15);
        }
    }

    function applyPayload(data) {
        if (data.status && labelEl) {
            labelEl.textContent = data.label || data.status;
        }

        if (data.assignment && partnerEl) {
            partnerEl.textContent = data.assignment.partner
                ? `${data.assignment.partner}${data.assignment.phone ? ' · ' + data.assignment.phone : ''}`
                : 'Assigning a delivery partner';
        }

        if (data.location) {
            setLocation(parseFloat(data.location.latitude), parseFloat(data.location.longitude));
            if (updatedEl) {
                const when = data.location.recorded_at ? new Date(data.location.recorded_at) : new Date();
                updatedEl.textContent = 'Updated ' + when.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
            }
        }
    }

    async function poll() {
        try {
            const response = await fetch(trackingUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) return;
            applyPayload(await response.json());
        } catch (error) {
            /* silent — polling retries */
        }
    }

    function subscribe() {
        if (!pusherKey || !window.Echo) return;

        const channel = window.Echo.private(`orders.${orderId}`);

        channel.listen('.order.status', (event) => {
            if (statusEl) statusEl.textContent = event.label || event.status;
            if (labelEl) labelEl.textContent = event.label || event.status;
        });

        channel.listen('.delivery.assigned', (event) => {
            if (partnerEl) {
                partnerEl.textContent = event.delivery_partner
                    ? `${event.delivery_partner}${event.phone ? ' · ' + event.phone : ''}`
                    : 'Assigning a delivery partner';
            }
        });

        channel.listen('.delivery.location', (event) => {
            setLocation(parseFloat(event.latitude), parseFloat(event.longitude));
            if (updatedEl) {
                updatedEl.textContent = 'Updated ' + new Date(event.recorded_at).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
            }
        });
    }

    initMap();
    subscribe();
    poll();

    // Polling continues even without Pusher; Pusher just makes it instant.
    setInterval(poll, 20000);
})();
