<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Admin Panel')</title>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>

    <div class="admin-layout">
        @include('admin.partials.sidebar')

        <main class="admin-main">
        @include('admin.partials.header')
            <div class="admin-content">
                @yield('content')
            </div>
        </main>
    </div>

</body>
</html>