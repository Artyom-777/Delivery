<aside class="admin-sidebar">
    <div class="sidebar-logo">
        <h2>Delivery</h2>
    </div>

    <nav class="sidebar-nav">
        <a href="{{ route('admin.dashboard') }}"
           class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-house"></i>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('admin.restaurants.index') }}"
           class="{{ request()->routeIs('admin.restaurants.*') ? 'active' : '' }}">
            <i class="fa-solid fa-utensils"></i>
            <span>Restaurants</span>
        </a>

        <a href="{{ route('admin.categories.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">

                <i class="fa-solid fa-layer-group"></i>

                <span>Categories</span>
        </a>

        <a href="{{ route('admin.orders.index') }}"
           class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
            <i class="fa-solid fa-bag-shopping"></i>
            <span>Orders</span>
        </a>

        <a href="{{ route('admin.customers.index') }}"
           class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
            <i class="fa-solid fa-users"></i>
            <span>Customers</span>
        </a>

        <a href="{{ route('admin.couriers.index') }}"
           class="{{ request()->routeIs('admin.couriers.*') ? 'active' : '' }}">
            <i class="fa-solid fa-motorcycle"></i>
            <span>Couriers</span>
        </a>
    </nav>

    <div class="sidebar-user">
        <div class="sidebar-user-info">
            <h4>{{ Auth::user()->name }}</h4>
            <p>{{ Auth::user()->email }}</p>
            <span>{{ ucfirst(Auth::user()->role) }}</span>
        </div>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="sidebar-logout">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Log out</span>
            </button>
        </form>
    </div>
</aside>