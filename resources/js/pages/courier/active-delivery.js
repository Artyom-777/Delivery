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
    const container = document.querySelector('.courier-active-delivery');

    if (!container || container.dataset.hasActiveDelivery !== 'true') {
        return;
    }

    const restaurantSection = document.getElementById('restaurant-arrival-section');
    const restaurantButton = document.getElementById('restaurant-arrived-btn');

    const pickupSection = document.getElementById('restaurant-pickup-section');
    const pickupButton = document.getElementById('restaurant-pickup-btn');

    const countdownSection = document.getElementById('delivery-countdown');
    const countdownNumber = document.getElementById('countdown-number');

    const customerSection = document.getElementById('customer-arrival-section');
    const customerButton = document.getElementById('customer-arrived-btn');

    const progressFill = document.getElementById('delivery-progress-fill');
    const mapElement = document.getElementById('courier-delivery-map');

    const csrfToken = container.dataset.csrfToken;
    const restaurantUrl = container.dataset.restaurantArrivedUrl;
    const customerUrl = container.dataset.customerArrivedUrl;
    const progressUrl = container.dataset.progressUrl;

    let polling = true;
    let countdownInterval = null;
    let countdownStarted = false;

    let map = null;
    let courierMarker = null;
    let restaurantMarkers = [];
    let customerMarker = null;
    let hasFittedBounds = false;

    let traveledPath = [];
    let traveledPathLine = null;

    let courierAnimationFrame = null;
    let hasInitialCourierPosition = false;

    // Initialize Leaflet map.
    if (mapElement) {
        map = L.map(mapElement).setView([40.1792, 44.4991], 13);
    
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
        }).addTo(map);
    }

    traveledPathLine = L.polyline([], {
        color: '#2563eb',
        weight: 5,
        opacity: 0.9,
        lineCap: 'round',
        lineJoin: 'round',
    }).addTo(map);

        const courierIcon = L.divIcon({
            className: 'courier-map-icon',
            html: '<div class="courier-marker"><i class="fa-solid fa-motorcycle"></i></div>',
            iconSize: [42, 42],
            iconAnchor: [21, 21],
        });

        const restaurantIcon = L.divIcon({
            className: 'restaurant-map-icon',
            html: `
                <div class="restaurant-marker">
                    <i class="fa-solid fa-utensils"></i>
                </div>
            `,
            iconSize: [42, 42],
            iconAnchor: [21, 21],
        });

        const customerIcon = L.divIcon({
            className: 'customer-map-icon',
            html: '<div class="customer-marker"><i class="fa-solid fa-house"></i></div>',
            iconSize: [36, 36],
            iconAnchor: [18, 18],
        });

        courierMarker = L.marker([40.1792, 44.4991], {
            icon: courierIcon,
        }).addTo(map).bindPopup('Courier');

        customerMarker = L.marker([40.1792, 44.4991], {
            icon: customerIcon,
        }).addTo(map).bindPopup('Customer');

    async function sendRequest(url, method = 'GET') {
        const response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'Something went wrong.');
        }

        return data;
    }

    function updateProgress(progress) {
        const value = Math.min(100, Math.max(0, Number(progress) || 0));

        if (progressFill) {
            progressFill.style.width = `${value}%`;
        }
    }

    function animateCourierMarker(targetPosition) {
        // Առաջին կոորդինատը տեղադրում ենք անմիջապես։
        if (!hasInitialCourierPosition) {
            courierMarker.setLatLng(targetPosition);
            hasInitialCourierPosition = true;
    
            traveledPath.push([...targetPosition]);
            traveledPathLine.setLatLngs(traveledPath);
    
            return;
        }
    
        // Դադարեցնում ենք նախորդ անիմացիան, եթե դեռ աշխատում է։
        if (courierAnimationFrame !== null) {
            cancelAnimationFrame(courierAnimationFrame);
        }
    
        const startPosition = courierMarker.getLatLng();
    
        const startLat = startPosition.lat;
        const startLng = startPosition.lng;
    
        const targetLat = targetPosition[0];
        const targetLng = targetPosition[1];
    
        const duration = 450;
        const startTime = performance.now();
    
        function animate(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
    
            // Smooth ease-in-out interpolation.
            const easedProgress =
                progress < 0.5
                    ? 2 * progress * progress
                    : 1 - Math.pow(-2 * progress + 2, 2) / 2;
    
            const currentLat =
                startLat + (targetLat - startLat) * easedProgress;
    
            const currentLng =
                startLng + (targetLng - startLng) * easedProgress;
    
            const currentPosition = [currentLat, currentLng];
    
            courierMarker.setLatLng(currentPosition);
    
            // Կապույտ գիծը թարմացնում ենք կուրիերի ընթացիկ դիրքով։
            const lastPosition = traveledPath[traveledPath.length - 1];
    
            if (
                !lastPosition ||
                map.distance(lastPosition, currentPosition) > 2
            ) {
                traveledPath.push(currentPosition);
                traveledPathLine.setLatLngs(traveledPath);
            }
    
            if (progress < 1) {
                courierAnimationFrame = requestAnimationFrame(animate);
            } else {
                courierMarker.setLatLng(targetPosition);
    
                const lastPosition =
                    traveledPath[traveledPath.length - 1];
    
                if (
                    !lastPosition ||
                    map.distance(lastPosition, targetPosition) > 2
                ) {
                    traveledPath.push([...targetPosition]);
                }
    
                traveledPathLine.setLatLngs(traveledPath);
    
                courierAnimationFrame = null;
            }
        }
    
        courierAnimationFrame = requestAnimationFrame(animate);
    }

    function updateMap(data) {
        if (!map || !data.courier) return;
    
        const courierLat = Number(data.courier.latitude);
        const courierLng = Number(data.courier.longitude);
    
        if (!Number.isFinite(courierLat) || !Number.isFinite(courierLng)) {
            return;
        }
    
        const courierPosition = [courierLat, courierLng];
    
        animateCourierMarker(courierPosition);
    
        const bounds = [courierPosition];
    
        // Display all restaurants.
        const restaurants = data.restaurants || [];
    
        restaurants.forEach((restaurant) => {
            const latitude = Number(restaurant.latitude);
            const longitude = Number(restaurant.longitude);
    
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
                return;
            }
    
            const position = [latitude, longitude];
    
            let marker = restaurantMarkers.find(
                (item) => item.id === restaurant.id
            );
    
            if (!marker) {
                marker = {
                    id: restaurant.id,
                    marker: L.marker(position, {
                        icon: restaurantIcon,
                    }).addTo(map),
                };
    
                restaurantMarkers.push(marker);
            }
    
            marker.marker.setLatLng(position);
    
            marker.marker.bindPopup(
                restaurant.name || 'Restaurant'
            );
    
            bounds.push(position);
        });
    
        // Display customer.
        const customerLat = Number(data.customer?.latitude);
        const customerLng = Number(data.customer?.longitude);
    
        if (Number.isFinite(customerLat) && Number.isFinite(customerLng)) {
            const customerPosition = [customerLat, customerLng];
    
            customerMarker.setLatLng(customerPosition);
            bounds.push(customerPosition);
        }
    
        if (!hasFittedBounds && bounds.length > 1) {
            map.fitBounds(bounds, {
                padding: [40, 40],
                maxZoom: 15,
                animate: true,
            });
        
            hasFittedBounds = true;
        } else {
            map.panTo(courierPosition, {
                animate: true,
                duration: 0.5,
            });
        }
    }

    function startCountdown(seconds) {
        if (countdownStarted) return;

        countdownStarted = true;

        let remaining = Math.max(0, Number(seconds) || 0);

        countdownSection.hidden = false;
        countdownNumber.textContent = remaining;

        countdownInterval = setInterval(() => {
            remaining = Math.max(0, remaining - 1);
            countdownNumber.textContent = remaining;

            if (remaining <= 0) {
                clearInterval(countdownInterval);
                countdownInterval = null;
            }
        }, 1000);
    }

    function setHidden(element, hidden) {
        if (element) {
            element.hidden = hidden;
        }
    }

    async function refreshProgress() {
        try {
            const data = await sendRequest(progressUrl);

            updateProgress(data.progress);
            updateMap(data);
    
            if (data.status === 'assigned') {
                setHidden(countdownSection, true);
                setHidden(customerSection, true);
                setHidden(pickupSection, true);
    
                setHidden(
                    restaurantSection,
                    data.stage !== 'waiting_at_restaurant'
                );
    
            } else if (data.status === 'at_restaurant') {
                setHidden(restaurantSection, true);
                setHidden(customerSection, true);
                setHidden(countdownSection, true);
    
                setHidden(
                    pickupSection,
                    data.stage !== 'waiting_at_restaurant'
                );
    
            } else if (data.status === 'on_the_way') {
                setHidden(restaurantSection, true);
                setHidden(pickupSection, true);
                setHidden(countdownSection, true);
    
                if (countdownInterval !== null) {
                    clearInterval(countdownInterval);
                    countdownInterval = null;
                }
    
                countdownStarted = false;
    
                setHidden(
                    customerSection,
                    data.stage !== 'arrived_customer'
                );
    
            } else if (data.status === 'arrived_at_customer') {
                setHidden(restaurantSection, true);
                setHidden(pickupSection, true);
                setHidden(countdownSection, true);
                setHidden(customerSection, true);
    
                updateProgress(100);
    
            } else if (data.status === 'delivered') {
                polling = false;
    
                setHidden(restaurantSection, true);
                setHidden(pickupSection, true);
                setHidden(countdownSection, true);
                setHidden(customerSection, true);
    
                updateProgress(100);
            }
    
        } catch (error) {
            console.error('Delivery progress error:', error);
        }
    }
    

    if (restaurantButton) {
        restaurantButton.addEventListener('click', async () => {
            restaurantButton.disabled = true;
    
            try {
                await sendRequest(restaurantUrl, 'POST');
                await refreshProgress();
            } catch (error) {
                alert(error.message);
                restaurantButton.disabled = false;
            }
        });
    }

    if (pickupButton) {
        pickupButton.addEventListener('click', async () => {
            if (!pickupButton.dataset.url) {
                alert('Pickup URL is missing.');
                return;
            }
    
            pickupButton.disabled = true;
    
            try {
                await sendRequest(pickupButton.dataset.url, 'POST');
    
                pickupSection.hidden = true;
    
                await refreshProgress();
    
            } catch (error) {
                alert(error.message);
                pickupButton.disabled = false;
            }
        });
    }

    customerButton.addEventListener('click', async () => {
        customerButton.disabled = true;

        try {
            await sendRequest(customerUrl, 'POST');
            await refreshProgress();
        } catch (error) {
            alert(error.message);
            customerButton.disabled = false;
        }
    });

    let pollingTimeout = null;

    async function pollProgress() {
        if (!polling) return;

        await refreshProgress();

        if (polling) {
            pollingTimeout = setTimeout(pollProgress, 100);
        }
    }

    pollProgress();

    window.addEventListener('pagehide', () => {
        polling = false;
    
        if (pollingTimeout !== null) {
            clearTimeout(pollingTimeout);
            pollingTimeout = null;
        }
    
        if (countdownInterval !== null) {   
            clearInterval(countdownInterval);
            countdownInterval = null;
        }
    });
}