export default function () {
    const tracker = document.querySelector('.courier-location-tracker');

    if (!tracker) return;

    const isOnline = tracker.dataset.isOnline === 'true';

    if (!isOnline) return;

    const locationUrl = tracker.dataset.locationUrl;
    const csrfToken = tracker.dataset.csrfToken;

    if (!navigator.geolocation) {
        console.error('Geolocation is not supported.');
        return;
    }

    let lastSentAt = 0;
    let watchId = null;

    const stopTracking = () => {
        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;

            console.log('Courier GPS tracking stopped.');
        }
    };

    watchId = navigator.geolocation.watchPosition(
        async (position) => {

            const now = Date.now();

            if (now - lastSentAt < 5000) return;

            lastSentAt = now;

            try {
                const response = await fetch(locationUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude,
                    }),
                });

                if (!response.ok) {
                    console.error('GPS update failed:', response.status);
                    return;
                }

                const data = await response.json();

                console.log('Courier GPS updated:', data);

            } catch (error) {
                console.error('GPS request error:', error);
            }
        },
        (error) => {
            console.error('GPS error:', error.message);
        },
        {
            enableHighAccuracy: true,
            maximumAge: 10000,
            timeout: 30000,
        }
    );

    // Stop GPS when leaving the current page.
    window.addEventListener('pagehide', stopTracking, { once: true });
}
