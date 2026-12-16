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

    const cartUrl = trackingElement.dataset.cartUrl;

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

    const remainingTimeElement =
    document.getElementById('remaining-time');

    const remainingDistanceElement =
        document.getElementById('remaining-distance');

    const progressPercentageElement =
        document.getElementById('progress-percentage');

    const progressFillElement =
        document.getElementById('delivery-progress-fill');

    const deliveryStatusDescription =
        document.getElementById('delivery-status-description');

    const timelineSteps = document.querySelectorAll('.timeline-step');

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
            className: 'restaurant-marker',
            html: `
                <div class="restaurant-marker-pin">
                    <i class="fa-solid fa-utensils"></i>
                </div>
            `,
            iconSize: [44, 44],
            iconAnchor: [22, 42],
            popupAnchor: [0, -42]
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

    function updateTimeline(stage, progress) {
        const stages = [
            'assigned',
            'to_restaurant',
            'waiting_at_restaurant',
            'to_customer',
            'arrived',
        ];
    
        let currentIndex = stages.indexOf(stage);
    
        if (currentIndex === -1) {
            currentIndex = 0;
        }
    
        timelineSteps.forEach((step, index) => {
            step.classList.remove('active', 'completed');
    
            if (index < currentIndex) {
                step.classList.add('completed');
            } else if (index === currentIndex) {
                step.classList.add('active');
            }
        });
    
        const percentage = Math.max(
            0,
            Math.min(100, Number(progress) || 0)
        );
    
        if (progressPercentageElement) {
            progressPercentageElement.textContent =
                `${Math.round(percentage)}%`;
        }
    
        if (progressFillElement) {
            progressFillElement.style.width = `${percentage}%`;
        }
    }

    function updateDeliveryStats(route, progress, stage) {
        if (!route) return;
    
        const percentage = Math.max(
            0,
            Math.min(100, Number(progress) || 0)
        );
    
        const remainingRatio = 1 - percentage / 100;
    
        const totalDistance = Number(route.distance_km);
        const totalDuration = Number(route.duration_minutes);
    
        if (remainingDistanceElement && Number.isFinite(totalDistance)) {
            const remainingDistance = Math.max(
                0,
                totalDistance * remainingRatio
            );
    
            remainingDistanceElement.textContent =
                `${remainingDistance.toFixed(2)} km`;
        }
    
        if (remainingTimeElement && Number.isFinite(totalDuration)) {
            let remainingMinutes = totalDuration * remainingRatio;
    
            if (stage === 'waiting_at_restaurant') {
                remainingMinutes += 5 / 60;
            }
    
            if (stage === 'arrived') {
                remainingMinutes = 0;
            }
    
            remainingTimeElement.textContent =
                remainingMinutes < 1
                    ? `${Math.ceil(remainingMinutes * 60)} sec`
                    : `${Math.ceil(remainingMinutes)} min`;
        }
    
        if (deliveryStatusDescription) {
            const descriptions = {
                to_restaurant: 'Courier is heading to the restaurant.',
                waiting_at_restaurant: 'Courier is picking up your order.',
                to_customer: 'Courier is delivering your order.',
                arrived: 'Courier has arrived at your location.',
                real_gps: 'Live courier location.',
            };
    
            deliveryStatusDescription.textContent =
                descriptions[stage] || 'Waiting for delivery updates.';
        }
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
    function animateCourier(position, stage) {
        const target = L.latLng(
            position.latitude,
            position.longitude
        );

        if (traveledLine) {
            traveledLine.setStyle({
                color: stage === 'to_restaurant' ? '#3b82f6' : '#16a34a',
            });
        }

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
                color: stage === 'to_restaurant' ? '#3b82f6' : '#16a34a',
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

            const dashboardUrl = confirmButton.dataset.dashboardUrl;

            if (dashboardUrl) {
                window.location.href = dashboardUrl;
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

            // Stop tracking and redirect if delivery failed.
            if (
                data.status === 'cancelled' ||
                data.delivery_status === 'failed'
            ) {
                stopped = true;

                if (confirmButton) {
                    confirmButton.style.display = 'none';
                }

                if (courierMessageElement) {
                    courierMessageElement.textContent =
                        'Առաքումը հնարավոր չեղավ իրականացնել։ Վճարի վերադարձը սկսվել է։';
                }

                window.location.replace(cartUrl);

                return false;
            }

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
                latitude: data.courier.latitude,
                longitude: data.courier.longitude,
            }, data.courier.stage);

            const stage = data.courier.stage;
            const progress = Number(data.courier.progress) || 0;

            updateTimeline(stage, progress);

            updateDeliveryStats(
                data.route,
                progress,
                stage
            );

            // Show confirmation only after courier arrives.
            if (confirmButton) {
                confirmButton.style.display =
                    data.delivery_status === 'arrived_at_customer' ||
                    stage === 'arrived_customer'
                        ? 'block'
                        : 'none';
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

                    case 'arrived_customer':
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
