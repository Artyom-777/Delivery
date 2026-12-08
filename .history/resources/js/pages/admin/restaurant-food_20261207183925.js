document.addEventListener('DOMContentLoaded', () => {
    console.log('Restaurant Foods JS loaded');

    const modal = document.querySelector('#foodModal');
    const openBtn = document.querySelector('#openFoodModal');
    const closeBtn = document.querySelector('#closeFoodModal');

    console.log({ modal, openBtn, closeBtn });

    if (!modal || !openBtn || !closeBtn) {
        console.error('Food modal elements not found!');
        return;
    }

    openBtn.addEventListener('click', () => {
        console.log('Add Food clicked');
        modal.classList.add('active');
    });

    closeBtn.addEventListener('click', () => {
        modal.classList.remove('active');
    });
});