@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $title ?? 'Admin Panel | Jeep Wukirsari')</title>

    @include('partials.design-tokens')
    @stack('styles')
    {{ $head ?? '' }}
</head>
<body class="bg-wukirsari-cream text-merapiText-primary min-h-screen flex flex-col md:flex-row antialiased">

    @include('admin.partials.sidebar')

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen overflow-x-hidden" id="print-area">
        {{ $slot ?? '' }}
        @yield('content')
    </div>

    <!-- Global Confirmation Modal -->
    @include('admin.partials.confirm-modal')

    <!-- Pop-up Toast Melayang (Standar POS-Apotek) -->
    <x-toast />

    @stack('scripts')
    {{ $scripts ?? '' }}
</body>
</html>
