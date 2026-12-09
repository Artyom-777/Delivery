<aside class="courier-sidebar">

    <div class="sidebar-logo">
        <h2>Delivery</h2>
        <span>Courier Panel</span>
    </div>

    <nav class="sidebar-nav">

        <a href="{{ route('courier.dashboard') }}"
           class="{{ request()->routeIs('courier.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-house"></i>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('courier.profile') }}"
           class="{{ request()->routeIs('courier.profile*') ? 'active' : '' }}">
            <i class="fa-solid fa-user"></i>
            <span>My Profile</span>
        </a>

        <a href="{{ route('courier.active-delivery') }}"
           class="{{ request()->routeIs('courier.active-delivery') ? 'active' : '' }}">
            <i class="fa-solid fa-truck-fast"></i>
            <span>Active Delivery</span>
        </a>

        <a href="{{ route('courier.delivery-history') }}"
           class="{{ request()->routeIs('courier.delivery-history') ? 'active' : '' }}">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Delivery History</span>
        </a>

        {{-- Active Delivery և History կավելացնենք համապատասխան էջերը ստեղծելուց հետո --}}

    </nav>

    <div class="sidebar-user">

        <div class="sidebar-user-info">
            <h4>{{ Auth::user()->name }}</h4>
            <p>{{ Auth::user()->email }}</p>
            <span>Courier</span>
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
