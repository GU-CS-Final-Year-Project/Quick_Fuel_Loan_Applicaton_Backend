<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jaza Fuel - Don't Push It. Jaza It.</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    <style>
        /*! tailwindcss v4.0.14 | MIT License | https://tailwindcss.com */
        @layer theme {
            :root {
                --font-sans: "Instrument Sans", ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
                --color-brand-50: #fff7ed;
                --color-brand-100: #ffedd5;
                --color-brand-500: #f97316;
                --color-brand-600: #ea580c;
                --color-brand-950: #431407;
            }
        }
        @layer base {
            html { font-family: var(--font-sans); scroll-behavior: smooth; }
            body { antialiased; }
        }
    </style>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            500: '#f97316',
                            600: '#ea580c',
                            900: '#7c2d12',
                            950: '#431407',
                        }
                    },
                    fontFamily: {
                        sans: ['Instrument Sans', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage))) {
            document.documentElement.classList.add('dark')
        } else {
            document.documentElement.classList.remove('dark')
        }
    </script>
</head>
<body class="bg-gray-50 text-gray-900 dark:bg-gray-900 dark:text-white transition-colors duration-300">

    <!-- Navbar -->
    <nav class="fixed w-full z-50 transition-all duration-300" id="navbar">
        <div class="absolute inset-0 bg-gray-900/90 backdrop-blur-md border-b border-gray-800 shadow-sm" id="navbar-bg"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="flex justify-between h-20 items-center">
                <!-- Logo -->
                <div class="flex-shrink-0 flex items-center gap-3 cursor-pointer group" onclick="window.scrollTo(0,0)">
                    <div class="w-10 h-10 bg-brand-600 rounded-xl flex items-center justify-center text-white shadow-lg group-hover:scale-105 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    </div>
                    <span class="font-bold text-2xl tracking-tight text-white group-hover:text-brand-500 transition-colors">Jaza Fuel</span>
                </div>

                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="#features" class="text-gray-300 hover:text-brand-500 transition-colors font-medium text-sm uppercase tracking-wide">Features</a>
                    <a href="#how-it-works" class="text-gray-300 hover:text-brand-500 transition-colors font-medium text-sm uppercase tracking-wide">How It Works</a>
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ url('/dashboard') }}" class="text-brand-500 font-bold hover:text-brand-400 transition-colors">Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="text-white font-semibold hover:text-brand-500 transition-colors">Log in</a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="bg-brand-600 hover:bg-brand-500 text-white px-6 py-2.5 rounded-full font-semibold transition-all shadow-lg hover:shadow-brand-500/30 transform hover:-translate-y-0.5">
                                    Get Started
                                </a>
                            @endif
                        @endauth
                    @endif

                    <!-- Dark Mode Toggle -->
                    <button id="theme-toggle" class="text-gray-300 hover:text-brand-500 transition-colors p-2 rounded-full hover:bg-gray-800/50 focus:outline-none">
                        <svg id="theme-toggle-dark-icon" class="hidden w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path></svg>
                        <svg id="theme-toggle-light-icon" class="hidden w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" fill-rule="evenodd" clip-rule="evenodd"></path></svg>
                    </button>
                </div>

                <!-- Mobile menu button -->
                <div class="md:hidden flex items-center">
                    <button id="mobile-menu-btn" class="text-gray-300 hover:text-white focus:outline-none p-2 rounded-md hover:bg-gray-800 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Panel -->
        <div id="mobile-menu" class="hidden md:hidden absolute top-full left-0 w-full bg-gray-900 border-b border-gray-800 shadow-xl">
            <div class="px-4 pt-2 pb-6 space-y-2">
                <a href="#features" class="block px-3 py-3 rounded-md text-base font-medium text-gray-300 hover:text-brand-500 hover:bg-gray-800">Features</a>
                <a href="#how-it-works" class="block px-3 py-3 rounded-md text-base font-medium text-gray-300 hover:text-brand-500 hover:bg-gray-800">How It Works</a>
                @if (Route::has('login'))
                    @auth
                        <a href="{{ url('/dashboard') }}" class="block px-3 py-3 rounded-md text-base font-medium text-brand-500 hover:bg-gray-800">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="block px-3 py-3 rounded-md text-base font-medium text-white hover:bg-gray-800">Log in</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="block px-3 py-3 mt-4 text-center rounded-lg text-base font-bold bg-brand-600 text-white hover:bg-brand-500 shadow-md">
                                Get Started
                            </a>
                        @endif
                    @endauth
                @endif
            </div>
        </div>
    </nav>

    <script>
        // Mobile Menu Toggle
        const btn = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');

        btn.addEventListener('click', () => {
            menu.classList.toggle('hidden');
        });

        // Dark Mode Toggle Logic
        var themeToggleDarkIcon = document.getElementById('theme-toggle-dark-icon');
        var themeToggleLightIcon = document.getElementById('theme-toggle-light-icon');

        // Change the icons inside the button based on previous settings
        if (localStorage.theme === 'dark' || (!('theme' in localStorage))) {
            themeToggleLightIcon.classList.remove('hidden');
        } else {
            themeToggleDarkIcon.classList.remove('hidden');
        }

        var themeToggleBtn = document.getElementById('theme-toggle');

        themeToggleBtn.addEventListener('click', function() {
            // toggle icons inside button
            themeToggleDarkIcon.classList.toggle('hidden');
            themeToggleLightIcon.classList.toggle('hidden');

            // if set via local storage previously
            if (localStorage.theme) {
                if (localStorage.theme === 'light') {
                    document.documentElement.classList.add('dark');
                    localStorage.setItem('theme', 'dark');
                } else {
                    document.documentElement.classList.remove('dark');
                    localStorage.setItem('theme', 'light');
                }
            } else {
                // if NOT set via local storage previously
                if (document.documentElement.classList.contains('dark')) {
                    document.documentElement.classList.remove('dark');
                    localStorage.setItem('theme', 'light');
                } else {
                    document.documentElement.classList.add('dark');
                    localStorage.setItem('theme', 'dark');
                }
            }
        });

        // Navbar Scroll Effect
        const navbar = document.getElementById('navbar');
        const navbarBg = document.getElementById('navbar-bg');
        
        window.addEventListener('scroll', () => {
            if (window.scrollY > 10) {
                navbar.classList.add('py-0');
                navbarBg.classList.add('shadow-md');
                navbarBg.classList.replace('bg-gray-900/90', 'bg-gray-900/95');
            } else {
                navbar.classList.remove('py-0');
                navbarBg.classList.remove('shadow-md');
                navbarBg.classList.replace('bg-gray-900/95', 'bg-gray-900/90');
            }
        });
    </script>

    <!-- Hero Section -->
    <section class="relative h-screen min-h-[600px] flex items-center justify-center overflow-hidden">
        <!-- Background Image with Overlay -->
        <div class="absolute inset-0 z-0">
            <img src="/images/hero-rider-station.png" alt="Rider at Station" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-r from-gray-900/90 via-gray-900/70 to-gray-900/30"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 w-full">
            <div class="max-w-3xl">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-brand-500/10 border border-brand-500/20 text-brand-400 font-medium text-sm mb-8 animate-fade-in-up backdrop-blur-sm">
                    <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-brand-500"></span>
                    </span>
                    Now accepting new riders
                </div>
                
                <h1 class="text-5xl md:text-7xl font-bold tracking-tight text-white mb-6 leading-tight">
                    Don't Push It. <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-brand-400 to-yellow-400">Jaza It.</span>
                </h1>
                
                <p class="mt-4 text-xl text-gray-300 mb-10 max-w-2xl leading-relaxed">
                    The fuel financing app that keeps your engine running and your pockets... well, at least you're moving. Stop pushing your bike up that hill.
                </p>
                
                <div class="flex flex-col sm:flex-row gap-4">
                    @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="px-8 py-4 bg-brand-600 text-white rounded-xl font-bold text-lg hover:bg-brand-500 transition-all shadow-lg hover:shadow-brand-500/40 transform hover:-translate-y-1 flex items-center justify-center gap-2">
                        Get Started
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                    </a>
                    @endif
                    <a href="#how-it-works" class="px-8 py-4 bg-white/10 backdrop-blur-md text-white border border-white/20 rounded-xl font-semibold text-lg hover:bg-white/20 transition-all flex items-center justify-center">
                        How it works
                    </a>
                </div>

                <!-- Social Proof / Trust -->
                <div class="mt-16 pt-8 border-t border-white/10">
                    <p class="text-sm text-gray-400 font-medium mb-4 uppercase tracking-wider">Trusted by riders who hate walking</p>
                    <div class="flex gap-8 opacity-70 grayscale hover:grayscale-0 transition-all duration-500">
                        <!-- Fake Logos for effect -->
                        <div class="flex items-center gap-2 font-bold text-xl text-white"><svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zm0 9l2.5-1.25L12 8.5l-2.5 1.25L12 11zm0 2.5l-5-2.5-5 2.5L12 22l10-8.5-5-2.5-5 2.5z"/></svg> PikiPiki</div>
                        <div class="flex items-center gap-2 font-bold text-xl text-white"><svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg> BodaBoda</div>
                        <div class="flex items-center gap-2 font-bold text-xl text-white"><svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z"/></svg> StationX</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section (Redesigned) -->
    <section id="features" class="py-32 bg-gray-50 dark:bg-gray-900 transition-colors duration-300 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-24">
                <h2 class="text-4xl md:text-5xl font-bold text-gray-900 dark:text-white mb-6 tracking-tight">Everything you need to stay mobile</h2>
                <p class="text-xl text-gray-600 dark:text-gray-400 max-w-3xl mx-auto leading-relaxed">
                    Comprehensive tools designed to keep your business moving forward. We handle the fuel, you handle the road.
                </p>
            </div>

            <div class="space-y-32">
                <!-- Feature 1: Fuel Loans -->
                <div class="flex flex-col md:flex-row items-center gap-16">
                    <div class="w-full md:w-1/2 relative group">
                        <div class="absolute -inset-4 bg-gradient-to-r from-brand-500 to-orange-600 rounded-3xl opacity-20 group-hover:opacity-30 blur-xl transition-opacity duration-500"></div>
                        <div class="relative rounded-3xl overflow-hidden shadow-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                            <img src="/images/app-mockup.png" alt="Fuel Loans Interface" class="w-full h-auto transform group-hover:scale-105 transition-transform duration-700">
                        </div>
                    </div>
                    <div class="w-full md:w-1/2">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-16 h-16 bg-brand-100 dark:bg-brand-900/30 rounded-2xl flex items-center justify-center text-brand-600">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <span class="px-4 py-1.5 bg-brand-100 dark:bg-brand-900/50 text-brand-700 dark:text-brand-300 text-sm font-bold uppercase tracking-wider rounded-full">Instant Access</span>
                        </div>
                        <h3 class="text-3xl md:text-4xl font-bold text-gray-900 dark:text-white mb-6">Instant Fuel Loans</h3>
                        <p class="text-lg text-gray-600 dark:text-gray-400 mb-8 leading-relaxed">
                            Get approved in seconds. No paperwork, no waiting in line at the bank. Just request a loan through the app, get a voucher code, and refuel immediately at any partner station.
                        </p>
                        <ul class="space-y-4">
                            <li class="flex items-center text-gray-700 dark:text-gray-300">
                                <svg class="w-6 h-6 text-green-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                Instant approval algorithm
                            </li>
                            <li class="flex items-center text-gray-700 dark:text-gray-300">
                                <svg class="w-6 h-6 text-green-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                Flexible repayment terms
                            </li>
                            <li class="flex items-center text-gray-700 dark:text-gray-300">
                                <svg class="w-6 h-6 text-green-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                Zero hidden fees
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Feature 2: Loan Management -->
                <div class="flex flex-col md:flex-row-reverse items-center gap-16">
                    <div class="w-full md:w-1/2 relative group">
                        <div class="absolute -inset-4 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-3xl opacity-20 group-hover:opacity-30 blur-xl transition-opacity duration-500"></div>
                        <div class="relative rounded-3xl overflow-hidden shadow-2xl border border-gray-200 dark:border-gray-700 bg-gray-900 p-8 flex items-center justify-center h-80 md:h-96">
                            <div class="w-full max-w-sm">
                                <div class="flex justify-between items-center mb-6">
                                    <div class="text-white">
                                        <div class="text-sm text-gray-400">Active Loans</div>
                                        <div class="text-3xl font-bold">KES 120,000</div>
                                    </div>
                                    <div class="h-10 w-10 bg-blue-500/20 rounded-full flex items-center justify-center text-blue-400">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    </div>
                                </div>
                                <div class="space-y-4">
                                    <div>
                                        <div class="flex justify-between text-sm mb-1">
                                            <span class="text-gray-300">Fuel Loans</span>
                                            <span class="text-white font-medium">65%</span>
                                        </div>
                                        <div class="w-full bg-gray-700 rounded-full h-2">
                                            <div class="bg-blue-500 h-2 rounded-full" style="width: 65%"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex justify-between text-sm mb-1">
                                            <span class="text-gray-300">Maintenance</span>
                                            <span class="text-white font-medium">25%</span>
                                        </div>
                                        <div class="w-full bg-gray-700 rounded-full h-2">
                                            <div class="bg-purple-500 h-2 rounded-full" style="width: 25%"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex justify-between text-sm mb-1">
                                            <span class="text-gray-300">Emergency</span>
                                            <span class="text-white font-medium">10%</span>
                                        </div>
                                        <div class="w-full bg-gray-700 rounded-full h-2">
                                            <div class="bg-green-500 h-2 rounded-full" style="width: 10%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="w-full md:w-1/2">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-16 h-16 bg-blue-50 dark:bg-blue-900/30 rounded-2xl flex items-center justify-center text-blue-600">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                            </div>
                            <span class="px-4 py-1.5 bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 text-sm font-bold uppercase tracking-wider rounded-full">Smart Lending</span>
                        </div>
                        <h3 class="text-3xl md:text-4xl font-bold text-gray-900 dark:text-white mb-6">Loan Management</h3>
                        <p class="text-lg text-gray-600 dark:text-gray-400 mb-8 leading-relaxed">
                            Issue, track and manage rider loans in real time. From fuel advances to emergency support — every loan is tracked from approval to full repayment.
                        </p>
                        <div class="grid grid-cols-2 gap-6">
                            <div class="p-4 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm">
                                <div class="text-2xl font-bold text-gray-900 dark:text-white mb-1">24/7</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Real-time tracking</div>
                            </div>
                            <div class="p-4 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm">
                                <div class="text-2xl font-bold text-gray-900 dark:text-white mb-1">100%</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Accurate records</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Feature 3: Partner Stations -->
                <div class="flex flex-col md:flex-row items-center gap-16">
                    <div class="w-full md:w-1/2 relative group">
                        <div class="absolute -inset-4 bg-gradient-to-r from-green-500 to-teal-600 rounded-3xl opacity-20 group-hover:opacity-30 blur-xl transition-opacity duration-500"></div>
                        <div class="relative rounded-3xl overflow-hidden shadow-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 h-64 md:h-80">
                            <img id="station-carousel" src="/images/fuel-station.png" alt="Partner Stations" class="w-full h-full object-cover transform transition-transform duration-700">
                        </div>
                    </div>
                    <div class="w-full md:w-1/2">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-16 h-16 bg-green-50 dark:bg-green-900/30 rounded-2xl flex items-center justify-center text-green-600">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            </div>
                            <span class="px-4 py-1.5 bg-green-100 dark:bg-green-900/50 text-green-700 dark:text-green-300 text-sm font-bold uppercase tracking-wider rounded-full">Wide Network</span>
                        </div>
                        <h3 class="text-3xl md:text-4xl font-bold text-gray-900 dark:text-white mb-6">Partner Stations</h3>
                        <p class="text-lg text-gray-600 dark:text-gray-400 mb-8 leading-relaxed">
                            Access a wide network of trusted fuel stations. Whether you're in the city center or on the outskirts, a Jaza partner is never far away.
                        </p>
                        
                        <div class="space-y-6">
                            <div class="flex flex-wrap gap-4">
                                <div class="flex flex-col items-center gap-2">
                                    <span class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-lg text-sm font-medium">Shell</span>
                                    <!-- Placeholder for logo, using text for now as cropping single image is complex without CSS sprites -->
                                    <div class="h-1 w-12 bg-yellow-400 rounded-full"></div>
                                </div>
                                <div class="flex flex-col items-center gap-2">
                                    <span class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-lg text-sm font-medium">Total</span>
                                    <div class="h-1 w-12 bg-red-600 rounded-full"></div>
                                </div>
                                <div class="flex flex-col items-center gap-2">
                                    <span class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-lg text-sm font-medium">Stabex</span>
                                    <div class="h-1 w-12 bg-blue-500 rounded-full"></div>
                                </div>
                                <div class="flex flex-col items-center gap-2">
                                    <span class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-lg text-sm font-medium">Rubis</span>
                                    <div class="h-1 w-12 bg-green-500 rounded-full"></div>
                                </div>
                            </div>
                            <p class="text-sm text-gray-500 italic">And many more across the country.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        const images = [
            '/images/fuel-station.png',
            '/images/total-station.png',
            '/images/stabex-station.png'
        ];
        let currentImageIndex = 0;
        const carouselImage = document.getElementById('station-carousel');

        setInterval(() => {
            currentImageIndex = (currentImageIndex + 1) % images.length;
            carouselImage.style.opacity = '0';
            setTimeout(() => {
                carouselImage.src = images[currentImageIndex];
                carouselImage.style.opacity = '1';
            }, 300); // Wait for fade out
        }, 4000); // Change every 4 seconds
    </script>

    <!-- How It Works -->
    <section id="how-it-works" class="py-24 bg-white dark:bg-gray-900 relative overflow-hidden transition-colors duration-300">
        <!-- Decorative Background Elements -->
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
            <div class="absolute top-1/2 left-0 w-full h-px bg-gradient-to-r from-transparent via-gray-200 to-transparent hidden md:block"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-20">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 dark:text-white mb-4 tracking-tight">How to stop pushing</h2>
                <p class="text-lg text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">Three simple steps to fuel nirvana. It's easier than explaining why you're late.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-12 relative">
                <!-- Step 1 -->
                <div class="relative group">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-20 h-20 bg-brand-50 rounded-2xl flex items-center justify-center text-brand-600 mb-8 shadow-sm group-hover:scale-110 transition-transform duration-300 relative z-10 border-4 border-white">
                            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            <div class="absolute -top-3 -right-3 w-8 h-8 bg-brand-600 rounded-full flex items-center justify-center text-white font-bold text-sm border-4 border-white shadow-sm">1</div>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-3 group-hover:text-brand-600 transition-colors">Register</h3>
                        <p class="text-gray-600 dark:text-gray-400 leading-relaxed">Tell us who you are and show us your bike. We promise not to laugh at your helmet.</p>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="relative group">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-20 h-20 bg-blue-50 rounded-2xl flex items-center justify-center text-blue-600 mb-8 shadow-sm group-hover:scale-110 transition-transform duration-300 relative z-10 border-4 border-white">
                            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                            <div class="absolute -top-3 -right-3 w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center text-white font-bold text-sm border-4 border-white shadow-sm">2</div>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-3 group-hover:text-blue-600 transition-colors">Request Fuel</h3>
                        <p class="text-gray-600 dark:text-gray-400 leading-relaxed">Hit the button when you're running low. We'll send a voucher faster than a boda on a sidewalk.</p>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="relative group">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-20 h-20 bg-green-50 rounded-2xl flex items-center justify-center text-green-600 mb-8 shadow-sm group-hover:scale-110 transition-transform duration-300 relative z-10 border-4 border-white">
                            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <div class="absolute -top-3 -right-3 w-8 h-8 bg-green-600 rounded-full flex items-center justify-center text-white font-bold text-sm border-4 border-white shadow-sm">3</div>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-3 group-hover:text-green-600 transition-colors">Ride On</h3>
                        <p class="text-gray-600 dark:text-gray-400 leading-relaxed">Pay us back later. Keep riding, keep earning, keep smiling.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section id="faq" class="py-24 bg-gray-50 dark:bg-gray-800 transition-colors duration-300">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 dark:text-white mb-4 tracking-tight">Frequently Asked Questions</h2>
                <p class="text-lg text-gray-600 dark:text-gray-400">Questions we get asked while people are waiting for their tank to fill.</p>
            </div>

            <div class="space-y-4">
                <!-- FAQ Item 1 -->
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:shadow-md">
                    <button class="faq-btn w-full px-6 py-5 text-left flex justify-between items-center focus:outline-none">
                        <span class="text-lg font-semibold text-gray-900 dark:text-white">Is joining really free?</span>
                        <svg class="w-5 h-5 text-gray-500 transform transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div class="faq-content max-h-0 overflow-hidden transition-all duration-300 ease-in-out">
                        <div class="px-6 pb-6 text-gray-600 dark:text-gray-400 leading-relaxed">
                            Yes, joining is 100% free. The fuel costs money, obviously. We're a business, not a charity, but we're a cool business.
                        </div>
                    </div>
                </div>

                <!-- FAQ Item 2 -->
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:shadow-md">
                    <button class="faq-btn w-full px-6 py-5 text-left flex justify-between items-center focus:outline-none">
                        <span class="text-lg font-semibold text-gray-900 dark:text-white">What happens if I don't pay back?</span>
                        <svg class="w-5 h-5 text-gray-500 transform transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div class="faq-content max-h-0 overflow-hidden transition-all duration-300 ease-in-out">
                        <div class="px-6 pb-6 text-gray-600 dark:text-gray-400 leading-relaxed">
                            We find you. Just kidding (mostly). Your credit limit drops to zero, you lose access to instant fuel, and you go back to pushing your bike. Don't be that guy.
                        </div>
                    </div>
                </div>

                <!-- FAQ Item 3 -->
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:shadow-md">
                    <button class="faq-btn w-full px-6 py-5 text-left flex justify-between items-center focus:outline-none">
                        <span class="text-lg font-semibold text-gray-900 dark:text-white">Can I use this for my car?</span>
                        <svg class="w-5 h-5 text-gray-500 transform transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div class="faq-content max-h-0 overflow-hidden transition-all duration-300 ease-in-out">
                        <div class="px-6 pb-6 text-gray-600 dark:text-gray-400 leading-relaxed">
                            It's Jaza Fuel, not Jaza V8. We are currently focused on boda boda riders. If you fit your car on two wheels, maybe we can talk.
                        </div>
                    </div>
                </div>

                <!-- FAQ Item 4 -->
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:shadow-md">
                    <button class="faq-btn w-full px-6 py-5 text-left flex justify-between items-center focus:outline-none">
                        <span class="text-lg font-semibold text-gray-900 dark:text-white">How fast is the approval?</span>
                        <svg class="w-5 h-5 text-gray-500 transform transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div class="faq-content max-h-0 overflow-hidden transition-all duration-300 ease-in-out">
                        <div class="px-6 pb-6 text-gray-600 dark:text-gray-400 leading-relaxed">
                            Faster than your bike on a downhill slope. Our system uses AI (Actual Intelligence) to approve you in seconds.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.querySelectorAll('.faq-btn').forEach(button => {
                button.addEventListener('click', () => {
                    const content = button.nextElementSibling;
                    const icon = button.querySelector('svg');
                    
                    // Toggle current item
                    if (content.style.maxHeight) {
                        content.style.maxHeight = null;
                        icon.classList.remove('rotate-180');
                    } else {
                        // Close other items
                        document.querySelectorAll('.faq-content').forEach(item => {
                            item.style.maxHeight = null;
                        });
                        document.querySelectorAll('.faq-btn svg').forEach(i => {
                            i.classList.remove('rotate-180');
                        });
                        
                        content.style.maxHeight = content.scrollHeight + "px";
                        icon.classList.add('rotate-180');
                    }
                });
            });
        </script>
    </section>

    <!-- CTA -->
    <section class="py-20 bg-gray-900 text-white overflow-hidden relative">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden z-0 opacity-20">
            <div class="absolute w-96 h-96 bg-brand-500 rounded-full blur-3xl -top-20 -left-20"></div>
            <div class="absolute w-96 h-96 bg-blue-500 rounded-full blur-3xl bottom-0 right-0"></div>
        </div>
        
        <div class="max-w-4xl mx-auto px-4 text-center relative z-10">
            <h2 class="text-4xl md:text-5xl font-bold mb-8">Ready to leave "Empty" in the past?</h2>
            <p class="text-xl text-gray-300 mb-10">Join thousands of riders who have stopped pushing and started earning. It's free to join, unlike the fuel.</p>
            @if (Route::has('register'))
            <a href="{{ route('register') }}" class="inline-block px-10 py-5 bg-brand-600 text-white rounded-xl font-bold text-xl hover:bg-brand-500 transition-all shadow-lg hover:shadow-brand-500/50 transform hover:-translate-y-1">
                Create Free Account
            </a>
            @endif
            <p class="mt-6 text-sm text-gray-500">No credit card required. Just a bike and a dream.</p>
        </div>
    </section>

    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-24 bg-white dark:bg-gray-900 transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
                <!-- Contact Info -->
                <div>
                    <h2 class="text-3xl md:text-4xl font-bold text-gray-900 dark:text-white mb-6 tracking-tight">Get in touch. We don't bite.</h2>
                    <p class="text-lg text-gray-600 dark:text-gray-400 mb-8 leading-relaxed">
                        Have questions? Need a loan? Just want to tell us how much you love your bike? We're all ears.
                    </p>
                    
                    <div class="space-y-6">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 bg-brand-100 dark:bg-brand-900/30 rounded-xl flex items-center justify-center text-brand-600 shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Visit Us</h3>
                                <p class="text-gray-600 dark:text-gray-400">Gulu, Uganda</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 bg-brand-100 dark:bg-brand-900/30 rounded-xl flex items-center justify-center text-brand-600 shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Email Us</h3>
                                <p class="text-gray-600 dark:text-gray-400">hello@jazafuel.com<br>support@jazafuel.com</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 bg-brand-100 dark:bg-brand-900/30 rounded-xl flex items-center justify-center text-brand-600 shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Call Us</h3>
                                <p class="text-gray-600 dark:text-gray-400">+254 700 000 000<br>Mon - Fri, 8am - 6pm</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="bg-gray-50 dark:bg-gray-800 rounded-3xl p-8 border border-gray-100 dark:border-gray-700 shadow-sm">
                    <form class="space-y-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Your Name</label>
                            <input type="text" id="name" class="w-full px-4 py-3 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all" placeholder="Jaza Tom">
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email Address</label>
                            <input type="email" id="email" class="w-full px-4 py-3 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all" placeholder="jazafuel@example.com">
                        </div>
                        <div>
                            <label for="message" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Message</label>
                            <textarea id="message" rows="4" class="w-full px-4 py-3 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all" placeholder="Tell us what's on your mind..."></textarea>
                        </div>
                        <button type="button" class="w-full bg-brand-600 hover:bg-brand-500 text-white font-bold py-4 rounded-xl transition-all shadow-lg hover:shadow-brand-500/30 transform hover:-translate-y-1">
                            Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white border-t border-gray-800 pt-16 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-12">
                <!-- Brand Column -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <svg class="w-8 h-8 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        <span class="font-bold text-2xl tracking-tight">Jaza Fuel</span>
                    </div>
                    <p class="text-gray-400 text-sm leading-relaxed">
                        Empowering riders with instant fuel financing. Because the only thing you should be pushing is your limits, not your bike.
                    </p>
                    <div class="flex space-x-4 pt-2">
                        <a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">
                            <span class="sr-only">Twitter</span>
                            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8.29 20.251c7.547 0 11.675-6.253 11.675-11.675 0-.178 0-.355-.012-.53A8.348 8.348 0 0022 5.92a8.19 8.19 0 01-2.357.646 4.118 4.118 0 001.804-2.27 8.224 8.224 0 01-2.605.996 4.107 4.107 0 00-6.993 3.743 11.65 11.65 0 01-8.457-4.287 4.106 4.106 0 001.27 5.477A4.072 4.072 0 012.8 9.713v.052a4.105 4.105 0 003.292 4.022 4.095 4.095 0 01-1.853.07 4.108 4.108 0 003.834 2.85A8.233 8.233 0 012 18.407a11.616 11.616 0 006.29 1.84"></path></svg>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">
                            <span class="sr-only">Facebook</span>
                            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd"></path></svg>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">
                            <span class="sr-only">Instagram</span>
                            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.465 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772 4.902 4.902 0 011.772-1.153c.636-.247 1.363-.416 2.427-.465C9.673 2.013 10.03 2 12.48 2h-.165zm-3.77 1.795c-.95.043-1.505.2-1.858.338-.517.2-1.02.558-1.321 1.321-.138.353-.295.908-.338 1.858-.043.95-.043 1.255-.043 4.165v.06c0 2.91.01 3.215.043 4.165.043.95.2 1.505.338 1.858.301.763.658 1.265 1.321 1.321.353.138.908.295 1.858.338.95.043 1.255.043 4.165.043h.06c2.91 0 3.215-.01 4.165-.043.95-.043 1.505-.2 1.858-.338.763-.301 1.265-.658 1.321-1.321.138-.353.295-.908.338-1.858.043-.95.043-1.255.043-4.165v-.06c0-2.91-.01-3.215-.043-4.165-.043-.95-.2-1.505-.338-1.858-.301-.763-.658-1.265-1.321-1.321-.353-.138-.908-.295-1.858-.338-.95-.043-1.255-.043-4.165-.043-2.91 0-3.215.01-4.165.043zm4.721 2.988a5.217 5.217 0 110 10.434 5.217 5.217 0 010-10.434zm0 1.795a3.422 3.422 0 100 6.844 3.422 3.422 0 000-6.844zm5.33-2.759a1.2 1.2 0 110 2.4 1.2 1.2 0 010-2.4z" clip-rule="evenodd"></path></svg>
                        </a>
                    </div>
                </div>

                <!-- Product Column -->
                <div>
                    <h3 class="text-lg font-semibold text-white mb-4">Product</h3>
                    <ul class="space-y-3">
                        <li><a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">Features</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">Pricing (It's a loan, chill)</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">Partner Stations</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">Rider App</a></li>
                    </ul>
                </div>

                <!-- Company Column -->
                <div>
                    <h3 class="text-lg font-semibold text-white mb-4">Company</h3>
                    <ul class="space-y-3">
                        <li><a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">About Us</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">Careers (We're hiring!)</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">Contact</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-brand-500 transition-colors">Blog</a></li>
                    </ul>
                </div>

                <!-- Newsletter Column -->
                <div>
                    <h3 class="text-lg font-semibold text-white mb-4">Stay in the loop</h3>
                    <p class="text-gray-400 text-sm mb-4">Get the latest updates on fuel prices and bad traffic jokes.</p>
                    <form class="flex flex-col gap-2">
                        <input type="email" placeholder="Enter your email" class="bg-gray-800 border border-gray-700 text-white px-4 py-2 rounded-lg focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 placeholder-gray-500">
                        <button type="submit" class="bg-brand-600 hover:bg-brand-500 text-white px-4 py-2 rounded-lg font-medium transition-colors">Subscribe</button>
                    </form>
                </div>
            </div>

            <div class="border-t border-gray-800 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <div class="text-gray-500 text-sm text-center md:text-left">
                    &copy; {{ date('Y') }} Jaza Fuel. All rights reserved. Made with ❤️, ☕, and a full tank.
                </div>
                <div class="flex space-x-6 text-sm">
                    <a href="#" class="text-gray-500 hover:text-white transition-colors">Privacy Policy</a>
                    <a href="#" class="text-gray-500 hover:text-white transition-colors">Terms of Service</a>
                    <a href="#" class="text-gray-500 hover:text-white transition-colors">Cookie Policy</a>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>
