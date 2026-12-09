document.addEventListener('DOMContentLoaded', () => {
    // Favorite buttons
    const favoriteButtons = document.querySelectorAll('.favorite-btn');

    favoriteButtons.forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();

            const isFavorite = button.classList.toggle('is-active');

            button.textContent = isFavorite ? '♥' : '♡';
        });
    });
});

// HOME CATEGORY FILTER WITH SMOOTH ANIMATION

const categoryCards = document.querySelectorAll('.category-card');
const restaurantsSection = document.querySelector('#restaurants-section');
const foodsSection = document.querySelector('#foods-section');
const foodCards = document.querySelectorAll('.food-card');
const categoryTitle = document.querySelector('#selected-category-title');
const showAllButton = document.querySelector('#show-all-foods');

function showFoodsByCategory(categoryId, categoryName) {
    // Hide restaurants
    if (restaurantsSection) {
        restaurantsSection.hidden = true;
    }

    // Show foods section
    if (foodsSection) {
        foodsSection.hidden = false;
    }

    if (categoryTitle) {
        categoryTitle.textContent = categoryName;
    }

    if (showAllButton) {
        showAllButton.hidden = false;
    }

    // Filter food cards
    foodCards.forEach((food, index) => {
        const isMatch = food.dataset.category === categoryId;

        food.hidden = !isMatch;

        if (isMatch) {
            // Restart animation
            food.style.animation = 'none';
            void food.offsetWidth;

            food.style.animation = `foodFadeIn 0.4s ease ${index * 0.04}s forwards`;
        }
    });

    foodsSection?.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
}

categoryCards.forEach((card) => {
    card.addEventListener('click', (event) => {
        event.preventDefault();

        const categoryId = card.dataset.category;
        const categoryName = card.querySelector('span')?.textContent.trim();

        showFoodsByCategory(categoryId, categoryName);
    });
});

// Show all foods again
showAllButton?.addEventListener('click', () => {
    if (restaurantsSection) {
        restaurantsSection.hidden = false;
    }

    foodCards.forEach((food) => {
        food.hidden = false;
        food.style.animation = '';
    });

    if (categoryTitle) {
        categoryTitle.textContent = 'Special for you';
    }

    showAllButton.hidden = true;
});
// INFINITE SCROLL - RESTAURANTS

const restaurantsGrid = document.querySelector('#restaurants-grid');
const restaurantsLoader = document.querySelector('#restaurants-loader');
const restaurantsTrigger = document.querySelector('#restaurants-scroll-trigger');
const restaurantTemplate = document.querySelector('#restaurant-card-template');

let isLoadingRestaurants = false;

function createRestaurantCard(restaurant) {
    const template = restaurantTemplate.content.cloneNode(true);

    const link = template.querySelector('.restaurant-card-link');
    const image = template.querySelector('.restaurant-image img');
    const name = template.querySelector('.restaurant-info h3');
    const phone = template.querySelector('.restaurant-phone');
    const address = template.querySelector('.restaurant-address');

    link.href = `/restaurants/${restaurant.id}`;

    name.textContent = restaurant.name;

    if (restaurant.image) {
        image.src = `/storage/${restaurant.image}`;
        image.alt = restaurant.name;
    } else {
        image.remove();
    }

    phone.textContent = restaurant.phone || '';
    address.textContent = restaurant.address || '';

    return template;
}

async function loadMoreRestaurants() {
    const nextPageUrl = restaurantsGrid?.dataset.nextPageUrl;

    if (!nextPageUrl || isLoadingRestaurants) return;

    isLoadingRestaurants = true;

    if (restaurantsLoader) {
        restaurantsLoader.hidden = false;
    }

    try {
        const response = await fetch(nextPageUrl, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error('Failed to load restaurants.');
        }

        const result = await response.json();

        result.data.forEach((restaurant) => {
            restaurantsGrid.appendChild(createRestaurantCard(restaurant));
        });

        restaurantsGrid.dataset.nextPageUrl = result.next_page_url || '';

        if (!result.next_page_url && observer) {
            observer.disconnect();
        }
    } catch (error) {
        console.error(error);
    } finally {
        isLoadingRestaurants = false;

        if (restaurantsLoader) {
            restaurantsLoader.hidden = true;
        }
    }
}

const observer = restaurantsTrigger
    ? new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting) {
            loadMoreRestaurants();
        }
    }, {
        rootMargin: '200px',
    })
    : null;

if (observer && restaurantsGrid?.dataset.nextPageUrl) {
    observer.observe(restaurantsTrigger);
}
