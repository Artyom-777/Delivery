<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <title>@yield('title', 'Admin Panel')</title>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body data-page="@yield('page')">

    @include('partials.notifications')

    <div class="admin-layout">
        @include('admin.partials.sidebar')

        <main class="admin-main">
            @yield('content')
        </main>
    </div>

</body>
</html>