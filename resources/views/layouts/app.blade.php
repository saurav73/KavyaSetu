<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', 'KavyaSetu — a gentle space for poets to publish original work, keep drafts private, and discover poems from other voices.')">
    <title>@yield('title', 'KavyaSetu')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Elegant Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=playfair-display:400,500,700|inter:400,500,600" rel="stylesheet" />
</head>

<body class="bg-gray-50 text-gray-900 antialiased min-h-screen flex flex-col font-[Inter]">

    <!-- Skip link: first tab stop, lets keyboard users jump past the nav -->
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:block focus:px-4 focus:py-2 focus:bg-indigo-600 focus:text-white focus:font-medium">
        Skip to content
    </a>

    <!-- NAVIGATION -->
    <header class="bg-white border-b border-gray-200 shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">

                <!-- Logo -->
                <a href="{{ route('home') }}"
                   class="text-2xl font-[Playfair_Display] font-bold text-indigo-700 hover:text-indigo-800 transition">
                    KavyaSetu
                </a>

                <!-- Desktop Nav -->
                {{-- Named landmarks: with the mobile menu below also a
                     <nav>, an unlabelled pair is indistinguishable in a
                     screen reader's landmark list. --}}
                <nav aria-label="Primary" class="hidden md:flex items-center space-x-8">

                    <a href="{{ route('poems.index') }}" @if(request()->routeIs('poems.index', 'poems.show')) aria-current="page" @endif
                       class="hover:text-indigo-700 transition font-medium">
                        Discover
                    </a>

                    @auth
                        <a href="{{ route('poems.create') }}" @if(request()->routeIs('poems.create')) aria-current="page" @endif
                           class="hover:text-indigo-700 transition font-medium">
                            Write
                        </a>

                        <a href="{{ route('poems.my') }}" @if(request()->routeIs('poems.my')) aria-current="page" @endif
                           class="hover:text-indigo-700 transition font-medium">
                            My Poems
                        </a>
                    @endauth
                </nav>

                <!-- Right Section -->
                <div class="flex items-center space-x-4">

                    @guest
                        <a href="{{ route('login') }}"
                           class="hover:text-indigo-700 font-medium">
                            Log in
                        </a>

                        <a href="{{ route('register') }}"
                           class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                            Sign up
                        </a>
                    @else
                        <!-- User Dropdown -->
                        <div class="relative">
                            <button type="button" id="userMenuButton" onclick="toggleUserMenu()"
                                aria-haspopup="true" aria-expanded="false" aria-controls="userMenu"
                                class="flex items-center space-x-2 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 hover:text-indigo-700 transition">
                                <span class="font-medium">{{ auth()->user()->name }}</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div id="userMenu"
                                 class="hidden absolute right-0 mt-3 w-48 bg-white rounded-xl shadow-lg border border-gray-200 py-2 z-50">

                                <a href="{{ route('poems.my') }}"
                                   class="block px-4 py-2 text-sm hover:bg-gray-100">
                                    My Poems
                                </a>

                                <a href="{{ route('poems.create') }}"
                                   class="block px-4 py-2 text-sm hover:bg-gray-100">
                                    Write Poem
                                </a>

                                <hr class="my-2">

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100">
                                        Log out
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endguest

                    <!-- Mobile Menu Button -->
                    <button type="button" id="mobileMenuButton" onclick="toggleMobileMenu()"
                        aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="mobileMenu"
                        class="md:hidden p-2 rounded-lg hover:bg-gray-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        {{-- A <nav>, not a <div>: these links were outside any
             navigation landmark, so landmark navigation skipped them. --}}
        <nav id="mobileMenu" aria-label="Mobile"
             class="hidden md:hidden bg-white border-t border-gray-200 px-4 py-4 space-y-3">

            <a href="{{ route('poems.index') }}" @if(request()->routeIs('poems.index', 'poems.show')) aria-current="page" @endif
               class="block hover:text-indigo-700">
                Discover
            </a>

            @auth
                <a href="{{ route('poems.create') }}" @if(request()->routeIs('poems.create')) aria-current="page" @endif
                   class="block hover:text-indigo-700">
                    Write
                </a>

                <a href="{{ route('poems.my') }}" @if(request()->routeIs('poems.my')) aria-current="page" @endif
                   class="block hover:text-indigo-700">
                    My Poems
                </a>
            @endauth
        </nav>
    </header>

    <!-- MAIN -->
    {{-- tabindex="-1": the skip link above points here, but a plain
         <main> is not focusable, so in some browsers activating the
         link scrolled without moving keyboard focus past the nav. --}}
    <main id="main-content" tabindex="-1" class="flex-grow">
        @yield('content')
    </main>

    <!-- FOOTER -->
    <footer class="bg-gray-900 text-gray-400 py-10 mt-auto">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-sm">
                © {{ date('Y') }} KavyaSetu. Crafted with passion for poets.
            </p>
            {{-- No opacity-60 here: gray-400 at 60% over the gray-900
                 footer blends to ~3.3:1 contrast, below the WCAG AA
                 4.5:1 minimum for this small text; full gray-400 is
                 ~7:1. --}}
            <p class="text-xs mt-2">
                Where words become timeless.
            </p>
        </div>
    </footer>

    <!-- Scripts -->
    <script>
        function toggleUserMenu() {
            const menu = document.getElementById('userMenu');
            const expanded = menu.classList.toggle('hidden') === false;
            document.getElementById('userMenuButton').setAttribute('aria-expanded', expanded);
        }

        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            const expanded = menu.classList.toggle('hidden') === false;
            document.getElementById('mobileMenuButton').setAttribute('aria-expanded', expanded);
        }

        // Close the menus with Escape, the keyboard equivalent of the
        // outside click below (previously only a mouse click could close
        // them once opened). If focus was inside a menu, hiding it would
        // drop focus to <body>, so hand it back to that menu's button.
        document.addEventListener('keydown', function(e) {
            if (e.key !== 'Escape') return;
            const userMenu = document.getElementById('userMenu');
            if (userMenu && !userMenu.classList.contains('hidden')) {
                const refocus = userMenu.contains(document.activeElement);
                userMenu.classList.add('hidden');
                const button = document.getElementById('userMenuButton');
                button.setAttribute('aria-expanded', 'false');
                if (refocus) button.focus();
            }
            const mobileMenu = document.getElementById('mobileMenu');
            if (!mobileMenu.classList.contains('hidden')) {
                const refocus = mobileMenu.contains(document.activeElement);
                mobileMenu.classList.add('hidden');
                const button = document.getElementById('mobileMenuButton');
                button.setAttribute('aria-expanded', 'false');
                if (refocus) button.focus();
            }
        });

        // Close dropdown when clicking outside. The mobile menu gets the
        // same treatment: Escape closed it, but an outside click left it
        // open over the page, unlike the user and poem-action menus.
        document.addEventListener('click', function(e) {
            const userMenu = document.getElementById('userMenu');
            if (!e.target.closest('.relative')) {
                if (userMenu) {
                    userMenu.classList.add('hidden');
                    document.getElementById('userMenuButton').setAttribute('aria-expanded', 'false');
                }
            }
            const mobileMenu = document.getElementById('mobileMenu');
            if (!mobileMenu.classList.contains('hidden')
                && !e.target.closest('#mobileMenu, #mobileMenuButton')) {
                mobileMenu.classList.add('hidden');
                document.getElementById('mobileMenuButton').setAttribute('aria-expanded', 'false');
            }
        });
    </script>

</body>
</html>
