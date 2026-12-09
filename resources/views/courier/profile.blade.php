@extends('layouts.app')

@section('page', 'courierProfile')

@section('content')

<div class="courier-profile">

    <div class="profile-header">
        <h1>My Profile</h1>
        <p>Manage your courier information.</p>
    </div>

    <div class="profile-card">

        <div class="profile-avatar">
            <i class="fa-solid fa-user"></i>
        </div>

        <div class="profile-details">

            <div class="profile-item">
                <span>Full Name</span>
                <strong>{{ $user->name }}</strong>
            </div>

            <div class="profile-item">
                <span>Email Address</span>
                <strong>{{ $user->email }}</strong>
            </div>

            <div class="profile-item">
                <span>Vehicle Type</span>
                <strong>
                    {{ $profile?->vehicle_type ?? 'Not specified' }}
                </strong>
            </div>

            <div class="profile-item">
                <span>Availability</span>

                @if($profile?->is_available)
                    <strong class="online">Online</strong>
                @else
                    <strong class="offline">Offline</strong>
                @endif
            </div>

        </div>

        <a href="{{ route('courier.dashboard') }}" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i>
            Back to Dashboard
        </a>

    </div>


    {{-- Edit Profile --}}
    <div class="edit-profile-card">

        <h3>Edit Profile</h3>

        @if(session('success'))
            <div class="profile-success">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="profile-error">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('courier.profile.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="vehicle_type">Vehicle Type</label>

                <input
                    type="text"
                    id="vehicle_type"
                    name="vehicle_type"
                    value="{{ old('vehicle_type', $profile?->vehicle_type) }}"
                    placeholder="Example: Bicycle, Motorcycle, Car"
                    maxlength="50"
                    required
                >
            </div>

            <button type="submit" class="save-profile-btn">
                <i class="fa-solid fa-floppy-disk"></i>
                Save Changes
            </button>
        </form>

    </div>


</div>

@endsection
