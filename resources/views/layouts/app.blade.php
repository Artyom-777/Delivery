<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <title>@yield('title', 'Food Delivery')</title>

    @vite([
        'resources/scss/app.scss',
        'resources/js/app.js',
    ])  
</head>

<body data-page="@yield('page')">

    @include('partials.notifications')

    @if(auth()->check() && auth()->user()->role === 'courier')

        <div
            class="courier-location-tracker"
            data-is-online="{{ auth()->user()->courierProfile?->is_available ? 'true' : 'false' }}"
            data-location-url="{{ route('courier.location.update') }}"
            data-csrf-token="{{ csrf_token() }}"
        ></div>

        <div class="courier-layout">
            @include('courier.partials.sidebar')

            <main class="courier-main">
                @yield('content')
            </main>
        </div>

    @elseif(auth()->check() && auth()->user()->role === 'admin')

        <div class="admin-layout">
            @include('admin.partials.sidebar')

            <main class="admin-main">
                @yield('content')
            </main>
        </div>

    @else

        @yield('content')

    @endif

</body>

</html>
