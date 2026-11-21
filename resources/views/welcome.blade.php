<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Sales</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            margin: 0;
            background: #f8f9fa;
            color: #1f2937;
        }

        nav {
            background: #111827;
            color: #fff;
            padding: 14px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        nav a,
        nav button {
            color: #fff;
            text-decoration: none;
            margin-left: 12px;
            background: transparent;
            border: 1px solid #4b5563;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }

        nav a.btn-yellow {
            background: #facc15;
            color: #111827;
            border-color: #facc15;
            font-weight: 600;
        }

        .container {
            max-width: 960px;
            margin: 32px auto;
            padding: 0 20px;
        }

        .card {
            background: #fff;
            padding: 24px;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <nav>
        <strong>Online Sales</strong>
        <div>
            @auth
            <span>Halo, {{ auth()->user()->name }}</span>
            <form action="{{ route('logout') }}" method="POST" style="display:inline;">
                @csrf
                <button type="submit">Logout</button>
            </form>
            @else
            <a href="{{ route('login') }}">Login</a>
            <a href="{{ route('register') }}" class="btn-yellow">Register</a>
            @endauth
        </div>
    </nav>

    <div class="container">
        @if (session('status'))
        <div class="alert-success">{{ session('status') }}</div>
        @endif

        <div class="card">
            <h1>Katalog Produk</h1>
            <p>Selamat datang di aplikasi Online Sales. Silakan lanjutkan bagian M1.10 sesuai instruksi modul praktikum.</p>
        </div>
    </div>
</body>

</html>