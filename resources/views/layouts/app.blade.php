<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'TKIT Al-Kautsar') }} - Sistem Informasi Sekolah</title>

    <!-- Google Fonts: Plus Jakarta Sans & Amiri -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <!-- Tailwind CDN with fallback configuration -->
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                            arabic: ['"Amiri"', 'serif'],
                        },
                        colors: {
                            emerald: {
                                50: '#ecfdf5',
                                100: '#d1fae5',
                                200: '#a7f3d0',
                                300: '#6ee7b7',
                                400: '#34d399',
                                500: '#10b981',
                                600: '#059669',
                                700: '#047857',
                                800: '#065f46',
                                900: '#064e3b',
                                950: '#022c22',
                            }
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            margin: 0;
            overflow-x: hidden;
        }

        /* Sidebar Glass & Luxury Emerald Styling */
        .sidebar-container {
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            box-shadow: 4px 0 24px -2px rgba(15, 23, 42, 0.45);
        }

        .custom-sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }

        .custom-sidebar-scroll::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }

        .custom-sidebar-scroll::-webkit-scrollbar-thumb {
            background: rgba(16, 185, 129, 0.3);
            border-radius: 4px;
        }

        /* Main Content wrapper matching AdminLTE responsive layout */
        .main-wrapper {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s ease;
        }

        @media (min-width: 1024px) {
            .main-wrapper {
                margin-left: 18rem; /* 72 = 18rem */
            }
        }

        @media print {
            .main-wrapper {
                margin-left: 0 !important;
            }
            #appSidebar, header, footer, .no-print, .mobile-bottom-nav {
                display: none !important;
            }
        }

        /* Native Dialog & Viewport-Aware Popover Menus */
        dialog:modal {
            overscroll-behavior: contain;
        }
        dialog::backdrop {
            overflow: hidden;
            overscroll-behavior: contain;
        }

        @supports (position-area: block-end) {
            [popover].tkit-anchored-menu {
                inset: auto;
                margin: 0;
                position-area: block-end span-inline-start;
                position-try-fallbacks: flip-block, flip-inline, flip-block flip-inline;
            }
        }

        @supports not (position-area: block-end) {
            [popover].tkit-anchored-menu {
                position: fixed;
                inset: auto 0 0 0;
                width: auto;
                margin: 0 auto 0.75rem auto;
                max-width: 22rem;
            }
        }
    </style>
    @livewireStyles
</head>

<body class="h-full bg-slate-100 antialiased selection:bg-emerald-500 selection:text-white">
    <!-- SIDEBAR -->
    @include('layouts.partials.sidebar')

    <!-- MAIN PAGE WRAPPER -->
    <div class="main-wrapper">
        <!-- TOPBAR NAVBAR -->
        @include('layouts.partials.navbar')

        <!-- FLASH NOTIFICATIONS & ALERTS -->
        @include('layouts.partials.alerts')

        <!-- MAIN BODY CONTENT -->
        <main class="flex-1 px-3 sm:px-6 lg:px-8 py-4 sm:py-6 pb-24 lg:pb-8">
            {{ $slot }}
        </main>

        <!-- FOOTER -->
        @include('layouts.partials.footer')
    </div>

    <!-- MOBILE BOTTOM NAVIGATION -->
    @include('layouts.partials.mobile-navigation')

    <!-- Mobile Drawer & UI Javascript -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                if (backdrop) backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                if (backdrop) backdrop.classList.add('hidden');
            }
        }

        function toggleNotifDropdown() {
            const dd = document.getElementById('notifDropdown');
            if (dd) dd.classList.toggle('hidden');
        }

        function toggleUserDropdown() {
            const dd = document.getElementById('userDropdown');
            if (dd) dd.classList.toggle('hidden');
        }

        // Close dropdowns on outside click
        window.addEventListener('click', function(e) {
            if (!e.target.closest('#notifDropdown') && !e.target.closest('button[onclick="toggleNotifDropdown()"]')) {
                const dd = document.getElementById('notifDropdown');
                if (dd) dd.classList.add('hidden');
            }
            if (!e.target.closest('#userDropdown') && !e.target.closest('button[onclick="toggleUserDropdown()"]')) {
                const dd = document.getElementById('userDropdown');
                if (dd) dd.classList.add('hidden');
            }
        });
    </script>
    @livewireScripts
</body>
</html>
