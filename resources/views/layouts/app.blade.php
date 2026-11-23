<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'CVE Monitor' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
    <header class="border-b border-slate-800 bg-slate-900">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="text-sm font-semibold tracking-wide text-white">CVE Monitor</a>
            @auth
                <nav class="flex flex-wrap items-center gap-4 text-sm text-slate-300">
                    <a href="{{ route('dashboard') }}" class="hover:text-white">Dashboard</a>
                    <a href="{{ route('products.index') }}" class="hover:text-white">Produtos</a>
                    <a href="{{ route('users.index') }}" class="hover:text-white">Utilizadores</a>
                    <a href="{{ route('telegram.index') }}" class="hover:text-white">Telegram</a>
                    <a href="{{ route('password.edit') }}" class="hover:text-white">Trocar senha</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="hover:text-white">Sair</button>
                    </form>
                </nav>
            @endauth
        </div>
    </header>
    <main class="mx-auto max-w-7xl px-4 py-6">
        @if (session('status'))
            <p class="mb-4 rounded border border-emerald-800 bg-emerald-950 px-3 py-2 text-sm text-emerald-200">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>
</body>
</html>
