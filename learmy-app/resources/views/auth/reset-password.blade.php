<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Set a New Password — Learmy</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-[#0b0b12] px-4 text-zinc-100 antialiased" style="--primary:#7c3aed">
        <main class="w-full max-w-md">
            <div class="dash-card">
                <h1 class="text-xl font-bold text-white">Naya Password</h1>
                <p class="mt-1 text-sm text-zinc-400">Set a password with at least 8 characters.</p>

                @if ($errors->any())
                    <div class="mt-4 rounded-xl border border-rose-400/40 bg-rose-400/10 px-3 py-2 text-sm text-rose-200" role="alert">
                        <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="/reset-password" class="mt-5 space-y-4">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div>
                        <label class="dash-label" for="email">Email</label>
                        <input id="email" name="email" type="email" required value="{{ old('email', $email) }}" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label" for="password">New password</label>
                        <input id="password" name="password" type="password" required class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label" for="password_confirmation">Confirm password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required class="dash-input">
                    </div>
                    <button type="submit" class="btn-primary w-full justify-center">Change password</button>
                </form>
            </div>
        </main>
    </body>
</html>
