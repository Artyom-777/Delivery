import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { loadStripe } from '@stripe/stripe-js';

import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

delete L.Icon.Default.prototype._getIconUrl;

L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

const paymentElementContainer = document.getElementById('payment-element');

const stripePromise = paymentElementContainer
    ? loadStripe(paymentElementContainer.dataset.stripeKey)
    : null;

export default function () {

    const checkoutForm = document.getElementById('checkout-form');
    const paymentElement = document.getElementById('payment-element');
    const checkoutButton = document.querySelector('.checkout-submit');
    const paymentIntentUrlTemplate = paymentElement?.dataset.paymentIntentUrl;

    let stripe = null;
    let elements = null;

    if (checkoutForm && checkoutButton && paymentElement) {
        checkoutForm.addEventListener('submit', async (event) => {
            event.preventDefault();
    
            checkoutButton.disabled = true;
            checkoutButton.textContent = 'Processing...';
    
            try {
                // 1. Ստեղծում ենք պատվերը Laravel-ում
                const orderResponse = await fetch(checkoutForm.action, {
                    method: 'POST',
                    body: new FormData(checkoutForm),
                    headers: {
                        Accept: 'application/json',
                    },
                });
    
                const orderData = await orderResponse.json();
    
                if (!orderResponse.ok || !orderData.order_id) {
                    throw new Error(orderData.message || 'Unable to create order.');
                }
    
                const orderId = orderData.order_id;
    
                // 2. Ստեղծում ենք Stripe PaymentIntent-ը
                const paymentIntentUrl = paymentIntentUrlTemplate.replace(
                    '__ORDER_ID__',
                    orderId
                );
    
                const csrfToken = checkoutForm.querySelector(
                    'input[name="_token"]'
                ).value;
    
                const intentResponse = await fetch(paymentIntentUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
    
                const intentData = await intentResponse.json();
    
                if (!intentResponse.ok || !intentData.clientSecret) {
                    throw new Error(intentData.error || 'Unable to initialize payment.');
                }
    
                // 3. Պատրաստում ենք Stripe Payment Element-ը
                stripe = await stripePromise;
    
                if (!stripe) {
                    throw new Error('Stripe could not be initialized.');
                }
    
                elements = stripe.elements({
                    clientSecret: intentData.clientSecret,
                });
    
                const stripePaymentElement = elements.create('payment');
                stripePaymentElement.mount('#payment-element');
    
                checkoutButton.type = 'button';
                checkoutButton.textContent = 'Pay now';
                checkoutButton.disabled = false;

                checkoutButton.addEventListener('click', async () => {
                
                    if (!stripe || !elements) {
                        console.log('Stripe or Elements is missing');
                        return;
                    }
                
                    checkoutButton.disabled = true;
                    checkoutButton.textContent = 'Processing payment...';
                
                    const { error, paymentIntent } = await stripe.confirmPayment({
                        elements,
                        confirmParams: {
                            return_url: window.location.href,
                        },
                        redirect: 'if_required',
                    });
                
                    if (error) {
                        console.error('Payment error:', error);
                
                        alert(error.message);
                        checkoutButton.disabled = false;
                        checkoutButton.textContent = 'Pay now';
                
                        return;
                    }   
                
                    if (paymentIntent?.status === 'succeeded') {
                        checkoutButton.textContent = 'Payment successful!';
                    
                        window.location.href = `/customer/orders/${orderId}/tracking`;
                    }
                });
    
            } catch (error) {
                console.error('Payment initialization error:', error);
    
                alert(error.message);
                checkoutButton.disabled = false;
                checkoutButton.textContent = 'Continue to payment';
            }
        });
    }

    // ==============================
    // CHECKOUT QUANTITY
    // ==============================

    const cartItems = document.querySelectorAll('.checkout-item.cart-item');

    let currentDeliveryFee = null;

    const formatPrice = (price) => {
        return new Intl.NumberFormat('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(price) + ' ֏';
    };

    function updateCheckoutTotal() {
        const subtotalElement = document.getElementById('total-price');
        const totalElement = document.getElementById('checkout-total');

        if (!subtotalElement || !totalElement || currentDeliveryFee === null) {
            return;
        }

        const subtotal = Number(
            subtotalElement.textContent.replace(/[^\d.]/g, '')
        );

        totalElement.textContent = formatPrice(
            subtotal + currentDeliveryFee
        );
    }

    async function updateCheckoutCart(form, quantity) {
        const card = form.closest('.cart-item');
        const input = form.querySelector('input[name="quantity"]');

        if (!card || quantity < 1 || quantity > 99) return;

        const csrfToken = form.querySelector(
            'input[name="_token"]'
        ).value;

        const buttons = form.querySelectorAll('button');
        buttons.forEach(button => button.disabled = true);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-HTTP-Method-Override': 'PUT',
                },
                body: JSON.stringify({
                    quantity: quantity,
                    _method: 'PUT',
                }),
            });

            if (!response.ok) {
                throw new Error('Cart update failed');
            }

            const data = await response.json();

            input.value = data.quantity;

            card.querySelector('.item-total').textContent =
                formatPrice(data.item_total);

            document.getElementById('total-items').textContent =
                data.total_quantity;

            document.getElementById('total-price').textContent =
                formatPrice(data.total_price);

            updateCheckoutTotal();

        } catch (error) {
            alert('Could not update quantity. Please try again.');
            console.error(error);
        } finally {
            buttons.forEach(button => button.disabled = false);
        }
    }

    cartItems.forEach(card => {
        const form = card.querySelector('.quantity-form');

        if (!form) return;

        const input = form.querySelector('input[name="quantity"]');
        const minus = form.querySelector('.quantity-minus');
        const plus = form.querySelector('.quantity-plus');

        minus.addEventListener('click', () => {
            const quantity = Number(input.value);

            if (quantity > 1) {
                updateCheckoutCart(form, quantity - 1);
            }
        });

        plus.addEventListener('click', () => {
            const quantity = Number(input.value);

            if (quantity < 99) {
                updateCheckoutCart(form, quantity + 1);
            }
        });
    });



    const mapElement = document.getElementById('checkout-map');

    if (!mapElement) {
        return;
    }
    
    // Get all restaurants from Blade
    let restaurants = [];
    
    try {
        restaurants = JSON.parse(mapElement.dataset.restaurants || '[]');
    } catch (error) {
        console.error('Invalid restaurant coordinates:', error);
    }
    
    // Validate restaurant coordinates
    restaurants = restaurants.filter(restaurant => {
        const lat = Number(restaurant.latitude);
        const lng = Number(restaurant.longitude);
    
        return (
            Number.isFinite(lat) &&
            Number.isFinite(lng) &&
            lat >= -90 &&
            lat <= 90 &&
            lng >= -180 &&
            lng <= 180
        );
    });
    
    // Initialize map
    const defaultCenter = [40.1792, 44.4991];
    
    const map = L.map('checkout-map').setView(
        restaurants.length
            ? [restaurants[0].latitude, restaurants[0].longitude]
            : defaultCenter,
        13
    );
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    
    // Restaurant icon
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
    
    // Add markers for all restaurants
    const restaurantMarkers = [];
    
    restaurants.forEach(restaurant => {
        const lat = Number(restaurant.latitude);
        const lng = Number(restaurant.longitude);
    
        const marker = L.marker([lat, lng], {
            icon: restaurantIcon
        }).addTo(map);
    
        const popupContent = document.createElement('strong');
        popupContent.textContent = restaurant.name;
    
        marker.bindPopup(popupContent);
    
        restaurantMarkers.push(marker);
    });
    
    // Fit map to show all restaurants
    if (restaurantMarkers.length > 1) {
        const bounds = L.featureGroup(restaurantMarkers).getBounds();
        map.fitBounds(bounds, { padding: [40, 40] });
    }
    
    let marker = null;

    // Form elements
    const addressInput = document.getElementById('full_address');
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');

    const feeElement = document.getElementById('delivery-fee');
    const distanceElement = document.getElementById('delivery-distance');

    const csrfToken = document.querySelector(
        '#checkout-form input[name="_token"]'
    )?.value;

    // Map click event
    map.on('click', async function (event) {

        const lat = event.latlng.lat;
        const lng = event.latlng.lng;

        // Remove previous marker
        if (marker) {
            map.removeLayer(marker);
        }

        // Add new marker
        marker = L.marker([lat, lng]).addTo(map);

        // Save coordinates
        latitudeInput.value = lat;
        longitudeInput.value = lng;

        // Reset address and delivery fee
        addressInput.value = 'Loading address...';

        if (feeElement) {
            feeElement.textContent = 'Calculating...';
        }

        if (distanceElement) {
            distanceElement.textContent = 'Calculating...';
        }

        // Get address from coordinates
        try {
            const response = await fetch(
                `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`
            );

            if (!response.ok) {
                throw new Error('Address lookup failed.');
            }

            const data = await response.json();

            if (!data.display_name) {
                throw new Error('Address was not found.');
            }

            addressInput.value = data.display_name;

        } catch (error) {
            addressInput.value = '';

            console.error('Address error:', error);

            alert(
                'Could not retrieve the address. Please select another location.'
            );
        }

        // Calculate delivery fee
        try {
            const response = await fetch(
                '/customer/checkout/delivery-fee',
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },

                    body: JSON.stringify({
                        latitude: lat,
                        longitude: lng
                    })
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    result.message || 'Delivery fee calculation failed.'
                );
            }

            if (feeElement) {
                feeElement.textContent = result.delivery_fee + ' AMD';

                currentDeliveryFee = Number(result.delivery_fee);
                updateCheckoutTotal();
            }

            if (distanceElement) {
                distanceElement.textContent = result.distance_km + ' km';
            }

        } catch (error) {

            if (feeElement) {
                feeElement.textContent = 'Unavailable';
            }

            if (distanceElement) {
                distanceElement.textContent = 'Unavailable';
            }

            console.error('Delivery fee error:', error);
        }

    });

}
