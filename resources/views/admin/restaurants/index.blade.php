@extends('admin.layouts.app')

@section('title', 'Restaurants')

@section('page', 'adminRestaurants')

@section('content')
<div class="restaurants-page">

    <div class="restaurants-header">
        <div>
            <h1>Restaurants</h1>
            <p>Manage all restaurants</p>
        </div>

        <button type="button" id="openRestaurantForm" class="add-restaurant-btn">
            <i class="fa-solid fa-plus"></i>
            Add Restaurant
        </button>
    </div>

    @if(session('success'))
        <div class="notification notification-success">
            <i class="fa-solid fa-circle-check notification-icon"></i>
            <span>{{ session('success') }}</span>
            <button type="button" class="notification-close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="notification notification-error">
            <i class="fa-solid fa-circle-exclamation notification-icon"></i>
            <span>{{ session('error') }}</span>
            <button type="button" class="notification-close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    
{{-- Restaurants list --}}
<div class="restaurants-grid">
    @forelse($restaurants as $restaurant)

        <div class="restaurant-card">

            <a href="{{ route('admin.restaurants.foods', $restaurant->id) }}"
               class="restaurant-card-link">

                <div class="restaurant-card-image">
                    <img
                        src="{{ asset('storage/' . $restaurant->image) }}"
                        alt="{{ $restaurant->name }}"
                    >
                </div>

                <div class="restaurant-card-info">
                    <h3>{{ $restaurant->name }}</h3>

                    <p>
                        <i class="fa-solid fa-phone"></i>
                        {{ $restaurant->phone ?? 'No phone' }}
                    </p>

                    <p>
                        <i class="fa-solid fa-location-dot"></i>
                        {{ $restaurant->address ?? 'No address' }}
                    </p>

                    <p>
                        <i class="fa-solid fa-clock"></i>
                        {{ $restaurant->opening_time }} - {{ $restaurant->closing_time }}
                    </p>

                    <p class="restaurant-description">
                        {{ $restaurant->description ?? 'No description' }}
                    </p>
                </div>

            </a>

            <form
                action="{{ route('admin.restaurants.destroy', $restaurant->id) }}"
                method="POST"
                onsubmit="return confirm('Are you sure you want to remove this restaurant?')"
            >
                @csrf
                @method('DELETE')

                <button type="submit" class="delete-restaurant-btn">
                    <i class="fa-solid fa-trash"></i>
                    Delete
                </button>
            </form>

        </div>

    @empty
        <p>No restaurants found.</p>
    @endforelse
</div>

    {{-- Add Restaurant Modal --}}
    <div class="restaurant-modal" id="restaurantModal">
        <div class="restaurant-modal-content">

            <div class="modal-header">
                <h2>Add Restaurant</h2>
                <button type="button" id="closeRestaurantForm">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form action="{{ route('admin.restaurants.store') }}"
                  method="POST"
                  enctype="multipart/form-data">
                @csrf

                <div class="restaurant-form-grid">

                    <div class="form-group">
                        <label>Restaurant Image</label>
                        <input type="file" name="image" accept="image/*" required>
                    </div>

                    <div class="form-group">
                        <label>Restaurant Name</label>
                        <input type="text" name="name"
                               placeholder="Enter restaurant name" required>
                    </div>

                    <div class="form-group full-width">
                        <label>Description</label>
                        <textarea name="description"
                                  placeholder="Enter description"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone"
                               placeholder="Enter phone number">
                    </div>

                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="address"
                               placeholder="Enter address">
                    </div>

                    <div class="form-group full-width">
                        <label>Select Restaurant Location</label>

                        <div id="restaurantMap"></div>
                    </div>

                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">

                    <div class="form-group">
                        <label>Opening Time</label>
                        <input type="time" name="opening_time" required>
                    </div>

                    <div class="form-group">
                        <label>Closing Time</label>
                        <input type="time" name="closing_time" required>
                    </div>

                </div>

                <button type="submit" class="save-restaurant-btn">
                    Add Restaurant
                </button>
            </form>
        </div>
    </div>

</div>
@endsection