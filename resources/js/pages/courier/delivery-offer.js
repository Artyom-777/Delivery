export default function () {
    const availabilityCard = document.querySelector('.availability-card');

    if (!availabilityCard) return;

    const csrfToken = document.querySelector(
        'meta[name="csrf-token"]'
    )?.content;

    const checkUrl = '/courier/offers/check';

    let currentOfferId = null;
    let pollTimer = null;
    let countdownTimer = null;
    let processing = false;

    async function checkOffer() {
        try {
            const response = await fetch(checkUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error('Offer check failed.');
            }

            const data = await response.json();

            if (!data.success || !data.offer) {
                return;
            }

            if (currentOfferId === data.offer.id) {
                return;
            }

            showOffer(data.offer);

        } catch (error) {
            console.error('Checking delivery offer:', error);
        }
    }

    function showOffer(offer) {
        removeOffer();

        currentOfferId = offer.id;

        const card = document.createElement('div');
        card.className = 'delivery-offer-card';
        card.id = 'delivery-offer';

        const title = document.createElement('h3');
        title.textContent = 'New Delivery Offer';

        const deliveryInfo = document.createElement('p');
        deliveryInfo.textContent = `Delivery ID: #${offer.delivery_id}`;

        const restaurantInfo = document.createElement('p');
        restaurantInfo.textContent = `Restaurant: ${offer.restaurant_name}`;

        const timer = document.createElement('p');
        timer.innerHTML = 'Offer expires in: <strong id="offer-countdown"></strong> seconds';

        const message = document.createElement('p');
        message.id = 'offer-message';

        const acceptButton = document.createElement('button');
        acceptButton.type = 'button';
        acceptButton.id = 'accept-offer';
        acceptButton.textContent = 'Accept';

        const rejectButton = document.createElement('button');
        rejectButton.type = 'button';
        rejectButton.id = 'reject-offer';
        rejectButton.textContent = 'Reject';

        const actions = document.createElement('div');
        actions.className = 'offer-actions';
        
        actions.append(acceptButton, rejectButton);
        
        card.append(
            title,
            deliveryInfo,
            restaurantInfo,
            timer,
            message,
            actions
        );

        availabilityCard.after(card);

        startCountdown(offer.expires_at, card);

        acceptButton.addEventListener('click', () => {
            sendResponse(offer.accept_url, card);
        });

        rejectButton.addEventListener('click', () => {
            sendResponse(offer.reject_url, card);
        });
    }

    function startCountdown(expiresAt, card) {
        const countdown = card.querySelector('#offer-countdown');

        function update() {
            const remaining = Math.max(
                0,
                Math.ceil(expiresAt - Date.now() / 1000)
            );

            countdown.textContent = remaining;

            if (remaining <= 0) {
                clearInterval(countdownTimer);
                card.querySelector('#offer-message').textContent =
                    'Offer expired.';

                card.querySelector('#accept-offer').disabled = true;
                card.querySelector('#reject-offer').disabled = true;

                currentOfferId = null;
            }
        }

        update();
        countdownTimer = setInterval(update, 250);
    }

    async function sendResponse(url, card) {
        if (processing) return;

        processing = true;

        const acceptButton = card.querySelector('#accept-offer');
        const rejectButton = card.querySelector('#reject-offer');
        const message = card.querySelector('#offer-message');

        acceptButton.disabled = true;
        rejectButton.disabled = true;
        message.textContent = 'Processing...';

        try {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                message.textContent = data.message || 'Request failed.';
                processing = false;

                setTimeout(() => {
                    removeOffer();
                    checkOffer();
                }, 1500);

                return;
            }

            message.textContent = data.message;

            setTimeout(() => {
                window.location.reload();
            }, 1000);

        } catch (error) {
            console.error('Offer response error:', error);

            message.textContent = 'Connection error. Please try again.';

            acceptButton.disabled = false;
            rejectButton.disabled = false;
            processing = false;
        }
    }

    function removeOffer() {
        clearInterval(countdownTimer);

        const oldCard = document.querySelector('#delivery-offer');

        if (oldCard) {
            oldCard.remove();
        }

        currentOfferId = null;
    }

    // Check immediately when the page opens.
    checkOffer();

    // Then check every 5 seconds.
    pollTimer = setInterval(checkOffer, 5000);
}
