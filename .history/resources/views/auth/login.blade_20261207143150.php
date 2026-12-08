
@extends('layouts.app')

@section('title', 'Login | Delivery')

@section('page', 'login')

@section('content')

<main class="auth-page">

    <div class="auth-card">

        <a href="{{ route('home') }}" class="auth-logo">
            Delivery<span>.</span>
        </a>

        <h1>Welcome back</h1>
        <p class="auth-subtitle">Log in to continue to Delivery.</p>

        <form action="{{ route('login.store') }}" method="POST">
            @csrf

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
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    minlength="6"
                    required
                >

                @error('password')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <label class="remember-me">
                <input type="checkbox" name="remember" value="1">
                Remember me
            </label>

            <button type="submit" class="auth-submit">
                Log in
            </button>

        </form>

        <p class="auth-footer">
            Don't have an account?
            <a href="{{ route('register') }}">Create account</a>
        </p>

    </div>

</main>

@endsection

