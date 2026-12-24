@extends('layouts.app')

@section('title', 'Home | Delivery')

@section('page', 'home')

@section('content')

    <main class="home-page">

        {{-- Header --}}
        
        @include('partials.header')

        <div class="home-container">

            {{-- Categories --}}
            <section class="categories-section">
                <div class="section-heading">
                    <h2>What to order</h2>
                </div>

                <div class="categories-list">

                    @forelse($categories as $category)
                        <a href="#" 
                        class="category-card"
                        data-category="{{ $category->id }}"
                        >
                            <div class="category-image">
                                @if($category->image)
                                    <img
                                        src="{{ asset('storage/' . $category->image) }}"
                                        alt="{{ $category->name }}"
                                    >
                                @endif
                            </div>

                            <span>{{ $category->name }}</span>
                        </a>
                    @empty
                        <p>No categories available.</p>
                    @endforelse

                </div>
            </section>

            {{-- Popular Restaurants --}}
            <section class="restaurants-section" id="restaurants-section">
                <div class="section-heading">
                    <h2>Popular restaurants</h2>
                    <a href="#" class="see-all">See all</a>
                </div>

                <div
                    class="restaurants-grid"
                    id="restaurants-grid"
                    data-next-page-url="{{ $restaurants->hasMorePages() ? route('restaurants.load-more', ['page' => 2]) : '' }}"
                >

            @forelse($restaurants as $restaurant)
            <a  
                href="{{ route('restaurants.show', $restaurant->id) }}"
                class="restaurant-card-link"
            >
                <article class="restaurant-card">

                    <div class="restaurant-image">
                        @if($restaurant->image)
                            <img
                                src="{{ asset('storage/' . $restaurant->image) }}"
                                alt="{{ $restaurant->name }}"
                            >
                        @endif

                        <div class="restaurant-rating">
                            @php
                                $rating = (float) $restaurant->rating_avg;
                                $fullStars = (int) floor($rating);
                            @endphp

                            <div class="rating-stars">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="{{ $i <= $fullStars ? 'fa-solid' : 'fa-regular' }} fa-star"></i>
                                @endfor
                            </div>

                        </div>
                    </div>

                    <div class="restaurant-info">
                        <h3>{{ $restaurant->name }}</h3>
                    </div>

                    <p>
                        <i class="fa-regular fa-clock"></i>
                        {{ \Carbon\Carbon::parse($restaurant->opening_time)->format('H:i') }}
                        –
                        {{ \Carbon\Carbon::parse($restaurant->closing_time)->format('H:i') }}
                    </p>

                    <p>
                        <i class="fa-solid fa-phone"></i>
                        {{ $restaurant->phone ?? 'Phone unavailable' }}
                    </p>

                    <p>
                        <i class="fa-solid fa-location-dot"></i>
                        {{ $restaurant->address ?? 'Address unavailable' }}
                    </p>

                </article>
                </a>
            @empty
                <p>No restaurants available.</p>
            @endforelse

            <template id="restaurant-card-template">
                <a href="#" class="restaurant-card-link">
                    <article class="restaurant-card">
                        <div class="restaurant-image">
                            <img src="" alt="">
                            <div class="restaurant-rating">
                                <div class="rating-stars"></div>
                            </div>
                        </div>

                        <div class="restaurant-info">
                            <h3></h3>
                        </div>

                        <p class="restaurant-phone"></p>
                        <p class="restaurant-address"></p>
                    </article>
                </a>
            </template>

            </div>

            <div id="restaurants-loader" hidden>
                <i class="fa-solid fa-spinner fa-spin"></i>
                Loading more restaurants...
            </div>

            <div id="restaurants-scroll-trigger"></div>

            </section>

            {{-- Special offers --}}
           
            <section class="restaurants-section" id="foods-section">

            <div class="section-heading">
                <h2 id="selected-category-title">Special for you</h2>
                <button type="button" id="show-all-foods" hidden>
                    Show all
                </button>
            </div>

            <div class="restaurants-grid" id="foods-grid">

                @forelse($specialFoods as $food)
                    <article
                        class="restaurant-card food-card"
                        data-category="{{ $food->category_id }}"
                    >
                        <div class="restaurant-image">
                            @if($food->image)
                                <img
                                    src="{{ asset('storage/' . $food->image) }}"
                                    alt="{{ $food->name }}"
                                >
                            @endif
                        </div>

                        <div class="restaurant-info">
                            <h3>{{ $food->name }}</h3>
                        </div>

                        <p>
                            <i class="fa-solid fa-utensils"></i>
                            {{ $food->restaurant->name ?? 'Restaurant' }}
                        </p>

                        <div class="food-prices">
                            @if($food->discount_price)
                                <del>{{ number_format($food->price, 0) }} AMD</del>
                                <strong>{{ number_format($food->discount_price, 0) }} AMD</strong>
                            @else
                                <strong>{{ number_format($food->price, 0) }} AMD</strong>
                            @endif
                        </div>

                        <div class="food-card-actions">
                            @auth
                                @if(auth()->user()->role === 'customer')
                                    <form action="{{ route('cart.add', $food->id) }}" method="POST">
                                        @csrf

                                        <input type="hidden" name="quantity" value="1">

                                        <button type="submit" class="add-to-cart-btn">
                                            <i class="fa-solid fa-cart-plus"></i>
                                            Add to Cart
                                        </button>
                                    </form>
                                @else
                                    <span class="cart-login-message">Customer account required</span>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="add-to-cart-btn">
                                    <i class="fa-solid fa-cart-plus"></i>
                                    Login to order
                                </a>
                            @endauth
                        </div>
                    </article>
                @empty
                    <p>No food available.</p>
                @endforelse

            </div>
            </section>


        </div>
    </main>

@endsection
