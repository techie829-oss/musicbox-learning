<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Student / Parent Login — Learmy</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-[#0b0b12] px-4 text-zinc-100 antialiased" style="--primary:#7c3aed">
        <main class="w-full max-w-md">
            <div class="dash-card">
                <h1 class="text-xl font-bold text-white">Student / Parent Login</h1>
                <p class="mt-1 text-sm text-zinc-400">Logging in saves your practice, streak and homework to this account.</p>

                @if ($errors->any())
                    <p class="mt-4 rounded-xl border border-rose-400/40 bg-rose-400/10 px-3 py-2 text-sm text-rose-200" role="alert">{{ $errors->first() }}</p>
                @endif

                <form method="POST" action="/account/login" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="dash-label" for="email">Email</label>
                        <input id="email" name="email" type="email" required value="{{ old('email') }}" class="dash-input">
                    </div>
                    <div>
                        <label class="dash-label" for="password">Password</label>
                        <input id="password" name="password" type="password" required class="dash-input">
                    </div>
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-sm text-zinc-400">
                            <input type="checkbox" name="remember" value="1" class="accent-violet-500"> Remember me
                        </label>
                        <a href="/forgot-password" class="text-sm text-violet-300 hover:underline">Forgot password?</a>
                    </div>
                    <button type="submit" class="btn-primary w-full justify-center">Log in</button>
                </form>

                <div class="mt-5 space-y-1.5 text-center text-sm text-zinc-400">
                    <p>Are you a student? <a href="/account/register/student" class="font-semibold text-violet-300 hover:underline">Create a student account</a></p>
                    <p>Are you a parent? <a href="/account/register/parent" class="font-semibold text-violet-300 hover:underline">Create a parent account</a></p>
                    <p class="pt-2 text-xs text-zinc-500">Run an academy? <a href="/institute/login" class="hover:underline">Institute login</a> · <a href="/studio" class="hover:underline">Back to Studio</a></p>
                </div>
            </div>
        </main>
    </body>
</html>
