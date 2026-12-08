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
document.querySelectorAll('.notification').forEach((notification) => {
    const closeBtn = notification.querySelector('.notification-close');

    function closeNotification() {
        notification.classList.add('hide');

        setTimeout(() => {
            notification.remove();
        }, 300);
    }

    closeBtn?.addEventListener('click', closeNotification);

    setTimeout(closeNotification, 4000);
});