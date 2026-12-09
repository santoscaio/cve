<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'CVE Monitor' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-950 text-slate-100">
    <header class="border-b border-slate-800 bg-slate-900">
        <div class="mx-auto flex w-full flex-wrap items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="text-sm font-semibold tracking-wide text-white">CVE Monitor</a>
            @auth
                <nav class="flex flex-wrap items-center gap-4 text-sm text-slate-300">
                    <a href="{{ route('dashboard') }}" class="hover:text-white">Dashboard</a>
                    <a href="{{ route('products.index') }}" class="hover:text-white">Products</a>
                    <a href="{{ route('users.index') }}" class="hover:text-white">Users</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="cursor-pointer hover:text-white">Log out</button>
                    </form>
                </nav>
            @endauth
        </div>
    </header>
    <main class="mx-auto w-full flex-1 px-4 py-6 {{ $__env->hasSection('wide') ? '' : 'max-w-7xl' }}">
        @if (session('status'))
            <p class="mb-4 rounded border border-emerald-800 bg-emerald-950 px-3 py-2 text-sm text-emerald-200">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>
    <footer class="border-t border-slate-800 bg-slate-900">
        <div class="mx-auto flex w-full flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3 text-xs text-slate-400">
            <span>{{ config('app.version') }}</span>
            <p>Developed by <a href="https://santoscaio.com" class="text-slate-300 hover:text-white">CaioSantos (santoscaio.com)</a></p>
        </div>
    </footer>
</body>
</html>
