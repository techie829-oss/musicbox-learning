@extends('layouts.institute')

@section('content')
    <h1 class="font-display text-2xl font-black text-white">Settings &amp; Branding</h1>
    <p class="mt-1 text-sm text-zinc-400">These details appear across the whole dashboard — academy name, logo, brand colour and tagline.</p>

    <form method="POST" action="{{ route('institute.settings.update') }}" enctype="multipart/form-data" class="dash-card mt-6">
        @csrf
        @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="dash-label" for="name">Academy name *</label>
                <input id="name" name="name" required value="{{ old('name', $institute->name) }}" class="dash-input">
            </div>
            <div>
                <label class="dash-label" for="phone">Phone / WhatsApp</label>
                <input id="phone" name="phone" value="{{ old('phone', $institute->phone) }}" class="dash-input">
            </div>
            <div>
                <label class="dash-label" for="logo_file">Upload logo file</label>
                <input id="logo_file" name="logo_file" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="dash-input">
                <p class="mt-1 text-xs text-zinc-500">PNG/JPG/WebP/SVG, max 2MB. An uploaded file takes priority over the URL below.</p>
            </div>
            <div>
                <label class="dash-label" for="logo_url">…ya logo image URL</label>
                <input id="logo_url" name="logo_url" type="url" value="{{ old('logo_url', $institute->logo_url) }}" class="dash-input" placeholder="https://…">
                <p class="mt-1 text-xs text-zinc-500">If left empty, the academy initials will be shown.</p>
            </div>
            <div>
                <label class="dash-label" for="tagline">Tagline</label>
                <input id="tagline" name="tagline" value="{{ old('tagline', $institute->tagline) }}" class="dash-input" placeholder="e.g. Music classes for kids & adults">
            </div>
            <div>
                <label class="dash-label" for="primary_color">Brand colour</label>
                <div class="flex gap-2">
                    <input id="primary_color" name="primary_color" type="color" value="{{ old('primary_color', $institute->primary_color) }}" class="h-[42px] w-16 cursor-pointer rounded-xl border border-white/15 bg-transparent">
                    <input type="text" value="{{ old('primary_color', $institute->primary_color) }}" class="dash-input" readonly aria-hidden="true" tabindex="-1">
                </div>
            </div>
            <div class="sm:col-span-2">
                <label class="dash-label" for="custom_domain">Custom domain</label>
                <input id="custom_domain" name="custom_domain" value="{{ old('custom_domain', $institute->custom_domain) }}" class="dash-input" placeholder="classes.youracademy.com">
                <p class="mt-1 text-xs text-zinc-500">This is currently saved for reference only — connecting a real domain via DNS will be enabled during platform setup.</p>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-3">
            <button type="submit" class="btn-primary">Save settings</button>
            <span class="rounded-full border border-white/15 px-3 py-1.5 text-xs font-semibold text-zinc-300">Plan: {{ ucfirst($institute->plan) }}</span>
            <span class="text-xs text-zinc-500">Slug: /{{ $institute->slug }}</span>
        </div>
    </form>
@endsection
