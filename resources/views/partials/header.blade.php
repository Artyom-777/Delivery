<header class="main-header">

    <a href="{{ route('home') }}" class="logo">
        Delivery<span>.</span>
    </a>

    <div class="header-search">
        <span class="search-icon">⌕</span>

        <input
            type="search"
            placeholder="Search in foods and restaurants..."
        >
    </div>

    @auth
        @if(auth()->user()->role === 'customer')
            <a href="{{ route('cart.index') }}" class="header-cart-btn"
            title="My Cart">
                <i class="fa-solid fa-cart-shopping"></i>
            </a>
        @endif
    @endauth

    <div class="header-actions">

        <button class="address-btn" type="button">
            <span>➤</span>
            Enter address
        </button>

        @guest

            <a href="{{ route('login') }}" class="login-btn">
                Log in
            </a>

            <a href="{{ route('register') }}" class="register-btn">
                Register
            </a>

        @else

            <div class="user-info">
                <span class="user-name">
                    {{ Auth::user()->name }}
                </span>

                <span class="user-role">
                    {{ ucfirst(Auth::user()->role) }}
                </span>
            </div>

            <form
                action="{{ route('logout') }}"
                method="POST"
                class="logout-form"
            >
                @csrf

                <button type="submit" class="logout-btn">
                    <span>↪</span>
                    Log out
                </button>
            </form>

        @endguest

    </div>

</header>
