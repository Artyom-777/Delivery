/* ==============================
   GLOBAL COMPONENTS
============================== */

import './components/header.js';
import './components/sidebar.js';
import './components/modal.js';

/* ==============================
   COURIER LOCATION TRACKING
============================== */

if (document.querySelector('.courier-location-tracker')) {
   import('./pages/courier/location-tracking.js')
       .then(module => module.default())
       .catch(error => {
           console.error('Courier GPS tracking error:', error);
       });
}

/* ==============================
   PAGE MODULES
============================== */

const page = document.body.dataset.page;

const pages = {
    home: () => import('./pages/home.js'),
    login: () => import('./pages/login.js'),
    register: () => import('./pages/register.js'),

    adminRestaurants: () =>
        import('./pages/admin/restaurants.js'),

    adminRestaurantFoods: () =>
        import('./pages/admin/restaurant-foods.js'),

    adminCategories: () =>
        import('./pages/admin/categories.js'),

    restaurantDetail: () =>
        import('./pages/restaurant-detail.js'),

    cart: () =>
        import('./pages/cart.js').then(module => module.default()),

    checkout: () =>
        import('./pages/checkout.js').then(module => module.default()),

    courierActiveDelivery: () =>
        import('./pages/courier/active-delivery.js')
            .then(module => module.default()),

    courierDashboard: async () => {
        const dashboard = await import('./pages/courier/dashboard.js');
        dashboard.default();
    
        const offer = await import('./pages/courier/delivery-offer.js');
        offer.default();
    },

    customerOrderTracking: () =>
        import('./pages/customer/order-tracking.js')
            .then(module => module.default()),

};

pages[page]?.();

/* ==============================
   NOTIFICATIONS
============================== */

document.querySelectorAll('.notification').forEach(notification => {
    const closeButton = notification.querySelector('.notification-close');

    let timeout;

    const closeNotification = () => {
        clearTimeout(timeout);

        notification.classList.add('notification-hide');

        notification.addEventListener('animationend', () => {
            notification.remove();
        }, { once: true });
    };

    closeButton?.addEventListener('click', closeNotification);

    timeout = setTimeout(closeNotification, 4000);
});
