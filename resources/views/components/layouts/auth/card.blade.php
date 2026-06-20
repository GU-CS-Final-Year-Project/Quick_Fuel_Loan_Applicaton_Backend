<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-neutral-100 antialiased dark:bg-neutral-900 relative">
        <!-- Background Image with Overlay -->
        <div class="absolute inset-0 z-0">
            <img src="/images/hero-rider.png" alt="Background" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-b from-gray-900/80 via-gray-900/70 to-brand-900/30 backdrop-blur-sm"></div>
        </div>

        <div class="relative z-10 flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-md flex-col gap-6 relative">
                 <!-- Orange Glow/Blur behind card -->
                 <div class="absolute -inset-4 bg-gradient-to-r from-brand-500 to-orange-600 rounded-3xl opacity-30 blur-2xl -z-10"></div>

                <div class="flex flex-col gap-6">
                    <div class="rounded-xl border bg-white dark:bg-zinc-900 border-brand-200 dark:border-brand-900/50 text-zinc-800 shadow-2xl relative overflow-hidden">
                         <!-- Top Orange Accent Line -->
                        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-brand-500 to-yellow-500"></div>
                        <div class="px-10 py-8 mt-1">{{ $slot }}</div>
                    </div>
                </div>
            </div>
        </div>
        @fluxScripts
    </body>
</html>
