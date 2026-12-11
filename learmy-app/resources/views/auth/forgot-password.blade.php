<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Forgot Password — Learmy</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-[#0b0b12] px-4 text-zinc-100 antialiased" style="--primary:#7c3aed">
        <main class="w-full max-w-md">
            <div class="dash-card">
                <h1 class="text-xl font-bold text-white">Password Reset</h1>
                <p class="mt-1 text-sm text-zinc-400">Enter your account email — a reset link will be sent to you. This works for student, parent and institute logins.</p>

                @if (session('success'))
                    <p class="mt-4 rounded-xl border border-emerald-400/40 bg-emerald-400/10 px-3 py-2 text-sm text-emerald-200" role="status">{{ session('success') }}</p>
                @endif
                @if ($errors->any())
                    <p class="mt-4 rounded-xl border border-rose-400/40 bg-rose-400/10 px-3 py-2 text-sm text-rose-200" role="alert">{{ $errors->first() }}</p>
                @endif

                <form method="POST" action="/forgot-password" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="dash-label" for="email">Email</label>
                        <input id="email" name="email" type="email" required value="{{ old('email') }}" class="dash-input">
                    </div>
                    <button type="submit" class="btn-primary w-full justify-center">Send reset link</button>
                </form>

                <p class="mt-5 text-center text-sm text-zinc-400">
                    <a href="/account/login" class="hover:underline">Student/Parent login</a> ·
                    <a href="/institute/login" class="hover:underline">Institute login</a>
                </p>
            </div>
        </main>
    </body>
</html>
