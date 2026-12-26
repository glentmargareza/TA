@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $title ?? 'Admin Panel | Jeep Wukirsari')</title>
    <link rel="icon" type="image/webp" href="{{ asset('img/logo.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/logo.webp') }}">
    <script>
        try {
            if (localStorage.getItem('wukirsari.adminSidebar') === 'collapsed') {
                document.documentElement.dataset.sidebar = 'collapsed';
            }
        } catch (e) {}
    </script>

    @include('partials.design-tokens')
    @stack('styles')
    {{ $head ?? '' }}
</head>
<body class="bg-wukirsari-cream text-merapiText-primary min-h-screen flex flex-col md:flex-row antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[9999] focus:px-4 focus:py-2.5 focus:rounded-xl focus:bg-wukirsari-primary focus:text-white focus:font-bold focus:shadow-lg">Langsung ke konten utama</a>

    @include('admin.partials.sidebar')

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen overflow-x-hidden" id="print-area" tabindex="-1">
        <div id="main-content" class="flex-1 flex flex-col min-w-0">
            {{ $slot ?? '' }}
            @yield('content')
        </div>
    </div>

    <!-- Global Confirmation Modal -->
    @include('admin.partials.confirm-modal')

    <!-- Pop-up Toast Melayang -->
    <x-toast />

    @stack('scripts')
    {{ $scripts ?? '' }}
</body>
</html>
