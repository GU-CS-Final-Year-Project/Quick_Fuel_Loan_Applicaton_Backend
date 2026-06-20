<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Services\SettingsService::appName() }} - Download App</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
    <style>
        .download-card {
            background: linear-gradient(135deg, #f97316 0%, #f59e0b 100%);
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-zinc-900 via-zinc-800 to-zinc-900 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <div class="inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-orange-500 to-amber-500 shadow-lg mb-4">
                <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-white">{{ \App\Services\SettingsService::appName() }}</h1>
            <p class="text-zinc-400 mt-2">Mobile App Download</p>
        </div>

        @if($latest)
            <div class="rounded-2xl border border-zinc-700 bg-zinc-800/50 backdrop-blur-sm p-8 text-center shadow-xl">
                <div class="inline-flex h-20 w-20 items-center justify-center rounded-2xl bg-orange-500/10 mb-6">
                    <svg class="h-10 w-10 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>

                <h2 class="text-xl font-bold text-white mb-1">Version {{ $latest->version_name }}</h2>
                <p class="text-sm text-zinc-400 mb-2">Build {{ $latest->version_code }}</p>
                @if($latest->file_size)
                    <p class="text-xs text-zinc-500 mb-4">{{ number_format($latest->file_size / 1048576, 1) }} MB</p>
                @endif

                @if($latest->whats_new)
                    <div class="mb-6 text-left bg-zinc-900/50 rounded-xl p-4">
                        <h3 class="text-sm font-semibold text-zinc-300 mb-2">What's New</h3>
                        <p class="text-sm text-zinc-400 whitespace-pre-line">{{ $latest->whats_new }}</p>
                    </div>
                @endif

                <a href="{{ route('app.download.file', $latest) }}"
                   class="download-card inline-flex items-center gap-2 rounded-xl px-8 py-3.5 text-white font-semibold shadow-lg hover:shadow-xl hover:scale-105 transition-all duration-200">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    Download APK
                </a>

                <p class="text-xs text-zinc-500 mt-4">Android APK file</p>
            </div>
        @else
            <div class="rounded-2xl border border-zinc-700 bg-zinc-800/50 backdrop-blur-sm p-12 text-center shadow-xl">
                <div class="inline-flex h-20 w-20 items-center justify-center rounded-2xl bg-zinc-700/50 mb-6">
                    <svg class="h-10 w-10 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <h2 class="text-lg font-semibold text-zinc-300 mb-2">No Download Available</h2>
                <p class="text-sm text-zinc-500">The mobile app has not been published yet. Check back later.</p>
            </div>
        @endif

        <div class="text-center mt-8">
            <a href="{{ url('/') }}" class="text-sm text-zinc-500 hover:text-zinc-300 transition-colors">Back to Home</a>
        </div>
    </div>
</body>
</html>
