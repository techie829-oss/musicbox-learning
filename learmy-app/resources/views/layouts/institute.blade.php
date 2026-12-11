@php
    $nav = [
        ['route' => 'institute.dashboard', 'label' => 'Dashboard', 'match' => 'institute.dashboard'],
        ['route' => 'institute.leads', 'label' => 'Leads CRM', 'match' => 'institute.leads*'],
        ['route' => 'institute.batches', 'label' => 'Batches', 'match' => 'institute.batches*'],
        ['route' => 'institute.students', 'label' => 'Students', 'match' => 'institute.students*'],
        ['route' => 'institute.homework', 'label' => 'Homework', 'match' => 'institute.homework*'],
        ['route' => 'institute.reports', 'label' => 'Parent Reports', 'match' => 'institute.reports*'],
        ['route' => 'institute.settings', 'label' => 'Settings & Branding', 'match' => 'institute.settings*'],
    ];
    $initials = collect(explode(' ', trim($institute->name ?? 'L')))->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $institute->name ?? 'Learmy' }} — Institute Dashboard</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-[#0b0b12] text-zinc-100 antialiased" style="--primary: {{ $institute->primary_color ?? '#7c3aed' }}">
        <div class="flex min-h-screen flex-col lg:flex-row">
            <aside class="border-b border-white/10 bg-white/[0.03] lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-72 lg:shrink-0 lg:flex-col lg:border-r lg:border-b-0">
                <div class="flex items-center gap-3 px-5 py-4">
                    @if (!empty($institute->logo_url))
                        <img src="{{ $institute->logo_url }}" alt="{{ $institute->name }} logo" class="h-11 w-11 rounded-2xl object-cover">
                    @else
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl text-sm font-black text-white" style="background: var(--primary)">{{ $initials }}</span>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate font-bold text-white">{{ $institute->name }}</p>
                        <p class="truncate text-xs text-zinc-400">{{ $institute->tagline ?? 'powered by Learmy' }}</p>
                    </div>
                </div>

                <nav class="flex gap-1.5 overflow-x-auto px-4 pb-4 lg:flex-col lg:overflow-visible" aria-label="Institute dashboard">
                    @foreach ($nav as $item)
                        <a href="{{ route($item['route']) }}"
                           class="whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-medium transition {{ request()->routeIs($item['match']) ? 'text-white' : 'text-zinc-400 hover:bg-white/[0.06] hover:text-white' }}"
                           @if (request()->routeIs($item['match'])) style="background: var(--primary)" @endif>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                    <a href="/studio" target="_blank" class="whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-medium text-zinc-400 transition hover:bg-white/[0.06] hover:text-white">Open Studio ↗</a>
                </nav>

                <div class="mt-auto hidden border-t border-white/10 px-5 py-4 lg:block">
                    <p class="truncate text-sm text-zinc-300">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-zinc-500">{{ auth()->user()->email }} · {{ ucfirst($institute->plan ?? 'starter') }} plan</p>
                    <form method="POST" action="{{ route('institute.logout') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn-ghost">Logout</button>
                    </form>
                </div>
            </aside>

            <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">
                @if (session('success'))
                    <p class="mb-5 rounded-xl border border-emerald-400/40 bg-emerald-400/10 px-4 py-3 text-sm font-medium text-emerald-200" role="status">{{ session('success') }}</p>
                @endif
                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-400/40 bg-rose-400/10 px-4 py-3 text-sm text-rose-200" role="alert">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </body>
</html>
