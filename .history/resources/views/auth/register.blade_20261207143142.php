
@extends('layouts.app')

@section('title', 'Create Account | Delivery')

@section('page', 'register')

@section('content')

<main class="auth-page">

    <div class="auth-card">

        <a href="{{ route('home') }}" class="auth-logo">
            Delivery<span>.</span>
        </a>

        <h1>Create account</h1>
        <p class="auth-subtitle">Join Delivery and order your favorite food.</p>

        <form action="{{ route('register.store') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="name">Full name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="Enter your name"
                    autocomplete="name"
                    required
                >

                @error('name')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="email">Email address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="Enter your email"
                    autocomplete="email"
                    required
                >

                @error('email')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="role">Account type</label>

                <select id="role" name="role" required>
                    <option value="">Select account type</option>

                    <option value="customer" @selected(old('role') === 'customer')>
                        Customer
                    </option>

                    <option value="courier" @selected(old('role') === 'courier')>
                        Courier
                    </option>
                </select>

                @error('role')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Minimum 6 characters"
                    autocomplete="new-password"
                    minlength="6"
                    required
                >

                @error('password')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirm password</label>

                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Repeat your password"
                    autocomplete="new-password"
                    minlength="6"
                    required
                >
            </div>

            <button type="submit" class="auth-submit">
                Create account
            </button>

        </form>

        <p class="auth-footer">
            Already have an account?
            <a href="{{ route('login') }}">Log in</a>
        </p>

    </div>

</main>

@endsection
