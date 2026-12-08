<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Food Delivery')</title>

    @vite([
        'resources/scss/app.scss',
        'resources/js/app.js',
        'resources/scss/pages/admin/sidebar.scss',
    ])
</head>

<body data-page="@yield('page', 'default')">

    @yield('content')

</body>
</html>
