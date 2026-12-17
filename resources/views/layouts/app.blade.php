<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', __('pulse.app_name').' — '.__('pulse.tagline'))</title>
    <meta name="description" content="@yield('meta_description', __('pulse.tagline'))">
    <meta name="robots" content="@yield('meta_robots', 'index, follow')">
    <link rel="canonical" href="@yield('canonical', url()->current())">

    {{-- Open Graph --}}
    <meta property="og:site_name" content="{{ __('pulse.app_name') }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', trim($__env->yieldContent('title', __('pulse.app_name'))))">
    <meta property="og:description" content="@yield('og_description', trim($__env->yieldContent('meta_description', __('pulse.tagline'))))">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="@yield('og_image')">
    @else
        <meta name="twitter:card" content="summary">
    @endif

    <script>
        (function () {
            var stored = localStorage.getItem('pulse_theme');
            var dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (dark) document.documentElement.classList.add('dark');
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-full flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-indigo-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        {{ __('pulse.nav.skip_to_content') }}
    </a>

    <header x-data="{ mobileOpen: false, dark: document.documentElement.classList.contains('dark') }"
            @pulse-theme-changed.window="dark = $event.detail.theme === 'dark'"
            class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur dark:border-slate-800 dark:bg-slate-950/90">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-6">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5 text-base font-bold tracking-tight text-slate-900 dark:text-white">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 font-mono text-sm font-bold text-white" aria-hidden="true">OP</span>
                    <span>{{ __('pulse.app_name') }}</span>
                </a>

                <nav aria-label="Primary navigation" class="hidden items-center gap-1 md:flex">
                    <a href="{{ url('/explore') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white">{{ __('pulse.nav.explore') }}</a>
                    <a href="{{ url('/trending') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white">{{ __('pulse.nav.trending') }}</a>
                    <a href="{{ url('/compare') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white">{{ __('pulse.nav.compare') }}</a>
                    <a href="{{ url('/how-scoring-works') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white">{{ __('pulse.nav.scoring') }}</a>
                    <a href="{{ url('/docs') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white">{{ __('pulse.nav.docs') }}</a>
                </nav>
            </div>

            <div class="flex items-center gap-2">
                <button type="button"
                        @click="window.pulseTheme && window.pulseTheme.toggle()"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        :aria-label="'{{ __('pulse.theme.toggle') }}'">
                    <svg x-show="!dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z"/>
                    </svg>
                    <svg x-show="dark" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </button>

                @auth
                    <a href="{{ url('/app') }}" class="hidden rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-indigo-500 sm:inline-flex">{{ __('pulse.nav.dashboard') }}</a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ url('/admin') }}" class="hidden rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800 sm:inline-flex">{{ __('pulse.nav.admin') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="hidden sm:inline">
                        @csrf
                        <button type="submit" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">{{ __('pulse.nav.sign_out') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                        {{ __('pulse.nav.sign_in') }}
                    </a>
                @endauth

                <button type="button"
                        @click="mobileOpen = !mobileOpen"
                        :aria-expanded="mobileOpen.toString()"
                        aria-controls="mobile-nav"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 md:hidden dark:border-slate-700 dark:text-slate-300"
                        aria-label="Toggle navigation menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <nav id="mobile-nav" x-show="mobileOpen" x-cloak aria-label="Mobile navigation" class="border-t border-slate-200 bg-white px-4 py-3 md:hidden dark:border-slate-800 dark:bg-slate-950">
            <div class="flex flex-col gap-1">
                <a href="{{ url('/explore') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('pulse.nav.explore') }}</a>
                <a href="{{ url('/trending') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('pulse.nav.trending') }}</a>
                <a href="{{ url('/compare') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('pulse.nav.compare') }}</a>
                <a href="{{ url('/how-scoring-works') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('pulse.nav.scoring') }}</a>
                <a href="{{ url('/docs') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('pulse.nav.docs') }}</a>
                @auth
                    <a href="{{ url('/app') }}" class="rounded-md px-3 py-2 text-sm font-semibold text-indigo-600 dark:text-indigo-400">{{ __('pulse.nav.dashboard') }}</a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ url('/admin') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('pulse.nav.admin') }}</a>
                    @endif
                @endauth
            </div>
        </nav>
    </header>

    @if(session('status'))
        <div role="status" class="mx-auto mt-4 w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if($errors->any())
        <div role="alert" class="mx-auto mt-4 w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-16 border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <div class="flex items-center gap-2 font-bold text-slate-900 dark:text-white">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-md bg-indigo-600 font-mono text-xs text-white" aria-hidden="true">OP</span>
                        <span>{{ __('pulse.app_name') }}</span>
                    </div>
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">{{ __('pulse.footer.mit_notice') }}</p>
                </div>
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('pulse.footer.product') }}</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li><a href="{{ url('/explore') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.nav.explore') }}</a></li>
                        <li><a href="{{ url('/trending') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.nav.trending') }}</a></li>
                        <li><a href="{{ url('/compare') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.nav.compare') }}</a></li>
                        <li><a href="{{ url('/features') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.footer.features') }}</a></li>
                        <li><a href="{{ url('/pricing') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.footer.pricing') }}</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('pulse.footer.resources') }}</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li><a href="{{ url('/how-scoring-works') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.nav.scoring') }}</a></li>
                        <li><a href="{{ url('/docs') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.nav.docs') }}</a></li>
                        <li><a href="{{ url('/docs/api') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.footer.api_docs') }}</a></li>
                        <li><a href="{{ url('/self-hosting') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.footer.self_hosting') }}</a></li>
                        <li><a href="{{ url('/blog') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.nav.blog') }}</a></li>
                        <li><a href="{{ url('/changelog') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.footer.changelog') }}</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('pulse.footer.company') }}</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li><a href="{{ url('/about') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.footer.about') }}</a></li>
                        <li><a href="{{ url('/contact') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.footer.contact') }}</a></li>
                        <li><a href="{{ url('/privacy') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.footer.privacy') }}</a></li>
                        <li><a href="{{ url('/terms') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.footer.terms') }}</a></li>
                        <li><a href="{{ url('/data-removal') }}" class="text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">{{ __('pulse.footer.data_removal') }}</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
