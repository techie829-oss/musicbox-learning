<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'My Learmy Account') — Learmy AI Music Studio</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-[#0b0b12] text-zinc-100 antialiased" style="--primary:#7c3aed">
        <header class="border-b border-white/10 bg-white/[0.03]">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
                <a href="/studio" class="font-bold text-white">Learmy <span class="text-violet-400">AI Music Studio</span></a>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm text-zinc-400">{{ auth()->user()->name }} · {{ auth()->user()->role === 'parent' ? 'Parent' : 'Student' }}</span>
                    <a href="/studio" class="btn-ghost">Studio</a>
                    @if (auth()->user()->role === 'parent')
                        <a href="{{ route('account.parent') }}" class="btn-ghost">My Dashboard</a>
                    @else
                        <a href="{{ route('account.student') }}" class="btn-ghost">My Dashboard</a>
                    @endif
                    <form method="POST" action="{{ route('account.logout') }}">
                        @csrf
                        <button type="submit" class="btn-ghost">Logout</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-6 sm:px-6">
            @if (session('success'))
                <p class="mb-5 rounded-xl border border-emerald-400/40 bg-emerald-400/10 px-4 py-3 text-sm font-medium text-emerald-200" role="status">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-rose-400/40 bg-rose-400/10 px-4 py-3 text-sm text-rose-200" role="alert">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </body>
</html>
