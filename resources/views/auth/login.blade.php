@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-md rounded-lg border border-slate-800 bg-slate-900 p-6">
        <h1 class="text-lg font-semibold text-white">Sign in</h1>
        <p class="mt-1 text-sm text-slate-400">Access is limited to people who follow the products.</p>
        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm text-slate-300">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                @error('email')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password" class="block text-sm text-slate-300">Password</label>
                <input id="password" name="password" type="password" required
                    class="mt-1 w-full rounded border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                @error('password')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-300">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-600">
                Keep me signed in
            </label>
            <button type="submit" class="rounded bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-500">
                Sign in
            </button>
        </form>
    </div>
@endsection
