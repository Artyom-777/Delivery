
@extends('admin.layouts.app')

@section('title', $restaurant->name . ' - Foods')
@section('page', 'adminRestaurantFoods')

@section('content')
<div class="restaurant-foods-page">

    <div class="foods-header">
        <div>
            <h1>{{ $restaurant->name }}</h1>
            <p>Manage restaurant foods</p>
        </div>

        <button type="button" id="openFoodModal">
            <i class="fa-solid fa-plus"></i>
            Add Food
        </button>
    </div>

    <div class="foods-grid">
        @forelse($restaurant->foods as $food)
            <div class="food-card">
                <img
                    src="{{ asset('storage/' . $food->image) }}"
                    alt="{{ $food->name }}"
                >

                <div class="food-info">
                    <h3>{{ $food->name }}</h3>
                    <p>{{ $food->category->name }}</p>
                    <p>{{ $food->description }}</p>

                    <div class="food-prices">
                        @if($food->discount_price)
                            <del>{{ $food->price }} AMD</del>
                            <strong>{{ $food->discount_price }} AMD</strong>
                        @else
                            <strong>{{ $food->price }} AMD</strong>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <p>No foods added yet.</p>
        @endforelse
    </div>

</div>
@endsection
