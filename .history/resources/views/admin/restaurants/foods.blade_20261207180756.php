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


    @if(session('success'))
        <div class="alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert-error">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="food-modal" id="foodModal">
        <div class="food-modal-content">

            <div class="modal-header">
                <h2>Add Food</h2>

                <button type="button" id="closeFoodModal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form
                action="{{ route('admin.restaurants.foods.store', $restaurant->id) }}"
                method="POST"
                enctype="multipart/form-data"
            >
                @csrf

                <div class="food-form-grid">

                    <div class="form-group">
                        <label>Food Image</label>
                        <input type="file" name="image" accept="image/*" required>
                    </div>

                    <div class="form-group">
                        <label>Food Name</label>
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Enter food name"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" required>
                            <option value="">Select category</option>

                            @foreach($categories as $category)
                                <option
                                    value="{{ $category->id }}"
                                    @selected(old('category_id') == $category->id)
                                >
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Regular Price (AMD)</label>
                        <input
                            type="number"
                            name="price"
                            value="{{ old('price') }}"
                            min="0.01"
                            step="0.01"
                            placeholder="Enter price"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Discount Price (AMD)</label>
                        <input
                            type="number"
                            name="discount_price"
                            value="{{ old('discount_price') }}"
                            min="0.01"
                            step="0.01"
                            placeholder="Optional"
                        >
                    </div>

                    <div class="form-group full-width">
                        <label>Description</label>
                        <textarea
                            name="description"
                            placeholder="Enter food description"
                        >{{ old('description') }}</textarea>
                    </div>

                </div>

                <button type="submit" class="save-food-btn">
                    Add Food
                </button>
            </form>

        </div>
    </div>


</div>
@endsection
