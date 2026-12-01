<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Блог') — {{ config('app.name', 'Laravel') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #f5f6f8; color: #1f2933; }
        header { background: #1f2933; padding: 14px 24px; }
        header a { color: #fff; text-decoration: none; margin-right: 18px; }
        main { max-width: 760px; margin: 24px auto; padding: 0 16px; }
        .card { background: #fff; border-radius: 8px; padding: 16px 20px; margin-bottom: 16px; }
        .meta { color: #6b7280; font-size: 14px; }
        .tag { background: #e0e7ff; border-radius: 4px; padding: 2px 8px; margin-right: 6px; font-size: 13px; }
        .flash { background: #d1fae5; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; }
        .errors { background: #fee2e2; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; }
        label { display: block; margin-top: 12px; font-weight: 600; }
        input[type=text], input[type=datetime-local], select, textarea { width: 100%; padding: 8px; box-sizing: border-box; }
        button { margin-top: 14px; padding: 8px 16px; cursor: pointer; }
        footer { text-align: center; color: #6b7280; font-size: 13px; padding: 24px; }
    </style>
</head>
<body>
    <header>
        <a href="{{ route('blog.index') }}">Стрічка</a>
        <a href="{{ route('blog.create') }}">Новий допис</a>
    </header>

    <main>
        <x-flash-message />

        @yield('content')
    </main>

    <footer>Інтернет-блог · Гошовський Д. М., КН-41</footer>
</body>
</html>
