<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Toko Online') — Laravel Online Sales</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-vh-100 d-flex flex-column">

    <div class="top-note">
        Selamat Datang di Online Sales — Belanja Mudah dan Praktis
    </div>

    <header class="site-header">
        <nav class="nav container">

            <a class="brand" href="{{ url('/') }}">
                <span class="brand-mark">O</span>
                <span>Online Sales</span>
            </a>

            @auth
            <span class="account">
                {{ auth()->user()->name }}
                ({{ auth()->user()->role }})
            </span>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-danger">
                    Logout
                </button>
            </form>
            @else
            <a href="{{ route('login') }}" class="btn-light">
                Login
            </a>

            <a href="{{ route('register') }}" class="btn">
                Register
            </a>
            @endauth

        </nav>
    </header>

    <main class="container flex-grow-1">
        @include('layouts.flash')

        @yield('content')
    </main>

    <footer class="container footer">
        <span>© {{ date('Y') }} Online Sales</span>
        <span>Laravel Online Sales</span>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="{{ asset('js/store.js') }}"></script>

    @stack('scripts')

</body>

</html>