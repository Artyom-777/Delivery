@extends('admin.layouts.app')

@section('title', 'Categories')
@section('page', 'adminCategories')

@section('content')
<div class="categories-page">

    <div class="categories-header">
        <div>
            <h1>Categories</h1>
            <p>Manage food categories</p>
        </div>

        <button type="button" id="openCategoryModal">
            <i class="fa-solid fa-plus"></i>
            Add Category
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

    @if($errors->any())
        <div class="alert-error">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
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

    <div class="categories-grid">
        @forelse($categories as $category)
            <div class="category-card">

                @if($category->image)
                    <img
                        src="{{ asset('storage/' . $category->image) }}"
                        alt="{{ $category->name }}"
                    >
                @else
                    <div class="category-placeholder">
                        <i class="fa-solid fa-utensils"></i>
                    </div>
                @endif

                <div class="category-info">
                    <h3>{{ $category->name }}</h3>

                    <span>
                        {{ $category->foods()->count() }} Foods
                    </span>

                    <form
                        action="{{ route('admin.categories.destroy', $category->id) }}"
                        method="POST"
                        onsubmit="return confirm('Are you sure you want to delete this category?')"
                    >
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="delete-category-btn">
                            <i class="fa-solid fa-trash"></i>
                            Delete
                        </button>
                    </form>
                </div>

            </div>
        @empty
            <p>No categories added yet.</p>
        @endforelse
    </div>

    <div class="category-modal" id="categoryModal">
        <div class="category-modal-content">

            <div class="modal-header">
                <h2>Add Category</h2>

                <button type="button" id="closeCategoryModal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form
                action="{{ route('admin.categories.store') }}"
                method="POST"
                enctype="multipart/form-data"
            >
                @csrf

                <div class="form-group">
                    <label>Category Name</label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Enter category name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Category Image</label>
                    <input
                        type="file"
                        name="image"
                        accept="image/*"
                    >
                </div>

                <button type="submit" class="save-category-btn">
                    Add Category
                </button>
            </form>

        </div>
    </div>

</div>
@endsection
