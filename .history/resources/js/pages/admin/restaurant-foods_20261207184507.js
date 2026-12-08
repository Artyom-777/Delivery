console.log('Restaurant Foods JS loaded');

const modal = document.querySelector('#foodModal');
const openBtn = document.querySelector('#openFoodModal');
const closeBtn = document.querySelector('#closeFoodModal');

console.log({ modal, openBtn, closeBtn });

if (modal && openBtn && closeBtn) {
    openBtn.addEventListener('click', () => {
        modal.classList.add('active');
    });

    closeBtn.addEventListener('click', () => {
        modal.classList.remove('active');
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.classList.remove('active');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            modal.classList.remove('active');
        }
    });
}