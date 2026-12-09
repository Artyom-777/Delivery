/* ==============================
   GLOBAL COMPONENTS
============================== */

import './components/header.js';
import './components/sidebar.js';
import './components/modal.js';

/* ==============================
   PAGE MODULES
============================== */

const page = document.body.dataset.page;

const pages = {
    home: () => import('./pages/home.js'),
    login: () => import('./pages/login.js'),
    register: () => import('./pages/register.js'),
    adminRestaurants: () => import('./pages/admin/restaurants.js'),
    adminRestaurantFoods: () => import('./pages/admin/restaurant-foods.js'),
    adminCategories: () => import('./pages/admin/categories.js'),
    restaurantDetail: () => import('./pages/restaurant-detail.js'),
    cart: () => import('./pages/cart.js').then(module => module.default()),
    checkout: () => import('./pages/checkout.js').then(module => module.default()),
    courierActiveDelivery: () => import('./pages/courier/active-delivery.js')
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
