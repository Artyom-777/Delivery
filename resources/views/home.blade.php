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
                        <a href="#" class="category-item">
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
            <section class="restaurants-section">
                <div class="section-heading">
                    <h2>Popular restaurants</h2>
                    <a href="#" class="see-all">See all</a>
                </div>

                <div class="restaurants-grid">

            @forelse($restaurants as $restaurant)
                <article class="restaurant-card">

                    <div class="restaurant-image">
                        @if($restaurant->image)
                            <img
                                src="{{ asset('storage/' . $restaurant->image) }}"
                                alt="{{ $restaurant->name }}"
                            >
                        @endif

                        <button class="favorite-btn" type="button" aria-label="Add to favorites">♡</button>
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
            @empty
                <p>No restaurants available.</p>
            @endforelse

            </div>
            </section>

            {{-- Special offers --}}
            <section class="restaurants-section">
                <div class="section-heading">
                    <h2>Special for you</h2>
                    <a href="#" class="see-all">See all</a>
                </div>

                <div class="restaurants-grid">

                @forelse($specialFoods as $food)
                    <article class="restaurant-card">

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

                        <p>{{ $food->restaurant->name ?? 'Restaurant' }}</p>

                        <div class="food-prices">
                            @if($food->discount_price)
                                <del>{{ number_format($food->price, 0) }} AMD</del>
                                <strong>{{ number_format($food->discount_price, 0) }} AMD</strong>
                            @else
                                <strong>{{ number_format($food->price, 0) }} AMD</strong>
                            @endif
                        </div>

                    </article>
                @empty
                    <p>No special offers available.</p>
                @endforelse

                </div>
            </section>

        </div>
    </main>

@endsection
