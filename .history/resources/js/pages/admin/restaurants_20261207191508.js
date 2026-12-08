const modal = document.querySelector('#restaurantModal');
const openBtn = document.querySelector('#openRestaurantForm');
const closeBtn = document.querySelector('#closeRestaurantForm');

if (modal && openBtn && closeBtn) {
    openBtn.addEventListener('click', () => {
        modal.classList.add('active');
    });

    closeBtn.addEventListener('click', () => {
        modal.classList.remove('active');
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.classList.remove('active');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            modal.classList.remove('active');
        }
    });
}

import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const mapElement = document.querySelector('#restaurantMap');
const latitudeInput = document.querySelector('#latitude');
const longitudeInput = document.querySelector('#longitude');

if (mapElement && latitudeInput && longitudeInput) {
    let map = null;
    let marker = null;

    function initializeMap() {
        if (mapElement.clientWidth === 0 || mapElement.clientHeight === 0) {
            return;
        }

        if (map) {
            map.invalidateSize();
            return;
        }

        map = L.map(mapElement).setView([40.1792, 44.4991], 13);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        map.on('click', (event) => {
            const { lat, lng } = event.latlng;

            latitudeInput.value = lat.toFixed(7);
            longitudeInput.value = lng.toFixed(7);

            if (marker) {
                marker.setLatLng(event.latlng);
            } else {
                marker = L.marker(event.latlng).addTo(map);
            }
        });
    }

    const observer = new ResizeObserver(() => {
        initializeMap();
    });

    observer.observe(mapElement);
}