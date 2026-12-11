import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

delete L.Icon.Default.prototype._getIconUrl;

L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

export default function () {
    const trackingElement = document.getElementById('order-tracking');
    const mapElement = document.getElementById('courier-tracking-map');

    if (!trackingElement || !mapElement) return;

    const locationUrl = trackingElement.dataset.locationUrl;

    const customerLat = Number(trackingElement.dataset.customerLatitude);
    const customerLng = Number(trackingElement.dataset.customerLongitude);

    const restaurantLat = Number(trackingElement.dataset.restaurantLatitude);
    const restaurantLng = Number(trackingElement.dataset.restaurantLongitude);

    const hasCustomerLocation =
        trackingElement.dataset.customerLatitude !== '' &&
        trackingElement.dataset.customerLongitude !== '' &&
        Number.isFinite(customerLat) &&
        Number.isFinite(customerLng);

    const hasRestaurantLocation =
        trackingElement.dataset.restaurantLatitude !== '' &&
        trackingElement.dataset.restaurantLongitude !== '' &&
        Number.isFinite(restaurantLat) &&
        Number.isFinite(restaurantLng);

    // Initialize map.
    const map = L.map(mapElement).setView([40.1792, 44.4991], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    let courierMarker = null;
    let routeLine = null;
    let traveledLine = null;
    let traveledCoordinates = [];
    let routeLoaded = false;

    let trackingTimer = null;
    let animationFrame = null;
    let stopped = false;
    let confirming = false;

    const orderStatusElement = document.getElementById('order-status');
    const deliveryStatusElement = document.getElementById('delivery-status');
    const courierMessageElement = document.getElementById('courier-message');

    const confirmButton = document.getElementById('confirm-order-btn');
    const completedMessage = document.getElementById('order-completed-message');

    // Customer marker.
    if (hasCustomerLocation) {
        L.marker([customerLat, customerLng])
            .addTo(map)
            .bindPopup('Customer location');
    }

    // Restaurant marker.
    if (hasRestaurantLocation) {
        const restaurantIcon = L.divIcon({
            html: `
                <div class="restaurant-map-icon">
                    🍽️
                </div>
            `,
            className: '',
            iconSize: [45, 45],
            iconAnchor: [22, 22],
        });

        L.marker([restaurantLat, restaurantLng], {
            icon: restaurantIcon,
        }).addTo(map);
    }

    function formatStatus(status) {
        if (!status) return 'Unknown';

        return status
            .replaceAll('_', ' ')
            .replace(/\b\w/g, letter => letter.toUpperCase());
    }

    // Draw OSRM road route.
    function drawRoute(route) {
        if (
            routeLoaded ||
            !route ||
            !Array.isArray(route.coordinates) ||
            route.coordinates.length < 2
        ) {
            return;
        }

        const coordinates = route.coordinates
            .filter(point =>
                Number.isFinite(Number(point.latitude)) &&
                Number.isFinite(Number(point.longitude))
            )
            .map(point => [
                Number(point.latitude),
                Number(point.longitude),
            ]);

        if (coordinates.length < 2) return;

        routeLine = L.polyline(coordinates, {
            color: '#2563eb',
            weight: 5,
            opacity: 0.8,
        }).addTo(map);

        map.fitBounds(routeLine.getBounds(), {
            padding: [40, 40],
            maxZoom: 16,
        });

        routeLoaded = true;
    }

    // Smoothly move courier marker.
    function animateCourier(position) {
        const target = L.latLng(
            position.latitude,
            position.longitude
        );

        const courierIcon = L.divIcon({
            html: `
                <div class="courier-map-icon">
                    🛵
                </div>
            `,
            className: '',
            iconSize: [45, 45],
            iconAnchor: [22, 22],
        });

        if (!courierMarker) {
            courierMarker = L.marker(target, {
                icon: courierIcon,
            })
                .addTo(map)
                .bindPopup('Courier location');

            traveledCoordinates = [
                [target.lat, target.lng],
            ];

            traveledLine = L.polyline(traveledCoordinates, {
                color: '#16a34a',
                weight: 5,
                opacity: 0.9,
            }).addTo(map);

            return;
        }

        if (animationFrame !== null) {
            cancelAnimationFrame(animationFrame);
        }

        const start = courierMarker.getLatLng();
        const end = target;

        const lastPoint =
            traveledCoordinates[traveledCoordinates.length - 1];

        if (
            !lastPoint ||
            lastPoint[0] !== start.lat ||
            lastPoint[1] !== start.lng
        ) {
            traveledCoordinates.push([
                start.lat,
                start.lng,
            ]);
        }

        const startTime = performance.now();
        const duration = 900;

        function animate(currentTime) {
            if (stopped) return;

            const progress = Math.min(
                (currentTime - startTime) / duration,
                1
            );

            const latitude =
                start.lat + (end.lat - start.lat) * progress;

            const longitude =
                start.lng + (end.lng - start.lng) * progress;

            const currentPosition = [latitude, longitude];

            courierMarker.setLatLng(currentPosition);

            const lastIndex = traveledCoordinates.length - 1;
            traveledCoordinates[lastIndex] = currentPosition;

            traveledLine.setLatLngs(traveledCoordinates);

            if (progress < 1) {
                animationFrame = requestAnimationFrame(animate);
            } else {
                animationFrame = null;
            }
        }

        animationFrame = requestAnimationFrame(animate);
    }

    // Confirm that customer received the order.
    async function confirmOrderReceived() {
        if (confirming || !confirmButton) return;

        const url = confirmButton.dataset.url;
        const csrfToken = confirmButton.dataset.csrfToken;

        if (!url || !csrfToken) {
            console.error('Confirmation URL or CSRF token is missing.');
            return;
        }

        confirming = true;
        confirmButton.disabled = true;
        confirmButton.textContent = 'Հաստատվում է...';

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({}),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Could not complete the order.'
                );
            }

            // Stop tracking after successful confirmation.
            stopped = true;

            if (trackingTimer !== null) {
                clearTimeout(trackingTimer);
                trackingTimer = null;
            }

            if (animationFrame !== null) {
                cancelAnimationFrame(animationFrame);
                animationFrame = null;
            }

            confirmButton.style.display = 'none';

            if (completedMessage) {
                completedMessage.style.display = 'block';
            }

            if (courierMessageElement) {
                courierMessageElement.textContent =
                    'Պատվերը հաջողությամբ ավարտված է։';
            }

            if (orderStatusElement) {
                orderStatusElement.textContent = 'Completed';
            }

            if (deliveryStatusElement) {
                deliveryStatusElement.textContent = 'Delivered';
            }

        } catch (error) {
            console.error('Order confirmation error:', error);

            confirmButton.disabled = false;
            confirmButton.textContent = 'Ստացել եմ պատվերը';

            alert(error.message || 'Չհաջողվեց հաստատել պատվերը։');

            confirming = false;
        }
    }

    if (confirmButton) {
        confirmButton.addEventListener(
            'click',
            confirmOrderReceived
        );
    }

    async function updateTracking() {
        try {
            const response = await fetch(locationUrl, {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error(
                    'Could not retrieve tracking information.'
                );
            }

            const data = await response.json();

            if (orderStatusElement) {
                orderStatusElement.textContent =
                    formatStatus(data.status);
            }

            if (deliveryStatusElement) {
                deliveryStatusElement.textContent =
                    formatStatus(data.delivery_status);
            }

            if (data.route) {
                drawRoute(data.route);
            }

            // Stop if order has already been completed.
            if (
                data.delivery_status === 'delivered'
            ) {
                stopped = true;

                if (confirmButton) {
                    confirmButton.style.display = 'none';
                }

                if (completedMessage) {
                    completedMessage.style.display = 'block';
                }

                if (courierMessageElement) {
                    courierMessageElement.textContent =
                        'Պատվերը հաջողությամբ ավարտված է։';
                }

                return false;
            }

            if (!data.courier) {
                if (confirmButton) {
                    confirmButton.style.display = 'none';
                }

                if (courierMessageElement) {
                    courierMessageElement.textContent =
                        'We are finding a courier for your order.';
                }

                return true;
            }

            const latitude = Number(data.courier.latitude);
            const longitude = Number(data.courier.longitude);

            if (
                !Number.isFinite(latitude) ||
                !Number.isFinite(longitude) ||
                latitude < -90 ||
                latitude > 90 ||
                longitude < -180 ||
                longitude > 180
            ) {
                return true;
            }

            animateCourier({
                latitude,
                longitude,
            });

            const stage = data.courier.stage;

            // Show confirmation only after courier arrives.
            if (confirmButton) {
                confirmButton.style.display =
                    stage === 'arrived' ? 'block' : 'none';
            }

            if (courierMessageElement) {
                switch (stage) {
                    case 'to_restaurant':
                        courierMessageElement.textContent =
                            `Courier is moving to the restaurant: ${data.courier.progress}%`;
                        break;

                    case 'waiting_at_restaurant':
                        courierMessageElement.textContent =
                            'Courier has arrived at the restaurant and is waiting for 5 seconds.';
                        break;

                    case 'to_customer':
                        courierMessageElement.textContent =
                            `Courier is moving to you: ${data.courier.progress}%`;
                        break;

                    case 'arrived':
                        courierMessageElement.textContent =
                            'Courier has arrived at your location!';
                        break;

                    case 'real_gps':
                        courierMessageElement.textContent =
                            'Courier location updated.';
                        break;

                    default:
                        if (data.courier.arrived) {
                            courierMessageElement.textContent =
                                'Courier has arrived at the restaurant.';
                        } else if (data.courier.progress !== undefined) {
                            courierMessageElement.textContent =
                                `Courier is moving: ${data.courier.progress}%`;
                        } else {
                            courierMessageElement.textContent =
                                'Courier location updated.';
                        }
                }
            }

            return true;

        } catch (error) {
            console.error('Tracking error:', error);

            if (courierMessageElement) {
                courierMessageElement.textContent =
                    'Unable to update courier location. Retrying...';
            }

            return true;
        }
    }

    // Poll every second.
    async function startTracking() {
        if (stopped) return;

        const shouldContinue = await updateTracking();

        if (shouldContinue && !stopped) {
            trackingTimer = setTimeout(startTracking, 1000);
        }
    }

    startTracking();

    // Stop tracking when leaving the page.
    window.addEventListener('pagehide', () => {
        stopped = true;

        if (trackingTimer !== null) {
            clearTimeout(trackingTimer);
        }

        if (animationFrame !== null) {
            cancelAnimationFrame(animationFrame);
        }
    }, { once: true });
}
