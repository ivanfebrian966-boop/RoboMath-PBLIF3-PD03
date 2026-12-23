<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Panel Admin - RoboMath' }}</title>
    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,600&display=swap" rel="stylesheet">
    <link href="https://fonts.cdnfonts.com/css/sf-pro-display" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-[#FAF6EF] font-sans text-slate-800 antialiased min-h-screen flex flex-col selection:bg-amber-200 selection:text-amber-900"
      x-data="{ mobileSidebarOpen: false }"
      @toggle-mobile-sidebar.window="mobileSidebarOpen = !mobileSidebarOpen"
      @close-mobile-sidebar.window="mobileSidebarOpen = false"
      @keydown.window.escape="mobileSidebarOpen = false"
      x-effect="document.body.classList.toggle('overflow-hidden', mobileSidebarOpen)">

    <!-- Top Navbar -->
    @include('components.navbar')

    <!-- Tata Letak Kontainer Utama (Sama persis dengan Aktor Lain) -->
    <div class="flex-1 flex max-w-7xl w-full mx-auto px-3.5 sm:px-6 lg:px-8 py-4 sm:py-6 gap-6">
        <!-- Sidebar Navigation Komponen -->
        @include('components.sidebar')

        <!-- Area Konten Utama -->
        <main class="flex-1 min-w-0" id="main-content">
            @include('components.flash-notifications')

            @if($errors->any())
                <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs font-semibold text-rose-800">
                    @foreach($errors->all() as $error)
                        <div class="flex items-center gap-2">
                            <span class="flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full bg-rose-600 text-[10px] font-black text-white" aria-hidden="true">!</span>
                            {{ $error }}
                        </div>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Footer -->
    @include('partials.footer')

    @stack('scripts')
</body>
</html>
