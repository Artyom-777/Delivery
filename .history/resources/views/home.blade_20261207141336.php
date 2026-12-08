
@extends('layouts.app')

@section('title', 'Home | Delivery')

@section('page', 'home')

@section('content')

    <main class="home-page">

        {{-- Header --}}
        <header class="main-header">
            <a href="{{ route('home') }}" class="logo">
                Delivery<span>.</span>
            </a>

            <div class="header-search">
                <span class="search-icon">⌕</span>
                <input type="search" placeholder="Search in foods and restaurants...">
            </div>

            <div class="header-actions">
                <button class="address-btn" type="button">
                    <span>➤</span>
                    Enter address
                </button>

                <a href="{{ route('login') }}" class="login-btn">
                    Log in
                </a>
            </div>
        </header>

        <div class="home-container">

            {{-- Categories --}}
            <section class="categories-section">
                <div class="section-heading">
                    <h2>What to order</h2>
                </div>

                <div class="categories-list">

                    <a href="#" class="category-item">
                        <div class="category-image">
                            <img src="https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=300" alt="Burger">
                        </div>
                        <span>Burgers</span>
                    </a>

                    <a href="#" class="category-item">
                        <div class="category-image">
                            <img src="https://images.unsplash.com/photo-1579751626657-72bc17010498?w=300" alt="Pizza">
                        </div>
                        <span>Pizza</span>
                    </a>

                    <a href="#" class="category-item">
                        <div class="category-image">
                            <img src="https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=300" alt="Sushi">
                        </div>
                        <span>Sushi</span>
                    </a>

                    <a href="#" class="category-item">
                        <div class="category-image">
                            <img src="https://images.unsplash.com/photo-1473093295043-cdd812d0e601?w=300" alt="Pasta">
                        </div>
                        <span>Pasta</span>
                    </a>

                    <a href="#" class="category-item">
                        <div class="category-image">
                            <img src="https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=300" alt="Noodles">
                        </div>
                        <span>Noodles</span>
                    </a>

                    <a href="#" class="category-item">
                        <div class="category-image">
                            <img src="https://images.unsplash.com/photo-1529006557810-274b9b2fc783?w=300" alt="Shawarma">
                        </div>
                        <span>Shawarma</span>
                    </a>

                    <a href="#" class="category-item">
                        <div class="category-image">
                            <img src="https://images.unsplash.com/photo-1546549032-9571cd6b27df?w=300" alt="Salads">
                        </div>
                        <span>Salads</span>
                    </a>

                </div>
            </section>

            {{-- Popular Restaurants --}}
            <section class="restaurants-section">
                <div class="section-heading">
                    <h2>Popular restaurants</h2>
                    <a href="#" class="see-all">See all</a>
                </div>

                <div class="restaurants-grid">

                    <article class="restaurant-card">
                        <div class="restaurant-image">
                            <img src="https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=700" alt="Burger restaurant">
                            <button class="favorite-btn" type="button" aria-label="Add to favorites">♡</button>
                        </div>
                        <div class="restaurant-info">
                            <h3>Burger House</h3>
                            <span class="rating">★ 4.8</span>
                        </div>
                        <p>20–30 min · Burgers</p>
                        <span class="delivery-label">Free delivery</span>
                    </article>

                    <article class="restaurant-card">
                        <div class="restaurant-image">
                            <img src="https://images.unsplash.com/photo-1513104890138-7c749659a591?w=700" alt="Pizza restaurant">
                            <button class="favorite-btn" type="button" aria-label="Add to favorites">♡</button>
                        </div>
                        <div class="restaurant-info">
                            <h3>Pizza Time</h3>
                            <span class="rating">★ 4.7</span>
                        </div>
                        <p>25–35 min · Pizza</p>
                        <span class="delivery-label">Free delivery</span>
                    </article>

                    <article class="restaurant-card">
                        <div class="restaurant-image">
                            <img src="https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=700" alt="Sushi restaurant">
                            <button class="favorite-btn" type="button" aria-label="Add to favorites">♡</button>
                        </div>
                        <div class="restaurant-info">
                            <h3>Sushi World</h3>
                            <span class="rating">★ 4.9</span>
                        </div>
                        <p>30–40 min · Sushi</p>
                        <span class="delivery-label">Special offer</span>
                    </article>

                    <article class="restaurant-card">
                        <div class="restaurant-image">
                            <img src="https://images.unsplash.com/photo-1529006557810-274b9b2fc783?w=700" alt="Shawarma restaurant">
                            <button class="favorite-btn" type="button" aria-label="Add to favorites">♡</button>
                        </div>
                        <div class="restaurant-info">
                            <h3>Shawarma Point</h3>
                            <span class="rating">★ 4.6</span>
                        </div>
                        <p>15–25 min · Shawarma</p>
                        <span class="delivery-label">Free delivery</span>
                    </article>

                </div>
            </section>

            {{-- Special offers --}}
            <section class="restaurants-section">
                <div class="section-heading">
                    <h2>Special for you</h2>
                    <a href="#" class="see-all">See all</a>
                </div>

                <div class="restaurants-grid">

                    <article class="restaurant-card">
                        <div class="restaurant-image">
                            <img src="https://images.unsplash.com/photo-1550547660-d9450f859349?w=700" alt="Special burger">
                        </div>
                        <div class="restaurant-info">
                            <h3>Classic Burger</h3>
                            <span class="rating">★ 4.9</span>
                        </div>
                        <p>Burger House</p>
                        <span class="delivery-label">20% discount</span>
                    </article>

                    <article class="restaurant-card">
                        <div class="restaurant-image">
                            <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=700" alt="Special pizza">
                        </div>
                        <div class="restaurant-info">
                            <h3>Special Pizza</h3>
                            <span class="rating">★ 4.8</span>
                        </div>
                        <p>Pizza Time</p>
                        <span class="delivery-label">Special offer</span>
                    </article>

                    <article class="restaurant-card">
                        <div class="restaurant-image">
                            <img src="https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=700" alt="Noodles">
                        </div>
                        <div class="restaurant-info">
                            <h3>Asian Noodles</h3>
                            <span class="rating">★ 4.7</span>
                        </div>
                        <p>Asian Food</p>
                        <span class="delivery-label">Free delivery</span>
                    </article>

                    <article class="restaurant-card">
                        <div class="restaurant-image">
                            <img src="https://images.unsplash.com/photo-1544025162-d76694265947?w=700" alt="Grilled food">
                        </div>
                        <div class="restaurant-info">
                            <h3>Grill Special</h3>
                            <span class="rating">★ 4.8</span>
                        </div>
                        <p>Grill House</p>
                        <span class="delivery-label">Special offer</span>
                    </article>

                </div>
            </section>

        </div>
    </main>

@endsection
