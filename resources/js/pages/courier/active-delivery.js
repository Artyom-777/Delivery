export default function () {
    const deliveryElement = document.querySelector('.courier-active-delivery');

    if (!deliveryElement) return;

    const hasActiveDelivery =
        deliveryElement.dataset.hasActiveDelivery === 'true';

    if (!hasActiveDelivery) return;

    const locationUrl = deliveryElement.dataset.locationUrl;
    const csrfToken = deliveryElement.dataset.csrfToken;

    if (!navigator.geolocation) {
        console.error('Geolocation is not supported by this browser.');
        return;
    }

    let lastSentAt = 0;

    navigator.geolocation.watchPosition(
        async (position) => {
            const now = Date.now();

            // Send location at most once every 5 seconds.
            if (now - lastSentAt < 5000) return;

            lastSentAt = now;

            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;

            try {
                const response = await fetch(locationUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        latitude,
                        longitude,
                    }),
                });

                if (!response.ok) {
                    console.error('Location update failed:', response.status);
                    return;
                }

                const data = await response.json();

                console.log('Courier location updated:', data);
            } catch (error) {
                console.error('Location request error:', error);
            }
        },
        (error) => {
            console.error('GPS error:', error.message);
        },
        {
            enableHighAccuracy: true,
            maximumAge: 5000,
            timeout: 10000,
        }
    );
}
