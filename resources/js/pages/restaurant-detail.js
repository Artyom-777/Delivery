import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const ratingInput = document.querySelector('#rating-input');
const selectedRating = document.querySelector('#selected-rating');
const ratingForm = document.querySelector('#restaurant-rating-form');
const ratingMessage = document.querySelector('#rating-message');

if (ratingInput && selectedRating) {
    const stars = [...ratingInput.querySelectorAll('.rating-star')];

    function paintStars(rating) {
        stars.forEach((star, index) => {
            star.classList.toggle('active', index < rating);
        });
    }

    // Ցուցադրել նախկինում ընտրված գնահատականը
    paintStars(Number(selectedRating.value) || 0);

    // Աստղերի գործողություններ
    stars.forEach((star) => {

        // Mouse hover
        star.addEventListener('mouseenter', () => {
            paintStars(Number(star.dataset.rating));
        });

        // Սեղմել աստղի վրա
        star.addEventListener('click', () => {

            // Ստուգել՝ հաճախորդն իրավունք ունի՞ գնահատելու
            if (ratingInput.dataset.canReview !== '1') {
                if (ratingMessage) {
                    ratingMessage.textContent =
                        'You must place and receive an order from this restaurant before rating it.';

                    ratingMessage.hidden = false;
                }

                return;
            }

            // Պահպանել ընտրված գնահատականը
            selectedRating.value = star.dataset.rating;

            paintStars(Number(selectedRating.value));

            // Թաքցնել հաղորդագրությունը
            if (ratingMessage) {
                ratingMessage.hidden = true;
            }
        });
    });

    // Mouse leave
    ratingInput.addEventListener('mouseleave', () => {
        paintStars(Number(selectedRating.value) || 0);
    });

    // Չթույլատրել ուղարկել առանց գնահատականի
    ratingForm?.addEventListener('submit', (event) => {
        if (!selectedRating.value) {
            event.preventDefault();
            alert('Please select a rating first.');
        }
    });
}

// Category filtering
const categoryButtons = document.querySelectorAll('.category-item');
const foodCards = document.querySelectorAll('.food-card');

categoryButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const selectedCategory = button.dataset.category;

        categoryButtons.forEach((item) => {
            item.classList.remove('active');
        });

        button.classList.add('active');

        foodCards.forEach((card) => {
            const foodCategory = card.dataset.category;

            card.style.display =
                selectedCategory === 'all' ||
                foodCategory === selectedCategory
                    ? ''
                    : 'none';
        });
    });
});

// Restaurant location map
const mapElement = document.getElementById('restaurant-map');

if (mapElement) {
    const latitude = Number(mapElement.dataset.latitude);
    const longitude = Number(mapElement.dataset.longitude);
    const restaurantName = mapElement.dataset.name;

    if (
        Number.isFinite(latitude) &&
        Number.isFinite(longitude) &&
        latitude >= -90 &&
        latitude <= 90 &&
        longitude >= -180 &&
        longitude <= 180
    ) {
        const map = L.map('restaurant-map').setView(
            [latitude, longitude],
            16
        );

        // OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);

        // Restaurant marker
        L.circleMarker([latitude, longitude], {
            radius: 9,
            color: '#ffffff',
            weight: 3,
            fillColor: '#ffbd35',
            fillOpacity: 1
        })
            .addTo(map)
            .bindPopup(`<strong>${restaurantName}</strong>`)
            .openPopup();
    }
}