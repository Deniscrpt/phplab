<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Блог') — {{ config('app.name', 'Laravel') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    body { background: #f5f6f8; }
    .meta { color: #6b7280; font-size: 14px; }
    .tag { background: #e0e7ff; border-radius: 4px; padding: 2px 8px; margin-right: 6px; font-size: 13px; }
    .card:not(.shadow-sm) { padding: 16px 20px; margin-bottom: 16px; }
</style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="{{ route('home') }}">Інтернет-блог</a>
            <ul class="navbar-nav me-auto flex-row gap-3">
                <li class="nav-item"><a class="nav-link" href="{{ route('blog.index') }}">Стрічка</a></li>
                @auth
                    <li class="nav-item"><a class="nav-link" href="{{ route('blog.create') }}">Новий допис</a></li>
                @endauth
            </ul>

            <ul class="navbar-nav ms-auto flex-row gap-3">
                @guest
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Увійти</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('register') }}">Реєстрація</a></li>
                @endguest
                @auth
                    <li class="nav-item"><span class="nav-link text-info">{{ Auth::user()->name }}</span></li>
                    <li class="nav-item">
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-link nav-link">Вийти</button>
                        </form>
                    </li>
                @endauth
            </ul>
        </div>
    </nav>

    <main class="container">
        <x-flash-message />

        @yield('content')
    </main>

    <footer class="text-center text-muted small py-4">Інтернет-блог · Гошовський Д. М., КН-41</footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
