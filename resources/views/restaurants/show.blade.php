@extends('layouts.app')

@section('title', $restaurant->name . ' | Delivery')

@section('page', 'restaurantDetail')

@section('content')

@include('partials.header')

<main class="restaurant-detail">

    {{-- Restaurant information --}}
    <section class="restaurant-hero">
        <div class="restaurant-hero-image">
            <img
                src="{{ $restaurant->image ? asset('storage/' . $restaurant->image) : '' }}"
                alt="{{ $restaurant->name }}"
            >
        </div>

       
        <div class="restaurant-hero-info">

        <a href="{{ route('home') }}" class="back-button">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back</span>
        </a>

        <h1>{{ $restaurant->name }}</h1>

        <div class="restaurant-rating">
            <i class="fa-solid fa-star"></i>
            <strong>{{ number_format($restaurant->rating_avg, 1) }}</strong>
            <span>({{ $restaurant->reviews_count }} reviews)</span>
        </div>

        @if($restaurant->description)
            <p>
                <i class="fa-solid fa-circle-info"></i>
                {{ $restaurant->description }}
            </p>
        @endif

        <p>
            <i class="fa-solid fa-location-dot"></i>
            {{ $restaurant->address ?? 'Address unavailable' }}
        </p>

        <p>
            <i class="fa-solid fa-phone"></i>
            {{ $restaurant->phone ?? 'Phone unavailable' }}
        </p>

        <p>
            <i class="fa-regular fa-clock"></i>
            {{ \Carbon\Carbon::parse($restaurant->opening_time)->format('H:i') }}
            –
            {{ \Carbon\Carbon::parse($restaurant->closing_time)->format('H:i') }}
        </p>

        </div>

    </section>

    {{-- Rating form --}}
    @auth
        @if(auth()->user()->role === 'customer')
           
    <section class="restaurant-review">
        <h2>{{ $userReview ? 'Update your rating' : 'Rate this restaurant' }}</h2>

        {{-- Restaurant location map --}}
        @if($restaurant->latitude && $restaurant->longitude)
            <section class="restaurant-location">
                <h2>Restaurant location</h2>

                <div
                    id="restaurant-map"
                    data-latitude="{{ $restaurant->latitude }}"
                    data-longitude="{{ $restaurant->longitude }}"
                    data-name="{{ $restaurant->name }}"
                ></div>
            </section>
        @endif

        <form
            action="{{ route('customer.restaurants.reviews.store', $restaurant->id) }}"
            method="POST"
            id="restaurant-rating-form"
        >
            @csrf

            <label>Your rating</label>

            <div id="rating-message" class="rating-message" hidden></div>

            <div
                class="rating-input"
                id="rating-input"
                data-can-review="{{ $canReview ? '1' : '0' }}"
            >
                @for($i = 1; $i <= 5; $i++)
                    <button
                        type="button"
                        class="rating-star"
                        data-rating="{{ $i }}"
                        aria-label="Rate {{ $i }} stars"
                    >
                        <i class="fa-solid fa-star"></i>
                    </button>
                @endfor
            </div>

            <input
                type="hidden"
                name="rating"
                id="selected-rating"
                value="{{ old('rating', $userReview?->rating ?? '') }}"
                required
            >

            <label for="comment">Comment (optional)</label>

            <textarea
                name="comment"
                id="comment"
                maxlength="1000"
            >{{ old('comment', $userReview?->comment) }}</textarea>

            <button type="submit">
                {{ $userReview ? 'Update rating' : 'Submit rating' }}
            </button>
        </form>
    </section>

        @endif
    @endauth

    {{-- Categories --}}
   
    <section class="restaurant-categories">
        <h2>Categories</h2>

        <div class="category-list">
            <button
                type="button"
                class="category-item active"
                data-category="all"
            >
                All
            </button>

            @foreach($categories as $category)
                <button
                    type="button"
                    class="category-item"
                    data-category="{{ $category->id }}"
                >
                    {{ $category->name }}
                </button>
            @endforeach
        </div>
    </section>

    {{-- Food menu --}}
    <section class="restaurant-menu">
        <h2>Menu</h2>

        <div class="food-grid">
            @forelse($restaurant->foods as $food)
            <article
                class="food-card"
                data-category="{{ $food->category_id }}"
            >
                    @if($food->image)
                        <img
                            src="{{ asset('storage/' . $food->image) }}"
                            alt="{{ $food->name }}"
                        >
                    @endif

                    <div class="food-info">
                        <h3>{{ $food->name }}</h3>

                        @if($food->category)
                            <span>{{ $food->category->name }}</span>
                        @endif

                        <p>{{ $food->description }}</p>

                        @if($food->discount_price)
                            <strong>{{ number_format($food->discount_price, 2) }} AMD</strong>
                            <del>{{ number_format($food->price, 2) }} AMD</del>
                        @else
                            <strong>{{ number_format($food->price, 2) }} AMD</strong>
                        @endif

                        @auth
                            @if(auth()->user()->role === 'customer')
                                <form
                                    action="{{ route('cart.add', $food->id) }}"
                                    method="POST"
                                    class="food-add-to-cart-form"
                                >
                                    @csrf

                                    <button type="submit" class="food-add-to-cart-btn">
                                        <i class="fa-solid fa-cart-plus"></i>
                                        <span>Add to Cart</span>
                                    </button>
                                </form>
                            @endif
                        @endauth
                    </div>
                </article>
            @empty
                <p>No food available yet.</p>
            @endforelse
        </div>
    </section>

</main>

@endsection