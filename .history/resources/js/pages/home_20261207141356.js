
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
