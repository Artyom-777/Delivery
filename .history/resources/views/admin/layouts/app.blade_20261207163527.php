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

        <div class="admin-content">

            @include('partials.header')

            <main class="admin-main">
                @yield('content')
            </main>

        </div>

    </div>

</body>
</html>