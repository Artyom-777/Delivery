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
    adminadminRestaurants: () => import('./pages/admin/restaurants.js'),
};

pages[page]?.();
