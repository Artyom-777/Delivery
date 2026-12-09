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
