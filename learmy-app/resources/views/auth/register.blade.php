<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Register Your Academy — Learmy for Institutes</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-[#0b0b12] px-4 py-8 text-zinc-100 antialiased">
        <main class="w-full max-w-md">
            <div class="dash-card">
                <h1 class="text-xl font-bold text-white">Learmy for Institutes</h1>
                <p class="mt-1 text-sm text-zinc-400">Register your academy — leads, batches, students, homework and parent reports in one dashboard. Start on the Starter plan.</p>

                @if ($errors->any())
                    <div class="mt-4 rounded-xl border border-rose-400/40 bg-rose-400/10 px-3 py-2 text-sm text-rose-200" role="alert">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="/institute/register" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="dash-label" for="institute_name">Academy / Institute name *</label>
                        <input id="institute_name" name="institute_name" required value="{{ old('institute_name') }}" class="dash-input" placeholder="e.g. Sur Sangeet Music Academy">
                    </div>
                    <div>
                        <label class="dash-label" for="name">Your name (admin) *</label>
                        <input id="name" name="name" required value="{{ old('name') }}" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label" for="email">Email *</label>
                        <input id="email" name="email" type="email" required value="{{ old('email') }}" class="dash-input" placeholder="you@academy.com">
                    </div>
                    <div>
                        <label class="dash-label" for="phone">Phone / WhatsApp</label>
                        <input id="phone" name="phone" value="{{ old('phone') }}" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label" for="password">Password *</label>
                        <input id="password" name="password" type="password" required class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label" for="password_confirmation">Confirm password *</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required class="dash-input">
                    </div>
                    <button type="submit" class="btn-primary w-full justify-center" style="--primary:#7c3aed">Create academy</button>
                </form>

                <p class="mt-5 text-center text-sm text-zinc-400">
                    Already have an account?
                    <a href="/institute/login" class="font-semibold text-violet-300 hover:underline">Log in</a>
                </p>
            </div>
        </main>
    </body>
</html>
